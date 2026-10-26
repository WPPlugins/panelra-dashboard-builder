<?php
/**
 * Review & Feedback — a restrained, per-administrator review request system.
 *
 * No outbound requests or tracking are made. A visit to WordPress.org only
 * happens after the administrator explicitly follows a link.
 *
 * @package Panelra
 * @since 2.1.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Pnlrdb_Review_Manager {

	const META_KEY    = 'pnlrdb_review_prompt_state';
	const REVIEW_URL  = 'https://wordpress.org/support/plugin/panelra-dashboard-builder/reviews/';
	const SUPPORT_URL = 'https://wordpress.org/support/plugin/panelra-dashboard-builder/';
	const MIN_AGE     = 7 * DAY_IN_SECONDS;
	const REMIND_AFTER = 30 * DAY_IN_SECONDS;
	const MIN_DAYS    = 3;
	const MAX_POPUPS  = 2;

	private $show_popup  = false;
	private $show_banner = false;

	public function __construct() {
		add_action( 'current_screen', array( $this, 'check_screen' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_footer', array( $this, 'render_popup' ) );
		add_action( 'admin_notices', array( $this, 'render_plugin_banner' ) );
		add_filter( 'plugin_action_links_' . PNLRDB_BASENAME, array( $this, 'plugin_links' ) );
		add_action( 'wp_ajax_pnlrdb_review_preference', array( $this, 'ajax_preference' ) );
		add_action( 'admin_post_pnlrdb_leave_review', array( $this, 'visit_review_page' ) );
	}

	/** Get the persistent state without changing it. */
	private function get_state() {
		$state = get_user_meta( get_current_user_id(), self::META_KEY, true );
		return wp_parse_args(
			is_array( $state ) ? $state : array(),
			array(
				'first_seen'   => 0,
				'visit_days'   => 0,
				'last_day'     => '',
				'popup_count'  => 0,
				'next_prompt'  => 0,
				'banner_shown' => false,
				'stop'         => false,
				'review_link_clicked' => false,
			)
		);
	}

	/** Only settings-page visits on different local dates count as activity. */
	private function record_visit( $state ) {
		$changed = false;
		if ( empty( $state['first_seen'] ) ) {
			$state['first_seen'] = time();
			$changed = true;
		}
		$today = wp_date( 'Y-m-d' );
		if ( $today !== $state['last_day'] ) {
			$state['visit_days'] = (int) $state['visit_days'] + 1;
			$state['last_day']   = $today;
			$changed = true;
		}
		if ( $changed ) {
			update_user_meta( get_current_user_id(), self::META_KEY, $state );
		}
		return $state;
	}

	/** Eligibility is shared by the modal and both Plugins screens. */
	private function eligible( $state ) {
		return ! $state['stop']
			&& ! $state['review_link_clicked']
			&& (int) $state['first_seen'] > 0
			&& ( time() - (int) $state['first_seen'] ) >= self::MIN_AGE
			&& (int) $state['visit_days'] >= self::MIN_DAYS
			&& (int) $state['next_prompt'] <= time();
	}

	/** Restrict automated prompts to their own contextual admin screens. */
	public function check_screen( $screen ) {
		if ( ! $screen || ! current_user_can( 'manage_options' ) || is_network_admin() ) {
			return;
		}

		if ( 'toplevel_page_pnlrdb-settings' === $screen->id ) {
			$state = $this->record_visit( $this->get_state() );
			// Only appearance and dashboard screens: don't interrupt import/export or tutorials.
			// Read-only tab navigation; no nonce is needed to select a settings screen.
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'colors'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selector.
			// The Settings API flag is read-only; it is not used to authorize any write.
			if ( in_array( $tab, array( 'colors', 'dashboard' ), true ) && ! isset( $_GET['settings-updated'] ) && $this->eligible( $state ) && (int) $state['popup_count'] < self::MAX_POPUPS ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display condition only.
				$this->show_popup = true;
			}
		} elseif ( in_array( $screen->id, array( 'plugins', 'plugin-install' ), true ) ) {
			$state = $this->get_state();
			// One invitation across Installed Plugins and Add Plugins, before the first automated popup.
			$this->show_banner = $this->eligible( $state )
				&& empty( $state['banner_shown'] )
				&& 0 === (int) $state['popup_count'];
		}
	}

	/** The review page URL is accessed through a nonce-protected local redirect. */
	public static function review_link() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=pnlrdb_leave_review' ), 'pnlrdb_leave_review' );
	}

	public function visit_review_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to perform this action.', 'panelra-dashboard-builder' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'pnlrdb_leave_review' );
		$state = $this->get_state();
		$state['review_link_clicked'] = true; // The click, not a verified review.
		$state['stop'] = true;
		update_user_meta( get_current_user_id(), self::META_KEY, $state );
		nocache_headers();
		// Permit only the fixed wordpress.org host for this explicit review-link redirect.
		add_filter( 'allowed_redirect_hosts', array( $this, 'allow_review_redirect_host' ) );
		wp_safe_redirect( self::REVIEW_URL, 302, 'Panelra' );
		exit;
	}

	/** Allow wordpress.org only when handling the user's explicit review-link click. */
	public function allow_review_redirect_host( $hosts ) {
		$hosts[] = 'wordpress.org';
		return array_unique( $hosts );
	}

	/** AJAX preference writes are restricted to administrators and checked via nonce. */
	public function ajax_preference() {
		check_ajax_referer( 'pnlrdb_review_preference', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'panelra-dashboard-builder' ) ), 403 );
		}
		$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : '';
		if ( ! in_array( $choice, array( 'later', 'never' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid choice.', 'panelra-dashboard-builder' ) ), 400 );
		}
		$state = $this->get_state();
		if ( 'never' === $choice ) {
			$state['stop'] = true;
		} else {
			$state['next_prompt'] = time() + self::REMIND_AFTER;
		}
		update_user_meta( get_current_user_id(), self::META_KEY, $state );
		wp_send_json_success();
	}

	public function plugin_links( $links ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}
		$links['pnlrdb-review'] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
			esc_url( self::review_link() ),
			esc_html__( 'Leave a review', 'panelra-dashboard-builder' )
		);
		return $links;
	}

	public function enqueue_assets( $hook ) {
		if ( ! current_user_can( 'manage_options' ) || ( 'toplevel_page_pnlrdb-settings' !== $hook && 'plugin-install.php' !== $hook && 'plugins.php' !== $hook ) ) {
			return;
		}
		wp_enqueue_style( 'pnlrdb-reviews', PNLRDB_PLUGIN_URL . 'modules/review-manager/pnlrdb-review.css', array(), PNLRDB_VERSION );
		if ( $this->show_popup || $this->show_banner ) {
			wp_enqueue_script( 'pnlrdb-reviews', PNLRDB_PLUGIN_URL . 'modules/review-manager/pnlrdb-review.js', array(), PNLRDB_VERSION, true );
			wp_localize_script( 'pnlrdb-reviews', 'pnlrdbReview', array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'pnlrdb_review_preference' ),
				'error'   => __( 'Could not save your preference. Please try again.', 'panelra-dashboard-builder' ),
			) );
		}
	}

	public function render_popup() {
		if ( ! $this->show_popup || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// A prompt counts as displayed, preventing repeated notices on reload.
		$state = $this->get_state();
		if ( ! $this->eligible( $state ) || (int) $state['popup_count'] >= self::MAX_POPUPS ) {
			return;
		}
		$state['popup_count']  = (int) $state['popup_count'] + 1;
		$state['next_prompt']  = time() + self::REMIND_AFTER;
		update_user_meta( get_current_user_id(), self::META_KEY, $state );
		?>
		<div class="pnlrdb-review-overlay" id="pnlrdb-review-modal" hidden>
			<div class="pnlrdb-review-dialog" role="dialog" aria-modal="true" aria-labelledby="pnlrdb-review-title" aria-describedby="pnlrdb-review-description" tabindex="-1">
				<button type="button" class="pnlrdb-review-close" data-pnlrdb-review-choice="later" aria-label="<?php esc_attr_e( 'Remind me later', 'panelra-dashboard-builder' ); ?>">&times;</button>
				<div class="pnlrdb-review-symbol" aria-hidden="true">&#9825;</div>
				<h2 id="pnlrdb-review-title"><?php esc_html_e( 'Enjoying Panelra?', 'panelra-dashboard-builder' ); ?></h2>
				<p id="pnlrdb-review-description"><?php esc_html_e( 'If Panelra has been helpful, would you consider sharing an honest review on WordPress.org? Your feedback helps other WordPress users discover Panelra.', 'panelra-dashboard-builder' ); ?></p>
				<div class="pnlrdb-review-actions">
					<a class="pnlrdb-review-primary" href="<?php echo esc_url( self::review_link() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'panelra-dashboard-builder' ); ?> <span aria-hidden="true">&#8599;</span></a>
					<div class="pnlrdb-review-secondary">
						<button type="button" data-pnlrdb-review-choice="later"><?php esc_html_e( 'Maybe later', 'panelra-dashboard-builder' ); ?></button>
						<button type="button" data-pnlrdb-review-choice="never"><?php esc_html_e( "Don't ask again", 'panelra-dashboard-builder' ); ?></button>
					</div>
				</div>
				<p class="pnlrdb-review-error" role="alert" hidden></p>
			</div>
		</div>
		<?php
	}

	public function render_plugin_banner() {
		if ( ! $this->show_banner || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$state = $this->get_state();
		if ( ! $this->eligible( $state ) || $state['banner_shown'] || (int) $state['popup_count'] > 0 ) {
			return;
		}
		$state['banner_shown'] = true;
		$state['next_prompt'] = time() + self::REMIND_AFTER;
		update_user_meta( get_current_user_id(), self::META_KEY, $state );
		?>
		<div class="notice notice-info pnlrdb-review-banner" id="pnlrdb-review-banner" role="region" aria-label="<?php esc_attr_e( 'Panelra feedback', 'panelra-dashboard-builder' ); ?>">
			<div class="pnlrdb-review-banner-symbol" aria-hidden="true"><span>P</span></div>
			<div class="pnlrdb-review-banner-content">
				<strong><?php esc_html_e( 'Enjoying Panelra? Your feedback matters!', 'panelra-dashboard-builder' ); ?></strong>
				<p><?php esc_html_e( 'If Panelra has made managing WordPress easier, would you consider leaving an honest review? It helps other users discover Panelra and supports its development.', 'panelra-dashboard-builder' ); ?></p>
				<div class="pnlrdb-review-banner-actions">
					<a class="pnlrdb-review-banner-cta" href="<?php echo esc_url( self::review_link() ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Leave a review', 'panelra-dashboard-builder' ); ?> <span aria-hidden="true">&#8599;</span></a>
					<button type="button" class="pnlrdb-review-banner-later" data-pnlrdb-review-choice="later"><?php esc_html_e( 'Maybe later', 'panelra-dashboard-builder' ); ?></button>
					<button type="button" class="pnlrdb-review-banner-never" data-pnlrdb-review-choice="never"><?php esc_html_e( "Don't show again", 'panelra-dashboard-builder' ); ?></button>
				</div>
			</div>
			<button type="button" class="pnlrdb-review-banner-close" data-pnlrdb-review-choice="never" aria-label="<?php esc_attr_e( "Don't show again", 'panelra-dashboard-builder' ); ?>">&times;</button>
		</div>
		<p class="pnlrdb-review-error" role="alert" hidden></p>
		<?php
	}
}
