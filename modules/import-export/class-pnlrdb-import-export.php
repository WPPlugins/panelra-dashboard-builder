<?php
/**
 * Panelra Import / Export: administrator-only, portable JSON templates.
 * Does not export credentials, logs, user-specific options or Site Kit tokens.
 *
 * @package Panelra
 * @since 2.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Pnlrdb_Import_Export {
	const SCHEMA = 1;
	const BACKUP = 'pnlrdb_import_export_backup';
	const MAX_BYTES = 2097152; // 2 MiB maximum JSON payload.
	const PREVIEW_TTL = 900;

	public function __construct() {
		add_filter( 'pnlrdb_settings_tabs', array( $this, 'tab' ) );
		add_action( 'admin_post_pnlrdb_ie_export', array( $this, 'export' ) );
		add_action( 'admin_post_pnlrdb_ie_preview', array( $this, 'preview' ) );
		add_action( 'admin_post_pnlrdb_ie_apply', array( $this, 'apply' ) );
		add_action( 'admin_post_pnlrdb_ie_restore', array( $this, 'restore' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function tab( $tabs ) {
		$tabs['import-export'] = array( 'label' => __( 'Import / Export', 'panelra-dashboard-builder' ), 'icon' => '⇄' );
		return $tabs;
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_pnlrdb-settings' !== $hook ) { return; }
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only asset enqueue decision.
		if ( 'import-export' !== $tab && 'dashboard' !== $tab ) { return; }
		wp_enqueue_style( 'pnlrdb-import-export', PNLRDB_PLUGIN_URL . 'modules/import-export/pnlrdb-import-export.css', array(), PNLRDB_VERSION );
		wp_enqueue_script( 'pnlrdb-import-export', PNLRDB_PLUGIN_URL . 'modules/import-export/pnlrdb-import-export.js', array(), PNLRDB_VERSION, true );
	}

	/** Strict allowlist; null denotes an option absent on the source site. */
	public static function groups() {
		return array(
			'dashboard'  => array( 'label' => __( 'Dashboard Builder', 'panelra-dashboard-builder' ), 'options' => array( 'pnlrdb_dashboard_layout' ) ),
			'appearance' => array( 'label' => __( 'Appearance', 'panelra-dashboard-builder' ), 'options' => array( 'pnlrdb_menu_width', 'pnlrdb_dashboard_colors', 'pnlrdb_dashboard_font', 'pnlrdb_dashboard_font_size', 'pnlrdb_dashboard_font_color', 'pnlrdb_dark_mode_global', 'pnlrdb_button_text_color', 'pnlrdb_active_theme_preset' ) ),
			'menus'      => array( 'label' => __( 'Menus & roles', 'panelra-dashboard-builder' ), 'options' => array( 'pnlrdb_role_menu_visibility', 'pnlrdb_menu_names' ) ),
			'admin'      => array( 'label' => __( 'Admin Bar, notices & widgets', 'panelra-dashboard-builder' ), 'options' => array( 'pnlrdb_hide_admin_bar_roles', 'pnlrdb_hide_notices', 'pnlrdb_hidden_dashboard_widgets' ) ),
			'maintenance'=> array( 'label' => __( 'Maintenance content', 'panelra-dashboard-builder' ), 'options' => array( 'pnlrdb_maintenance_title', 'pnlrdb_maintenance_message', 'pnlrdb_maintenance_enabled', 'pnlrdb_maintenance_animated', 'pnlrdb_maintenance_branding' ) ),
		);
	}

	private function authorize() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Permission denied.', 'panelra-dashboard-builder' ), '', array( 'response' => 403 ) ); }
	}

	private function url( $notice = '' ) {
		$url = admin_url( 'admin.php?page=pnlrdb-settings&tab=import-export' );
		return $notice ? add_query_arg( 'pnlrdb_ie', $notice, $url ) : $url;
	}

	private function flash( $message, $error = true ) {
		set_transient( 'pnlrdb_ie_flash_' . get_current_user_id(), array( 'message' => $message, 'error' => $error ), 120 );
		wp_safe_redirect( $this->url() ); exit;
	}

	private function snapshot( $group_ids ) {
		$options = array();
		foreach ( self::groups() as $id => $group ) {
			if ( ! in_array( $id, $group_ids, true ) ) { continue; }
			foreach ( $group['options'] as $key ) {
				$value = get_option( $key, '__pnlrdb_ie_absent__' );
				$options[ $key ] = '__pnlrdb_ie_absent__' === $value ? null : $value;
			}
		}
		return $options;
	}

	public function export() {
		$this->authorize();
		check_admin_referer( 'pnlrdb_ie_export' );
		$mode = isset( $_POST['scope'] ) && 'dashboard' === sanitize_key( wp_unslash( $_POST['scope'] ) ) ? 'dashboard' : 'full';
		$groups = 'dashboard' === $mode ? array( 'dashboard' ) : array_keys( self::groups() );
		$name = sanitize_text_field( wp_unslash( $_POST['template_name'] ?? '' ) );
		if ( '' === $name ) { $name = __( 'Panelra template', 'panelra-dashboard-builder' ); }
		$doc = array(
			'format' => 'panelra-template', 'schema_version' => self::SCHEMA,
			'panelra_version' => PNLRDB_VERSION, 'name' => $name,
			'export_type' => $mode, 'exported_at' => gmdate( 'c' ),
			'source' => array( 'home_url' => home_url( '/' ), 'admin_url' => admin_url() ),
			'groups' => $groups, 'settings' => $this->snapshot( $groups ),
		);
		$json = wp_json_encode( $doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! is_string( $json ) || strlen( $json ) > self::MAX_BYTES ) { $this->flash( __( 'Template exceeds the 2 MB export limit.', 'panelra-dashboard-builder' ) ); }
		$filename = sanitize_file_name( sanitize_title( $name ) . '-panelra-' . gmdate( 'Ymd' ) . '.json' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $json ) );
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- validated JSON download.
		exit;
	}

	private function validate_document( $doc ) {
		if ( ! is_array( $doc ) || 'panelra-template' !== ( $doc['format'] ?? '' ) || self::SCHEMA !== ( $doc['schema_version'] ?? null ) ) {
			return new WP_Error( 'pnlrdb_ie_format', __( 'Unsupported template format or schema version.', 'panelra-dashboard-builder' ) );
		}
		if ( empty( $doc['source']['home_url'] ) || empty( $doc['source']['admin_url'] ) || ! is_array( $doc['settings'] ?? null ) || ! is_array( $doc['groups'] ?? null ) ) {
			return new WP_Error( 'pnlrdb_ie_missing', __( 'Required template fields are missing.', 'panelra-dashboard-builder' ) );
		}
		foreach ( array( 'home_url', 'admin_url' ) as $field ) {
			$u = wp_parse_url( $doc['source'][ $field ] );
			if ( ! is_array( $u ) || ! in_array( strtolower( $u['scheme'] ?? '' ), array( 'http', 'https' ), true ) || empty( $u['host'] ) || isset( $u['user'] ) || isset( $u['pass'] ) ) {
				return new WP_Error( 'pnlrdb_ie_source', __( 'Invalid source site address.', 'panelra-dashboard-builder' ) );
			}
		}
		$ids = array_keys( self::groups() );
		$groups = array_values( array_unique( array_map( 'sanitize_key', $doc['groups'] ) ) );
		if ( ! $groups || array_diff( $groups, $ids ) ) { return new WP_Error( 'pnlrdb_ie_groups', __( 'Invalid template sections.', 'panelra-dashboard-builder' ) ); }
		$expected = array();
		foreach ( $groups as $group ) { $expected = array_merge( $expected, self::groups()[ $group ]['options'] ); }
		if ( array_diff( array_keys( $doc['settings'] ), $expected ) ) { return new WP_Error( 'pnlrdb_ie_keys', __( 'Template includes unexpected settings.', 'panelra-dashboard-builder' ) ); }
		// Non-JSON objects, resources and unserialization payloads are never accepted.
		foreach ( $doc['settings'] as $key => $value ) {
			if ( ! $this->safe_json_value( $value ) ) { return new WP_Error( 'pnlrdb_ie_value', __( 'Template contains an invalid value.', 'panelra-dashboard-builder' ) ); }
			if ( 'pnlrdb_dashboard_layout' === $key && null !== $value ) {
				if ( ! is_array( $value ) || ! is_array( $value['sections'] ?? null ) || count( $value['sections'] ) > 100 ) {
					return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid dashboard structure.', 'panelra-dashboard-builder' ) );
				}
				$total = 0;
				foreach ( $value['sections'] as $section ) {
					if ( ! is_array( $section ) || ! is_string( $section['id'] ?? '' ) || ! is_string( $section['layout'] ?? '' ) || ! is_string( $section['cta_url'] ?? '' ) || ! is_array( $section['blocks'] ?? null ) ) {
						return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid section fields.', 'panelra-dashboard-builder' ) );
					}
					$total += count( $section['blocks'] );
					if ( $total > 1000 ) { return new WP_Error( 'pnlrdb_ie_layout', __( 'Too many dashboard blocks.', 'panelra-dashboard-builder' ) ); }
					foreach ( $section['blocks'] as $block ) {
						if ( ! is_array( $block ) || ! is_string( $block['id'] ?? '' ) || ! is_string( $block['type'] ?? '' ) || ! is_array( $block['data'] ?? null ) ) {
							return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid block fields.', 'panelra-dashboard-builder' ) );
						}
						foreach ( array( 'url', 'button_url', 'content', 'support_email', 'support_phone', 'items', 'title', 'image_url' ) as $field ) {
							if ( isset( $block['data'][ $field ] ) && ! is_scalar( $block['data'][ $field ] ) ) {
								return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid block content.', 'panelra-dashboard-builder' ) );
							}
						}
						if ( isset( $block['data']['items_data'] ) ) {
							if ( ! is_array( $block['data']['items_data'] ) ) { return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid action list.', 'panelra-dashboard-builder' ) ); }
							foreach ( $block['data']['items_data'] as $item ) {
								if ( ! is_array( $item ) ) { return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid action item.', 'panelra-dashboard-builder' ) ); }
								foreach ( array( 'url', 'label', 'icon', 'source', 'choice' ) as $field ) {
									if ( isset( $item[ $field ] ) && ! is_scalar( $item[ $field ] ) ) { return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid action item field.', 'panelra-dashboard-builder' ) ); }
								}
							}
						}
					}
				}
			}
		}
		return $groups;
	}

	private function safe_json_value( $v, $depth = 0 ) {
		if ( $depth > 35 ) { return false; }
		if ( is_array( $v ) ) {
			if ( count( $v ) > 3000 ) { return false; }
			foreach ( $v as $i ) { if ( ! $this->safe_json_value( $i, $depth + 1 ) ) { return false; } }
			return true;
		}
		return null === $v || is_string( $v ) || is_bool( $v ) || is_int( $v ) || is_float( $v );
	}

	public function preview() {
		$this->authorize();
		check_admin_referer( 'pnlrdb_ie_preview' );
		if ( empty( $_FILES['template_file'] ) || ! is_array( $_FILES['template_file'] ) ) {
			$this->flash( __( 'Choose a valid JSON file.', 'panelra-dashboard-builder' ) );
		}
		// PHP supplies upload metadata as an array. Validate each field before using it.
		$file = $_FILES['template_file']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Upload metadata is validated and sanitized below.
		if ( ! isset( $file['error'], $file['size'], $file['tmp_name'], $file['name'] )
			|| UPLOAD_ERR_OK !== (int) $file['error']
			|| ! is_string( $file['tmp_name'] )
			|| ! is_string( $file['name'] ) ) {
			$this->flash( __( 'Choose a valid JSON file.', 'panelra-dashboard-builder' ) );
		}
		$tmp_name = sanitize_text_field( wp_unslash( $file['tmp_name'] ) );
		$file_name = sanitize_file_name( wp_unslash( $file['name'] ) );
		$file_size = absint( $file['size'] );
		if ( ! is_uploaded_file( $tmp_name ) || $file_size > self::MAX_BYTES || $file_size < 1 || 'json' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
			$this->flash( __( 'Only JSON templates up to 2 MB can be uploaded.', 'panelra-dashboard-builder' ) );
		}
		$json = file_get_contents( $tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Verified PHP upload temporary file.
		$doc = json_decode( $json, true, 35 );
		if ( JSON_ERROR_NONE !== json_last_error() ) { $this->flash( __( 'Invalid JSON document.', 'panelra-dashboard-builder' ) ); }
		$allowed_groups = $this->validate_document( $doc );
		if ( is_wp_error( $allowed_groups ) ) { $this->flash( $allowed_groups->get_error_message() ); }
		$issues = array(); $adapted = 0;
		if ( in_array( 'dashboard', $allowed_groups, true ) && is_array( $doc['settings']['pnlrdb_dashboard_layout'] ?? null ) ) {
			$adapter = new Pnlrdb_Template_Adapter();
			$mapped = $adapter->adapt( $doc['settings']['pnlrdb_dashboard_layout'], $doc['source']['home_url'], $doc['source']['admin_url'] );
			if ( is_wp_error( $mapped ) ) { $this->flash( $mapped->get_error_message() ); }
			$doc['settings']['pnlrdb_dashboard_layout'] = $mapped['layout'];
			$issues = $mapped['issues']; $adapted = $mapped['adapted'];
		}
		foreach ( $allowed_groups as $gid ) {
			if ( 'dashboard' === $gid ) { continue; }
			if ( 'menus' === $gid ) {
				foreach ( array( 'pnlrdb_role_menu_visibility', 'pnlrdb_menu_names' ) as $name ) {
					if ( ! empty( $doc['settings'][ $name ] ) ) { $issues[] = array( 'label' => __( 'Review menu entries: plugins and menu slugs can differ on this site.', 'panelra-dashboard-builder' ), 'block_id' => '', 'reason' => 'menu' ); }
				}
			}
		}
		$token = wp_generate_password( 32, false, false );
		$preview = array( 'token' => $token, 'doc' => $doc, 'groups' => $allowed_groups, 'issues' => $issues, 'adapted' => $adapted );
		set_transient( 'pnlrdb_ie_preview_' . get_current_user_id(), $preview, self::PREVIEW_TTL );
		wp_safe_redirect( $this->url( 'preview' ) ); exit;
	}

	/** Validate scalar and structured values before saving to options. */
	private function sanitize_value( $key, $value ) {
		if ( null === $value ) { return null; }
		if ( 'pnlrdb_dashboard_layout' === $key ) {
			if ( ! is_array( $value ) || ! class_exists( 'Pnlrdb_Dashboard_Builder' ) ) { return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid Dashboard Builder data.', 'panelra-dashboard-builder' ) ); }
			$instance = new Pnlrdb_Dashboard_Builder(); // The builder owns the canonical sanitizer.
			return $instance->sanitize_imported_layout( $value );
		}
		if ( in_array( $key, array( 'pnlrdb_menu_width', 'pnlrdb_dashboard_font_size' ), true ) ) {
			if ( ! is_numeric( $value ) ) { return 220; }
			return 'pnlrdb_menu_width' === $key ? max( 160, min( 500, absint( $value ) ) ) : max( 10, min( 22, absint( $value ) ) );
		}
		if ( in_array( $key, array( 'pnlrdb_hide_notices', 'pnlrdb_maintenance_enabled', 'pnlrdb_maintenance_animated', 'pnlrdb_maintenance_branding' ), true ) ) {
			return 'pnlrdb_maintenance_enabled' === $key ? 0 : ( empty( $value ) ? 0 : 1 ); // Never activate maintenance from an import.
		}
		if ( in_array( $key, array( 'pnlrdb_dashboard_font_color', 'pnlrdb_button_text_color' ), true ) ) { return sanitize_hex_color( (string) $value ) ?: ''; }
		if ( 'pnlrdb_dashboard_colors' === $key ) {
			if ( ! is_array( $value ) ) { return array(); }
			$out = array(); foreach ( array( 'primary', 'sidebar_bg' ) as $field ) { if ( isset( $value[ $field ] ) ) { $out[ $field ] = sanitize_hex_color( $value[ $field ] ) ?: ''; } }
			return $out;
		}
		if ( 'pnlrdb_dark_mode_global' === $key ) { return in_array( $value, array( 'off', 'force_on', 'force_off' ), true ) ? $value : 'off'; }
		if ( in_array( $key, array( 'pnlrdb_dashboard_font', 'pnlrdb_active_theme_preset', 'pnlrdb_maintenance_title', 'pnlrdb_maintenance_message' ), true ) ) {
			return 'pnlrdb_maintenance_message' === $key ? sanitize_textarea_field( (string) $value ) : sanitize_text_field( (string) $value );
		}
		if ( 'pnlrdb_hide_admin_bar_roles' === $key ) {
			return array_values( array_intersect( array_map( 'sanitize_key', is_array( $value ) ? $value : array() ), array_keys( get_editable_roles() ) ) );
		}
		if ( 'pnlrdb_role_menu_visibility' === $key ) {
			$out = array(); foreach ( is_array( $value ) ? $value : array() as $role => $menus ) {
				if ( in_array( sanitize_key( $role ), array_keys( get_editable_roles() ), true ) && is_array( $menus ) ) { $out[ sanitize_key( $role ) ] = array_values( array_map( 'sanitize_text_field', $menus ) ); }
			} return $out;
		}
		if ( 'pnlrdb_menu_names' === $key ) {
			$out = array(); foreach ( is_array( $value ) ? $value : array() as $slug => $name ) {
				if ( is_scalar( $name ) ) { $out[ sanitize_text_field( (string) $slug ) ] = sanitize_text_field( (string) $name ); }
			} return $out;
		}
		if ( 'pnlrdb_hidden_dashboard_widgets' === $key ) {
			$out = array( 'global' => array(), 'role_enabled' => array(), 'role_hidden' => array() );
			if ( ! is_array( $value ) ) { return $out; }
			foreach ( (array) ( $value['global'] ?? array() ) as $id ) { $out['global'][] = sanitize_key( $id ); }
			foreach ( (array) ( $value['role_enabled'] ?? array() ) as $role => $enabled ) { if ( isset( get_editable_roles()[ $role ] ) && $enabled ) { $out['role_enabled'][ $role ] = true; } }
			foreach ( (array) ( $value['role_hidden'] ?? array() ) as $role => $ids ) { if ( isset( get_editable_roles()[ $role ] ) && is_array( $ids ) ) { $out['role_hidden'][ $role ] = array_map( 'sanitize_key', $ids ); } }
			return $out;
		}
		return new WP_Error( 'pnlrdb_ie_key', __( 'Unsupported setting.', 'panelra-dashboard-builder' ) );
	}

	/** Convert the stored widget visibility form to the format expected by its existing Settings API sanitizer. */
	private function save_option( $key, $value ) {
		if ( null === $value ) { delete_option( $key ); return; }
		if ( 'pnlrdb_hidden_dashboard_widgets' === $key && class_exists( 'Pnlrdb_Dashboard_Manager' ) ) {
			$all = array_keys( Pnlrdb_Dashboard_Manager::get_default_widgets() );
			$mapped = array( 'global_visible' => array_values( array_diff( $all, $value['global'] ) ), 'role_enabled' => $value['role_enabled'], 'role_visible' => array() );
			foreach ( $value['role_hidden'] as $role => $hidden ) { $mapped['role_visible'][ $role ] = array_values( array_diff( $all, $hidden ) ); }
			update_option( $key, $mapped );
			return;
		}
		update_option( $key, $value );
	}

	public function apply() {
		$this->authorize();
		check_admin_referer( 'pnlrdb_ie_apply' );
		$preview = get_transient( 'pnlrdb_ie_preview_' . get_current_user_id() );
		$token = sanitize_text_field( wp_unslash( $_POST['preview_token'] ?? '' ) );
		if ( ! is_array( $preview ) || ! hash_equals( $preview['token'], $token ) ) { $this->flash( __( 'Import preview expired. Upload the file again.', 'panelra-dashboard-builder' ) ); }
		$selected = isset( $_POST['import_groups'] ) && is_array( $_POST['import_groups'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['import_groups'] ) ) : array();
		$selected = array_values( array_intersect( $preview['groups'], $selected ) );
		if ( ! $selected ) { $this->flash( __( 'Select at least one section to import.', 'panelra-dashboard-builder' ) ); }
		$settings = $preview['doc']['settings'];
		$prepared = array();
		foreach ( self::groups() as $gid => $group ) {
			if ( ! in_array( $gid, $selected, true ) ) { continue; }
			foreach ( $group['options'] as $key ) {
				$value = $this->sanitize_value( $key, $settings[ $key ] ?? null );
				if ( is_wp_error( $value ) ) { $this->flash( $value->get_error_message() ); }
				$prepared[ $key ] = $value;
			}
		}
		$backup = array( 'created_at' => gmdate( 'c' ), 'settings' => $this->snapshot( $selected ), 'groups' => $selected );
		// Snapshot is saved before any mutation, but never autoloaded to normal frontend requests.
		update_option( self::BACKUP, $backup, false );
		foreach ( $prepared as $key => $value ) { $this->save_option( $key, $value ); }
		delete_transient( 'pnlrdb_ie_preview_' . get_current_user_id() );
		$report = array( 'name' => sanitize_text_field( $preview['doc']['name'] ?? '' ), 'groups' => $selected,
			'issues' => in_array( 'dashboard', $selected, true ) ? $preview['issues'] : array(),
			'adapted' => in_array( 'dashboard', $selected, true ) ? (int) $preview['adapted'] : 0,
			'time' => gmdate( 'c' ),
		);
		set_transient( 'pnlrdb_ie_report_' . get_current_user_id(), $report, DAY_IN_SECONDS );
		wp_safe_redirect( $this->url( 'done' ) ); exit;
	}

	public function restore() {
		$this->authorize();
		check_admin_referer( 'pnlrdb_ie_restore' );
		$backup = get_option( self::BACKUP, array() );
		if ( empty( $backup['settings'] ) || ! is_array( $backup['settings'] ) ) { $this->flash( __( 'No backup is available.', 'panelra-dashboard-builder' ) ); }
		foreach ( $backup['settings'] as $key => $value ) {
			if ( ! in_array( $key, array_merge( ...array_values( array_map( static function ( $group ) { return $group['options']; }, self::groups() ) ) ), true ) ) { continue; }
			// Backup was generated by Panelra from local options, not from the JSON upload.
			$this->save_option( $key, $value );
		}
		delete_option( self::BACKUP );
		delete_transient( 'pnlrdb_ie_report_' . get_current_user_id() );
		$this->flash( __( 'Previous Panelra settings restored.', 'panelra-dashboard-builder' ), false );
	}
}
