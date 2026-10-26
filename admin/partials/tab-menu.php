<?php
/**
 * Tab: Menu (Free)
 * @package Panelra
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$pnlrdb_menu_names     = get_option( 'pnlrdb_menu_names', array() );
$pnlrdb_original_names = class_exists( 'Pnlrdb_Menu_Manager' ) ? Pnlrdb_Menu_Manager::get_original_labels() : array();
global $menu;
?>
<h2 class="ap773-section-title"><?php esc_html_e( 'Menu', 'panelra-dashboard-builder' ); ?></h2>
<p class="ap773-section-desc"><?php esc_html_e( 'Make WordPress menu labels clearer for your team or clients.', 'panelra-dashboard-builder' ); ?></p>

<section class="pnlrdb-menu-guide" aria-label="<?php esc_attr_e( 'How menu renaming works', 'panelra-dashboard-builder' ); ?>">
	<div class="pnlrdb-menu-guide__intro">
		<div class="pnlrdb-menu-guide__icon" aria-hidden="true">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h10M4 18h16"/><path d="m17 12 2 2 3-4"/></svg>
		</div>
		<div>
			<h3><?php esc_html_e( 'Customize your menu labels', 'panelra-dashboard-builder' ); ?></h3>
			<p><?php esc_html_e( 'Rename top-level WordPress admin items without changing their destinations, permissions, or functionality.', 'panelra-dashboard-builder' ); ?></p>
		</div>
	</div>
	<div class="pnlrdb-menu-guide__steps">
		<div class="pnlrdb-menu-guide__step"><span aria-hidden="true">1</span><div><strong><?php esc_html_e( 'Find an item', 'panelra-dashboard-builder' ); ?></strong><small><?php esc_html_e( 'Search by name or menu slug.', 'panelra-dashboard-builder' ); ?></small></div></div>
		<div class="pnlrdb-menu-guide__step"><span aria-hidden="true">2</span><div><strong><?php esc_html_e( 'Choose a label', 'panelra-dashboard-builder' ); ?></strong><small><?php esc_html_e( 'Type a new name in the right column.', 'panelra-dashboard-builder' ); ?></small></div></div>
		<div class="pnlrdb-menu-guide__step"><span aria-hidden="true">3</span><div><strong><?php esc_html_e( 'Save or restore', 'panelra-dashboard-builder' ); ?></strong><small><?php esc_html_e( 'Save your changes, or clear a name to restore its default.', 'panelra-dashboard-builder' ); ?></small></div></div>
	</div>
</section>

<div class="ap773-card pnlrdb-menu-renamer" id="pnlrdb-menu-renamer">
	<div class="pnlrdb-menu-renamer__header">
		<div>
			<div class="pnlrdb-menu-renamer__heading">
				<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
				<h3><?php esc_html_e( 'Rename menu items', 'panelra-dashboard-builder' ); ?></h3>
			</div>
			<p><?php esc_html_e( 'Changes are applied after you select Save Settings.', 'panelra-dashboard-builder' ); ?></p>
		</div>
		<div class="pnlrdb-menu-renamer__summary" aria-live="polite"><strong id="pnlrdb-menu-custom-count">0</strong> <?php esc_html_e( 'customized', 'panelra-dashboard-builder' ); ?></div>
	</div>
	<div class="pnlrdb-menu-renamer__toolbar">
		<div class="pnlrdb-menu-renamer__search-wrap">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.5"/><path d="m16 16 5 5"/></svg>
			<input type="search" id="pnlrdb-menu-search" autocomplete="off" placeholder="<?php esc_attr_e( 'Search menu items or slugs…', 'panelra-dashboard-builder' ); ?>" aria-label="<?php esc_attr_e( 'Search menu items', 'panelra-dashboard-builder' ); ?>">
		</div>
		<label class="pnlrdb-menu-renamer__filter"><input type="checkbox" id="pnlrdb-menu-modified-only"> <span><?php esc_html_e( 'Customized only', 'panelra-dashboard-builder' ); ?></span></label>
		<span class="pnlrdb-menu-renamer__count" aria-live="polite"><strong id="pnlrdb-menu-visible-count">0</strong> / <span id="pnlrdb-menu-total-count">0</span> <?php esc_html_e( 'items', 'panelra-dashboard-builder' ); ?></span>
	</div>
	<table class="ap773-table pnlrdb-menu-renamer__table">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Original label', 'panelra-dashboard-builder' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Custom label', 'panelra-dashboard-builder' ); ?></th>
		</tr></thead>
		<tbody>
		<?php if ( is_array( $menu ) ) : foreach ( $menu as $pnlrdb_item ) :
			if ( empty( $pnlrdb_item[0] ) || empty( $pnlrdb_item[2] ) || false !== strpos( $pnlrdb_item[2], 'separator' ) ) { continue; }
			$pnlrdb_slug   = $pnlrdb_item[2];
			$pnlrdb_orig   = isset( $pnlrdb_original_names[ $pnlrdb_slug ] ) ? $pnlrdb_original_names[ $pnlrdb_slug ] : wp_strip_all_tags( $pnlrdb_item[0] );
			$pnlrdb_custom = isset( $pnlrdb_menu_names[ $pnlrdb_slug ] ) ? $pnlrdb_menu_names[ $pnlrdb_slug ] : '';
		?>
			<tr class="pnlrdb-menu-renamer__row" data-menu-search="<?php echo esc_attr( $pnlrdb_orig . ' ' . $pnlrdb_slug ); ?>">
				<td>
					<div class="pnlrdb-menu-renamer__name">
						<span class="pnlrdb-menu-renamer__original"><?php echo esc_html( $pnlrdb_orig ); ?></span>
						<span class="pnlrdb-menu-renamer__badge" <?php echo '' === $pnlrdb_custom ? 'hidden' : ''; ?>><?php esc_html_e( 'Customized', 'panelra-dashboard-builder' ); ?></span>
					</div>
					<span class="ap773-slug"><?php echo esc_html( $pnlrdb_slug ); ?></span>
				</td>
				<td>
					<div class="pnlrdb-menu-renamer__edit">
						<input type="text" class="ap773-input pnlrdb-menu-renamer__input"
						       name="pnlrdb_menu_names[<?php echo esc_attr( $pnlrdb_slug ); ?>]"
						       value="<?php echo esc_attr( $pnlrdb_custom ); ?>"
						       placeholder="<?php echo esc_attr( $pnlrdb_orig ); ?>"
						       aria-label="<?php // translators: %s is the original WordPress admin menu label.
							       echo esc_attr( sprintf( __( 'Custom label for %s', 'panelra-dashboard-builder' ), $pnlrdb_orig ) ); ?>">
						<button type="button" class="pnlrdb-menu-renamer__clear" <?php echo '' === $pnlrdb_custom ? 'hidden' : ''; ?> aria-label="<?php // translators: %s is the original WordPress admin menu label.
							echo esc_attr( sprintf( __( 'Clear custom label for %s', 'panelra-dashboard-builder' ), $pnlrdb_orig ) ); ?>" title="<?php esc_attr_e( 'Clear custom label', 'panelra-dashboard-builder' ); ?>">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
						</button>
					</div>
				</td>
			</tr>
		<?php endforeach; endif; ?>
			<tr id="pnlrdb-menu-no-results" hidden><td colspan="2" class="pnlrdb-menu-renamer__empty"><?php esc_html_e( 'No matching menu items. Try a different search or turn off the filter.', 'panelra-dashboard-builder' ); ?></td></tr>
		</tbody>
	</table>
</div>

<?php
// Pro extends this tab with drag & drop and submenu settings. Fire once only.
do_action( 'pnlrdb_after_menu_settings' );
