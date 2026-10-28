<?php
/**
 * Optional Folderra content analytics blocks for the Panelra Dashboard Builder.
 *
 * Uses Folderra's existing authenticated AJAX endpoint. This module never
 * copies Folderra's data queries, changes its settings, or installs plugins.
 *
 * @package Panelra
 * @since 2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Pnlrdb_Folderra_Integration {

	const PLUGIN_FILE = 'folderra-smart-folder-organizer/wpsmartfolder.php';

	public function __construct() {
		add_filter( 'pnlrdb_builder_block_types', array( $this, 'register_block_types' ) );
		add_filter( 'pnlrdb_sanitize_builder_block_folderra_top_pages', array( $this, 'sanitize_block_data' ) );
		add_filter( 'pnlrdb_sanitize_builder_block_folderra_top_posts', array( $this, 'sanitize_block_data' ) );
		add_action( 'pnlrdb_render_builder_block_folderra_top_pages', array( $this, 'render_pages' ), 10, 2 );
		add_action( 'pnlrdb_render_builder_block_folderra_top_posts', array( $this, 'render_posts' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/** Keep block types registered even when Folderra is unavailable. */
	public function register_block_types( $types ) {
		$icon = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V11M10 19V5M16 19v-8M22 19V8"/></svg>';
		$types['folderra_top_pages'] = array(
			'label'    => __( 'Top Pages (Folderra)', 'panelra-dashboard-builder' ),
			'category' => 'widget',
			'icon'     => $icon,
		);
		$types['folderra_top_posts'] = array(
			'label'    => __( 'Top Posts (Folderra)', 'panelra-dashboard-builder' ),
			'category' => 'widget',
			'icon'     => $icon,
		);
		return $types;
	}

	/** @return array Sanitized per-block preferences. */
	public function sanitize_block_data( $data ) {
		$data   = is_array( $data ) ? $data : array();
		$period = isset( $data['default_period'] ) ? sanitize_key( $data['default_period'] ) : 'week';
		return array(
			'default_period' => in_array( $period, array( 'today', 'week', 'month', 'year', 'all' ), true ) ? $period : 'week',
		);
	}

	/** Shared state used for the builder inspector and dashboard notices. */
	public static function get_builder_state() {
		if ( class_exists( 'Fold82SM_Mini_Analytics', false ) ) {
			return array(
				'status' => current_user_can( 'fold82sm_access' ) ? 'ready' : 'restricted',
				'url'    => admin_url( 'plugins.php' ),
			);
		}
		$installed = file_exists( WP_PLUGIN_DIR . '/' . self::PLUGIN_FILE );
		return array(
			'status' => $installed ? 'inactive' : 'missing',
			'url'    => $installed
				? admin_url( 'plugins.php' )
				: admin_url( 'plugin-install.php?s=folderra-smart-folder-organizer&tab=search&type=term' ),
		);
	}

	public function render_pages( $data, $block = array() ) {
		$this->render_block( 'pages', $data );
	}

	public function render_posts( $data, $block = array() ) {
		$this->render_block( 'posts', $data );
	}

	private function render_block( $type, $data ) {
		$state   = self::get_builder_state();
		$prefs   = $this->sanitize_block_data( $data );
		$ready   = 'ready' === $state['status'];
		$title   = 'pages' === $type ? __( 'Top Pages', 'panelra-dashboard-builder' ) : __( 'Top Posts', 'panelra-dashboard-builder' );
		$summary = 'pages' === $type ? __( 'Your most viewed pages.', 'panelra-dashboard-builder' ) : __( 'Your most viewed posts.', 'panelra-dashboard-builder' );

		echo '<section class="pnlrdb-fra" data-folderra-type="' . esc_attr( $type ) . '" data-default-period="' . esc_attr( $prefs['default_period'] ) . '" aria-label="' . esc_attr( $title ) . '">';
		echo '<div class="pnlrdb-fra__heading"><div><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $summary ) . '</p></div><span class="pnlrdb-fra__brand">' . esc_html__( 'Folderra', 'panelra-dashboard-builder' ) . '</span></div>';

		if ( ! $ready ) {
			echo '<div class="pnlrdb-fra__empty">';
			if ( 'restricted' === $state['status'] ) {
				echo '<p>' . esc_html__( 'You do not have permission to view Folderra analytics. Ask a site administrator for access.', 'panelra-dashboard-builder' ) . '</p>';
			} elseif ( 'inactive' === $state['status'] ) {
				echo '<p>' . esc_html__( 'Folderra is installed but inactive. Activate it to display content views here.', 'panelra-dashboard-builder' ) . '</p>';
			} else {
				echo '<p>' . esc_html__( 'Install the free Folderra plugin to see the most viewed pages and posts.', 'panelra-dashboard-builder' ) . '</p>';
			}
			if ( current_user_can( 'manage_options' ) && 'restricted' !== $state['status'] ) {
				$cta = 'inactive' === $state['status'] ? __( 'Manage plugins', 'panelra-dashboard-builder' ) : __( 'Find Folderra', 'panelra-dashboard-builder' );
				echo '<a class="pnlrdb-fra__link" href="' . esc_url( $state['url'] ) . '">' . esc_html( $cta ) . ' &rarr;</a>';
			}
			echo '</div></section>';
			return;
		}

		$periods = array(
			'today' => __( 'Today', 'panelra-dashboard-builder' ),
			'week'  => __( '7 days', 'panelra-dashboard-builder' ),
			'month' => __( '30 days', 'panelra-dashboard-builder' ),
			'year'  => __( 'Year', 'panelra-dashboard-builder' ),
			'all'   => __( 'All time', 'panelra-dashboard-builder' ),
		);
		echo '<div class="pnlrdb-fra__periods" role="group" aria-label="' . esc_attr__( 'Views period', 'panelra-dashboard-builder' ) . '">';
		foreach ( $periods as $key => $label ) {
			$active = $prefs['default_period'] === $key;
			echo '<button type="button" class="pnlrdb-fra__period' . ( $active ? ' is-active' : '' ) . '" data-period="' . esc_attr( $key ) . '" aria-pressed="' . ( $active ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
		}
		echo '</div>';
		echo '<div class="pnlrdb-fra__results" role="status" aria-live="polite">' . esc_html__( 'Loading content views…', 'panelra-dashboard-builder' ) . '</div>';
		echo '<p class="pnlrdb-fra__foot">' . esc_html__( 'Local content views tracked by Folderra. Counts may differ from Google Analytics.', 'panelra-dashboard-builder' ) . '</p>';
		echo '</section>';
	}

	/** Load only on the WordPress dashboard and only with Folderra analytics blocks. */
	public function enqueue_assets( $hook ) {
		if ( 'index.php' !== $hook || ! class_exists( 'Pnlrdb_Dashboard_Builder', false ) ) {
			return;
		}
		$layout = Pnlrdb_Dashboard_Builder::get_layout();
		if ( empty( $layout['enabled'] ) || empty( $layout['sections'] ) || ! is_array( $layout['sections'] ) ) {
			return;
		}
		$found = false;
		foreach ( $layout['sections'] as $section ) {
			foreach ( isset( $section['blocks'] ) && is_array( $section['blocks'] ) ? $section['blocks'] : array() as $block ) {
				if ( in_array( isset( $block['type'] ) ? $block['type'] : '', array( 'folderra_top_pages', 'folderra_top_posts' ), true ) ) {
					$found = true;
					break 2;
				}
			}
		}
		if ( ! $found ) {
			return;
		}

		wp_enqueue_style( 'pnlrdb-folderra', PNLRDB_PLUGIN_URL . 'modules/folderra-integration/pnlrdb-folderra.css', array(), PNLRDB_VERSION );
		if ( 'ready' !== self::get_builder_state()['status'] ) {
			return;
		}
		wp_enqueue_script( 'pnlrdb-folderra', PNLRDB_PLUGIN_URL . 'modules/folderra-integration/pnlrdb-folderra.js', array( 'jquery' ), PNLRDB_VERSION, true );
		wp_localize_script(
			'pnlrdb-folderra',
			'pnlrdbFolderra',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'fold82sm_mini_analytics' ),
				'i18n'    => array(
					'loading' => __( 'Loading content views…', 'panelra-dashboard-builder' ),
					'empty'   => __( 'No views recorded for this period yet.', 'panelra-dashboard-builder' ),
					'error'   => __( 'Unable to load Folderra analytics. Please refresh the page.', 'panelra-dashboard-builder' ),
					'edit'    => __( 'Edit', 'panelra-dashboard-builder' ),
					'view'    => __( 'View', 'panelra-dashboard-builder' ),
					'views'   => __( 'views', 'panelra-dashboard-builder' ),
				),
			)
		);
	}
}
