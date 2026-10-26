<?php
/**
 * Portable dashboard layout adapter. Does not alter the source installation.
 *
 * @package Panelra
 * @since   2.1.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Pnlrdb_Template_Adapter {
	private $source_home = '';
	private $source_admin = '';
	private $issues = array();
	private $adapted = 0;

	public function adapt( $layout, $source_home, $source_admin ) {
		$this->source_home  = untrailingslashit( esc_url_raw( $source_home ) );
		$this->source_admin = untrailingslashit( esc_url_raw( $source_admin ) );
		$this->issues       = array();
		$this->adapted      = 0;
		if ( ! is_array( $layout ) || ! isset( $layout['sections'] ) || ! is_array( $layout['sections'] ) ) {
			return new WP_Error( 'pnlrdb_ie_layout', __( 'Invalid dashboard layout in template.', 'panelra-dashboard-builder' ) );
		}
		foreach ( $layout['sections'] as $si => &$section ) {
			if ( ! is_array( $section ) ) { continue; }
			// translators: %d is the position of a section in an imported dashboard template.
			$section_name = ! empty( $section['title'] ) ? (string) $section['title'] : sprintf( __( 'Section %d', 'panelra-dashboard-builder' ), $si + 1 );
			$this->map_field( $section, 'cta_url', $section_name . ' / CTA', '', 'link' );
			if ( empty( $section['blocks'] ) || ! is_array( $section['blocks'] ) ) { continue; }
			foreach ( $section['blocks'] as $bi => &$block ) {
				if ( ! is_array( $block ) || ! isset( $block['data'] ) || ! is_array( $block['data'] ) ) { continue; }
				$type = isset( $block['type'] ) ? sanitize_key( $block['type'] ) : '';
				$id   = isset( $block['id'] ) ? sanitize_key( $block['id'] ) : '';
				$label = $section_name . ' / ' . ucfirst( str_replace( '_', ' ', $type ) ) . ' #' . ( $bi + 1 );
				$data = &$block['data'];
				switch ( $type ) {
					case 'button':
						$this->map_field( $data, 'url', $label, $id, 'link' );
						break;
					case 'image':
						$this->map_field( $data, 'url', $label, $id, 'media' );
						break;
					case 'video':
						$this->map_field( $data, 'url', $label, $id, 'media' );
						break;
					case 'hero':
						$this->map_field( $data, 'button_url', $label . ' / button', $id, 'link' );
						foreach ( array( 'support_email', 'support_phone' ) as $contact_key ) {
							if ( ! empty( $data[ $contact_key ] ) ) {
								$data[ $contact_key ] = '';
								$this->warn( $label . ' / ' . $contact_key, $id, 'contact' );
							}
						}
						if ( isset( $data['content'] ) ) { $data['content'] = $this->map_markup( $data['content'], $label, $id ); }
						break;
					case 'text':
						if ( isset( $data['content'] ) ) { $data['content'] = $this->map_markup( $data['content'], $label, $id ); }
						break;
					case 'quick_actions':
					case 'link_list':
						$this->map_items( $data, $label, $id );
						break;
					default:
						// Unknown third-party blocks may contain arbitrary URLs and IDs.
						if ( ! in_array( $type, array( 'heading', 'divider', 'stats', 'checklist', 'site_kit' ), true ) ) {
							$data = array();
							$this->warn( $label . ' / custom block configuration', $id, 'custom' );
						}
				}
				unset( $data );
			}
			unset( $block );
		}
		unset( $section );
		return array( 'layout' => $layout, 'issues' => $this->issues, 'adapted' => $this->adapted );
	}

	private function warn( $label, $block_id, $reason, $old_url = '' ) {
		$reference = '';
		if ( preg_match( '~^https?://~i', (string) $old_url ) ) {
			$host = wp_parse_url( $old_url, PHP_URL_HOST );
			$path = wp_parse_url( $old_url, PHP_URL_PATH );
			$reference = substr( (string) $host . (string) $path, 0, 170 ); // Never store tokens or query strings.
		}
		$this->issues[] = array( 'label' => sanitize_text_field( $label ), 'block_id' => $block_id, 'reason' => $reason, 'reference' => $reference );
	}

	private function map_field( &$data, $key, $label, $block_id, $kind ) {
		if ( empty( $data[ $key ] ) ) { return; }
		$old = (string) $data[ $key ];
		$new = $this->map_url( $old, $kind );
		if ( '' === $new ) {
			$this->warn( $label, $block_id, $kind, $old );
		} elseif ( $new !== $old ) {
			++$this->adapted;
		}
		$data[ $key ] = $new;
	}

	private function map_items( &$data, $label, $block_id ) {
		$items = isset( $data['items_data'] ) && is_array( $data['items_data'] ) ? $data['items_data'] : array();
		if ( ! $items && ! empty( $data['items'] ) ) {
			foreach ( preg_split( '/\r\n|\r|\n/', $data['items'] ) as $line ) {
				if ( '' === trim( $line ) ) { continue; }
				$parts = explode( '|', $line, 3 );
				$items[] = array( 'icon' => $parts[0] ?? '•', 'label' => $parts[1] ?? '', 'url' => $parts[2] ?? '' );
			}
		}
		foreach ( $items as $i => &$item ) {
			if ( ! is_array( $item ) ) { continue; }
			$old = isset( $item['url'] ) ? (string) $item['url'] : '';
			$new = $this->map_url( $old, 'link' );
			if ( '' === $new && '' !== $old ) { $this->warn( $label . ' / ' . ( $item['label'] ?? '#' . ( $i + 1 ) ), $block_id, 'link', $old ); }
			if ( '' !== $new && $old !== $new ) { ++$this->adapted; }
			$item['url'] = $new;
			$item['source'] = 'manual';
			$item['choice'] = '';
		}
		unset( $item );
		$data['items_data'] = $items;
		// The Builder still supports its legacy textarea representation: keep them in sync.
		$data['items'] = implode( "\n", array_map( static function ( $item ) {
			return ( $item['icon'] ?? '•' ) . '|' . ( $item['label'] ?? '' ) . '|' . ( $item['url'] ?? '' );
		}, $items ) );
	}

	private function map_markup( $html, $label, $block_id ) {
		if ( ! is_string( $html ) ) { return ''; }
		// Adapt only HTML URL attributes; never replace arbitrary text or script content.
		// Rich text can include responsive images and data-URL attributes too.
		$html = preg_replace_callback( '~(?<![\w-])(srcset|poster|data-src|data-href)\s*=\s*(["\'])(.*?)\2~is', function ( $m ) use ( $label, $block_id ) {
			$this->warn( $label . ' / embedded media', $block_id, 'embedded', html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' ) );
			return '';
		}, $html );
		return preg_replace_callback( '~(?<![\w-])(href|src)\s*=\s*(["\'])(.*?)\2~is', function ( $m ) use ( $label, $block_id ) {
			$old = html_entity_decode( $m[3], ENT_QUOTES, 'UTF-8' );
			$new = $this->map_url( $old, 'src' === strtolower( $m[1] ) ? 'media' : 'link' );
			if ( '' === $new && '' !== $old ) { $this->warn( $label . ' / embedded ' . strtolower( $m[1] ), $block_id, 'embedded', $old ); }
			if ( '' !== $new && $old !== $new ) { ++$this->adapted; }
			return '' === $new ? '' : $m[1] . '=' . $m[2] . esc_attr( $new ) . $m[2];
		}, $html );
	}

	/** A strict allowlist of safe, portable navigation URLs. */
	private function map_url( $value, $kind ) {
		$url = trim( html_entity_decode( (string) $value, ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $url || '#' === $url ) { return ''; }
		if ( preg_match( '~^(?:mailto:|tel:|sms:|javascript:|data:|//)~i', $url ) ) { return ''; }
		$path = '';
		$query = '';
		$fragment = '';
		if ( preg_match( '~^https?://~i', $url ) ) {
			$parts = wp_parse_url( $url );
			$source = wp_parse_url( $this->source_home );
			if ( ! is_array( $parts ) || ! is_array( $source ) || empty( $source['host'] ) || empty( $parts['host'] ) ) { return ''; }
			if ( strtolower( $parts['host'] ) !== strtolower( $source['host'] ) || (int) ( $parts['port'] ?? 0 ) !== (int) ( $source['port'] ?? 0 ) ) { return ''; }
			$path = $parts['path'] ?? '/'; $query = $parts['query'] ?? ''; $fragment = $parts['fragment'] ?? '';
		} elseif ( '/' === substr( $url, 0, 1 ) ) {
			$parts = wp_parse_url( $url );
			$path = $parts['path'] ?? '/'; $query = $parts['query'] ?? ''; $fragment = $parts['fragment'] ?? '';
		} else {
			// Relative URL paths are ambiguous; only allow recognized wp-admin routes.
			if ( 0 !== strpos( $url, 'wp-admin/' ) ) { return ''; }
			$parts = wp_parse_url( '/' . $url );
			$path = $parts['path'] ?? ''; $query = $parts['query'] ?? '';
		}
		if ( 'media' === $kind || preg_match( '~/(?:wp-content/uploads|uploads)/~i', $path ) ) { return ''; }
		$source_admin_path = wp_parse_url( $this->source_admin, PHP_URL_PATH );
		$admin_path = trailingslashit( is_string( $source_admin_path ) ? $source_admin_path : '/wp-admin/' );
		$admin_pos = strpos( $path, $admin_path );
		if ( false !== $admin_pos && 0 === $admin_pos ) {
			$file = substr( $path, strlen( $admin_path ) );
			$allowed = array( '', 'index.php', 'edit.php', 'post-new.php', 'upload.php', 'media-new.php', 'plugins.php', 'themes.php', 'users.php', 'options-general.php', 'profile.php', 'tools.php', 'customize.php' );
			if ( ! in_array( $file, $allowed, true ) ) { return ''; }
			parse_str( $query, $params );
			if ( array_diff( array_keys( $params ), array( 'post_type' ) ) ) { return ''; }
			if ( isset( $params['post_type'] ) && ( ! is_string( $params['post_type'] ) || ! preg_match( '/^[a-z0-9_-]{1,48}$/', $params['post_type'] ) ) ) { return ''; }
			return esc_url_raw( admin_url( $file ) . ( $params ? '?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 ) : '' ) );
		}
		if ( '' !== $query ) { return ''; } // No numeric IDs, custom queries or old-site search parameters.
		$source_path = wp_parse_url( $this->source_home, PHP_URL_PATH );
		$source_path = trailingslashit( is_string( $source_path ) ? $source_path : '/' );
		if ( '/' !== $source_path ) {
			if ( 0 !== strpos( trailingslashit( $path ), $source_path ) ) { return ''; }
			$path = '/' . ltrim( substr( $path, strlen( untrailingslashit( $source_path ) ) ), '/' );
		}
		if ( '/' === $path || '' === $path ) {
			return esc_url_raw( home_url( '/' ) . ( '' !== $fragment ? '#' . rawurlencode( $fragment ) : '' ) );
		}
		// Only reuse a public page/post path if the same destination actually exists.
		if ( preg_match( '~\.(?:jpg|png|pdf|svg|gif|webp|js|css|zip|mp4)$~i', $path ) ) { return ''; }
		$target = home_url( $path );
		if ( ! function_exists( 'url_to_postid' ) || ! url_to_postid( $target ) ) { return ''; }
		return esc_url_raw( $target . ( '' !== $fragment ? '#' . rawurlencode( $fragment ) : '' ) );
	}
}
