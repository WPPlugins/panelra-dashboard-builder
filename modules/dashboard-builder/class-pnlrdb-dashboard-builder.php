<?php
/**
 * Dashboard Builder — FREE
 *
 * Renders a custom WordPress dashboard built from a saved JSON layout.
 * The layout is edited in the Panelra settings panel (tab: builder)
 * and stored as a serialised array in the option
 * 'pnlrdb_dashboard_layout'.
 *
 * Data structure of the layout option:
 * array(
 *   'enabled'            => bool,
 *   'hide_wp'            => bool,
 *   'hide_screen_opts'   => bool,
 *   'hide_help'          => bool,
 *   'hide_notices'       => bool,
 *   'hide_title'         => bool,
 *   'defaults_initialized' => bool,
 *   'sections'           => array(
 *     array(
 *       'id'      => string,
 *       'cols'    => int (1|2|3),
 *       'roles'   => array of role slugs, or ['all'],
 *       'blocks'  => array(
 *         array(
 *           'id'    => string,
 *           'type'  => string,
 *           'col'   => int (0-based column index),
 *           'roles' => array of role slugs, or ['all'],
 *           'data'  => array (type-specific settings),
 *         ),
 *       ),
 *     ),
 *   ),
 * )
 *
 * FREE blocks: heading, text, button, image, divider, video, stats
 * PRO  blocks: file, form, html  (gated via filter)
 *
 * @package Panelra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Pnlrdb_Dashboard_Builder
 */
class Pnlrdb_Dashboard_Builder {

	/** Option key for the layout JSON. */
	const OPTION_KEY = 'pnlrdb_dashboard_layout';

	/** Nonce action for AJAX saves. */
	const NONCE_ACTION = 'pnlrdb_builder_save';

	/**
	 * Constructor — register hooks.
	 */
	public function __construct() {
		add_action( 'wp_dashboard_setup', array( $this, 'setup_dashboard' ), 999 );
		add_action( 'admin_head', array( $this, 'maybe_hide_screen_options' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'print_dashboard_builder_css' ), 20 );
		add_action( 'in_admin_header', array( $this, 'render_full_dashboard_container' ) );

		add_action( 'wp_ajax_pnlrdb_save_layout', array( $this, 'ajax_save_layout' ) );
		add_action( 'wp_ajax_pnlrdb_get_layout', array( $this, 'ajax_get_layout' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_builder_assets' ) );
	}

	/* ------------------------------------------------------------------
	 * Public helpers
	 * ---------------------------------------------------------------- */

	/**
	 * Return the saved layout array, or a sensible empty default.
	 *
	 * @return array
	 */
	public static function get_layout() {
		$raw = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $raw ) ) {
			$raw = array();
		}

		return wp_parse_args(
			$raw,
			array(
				'enabled'              => false,
				'hide_wp'              => false,
				'hide_screen_opts'     => false,
				'hide_help'            => false,
				'hide_notices'         => false,
				'hide_title'           => false,
				'defaults_initialized' => ! empty( $raw['enabled'] ),
				'sections'             => array(),
			)
		);
	}

	/**
	 * Return the list of FREE block type definitions.
	 * PRO adds its own types via the 'pnlrdb_builder_block_types' filter.
	 *
	 * @return array slug => array( label, icon_svg, category )
	 */
	public static function get_block_types() {
		$types = array(
			'heading' => array(
				'label'    => __( 'Heading', 'panelra-dashboard-builder' ),
				'category' => 'content',
				'icon'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 12h16M4 6h16M4 18h16"/></svg>',
			),
			'text'    => array(
				'label'    => __( 'Paragraph', 'panelra-dashboard-builder' ),
				'category' => 'content',
				'icon'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>',
			),
			'button'  => array(
				'label'    => __( 'Button / Link', 'panelra-dashboard-builder' ),
				'category' => 'content',
				'icon'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="8" width="18" height="8" rx="4"/><path d="M9 12h6"/></svg>',
			),
			'image'   => array(
				'label'    => __( 'Image', 'panelra-dashboard-builder' ),
				'category' => 'content',
				'icon'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="M21 15l-5-5L5 21"/></svg>',
			),
			'divider' => array(
				'label'    => __( 'Divider', 'panelra-dashboard-builder' ),
				'category' => 'content',
				'icon'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/></svg>',
			),
			'video'   => array(
				'label'    => __( 'Video embed', 'panelra-dashboard-builder' ),
				'category' => 'media',
				'icon'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="6" width="15" height="12" rx="2"/><path d="M17 9l5-3v12l-5-3V9z"/></svg>',
			),
			'stats'   => array(
				'label'    => __( 'Site stats', 'panelra-dashboard-builder' ),
				'category' => 'widget',
				'icon'     => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10M12 20V4M6 20v-6"/></svg>',
			),
		);

		/**
		 * Filters the available block types.
		 * Pro adds: file, form, html.
		 *
		 * @param array $types Existing block type definitions.
		 */
		return apply_filters( 'pnlrdb_builder_block_types', $types );
	}

	/* ------------------------------------------------------------------
	 * Dashboard setup
	 * ---------------------------------------------------------------- */

	/**
	 * Clean up the native dashboard when the custom builder is enabled.
	 *
	 * @return void
	 */
	public function setup_dashboard() {
		$layout = self::get_layout();

		if ( empty( $layout['enabled'] ) ) {
			return;
		}

		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		update_user_meta( get_current_user_id(), 'show_welcome_panel', 0 );

		if ( ! empty( $layout['hide_wp'] ) ) {
			global $wp_meta_boxes;

			if ( isset( $wp_meta_boxes['dashboard'] ) && is_array( $wp_meta_boxes['dashboard'] ) ) {
				$wp_meta_boxes['dashboard'] = array();
			}

			if ( method_exists( $this, 'remove_all_default_widgets' ) ) {
				$this->remove_all_default_widgets();
			}
		}
	}

	/**
	 * Remove all known default WordPress dashboard widgets.
	 *
	 * @return void
	 */
	private function remove_all_default_widgets() {
		$defaults = array(
			array( 'dashboard_right_now', 'dashboard', 'normal' ),
			array( 'dashboard_activity', 'dashboard', 'normal' ),
			array( 'dashboard_quick_press', 'dashboard', 'side' ),
			array( 'dashboard_primary', 'dashboard', 'side' ),
			array( 'dashboard_site_health', 'dashboard', 'normal' ),
		);

		foreach ( $defaults as $item ) {
			remove_meta_box( $item[0], $item[1], $item[2] );
		}

		remove_action( 'welcome_panel', 'wp_welcome_panel' );
		update_user_meta( get_current_user_id(), 'show_welcome_panel', 0 );

		/**
		 * Fires after default widgets are removed.
		 * Use this hook to also remove third-party plugin widgets.
		 *
		 * @since 1.0.0
		 */
		do_action( 'pnlrdb_after_remove_default_widgets' );
	}

	/**
	 * Hide "Screen Options" and/or "Help" tabs on the dashboard if configured.
	 *
	 * @return void
	 */
	public function maybe_hide_screen_options() {
		$layout = self::get_layout();
		$screen = get_current_screen();

		if ( ! $screen || 'dashboard' !== $screen->id ) {
			return;
		}

		if ( empty( $layout['enabled'] ) ) {
			return;
		}

		$css = '';

		if ( ! empty( $layout['hide_screen_opts'] ) ) {
			$css .= '#screen-options-link-wrap{display:none!important;}';
		}

		if ( ! empty( $layout['hide_help'] ) ) {
			$css .= '#contextual-help-link-wrap{display:none!important;}';
		}

		if ( $css ) {
			wp_register_style( 'pnlrdb-dashboard-ui', false, array(), PNLRDB_VERSION );
			wp_enqueue_style( 'pnlrdb-dashboard-ui' );
			wp_add_inline_style( 'pnlrdb-dashboard-ui', $css );
		}
	}

	/**
	 * Hide native dashboard columns/placeholders and make room for the builder canvas.
	 *
	 * @return void
	 */
	public function print_dashboard_builder_css( $hook ) {
		if ( 'index.php' !== $hook ) {
			return;
		}

		$layout = self::get_layout();

		if ( empty( $layout['enabled'] ) ) {
			return;
		}

		$pnlrdb_css = '';

		if ( ! empty( $layout['hide_wp'] ) ) {
			$pnlrdb_css .= '
			#dashboard-widgets-wrap,
			#dashboard-widgets,
			#postbox-container-1,
			#postbox-container-2,
			#postbox-container-3,
			#postbox-container-4,
			#normal-sortables,
			#side-sortables,
			#column3-sortables,
			#column4-sortables,
			#dashboard-widgets .meta-box-sortables,
			#dashboard-widgets .postbox-container {
				display: none !important;
			}
';
		}

		$pnlrdb_css .= '
		#pnlrdb-dashboard-builder-page {
			margin: 20px 20px 0 0;
		}

		#pnlrdb-dashboard-builder-page .ap773-custom-dashboard {
			width: 100%;
			max-width: 100%;
		}

		.ap773-custom-dashboard .ap773-db-col { display:flex; flex-direction:column; gap:12px; }

		.ap773-custom-dashboard .ap773-db-text-group {
			background:#fff;
			border:1px solid #e2e8f0;
			border-radius:8px;
			padding:14px 16px;
			display:flex;
			flex-direction:column;
			gap:6px;
		}

		.ap773-custom-dashboard .ap773-db-text-group .ap773-db-block {
			background: transparent !important;
			border: none !important;
			padding: 0 !important;
			margin: 0 !important;
		}

		.ap773-custom-dashboard .ap773-db-block--button,
		.ap773-custom-dashboard .ap773-db-block--image,
		.ap773-custom-dashboard .ap773-db-block--video,
		.ap773-custom-dashboard .ap773-db-block--divider,
		.ap773-custom-dashboard .ap773-db-block--stats {
			background: transparent;
			border: none;
			padding: 0;
		}

		#wpbody-content > .wrap > h1:first-child {
			display: none !important;
		}

		.ap773-dashboard-title {
			font-size: 23px;
			font-weight: 400;
			margin: 0 0 20px 0;
			padding: 9px 0 4px;
			line-height: 1.3;
			color: #1d2327;
		}

		.ap773-empty-dashboard {
			background: #fff;
			border: 1px solid #dcdcde;
			border-radius: 12px;
			box-shadow: 0 1px 2px rgba(0,0,0,0.04);
			box-sizing: border-box;
			margin-top: 8px;
			max-width: 760px;
			padding: 28px 30px;
		}

		.ap773-empty-dashboard h2 {
			font-size: 22px;
			line-height: 1.3;
			margin: 0 0 8px;
		}

		.ap773-empty-dashboard p {
			color: #50575e;
			font-size: 14px;
			margin: 0 0 18px;
			max-width: 560px;
		}

		.ap773-empty-dashboard .button {
			min-height: 36px;
		}

		#ap773-preview-bar {
			position: fixed;
			top: 32px;
			left: 0;
			right: 0;
			z-index: 99998;
			background: #ea580c;
			color: #fff;
			padding: 0 20px;
			height: 40px;
			display: flex;
			align-items: center;
			justify-content: space-between;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
			font-size: 13px;
			font-weight: 500;
			box-shadow: 0 2px 8px rgba(234,88,12,0.35);
		}
		#ap773-preview-bar a {
			background: rgba(255,255,255,0.2);
			color: #fff;
			padding: 5px 14px;
			border-radius: 6px;
			text-decoration: none;
			font-size: 12px;
			font-weight: 600;
			border: 1px solid rgba(255,255,255,0.35);
			white-space: nowrap;
		}
		#ap773-preview-bar a:hover { background: rgba(255,255,255,0.3); }
		body.ap773-preview-mode #wpcontent,
		body.ap773-preview-mode #wpfooter { margin-top: 40px !important; }
		body.ap773-preview-mode #wpadminbar { top: 40px !important; }';

		wp_add_inline_style( 'pnlrdb-dashboard', $pnlrdb_css );
	}

	/* ------------------------------------------------------------------
	 * Render dashboard output
	 * ---------------------------------------------------------------- */

	/**
	 * Print the full-width builder container directly on the Dashboard page.
	 *
	 * @return void
	 */
	public function render_full_dashboard_container() {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		$layout = self::get_layout();

		if ( ! $screen || 'dashboard' !== $screen->base || empty( $layout['enabled'] ) ) {
			return;
		}

		$is_preview = isset( $_GET['ap773_preview'] ) && '1' === sanitize_key( wp_unslash( $_GET['ap773_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $is_preview ) {
			$builder_url = admin_url( 'admin.php?page=pnlrdb-settings&tab=dashboard' );

			echo '<div id="ap773-preview-bar">';
			echo '<span>&#128065; ' . esc_html__( 'Dashboard Preview — this is how it looks to your users.', 'panelra-dashboard-builder' ) . '</span>';
			echo '<a href="' . esc_url( $builder_url ) . '">&larr; ' . esc_html__( 'Back to Builder', 'panelra-dashboard-builder' ) . '</a>';
			echo '</div>';

			add_filter(
				'admin_body_class',
				static function( $classes ) {
					return $classes . ' ap773-preview-mode';
				}
			);
		}

		echo '<div id="pnlrdb-dashboard-builder-page" class="wrap">';

		if ( empty( $layout['hide_title'] ) ) {
			echo '<h1 class="ap773-dashboard-title">' . esc_html__( 'Dashboard', 'panelra-dashboard-builder' ) . '</h1>';
		}

		$this->render_dashboard();
		echo '</div>';
	}

	/**
	 * Render the full custom dashboard (all sections).
	 *
	 * @return void
	 */
	public function render_dashboard() {
		$layout = self::get_layout();
		$user   = wp_get_current_user();
		$roles  = (array) $user->roles;

		if ( empty( $layout['sections'] ) || ! is_array( $layout['sections'] ) ) {
			$builder_url = admin_url( 'admin.php?page=pnlrdb-settings&tab=dashboard' );

			echo '<div class="ap773-custom-dashboard ap773-empty-dashboard">';
			echo '<h2>' . esc_html__( 'Your custom dashboard is ready to be built.', 'panelra-dashboard-builder' ) . '</h2>';
			echo '<p>' . esc_html__( 'Create your first section in the Dashboard Builder to start replacing the default WordPress dashboard with your own layout.', 'panelra-dashboard-builder' ) . '</p>';
			echo '<a class="button button-primary" href="' . esc_url( $builder_url ) . '">' . esc_html__( 'Start Building Dashboard', 'panelra-dashboard-builder' ) . '</a>';
			echo '</div>';
			return;
		}

		echo '<div class="ap773-custom-dashboard">';

		foreach ( $layout['sections'] as $section ) {
			$pnlrdb_section_roles = isset( $section['roles'] ) ? $section['roles'] : array( 'all' );

			if ( ! $this->is_visible_for_roles( $pnlrdb_section_roles, $roles ) ) {
				continue;
			}

			$cols = max( 1, min( 3, absint( isset( $section['cols'] ) ? $section['cols'] : 1 ) ) );

			echo '<div class="ap773-db-section ap773-db-cols-' . esc_attr( $cols ) . '">';

			$by_col = array();

			if ( ! empty( $section['blocks'] ) && is_array( $section['blocks'] ) ) {
				foreach ( $section['blocks'] as $block ) {
					$col = absint( isset( $block['col'] ) ? $block['col'] : 0 );
					$by_col[ $col ][] = $block;
				}
			}

			for ( $col_index = 0; $col_index < $cols; $col_index++ ) {
				echo '<div class="ap773-db-col">';

				$col_blocks  = isset( $by_col[ $col_index ] ) ? $by_col[ $col_index ] : array();
				$text_types  = array( 'heading', 'text' );
				$in_text_grp = false;

				foreach ( $col_blocks as $idx => $block ) {
					$type    = sanitize_key( isset( $block['type'] ) ? $block['type'] : '' );
					$is_text = in_array( $type, $text_types, true );

					$next_is_text = false;

					for ( $j = $idx + 1; $j < count( $col_blocks ); $j++ ) {
						$next_type    = sanitize_key( isset( $col_blocks[ $j ]['type'] ) ? $col_blocks[ $j ]['type'] : '' );
						$next_is_text = in_array( $next_type, $text_types, true );
						break;
					}

					if ( $is_text && ! $in_text_grp ) {
						echo '<div class="ap773-db-text-group">';
						$in_text_grp = true;
					}

					if ( ! $is_text && $in_text_grp ) {
						echo '</div><!-- /.ap773-db-text-group -->';
						$in_text_grp = false;
					}

					$this->render_block( $block );

					if ( $is_text && $in_text_grp && ! $next_is_text ) {
						echo '</div><!-- /.ap773-db-text-group -->';
						$in_text_grp = false;
					}
				}

				if ( $in_text_grp ) {
					echo '</div><!-- /.ap773-db-text-group -->';
				}

				echo '</div>';
			}

			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Render a single block.
	 *
	 * @param array $block Block array from the layout.
	 * @return void
	 */
	private function render_block( $block ) {
		$type = sanitize_key( isset( $block['type'] ) ? $block['type'] : '' );
		$data = ( isset( $block['data'] ) && is_array( $block['data'] ) ) ? $block['data'] : array();

		echo '<div class="ap773-db-block ap773-db-block--' . esc_attr( $type ) . '">';

		switch ( $type ) {
			case 'heading':
				$allowed_heading_tags = array( 'h1', 'h2', 'h3', 'h4' );
				$tag                  = isset( $data['level'] ) && in_array( $data['level'], $allowed_heading_tags, true ) ? $data['level'] : 'h2';
				$align                = isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
				$text                 = isset( $data['text'] ) ? $data['text'] : '';

				printf(
					'<%1$s class="ap773-db-heading" style="text-align:%2$s">%3$s</%1$s>',
					tag_escape( $tag ),
					esc_attr( $align ),
					esc_html( $text )
				);
				break;

			case 'text':
				$align_t = isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
				$content = isset( $data['content'] ) ? $data['content'] : '';

				printf(
					'<div class="ap773-db-text" style="text-align:%1$s">%2$s</div>',
					esc_attr( $align_t ),
					wp_kses_post( wpautop( $content ) )
				);
				break;

			case 'button':
				$url       = isset( $data['url'] ) ? $data['url'] : '#';
				$label     = isset( $data['label'] ) && '' !== $data['label'] ? $data['label'] : __( 'Click here', 'panelra-dashboard-builder' );
				$style     = isset( $data['style'] ) && in_array( $data['style'], array( 'primary', 'secondary', 'link' ), true ) ? $data['style'] : 'primary';
				$align_btn = isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
				$new_tab   = ! empty( $data['new_tab'] );

				printf(
					'<div class="ap773-db-button-wrap" style="text-align:%1$s">',
					esc_attr( $align_btn )
				);

				printf(
					'<a href="%1$s" class="ap773-db-btn ap773-db-btn--%2$s"%3$s>%4$s</a>',
					esc_url( $url ),
					esc_attr( $style ),
					$new_tab ? ' target="_blank" rel="noopener noreferrer"' : '',
					esc_html( $label )
				);

				echo '</div>';
				break;

			case 'image':
				$src       = isset( $data['url'] ) ? $data['url'] : '';
				$alt       = isset( $data['alt'] ) ? $data['alt'] : '';
				$align_img = isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
				$caption   = isset( $data['caption'] ) ? $data['caption'] : '';

				if ( ! empty( $src ) ) {
					printf(
						'<div class="ap773-db-image" style="text-align:%1$s">',
						esc_attr( $align_img )
					);

					printf(
						'<img src="%1$s" alt="%2$s" style="max-width:100%%;height:auto;border-radius:6px;display:inline-block;" />',
						esc_url( $src ),
						esc_attr( $alt )
					);

					if ( '' !== $caption ) {
						printf(
							'<p class="ap773-db-caption" style="text-align:%1$s">%2$s</p>',
							esc_attr( $align_img ),
							esc_html( $caption )
						);
					}

					echo '</div>';
				}
				break;

			case 'divider':
				echo '<hr class="ap773-db-divider">';
				break;

			case 'video':
				$url       = isset( $data['url'] ) ? $data['url'] : '';
				$align_vid = isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';

				if ( $url ) {
					$embed = wp_oembed_get( esc_url( $url ), array( 'width' => 800 ) );

					if ( $embed ) {
						printf(
							'<div class="ap773-db-video" style="text-align:%1$s">',
							esc_attr( $align_vid )
						);

						// wp_oembed_get() returns trusted provider HTML (often an iframe).
						// Do not run it through wp_kses_post() or the iframe may be stripped.
						echo $embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

						echo '</div>';
					} else {
						printf(
							'<p class="ap773-db-text" style="text-align:%1$s"><a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a></p>',
							esc_attr( $align_vid ),
							esc_url( $url ),
							esc_html( $url )
						);
					}
				}
				break;

			case 'stats':
				$align_st = isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left';
				$this->render_stats_block( $data, $align_st );
				break;

			default:
				/**
				 * Render a Pro (or third-party) block type.
				 *
				 * @param array $data  Block data.
				 * @param array $block Full block array.
				 */
				do_action( 'pnlrdb_render_builder_block_' . $type, $data, $block );
				break;
		}

		echo '</div>';
	}

	/**
	 * Render the site stats widget block.
	 *
	 * @param array  $data  Block data.
	 * @param string $align Text alignment.
	 * @return void
	 */
	private function render_stats_block( $data, $align = 'left' ) {
		$show = array(
			'posts'    => ! isset( $data['show_posts'] ) || ! empty( $data['show_posts'] ),
			'pages'    => ! isset( $data['show_pages'] ) || ! empty( $data['show_pages'] ),
			'comments' => ! isset( $data['show_comments'] ) || ! empty( $data['show_comments'] ),
			'users'    => ! empty( $data['show_users'] ),
			'media'    => ! empty( $data['show_media'] ),
		);

		$stats = array();

		if ( $show['posts'] ) {
			$count   = wp_count_posts();
			$stats[] = array(
				'n' => number_format_i18n( isset( $count->publish ) ? $count->publish : 0 ),
				'l' => __( 'Posts', 'panelra-dashboard-builder' ),
			);
		}

		if ( $show['pages'] ) {
			$count   = wp_count_posts( 'page' );
			$stats[] = array(
				'n' => number_format_i18n( isset( $count->publish ) ? $count->publish : 0 ),
				'l' => __( 'Pages', 'panelra-dashboard-builder' ),
			);
		}

		if ( $show['comments'] ) {
			$count   = wp_count_comments();
			$stats[] = array(
				'n' => number_format_i18n( isset( $count->approved ) ? $count->approved : 0 ),
				'l' => __( 'Comments', 'panelra-dashboard-builder' ),
			);
		}

		if ( $show['users'] ) {
			$count_users = count_users();
			$stats[]     = array(
				'n' => number_format_i18n( isset( $count_users['total_users'] ) ? $count_users['total_users'] : 0 ),
				'l' => __( 'Users', 'panelra-dashboard-builder' ),
			);
		}

		if ( $show['media'] ) {
			$count   = wp_count_posts( 'attachment' );
			$stats[] = array(
				'n' => number_format_i18n( isset( $count->inherit ) ? $count->inherit : 0 ),
				'l' => __( 'Media files', 'panelra-dashboard-builder' ),
			);
		}

		if ( empty( $stats ) ) {
			return;
		}

		$cols = count( $stats );
		$jc   = 'left' === $align ? 'start' : ( 'right' === $align ? 'end' : 'center' );

		printf(
			'<div class="ap773-db-stats" style="grid-template-columns:repeat(%1$s,auto);justify-content:%2$s">',
			esc_attr( $cols ),
			esc_attr( $jc )
		);

		foreach ( $stats as $stat ) {
			echo '<div class="ap773-db-stat"><span class="ap773-db-stat-n">' . esc_html( $stat['n'] ) . '</span><span class="ap773-db-stat-l">' . esc_html( $stat['l'] ) . '</span></div>';
		}

		echo '</div>';
	}

	/* ------------------------------------------------------------------
	 * Visibility helper
	 * ---------------------------------------------------------------- */

	/**
	 * Check whether an element with a roles list is visible to the current user.
	 *
	 * @param array $element_roles Roles configured on the element.
	 * @param array $user_roles    Current user's roles.
	 * @return bool
	 */
	private function is_visible_for_roles( $element_roles, $user_roles ) {
		if ( empty( $element_roles ) || in_array( 'all', (array) $element_roles, true ) ) {
			return true;
		}

		foreach ( $user_roles as $role ) {
			if ( in_array( $role, (array) $element_roles, true ) ) {
				return true;
			}
		}

		return false;
	}

	/* ------------------------------------------------------------------
	 * Assets
	 * ---------------------------------------------------------------- */

	/**
	 * Enqueue the builder CSS on the dashboard page.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_builder_assets( $hook ) {
		if ( 'index.php' === $hook ) {
			wp_enqueue_style(
				'pnlrdb-dashboard',
				PNLRDB_PLUGIN_URL . 'admin/css/pnlrdb-dashboard.css',
				array(),
				PNLRDB_VERSION
			);
		}
	}

	/* ------------------------------------------------------------------
	 * AJAX handlers
	 * ---------------------------------------------------------------- */

	/**
	 * Save the layout sent by the builder JS.
	 *
	 * @return void
	 */
	public function ajax_save_layout() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Permission denied.', 'panelra-dashboard-builder' ),
				)
			);
		}

		$pnlrdb_raw = isset( $_POST['layout'] ) ? sanitize_textarea_field( wp_unslash( $_POST['layout'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $pnlrdb_raw ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'No layout data received.', 'panelra-dashboard-builder' ),
				)
			);
		}

		$layout = json_decode( $pnlrdb_raw, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $layout ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Invalid layout data.', 'panelra-dashboard-builder' ),
				)
			);
		}

		$clean = $this->sanitize_layout( $layout );
		update_option( self::OPTION_KEY, $clean );

		wp_send_json_success(
			array(
				'message' => __( 'Layout saved.', 'panelra-dashboard-builder' ),
			)
		);
	}

	/**
	 * Return the current layout as JSON.
	 *
	 * @return void
	 */
	public function ajax_get_layout() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Permission denied.' );
		}

		wp_send_json_success( self::get_layout() );
	}

	/* ------------------------------------------------------------------
	 * Sanitize layout
	 * ---------------------------------------------------------------- */

	/**
	 * Deeply sanitize the layout array received from the builder.
	 *
	 * @param array $raw Raw layout from AJAX request.
	 * @return array Sanitized layout.
	 */
	private function sanitize_layout( $raw ) {
		$layout = array(
			'enabled'              => ! empty( $raw['enabled'] ),
			'hide_wp'              => ! empty( $raw['hide_wp'] ),
			'hide_screen_opts'     => ! empty( $raw['hide_screen_opts'] ),
			'hide_help'            => ! empty( $raw['hide_help'] ),
			'hide_notices'         => ! empty( $raw['hide_notices'] ),
			'hide_title'           => ! empty( $raw['hide_title'] ),
			'defaults_initialized' => ! empty( $raw['defaults_initialized'] ),
			'sections'             => array(),
		);

		$allowed_block_types = array_keys( self::get_block_types() );

		foreach ( $raw['sections'] ?? array() as $section ) {
			$clean_section = array(
				'id'     => sanitize_key( isset( $section['id'] ) ? $section['id'] : uniqid( 's_', false ) ),
				'cols'   => max( 1, min( 3, absint( isset( $section['cols'] ) ? $section['cols'] : 1 ) ) ),
				'roles'  => $this->sanitize_roles( isset( $section['roles'] ) ? $section['roles'] : array( 'all' ) ),
				'blocks' => array(),
			);

			foreach ( $section['blocks'] ?? array() as $block ) {
				$type = sanitize_key( isset( $block['type'] ) ? $block['type'] : '' );

				if ( ! in_array( $type, $allowed_block_types, true ) ) {
					continue;
				}

				$clean_section['blocks'][] = array(
					'id'   => sanitize_key( isset( $block['id'] ) ? $block['id'] : uniqid( 'b_', false ) ),
					'type' => $type,
					'col'  => max( 0, min( 2, absint( isset( $block['col'] ) ? $block['col'] : 0 ) ) ),
					'data' => $this->sanitize_block_data( $type, isset( $block['data'] ) ? $block['data'] : array() ),
				);
			}

			$layout['sections'][] = $clean_section;
		}

		return $layout;
	}

	/**
	 * Sanitize a roles array — only allows valid WP role slugs plus 'all'.
	 *
	 * @param mixed $roles Raw roles value.
	 * @return array
	 */
	private function sanitize_roles( $roles ) {
		if ( ! is_array( $roles ) ) {
			return array( 'all' );
		}

		if ( in_array( 'all', $roles, true ) ) {
			return array( 'all' );
		}

		$valid = array_keys( get_editable_roles() );
		$out   = array();

		foreach ( $roles as $role ) {
			$role = sanitize_key( $role );

			if ( in_array( $role, $valid, true ) ) {
				$out[] = $role;
			}
		}

		return $out ? $out : array( 'all' );
	}

	/**
	 * Sanitize block data fields by block type.
	 *
	 * @param string $type Block type slug.
	 * @param array  $data Raw data.
	 * @return array Sanitized data.
	 */
	private function sanitize_block_data( $type, $data ) {
		if ( ! is_array( $data ) ) {
			return array();
		}

		switch ( $type ) {
			case 'heading':
				return array(
					'text'  => sanitize_text_field( isset( $data['text'] ) ? $data['text'] : '' ),
					'level' => isset( $data['level'] ) && in_array( $data['level'], array( 'h1', 'h2', 'h3', 'h4' ), true ) ? $data['level'] : 'h2',
					'align' => isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left',
				);

			case 'text':
				return array(
					'content' => wp_kses_post( isset( $data['content'] ) ? $data['content'] : '' ),
					'align'   => isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left',
				);

			case 'button':
				return array(
					'label'   => sanitize_text_field( isset( $data['label'] ) ? $data['label'] : '' ),
					'url'     => esc_url_raw( isset( $data['url'] ) ? $data['url'] : '#' ),
					'style'   => isset( $data['style'] ) && in_array( $data['style'], array( 'primary', 'secondary', 'link' ), true ) ? $data['style'] : 'primary',
					'new_tab' => ! empty( $data['new_tab'] ),
					'align'   => isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left',
				);

			case 'image':
				return array(
					'url'     => esc_url_raw( isset( $data['url'] ) ? $data['url'] : '' ),
					'alt'     => sanitize_text_field( isset( $data['alt'] ) ? $data['alt'] : '' ),
					'caption' => sanitize_text_field( isset( $data['caption'] ) ? $data['caption'] : '' ),
					'align'   => isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left',
				);

			case 'video':
				return array(
					'url'   => esc_url_raw( isset( $data['url'] ) ? $data['url'] : '' ),
					'align' => isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left',
				);

			case 'stats':
				return array(
					'show_posts'    => ! empty( $data['show_posts'] ),
					'show_pages'    => ! empty( $data['show_pages'] ),
					'show_comments' => ! empty( $data['show_comments'] ),
					'show_users'    => ! empty( $data['show_users'] ),
					'show_media'    => ! empty( $data['show_media'] ),
					'align'         => isset( $data['align'] ) && in_array( $data['align'], array( 'left', 'center', 'right' ), true ) ? $data['align'] : 'left',
				);

			case 'divider':
				return array();

			default:
				/**
				 * Sanitize data for a Pro (or third-party) block type.
				 *
				 * @param array  $data Raw block data.
				 * @param string $type Block type slug.
				 * @return array Sanitized data.
				 */
				return apply_filters( 'pnlrdb_sanitize_builder_block_' . $type, $data, $type );
		}
	}
}