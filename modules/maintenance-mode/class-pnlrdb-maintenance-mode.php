<?php
/**
 * Maintenance Mode — FREE
 *
 * Displays a maintenance page to all non-admin visitors when enabled.
 * Returns HTTP 503 and prevents caching.
 *
 * @package Panelra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Pnlrdb_Maintenance_Mode
 */
class Pnlrdb_Maintenance_Mode {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_show' ) );
		add_action( 'admin_post_pnlrdb_maintenance_preview', array( $this, 'preview' ) );
	}

	/**
	 * Show the maintenance page if maintenance mode is enabled
	 * and the current visitor is not an administrator.
	 *
	 * @return void
	 */
	public function maybe_show() {
		if ( ! get_option( 'pnlrdb_maintenance_enabled', 0 ) ) {
			return;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		status_header( 503 );
		nocache_headers();

		/**
		 * Fires when a maintenance page should be rendered.
		 * Pro hooks here to render a custom design.
		 * If nothing is hooked, the default page is rendered below.
		 *
		 * @since 1.0.0
		 */
		if ( has_action( 'pnlrdb_maintenance_page' ) ) {
			do_action( 'pnlrdb_maintenance_page' );
		} else {
			$this->render_default_page();
		}

		exit;
	}

	/**
	 * Return saved Free design settings. Missing options retain their defaults.
	 *
	 * @return array
	 */
	private function get_design() {
		return array(
			'title'    => get_option( 'pnlrdb_maintenance_title', __( 'Site under maintenance', 'panelra-dashboard-builder' ) ),
			'message'  => get_option( 'pnlrdb_maintenance_message', __( "We'll be back soon!", 'panelra-dashboard-builder' ) ),
			'animated' => (bool) get_option( 'pnlrdb_maintenance_animated', 1 ),
			'branding' => (bool) get_option( 'pnlrdb_maintenance_branding', 0 ),
		);
	}

	/**
	 * Preview the built-in Free design without changing any saved option.
	 * A normal link previews saved settings; the admin script submits edits.
	 *
	 * @return void
	 */
	public function preview() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'panelra-dashboard-builder' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'pnlrdb_maintenance_preview' );

		$design = $this->get_design();
		if ( isset( $_POST['pnlrdb_maintenance_preview_draft'] ) && is_string( $_POST['pnlrdb_maintenance_preview_draft'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['pnlrdb_maintenance_preview_draft'] ) ) ) {
			if ( isset( $_POST['pnlrdb_maintenance_title'] ) && is_string( $_POST['pnlrdb_maintenance_title'] ) ) {
				$design['title'] = sanitize_text_field( wp_unslash( $_POST['pnlrdb_maintenance_title'] ) );
			}
			if ( isset( $_POST['pnlrdb_maintenance_message'] ) && is_string( $_POST['pnlrdb_maintenance_message'] ) ) {
				$design['message'] = sanitize_textarea_field( wp_unslash( $_POST['pnlrdb_maintenance_message'] ) );
			}
			$design['animated'] = isset( $_POST['pnlrdb_maintenance_animated'] ) && is_string( $_POST['pnlrdb_maintenance_animated'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['pnlrdb_maintenance_animated'] ) );
			$design['branding'] = isset( $_POST['pnlrdb_maintenance_branding'] ) && is_string( $_POST['pnlrdb_maintenance_branding'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['pnlrdb_maintenance_branding'] ) );
		}

		status_header( 200 );
		nocache_headers();
		$this->render_default_page( $design );
		exit;
	}

	/**
	 * Render the isolated built-in maintenance page.
	 *
	 * @param array|null $design Optional preview settings.
	 * @return void
	 */
	private function render_default_page( $design = null ) {
		$is_preview = null !== $design;
		$design = $is_preview ? $design : $this->get_design();
		wp_enqueue_style( 'pnlrdb-maintenance', PNLRDB_PLUGIN_URL . 'modules/maintenance-mode/pnlrdb-maintenance.css', array(), PNLRDB_VERSION );
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( $is_preview ) : ?>
		<meta name="robots" content="noindex, nofollow">
	<?php endif; ?>
	<title><?php echo esc_html( $design['title'] ); ?></title>
	<?php wp_print_styles( array( 'pnlrdb-maintenance' ) ); ?>
</head>
<body class="pnlrdb-maintenance<?php echo esc_attr( $design['animated'] ? ' pnlrdb-maintenance--animated' : '' ); ?>">
	<main class="pnlrdb-maintenance__content">
		<div class="pnlrdb-maintenance__icon" aria-hidden="true">
			<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/></svg>
		</div>
		<div class="pnlrdb-maintenance__eyebrow" aria-hidden="true"><?php esc_html_e( 'Maintenance Mode', 'panelra-dashboard-builder' ); ?></div>
		<h1><?php echo esc_html( $design['title'] ); ?></h1>
		<p class="pnlrdb-maintenance__message"><?php echo esc_html( $design['message'] ); ?></p>
		<div class="pnlrdb-maintenance__accent" aria-hidden="true"></div>
	</main>
	<?php if ( $design['branding'] ) : ?>
		<footer class="pnlrdb-maintenance__branding">
			<span><?php esc_html_e( 'Powered by', 'panelra-dashboard-builder' ); ?></span>
			<span class="pnlrdb-maintenance__brand-name">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.22 4.22l2.12 2.12M17.66 17.66l2.12 2.12M2 12h3M19 12h3M4.22 19.78l2.12-2.12M17.66 6.34l2.12-2.12"/></svg>
				Panelra
			</span>
		</footer>
	<?php endif; ?>
</body>
</html>
		<?php
	}
}
