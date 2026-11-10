<?php
/**
 * Panelra editor navigation — unobtrusive return control for the block editor.
 *
 * @package Panelra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a branded return control only to WordPress block-based post editors.
 */
class Pnlrdb_Editor_Navigation {

	/**
	 * Set up editor-only assets.
	 */
	public function __construct() {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue assets in the post/page/CPT block editor, never in other admin screens.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		$screen = get_current_screen();
		if ( ! $screen || 'post' !== $screen->base || ! $screen->is_block_editor() ) {
			return;
		}

		$post_type = $screen->post_type ? $screen->post_type : 'post';
		$type      = get_post_type_object( $post_type );
		if ( ! $type || ! $type->show_ui ) {
			return;
		}

		$url = 'post' === $post_type
			? admin_url( 'edit.php' )
			: add_query_arg( 'post_type', $post_type, admin_url( 'edit.php' ) );

		$plural_label = $type->labels->name;
		/* translators: %s: plural post type name, for example Pages or Posts. */
		$back_label = sprintf( __( 'Back to %s', 'panelra-dashboard-builder' ), $plural_label );

		wp_enqueue_style(
			'pnlrdb-editor-navigation',
			PNLRDB_PLUGIN_URL . 'modules/editor-navigation/pnlrdb-editor-navigation.css',
			array(),
			PNLRDB_VERSION
		);
		// Refresh only this script when its contents change during a maintenance update.
		$script_path = PNLRDB_PLUGIN_DIR . 'modules/editor-navigation/pnlrdb-editor-navigation.js';
		$script_version = is_file( $script_path ) ? (string) filemtime( $script_path ) : PNLRDB_VERSION;
		wp_enqueue_script(
			'pnlrdb-editor-navigation',
			PNLRDB_PLUGIN_URL . 'modules/editor-navigation/pnlrdb-editor-navigation.js',
			array(),
			$script_version,
			true
		);
		wp_localize_script(
			'pnlrdb-editor-navigation',
			'pnlrdbEditorNavigation',
			array(
				'url'   => esc_url_raw( $url ),
				'label' => $back_label,
			)
		);
	}
}
