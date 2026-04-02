<?php
/**
 * Admin Bar — FREE
 *
 * Hides the WordPress admin bar for users with specific roles.
 * The Pro add-on hooks into 'pnlrdb_admin_bar_remove_items'
 * to remove individual admin bar nodes.
 *
 * @package Panelra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Pnlrdb_Admin_Bar
 */
class Pnlrdb_Admin_Bar {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'hide_by_role' ) );

		// Expose a hook for Pro to remove individual admin bar nodes.
		add_action(
			'wp_before_admin_bar_render',
			function() {
				/**
				 * Fires just before the admin bar is rendered.
				 * Pro uses this to remove specific admin bar nodes.
				 *
				 * @since 1.0.0
				 */
				do_action( 'pnlrdb_admin_bar_remove_items' );
			},
			999
		);
	}

	/**
	 * Hide the admin bar for the current user if their role is in the hide list.
	 *
	 * @return void
	 */
	public function hide_by_role() {
		$roles = get_option( 'pnlrdb_hide_admin_bar_roles', array() );
		if ( empty( $roles ) ) {
			return;
		}
		$user = wp_get_current_user();
		foreach ( $user->roles as $role ) {
			if ( in_array( $role, (array) $roles, true ) ) {
				show_admin_bar( false );
				break;
			}
		}
	}
}
