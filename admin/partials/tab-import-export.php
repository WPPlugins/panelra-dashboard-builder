<?php
/** Panelra 2.1.0 Import / Export tab. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'manage_options' ) ) { return; }
$pnlrdb_ie_groups = Pnlrdb_Import_Export::groups();
$pnlrdb_ie_preview = get_transient( 'pnlrdb_ie_preview_' . get_current_user_id() );
$pnlrdb_ie_report = get_transient( 'pnlrdb_ie_report_' . get_current_user_id() );
$pnlrdb_ie_flash = get_transient( 'pnlrdb_ie_flash_' . get_current_user_id() );
delete_transient( 'pnlrdb_ie_flash_' . get_current_user_id() );
$pnlrdb_ie_backup = get_option( Pnlrdb_Import_Export::BACKUP, array() );
?>
<section class="pnlrdb-ie">
 <header class="pnlrdb-ie__heading">
  <span class="pnlrdb-ie__eyebrow"><?php esc_html_e( 'PANELRA 2.1', 'panelra-dashboard-builder' ); ?></span>
  <h2><?php esc_html_e( 'Import / Export', 'panelra-dashboard-builder' ); ?></h2>
  <p><?php esc_html_e( 'Reuse your Panelra dashboard and site-wide settings across WordPress websites. Internal links are adapted, and site-specific references are flagged for review.', 'panelra-dashboard-builder' ); ?></p>
 </header>
 <?php if ( is_array( $pnlrdb_ie_flash ) ) : ?>
  <div class="pnlrdb-ie__notice <?php echo ! empty( $pnlrdb_ie_flash['error'] ) ? 'is-error' : 'is-success'; ?>" role="status"><?php echo esc_html( $pnlrdb_ie_flash['message'] ); ?></div>
 <?php endif; ?>
 <?php if ( is_array( $pnlrdb_ie_report ) ) : ?>
 <section class="pnlrdb-ie__card pnlrdb-ie__card--success" aria-label="<?php esc_attr_e( 'Import report', 'panelra-dashboard-builder' ); ?>">
  <div class="pnlrdb-ie__card-title"><span class="pnlrdb-ie__glyph">✓</span><h3><?php esc_html_e( 'Template imported successfully', 'panelra-dashboard-builder' ); ?></h3></div>
  <p><?php echo esc_html( $pnlrdb_ie_report['name'] ); ?> · <?php // translators: %d is the number of internal links adapted during import.
  printf( esc_html__( '%d internal links adapted', 'panelra-dashboard-builder' ), (int) $pnlrdb_ie_report['adapted'] ); ?> · <?php // translators: %d is the number of imported references that require review.
  printf( esc_html__( '%d references need review', 'panelra-dashboard-builder' ), count( $pnlrdb_ie_report['issues'] ) ); ?></p>
  <?php if ( ! empty( $pnlrdb_ie_report['issues'] ) ) : ?>
   <h4><?php esc_html_e( 'Items requiring attention', 'panelra-dashboard-builder' ); ?></h4>
   <ul class="pnlrdb-ie__issues">
    <?php foreach ( array_slice( $pnlrdb_ie_report['issues'], 0, 70 ) as $pnlrdb_ie_issue ) : ?>
     <li><span class="dashicons dashicons-warning" aria-hidden="true"></span><span><?php echo esc_html( $pnlrdb_ie_issue['label'] ); ?><?php if ( ! empty( $pnlrdb_ie_issue['reference'] ) ) : ?><small style="color:#64748b">(<?php echo esc_html( $pnlrdb_ie_issue['reference'] ); ?>)</small><?php endif; ?></span>
     <?php if ( ! empty( $pnlrdb_ie_issue['block_id'] ) ) : ?>
      <a href="<?php echo esc_url( add_query_arg( array( 'page' => 'pnlrdb-settings', 'tab' => 'dashboard', 'pnlrdb_focus' => $pnlrdb_ie_issue['block_id'] ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Configure block →', 'panelra-dashboard-builder' ); ?></a>
     <?php endif; ?></li>
    <?php endforeach; ?>
   </ul>
  <?php endif; ?>
 </section>
 <?php endif; ?>
 <div class="pnlrdb-ie__grid">
 <section class="pnlrdb-ie__card">
  <div class="pnlrdb-ie__card-title"><span class="pnlrdb-ie__glyph">↓</span><h3><?php esc_html_e( 'Export configuration', 'panelra-dashboard-builder' ); ?></h3></div>
  <p><?php esc_html_e( 'Download a reusable, versioned JSON template. No Site Kit credentials, user accounts, or logs are exported.', 'panelra-dashboard-builder' ); ?></p>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
   <input type="hidden" name="action" value="pnlrdb_ie_export">
   <?php wp_nonce_field( 'pnlrdb_ie_export' ); ?>
   <label class="pnlrdb-ie__label" for="pnlrdb-ie-template-name"><?php esc_html_e( 'Template name', 'panelra-dashboard-builder' ); ?></label>
   <input id="pnlrdb-ie-template-name" type="text" name="template_name" maxlength="120" value="<?php echo esc_attr( get_bloginfo( 'name' ) . ' - Panelra' ); ?>" required>
   <fieldset class="pnlrdb-ie__fieldset"><legend><?php esc_html_e( 'What to export', 'panelra-dashboard-builder' ); ?></legend>
    <label><input type="radio" name="scope" value="full" checked> <?php esc_html_e( 'All Panelra settings', 'panelra-dashboard-builder' ); ?></label>
    <label><input type="radio" name="scope" value="dashboard"> <?php esc_html_e( 'Dashboard Builder only', 'panelra-dashboard-builder' ); ?></label>
   </fieldset>
   <button class="button button-primary pnlrdb-ie__button" type="submit"><?php esc_html_e( 'Download JSON template', 'panelra-dashboard-builder' ); ?></button>
  </form>
 </section>
 <section class="pnlrdb-ie__card">
  <div class="pnlrdb-ie__card-title"><span class="pnlrdb-ie__glyph">↑</span><h3><?php esc_html_e( 'Import configuration', 'panelra-dashboard-builder' ); ?></h3></div>
  <p><?php esc_html_e( 'Upload a Panelra JSON template, inspect the changes, then choose which settings to replace. Existing settings remain untouched until you confirm.', 'panelra-dashboard-builder' ); ?></p>
  <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
   <input type="hidden" name="action" value="pnlrdb_ie_preview">
   <?php wp_nonce_field( 'pnlrdb_ie_preview' ); ?>
   <label class="pnlrdb-ie__upload" for="pnlrdb-ie-json">
    <span class="dashicons dashicons-media-code" aria-hidden="true"></span>
    <strong><?php esc_html_e( 'Choose JSON file', 'panelra-dashboard-builder' ); ?></strong>
    <small id="pnlrdb-ie-file-name"><?php esc_html_e( 'Maximum 2 MB', 'panelra-dashboard-builder' ); ?></small>
   </label>
   <input type="file" id="pnlrdb-ie-json" name="template_file" accept=".json,application/json" required>
   <button class="button button-secondary pnlrdb-ie__button" type="submit"><?php esc_html_e( 'Check import preview', 'panelra-dashboard-builder' ); ?></button>
  </form>
 </section>
 </div>
 <?php if ( is_array( $pnlrdb_ie_preview ) && ! empty( $pnlrdb_ie_preview['doc'] ) ) : ?>
 <section class="pnlrdb-ie__card pnlrdb-ie__preview" id="pnlrdb-ie-preview">
  <div class="pnlrdb-ie__card-title"><span class="pnlrdb-ie__glyph">◈</span><h3><?php esc_html_e( 'Import preview', 'panelra-dashboard-builder' ); ?></h3></div>
  <p><strong><?php echo esc_html( $pnlrdb_ie_preview['doc']['name'] ?? '' ); ?></strong> · <?php echo esc_html( $pnlrdb_ie_preview['doc']['panelra_version'] ?? '' ); ?></p>
  <div class="pnlrdb-ie__metrics"><div><strong><?php echo (int) $pnlrdb_ie_preview['adapted']; ?></strong><span><?php esc_html_e( 'Links adapted', 'panelra-dashboard-builder' ); ?></span></div><div><strong><?php echo count( $pnlrdb_ie_preview['issues'] ); ?></strong><span><?php esc_html_e( 'Items to review', 'panelra-dashboard-builder' ); ?></span></div><div><strong><?php echo count( $pnlrdb_ie_preview['groups'] ); ?></strong><span><?php esc_html_e( 'Available sections', 'panelra-dashboard-builder' ); ?></span></div></div>
  <p class="pnlrdb-ie__info"><?php esc_html_e( 'Only links that can be safely matched to this site are adapted. External, media and site-specific links are cleared; their blocks and labels are preserved. Maintenance mode is never automatically enabled.', 'panelra-dashboard-builder' ); ?></p>
  <?php if ( ! empty( $pnlrdb_ie_preview['issues'] ) ) : ?>
   <details class="pnlrdb-ie__details" open><summary><?php // translators: %d is the number of references requiring attention after import.
   printf( esc_html__( 'References requiring attention (%d)', 'panelra-dashboard-builder' ), count( $pnlrdb_ie_preview['issues'] ) ); ?></summary><ul class="pnlrdb-ie__issues">
    <?php foreach ( array_slice( $pnlrdb_ie_preview['issues'], 0, 70 ) as $pnlrdb_ie_issue ) : ?><li><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php echo esc_html( $pnlrdb_ie_issue['label'] ); ?><?php if ( ! empty( $pnlrdb_ie_issue['reference'] ) ) : ?> <small>(<?php echo esc_html( $pnlrdb_ie_issue['reference'] ); ?>)</small><?php endif; ?></li><?php endforeach; ?>
   </ul></details>
  <?php endif; ?>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="pnlrdb-ie-apply-form">
   <input type="hidden" name="action" value="pnlrdb_ie_apply">
   <input type="hidden" name="preview_token" value="<?php echo esc_attr( $pnlrdb_ie_preview['token'] ); ?>">
   <?php wp_nonce_field( 'pnlrdb_ie_apply' ); ?>
   <fieldset class="pnlrdb-ie__fieldset"><legend><?php esc_html_e( 'Replace these sections', 'panelra-dashboard-builder' ); ?></legend>
   <?php foreach ( $pnlrdb_ie_preview['groups'] as $pnlrdb_ie_gid ) : ?>
    <?php if ( ! isset( $pnlrdb_ie_groups[ $pnlrdb_ie_gid ] ) ) { continue; } ?>
    <label><input type="checkbox" name="import_groups[]" value="<?php echo esc_attr( $pnlrdb_ie_gid ); ?>" checked> <?php echo esc_html( $pnlrdb_ie_groups[ $pnlrdb_ie_gid ]['label'] ); ?></label>
   <?php endforeach; ?>
   </fieldset>
   <p class="pnlrdb-ie__warning"><?php esc_html_e( 'Selected settings will replace the destination configuration. A one-step restore backup will be saved automatically.', 'panelra-dashboard-builder' ); ?></p>
   <button class="button button-primary pnlrdb-ie__button" type="submit" data-pnlrdb-ie-confirm="<?php esc_attr_e( 'Replace the selected Panelra settings? A restore backup will be created.', 'panelra-dashboard-builder' ); ?>"><?php esc_html_e( 'Confirm import', 'panelra-dashboard-builder' ); ?></button>
  </form>
 </section>
 <?php endif; ?>
 <?php if ( ! empty( $pnlrdb_ie_backup['settings'] ) ) : ?>
 <section class="pnlrdb-ie__card pnlrdb-ie__restore">
  <div><h3><?php esc_html_e( 'Restore previous configuration', 'panelra-dashboard-builder' ); ?></h3><p><?php esc_html_e( 'A backup from the most recent import is available. Restoring it will overwrite the affected settings.', 'panelra-dashboard-builder' ); ?></p></div>
  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
   <input type="hidden" name="action" value="pnlrdb_ie_restore">
   <?php wp_nonce_field( 'pnlrdb_ie_restore' ); ?>
   <button type="submit" class="button button-secondary" data-pnlrdb-ie-confirm="<?php esc_attr_e( 'Restore the previous Panelra configuration?', 'panelra-dashboard-builder' ); ?>"><?php esc_html_e( 'Restore backup', 'panelra-dashboard-builder' ); ?></button>
  </form>
 </section>
 <?php endif; ?>
</section>
