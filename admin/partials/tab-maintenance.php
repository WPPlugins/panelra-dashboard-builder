<?php
/**
 * Tab: Maintenance (Free)
 * @package Panelra
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$pnlrdb_enabled = get_option( 'pnlrdb_maintenance_enabled', 0 );
$pnlrdb_title   = get_option( 'pnlrdb_maintenance_title', __( 'Site under maintenance', 'panelra-dashboard-builder' ) );
$pnlrdb_message = get_option( 'pnlrdb_maintenance_message', __( "We'll be back soon!", 'panelra-dashboard-builder' ) );
$pnlrdb_animated = get_option( 'pnlrdb_maintenance_animated', 1 );
$pnlrdb_branding = get_option( 'pnlrdb_maintenance_branding', 0 );
$pnlrdb_preview_url = wp_nonce_url( admin_url( 'admin-post.php?action=pnlrdb_maintenance_preview' ), 'pnlrdb_maintenance_preview' );
?>
<h2 class="ap773-section-title"><?php esc_html_e( 'Maintenance Mode', 'panelra-dashboard-builder' ); ?></h2>
<p class="ap773-section-desc"><?php esc_html_e( 'Show a maintenance page to visitors while you work on the site.', 'panelra-dashboard-builder' ); ?></p>

<?php if ( $pnlrdb_enabled ) : ?>
<div class="ap773-warning-banner">
	⚠️ <?php esc_html_e( 'Maintenance mode is currently ACTIVE. Visitors see the maintenance page.', 'panelra-dashboard-builder' ); ?>
</div>
<?php endif; ?>

<div class="ap773-card">
	<div class="ap773-card-title">
		<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
		<?php esc_html_e( 'Settings', 'panelra-dashboard-builder' ); ?>
	</div>
	<div class="ap773-field-row">
		<div><div class="ap773-label"><?php esc_html_e( 'Enable', 'panelra-dashboard-builder' ); ?></div></div>
		<div class="ap773-toggle-wrap">
			<label class="ap773-toggle">
				<input type="checkbox" aria-label="<?php esc_attr_e( 'Enable Maintenance Mode', 'panelra-dashboard-builder' ); ?>" name="pnlrdb_maintenance_enabled" value="1" <?php checked( $pnlrdb_enabled, 1 ); ?>>
				<span class="ap773-toggle-slider"></span>
			</label>
		</div>
	</div>
	<div class="ap773-field-row">
		<div><label class="ap773-label" for="pnlrdb-maintenance-title"><?php esc_html_e( 'Page title', 'panelra-dashboard-builder' ); ?></label></div>
		<div><input type="text" class="ap773-input" id="pnlrdb-maintenance-title" name="pnlrdb_maintenance_title" value="<?php echo esc_attr( $pnlrdb_title ); ?>"></div>
	</div>
	<div class="ap773-field-row">
		<div><label class="ap773-label" for="pnlrdb-maintenance-message"><?php esc_html_e( 'Message', 'panelra-dashboard-builder' ); ?></label></div>
		<div><textarea id="pnlrdb-maintenance-message" name="pnlrdb_maintenance_message" rows="3" class="ap773-input" style="max-width:100%;height:auto;"><?php echo esc_textarea( $pnlrdb_message ); ?></textarea></div>
	</div>
	<div class="ap773-field-row">
		<div>
			<div class="ap773-label"><?php esc_html_e( 'Animated background', 'panelra-dashboard-builder' ); ?></div>
			<p class="description"><?php esc_html_e( 'Enable a subtle animation on the built-in maintenance page.', 'panelra-dashboard-builder' ); ?></p>
		</div>
		<div class="ap773-toggle-wrap">
			<label class="ap773-toggle">
				<input type="checkbox" name="pnlrdb_maintenance_animated" value="1" aria-label="<?php esc_attr_e( 'Animated background', 'panelra-dashboard-builder' ); ?>" <?php checked( $pnlrdb_animated, 1 ); ?>>
				<span class="ap773-toggle-slider"></span>
			</label>
		</div>
	</div>
	<div class="ap773-field-row">
		<div>
			<div class="ap773-label"><?php esc_html_e( 'Show Panelra branding', 'panelra-dashboard-builder' ); ?></div>
			<p class="description"><?php esc_html_e( 'Display a small Powered by Panelra credit on the built-in page. Off by default.', 'panelra-dashboard-builder' ); ?></p>
		</div>
		<div class="ap773-toggle-wrap">
			<label class="ap773-toggle">
				<input type="checkbox" name="pnlrdb_maintenance_branding" value="1" aria-label="<?php esc_attr_e( 'Show Panelra branding', 'panelra-dashboard-builder' ); ?>" <?php checked( $pnlrdb_branding, 1 ); ?>>
				<span class="ap773-toggle-slider"></span>
			</label>
		</div>
	</div>
	<div class="ap773-field-row">
		<div>
			<div class="ap773-label"><?php esc_html_e( 'Preview', 'panelra-dashboard-builder' ); ?></div>
			<p class="description"><?php esc_html_e( 'Preview the built-in design in a new tab without enabling maintenance mode or saving changes.', 'panelra-dashboard-builder' ); ?></p>
			<?php if ( has_action( 'pnlrdb_maintenance_page' ) ) : ?>
				<p class="description"><?php esc_html_e( 'A custom maintenance renderer is active. This preview shows the built-in Free design only.', 'panelra-dashboard-builder' ); ?></p>
			<?php endif; ?>
		</div>
		<div>
			<a id="pnlrdb-maintenance-preview" class="ap773-btn ap773-btn--secondary" href="<?php echo esc_url( $pnlrdb_preview_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview Maintenance Page', 'panelra-dashboard-builder' ); ?></a>
			<noscript><p class="description"><?php esc_html_e( 'Without JavaScript, the preview uses your saved settings.', 'panelra-dashboard-builder' ); ?></p></noscript>
		</div>
	</div>
</div>

<?php do_action( 'pnlrdb_after_maintenance_settings' ); ?>
