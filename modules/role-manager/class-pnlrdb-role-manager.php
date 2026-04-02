<?php
/**
 * Role Manager — FREE
 *
 * Provides the base hook that Pro uses to load per-role appearance profiles.
 * In the Free version this class is intentionally minimal — its sole purpose
 * is to fire the 'pnlrdb_role_manager_init' action at the right moment.
 *
 * @package Panelra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Pnlrdb_Role_Manager
 */
class Pnlrdb_Role_Manager {

	/**
	 * Fire the init hook so Pro can load its role profile overrides.
	 */
	public function __construct() {
		/**
		 * Fires when the role manager is initialised.
		 * Pro hooks here to apply per-role appearance profiles.
		 *
		 * @since 1.0.0
		 */
		do_action( 'pnlrdb_role_manager_init' );
	}
}
