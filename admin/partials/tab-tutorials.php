<?php
/**
 * Tutorials tab.
 *
 * @package Panelra
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pnlrdb_tutorial_url = 'https://www.youtube.com/watch?v=O-Xx98nyBu4';
$pnlrdb_embed_url    = 'https://www.youtube.com/embed/O-Xx98nyBu4?rel=0';
$pnlrdb_embed_html   = wp_oembed_get( $pnlrdb_tutorial_url, array( 'width' => 960 ) );
?>

<?php if ( current_user_can( 'manage_options' ) && class_exists( 'Pnlrdb_Review_Manager' ) ) : ?>
<div class="pnlrdb-review-help">
	<div class="pnlrdb-review-help__icon" aria-hidden="true">
		<svg viewBox="0 0 24 24" width="30" height="30" fill="none" focusable="false">
			<path d="m12 2.8 2.82 5.72 6.31.92-4.56 4.44 1.08 6.28L12 17.2l-5.65 2.96 1.08-6.28L2.87 9.44l6.31-.92L12 2.8Z" fill="currentColor" />
		</svg>
	</div>
	<div class="pnlrdb-review-help__content">
		<span class="pnlrdb-review-help__eyebrow"><?php esc_html_e( 'SUPPORT PANELRA', 'panelra-dashboard-builder' ); ?></span>
		<h3><?php esc_html_e( 'Enjoying Panelra? Help us grow!', 'panelra-dashboard-builder' ); ?></h3>
		<p><?php esc_html_e( 'If Panelra makes managing WordPress easier, consider sharing an honest review. Your feedback helps us improve and reach more users.', 'panelra-dashboard-builder' ); ?></p>
	</div>
	<div class="pnlrdb-review-help__actions">
		<a class="button pnlrdb-review-help__cta" href="<?php echo esc_url( Pnlrdb_Review_Manager::review_link() ); ?>" target="_blank" rel="noopener noreferrer">
			<svg viewBox="0 0 24 24" width="17" height="17" fill="none" aria-hidden="true" focusable="false"><path d="m12 3 2.78 5.64 6.22.9-4.5 4.39 1.06 6.2L12 17.2l-5.56 2.93 1.06-6.2L3 9.54l6.22-.9L12 3Z" fill="currentColor" /></svg>
			<?php esc_html_e( 'Leave a review', 'panelra-dashboard-builder' ); ?> <span aria-hidden="true">&#8599;</span>
		</a>
		<div class="pnlrdb-review-help__secondary">
			<a class="button pnlrdb-review-help__secondary-link" href="<?php echo esc_url( Pnlrdb_Review_Manager::SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get support', 'panelra-dashboard-builder' ); ?></a>
			<span aria-hidden="true">&middot;</span>
			<a class="button pnlrdb-review-help__secondary-link" href="<?php echo esc_url( Pnlrdb_Review_Manager::SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Suggest a feature', 'panelra-dashboard-builder' ); ?></a>
		</div>
	</div>
</div>
<?php endif; ?>

<div class="ap773-card">
	<div class="ap773-header">
		<h2 class="ap773-section-title"><?php esc_html_e( 'Video Tutorial', 'panelra-dashboard-builder' ); ?></h2>
		<p class="ap773-section-desc"><?php esc_html_e( 'Learn how to set up Panelra, customize the admin interface, and build your dashboard faster with the official video walkthrough.', 'panelra-dashboard-builder' ); ?></p>
	</div>

	<div style="display:grid;grid-template-columns:minmax(0,1fr);gap:18px;max-width:1100px;">
		<div style="background:#fff;border:1px solid #e2e8f0;border-radius:18px;padding:18px;box-shadow:0 10px 30px rgba(15,23,42,.05);">
			<div style="position:relative;width:100%;padding-top:56.25%;overflow:hidden;border-radius:14px;background:#0f172a;">
				<?php if ( ! empty( $pnlrdb_embed_html ) ) : ?>
					<div style="position:absolute;inset:0;">
						<?php echo $pnlrdb_embed_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php else : ?>
					<iframe src="<?php echo esc_url( $pnlrdb_embed_url ); ?>" title="<?php esc_attr_e( 'Panelra video tutorial', 'panelra-dashboard-builder' ); ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen style="position:absolute;inset:0;width:100%;height:100%;border:0;"></iframe>
				<?php endif; ?>
			</div>

			<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;margin-top:16px;">
				<div>
					<h3 style="margin:0 0 6px;font-size:16px;color:#0f172a;"><?php esc_html_e( 'Start here', 'panelra-dashboard-builder' ); ?></h3>
					<p style="margin:0;color:#475569;font-size:13px;line-height:1.6;"><?php esc_html_e( 'This tutorial walks through installation, the main tabs, and the custom dashboard workflow so new users can get productive quickly.', 'panelra-dashboard-builder' ); ?></p>
				</div>
				<div style="display:flex;flex-wrap:wrap;gap:10px;">
					<a class="pnlrdb-youtube-button" href="<?php echo esc_url( $pnlrdb_tutorial_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e( 'Watch the official Panelra tutorial on YouTube', 'panelra-dashboard-builder' ); ?>">
						<svg class="pnlrdb-youtube-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
							<path d="M23.5 6.2c-.3-1.2-1.2-2.1-2.4-2.4C19 3.2 12 3.2 12 3.2s-7 0-9.1.6C1.7 4.1.8 5 .5 6.2 0 8.4 0 12 0 12s0 3.6.5 5.8c.3 1.2 1.2 2.1 2.4 2.4 2.1.6 9.1.6 9.1.6s7 0 9.1-.6c1.2-.3 2.1-1.2 2.4-2.4.5-2.2.5-5.8.5-5.8s0-3.6-.5-5.8zM9.6 15.8V8.2l6.3 3.8-6.3 3.8z" />
						</svg>
						<span><?php esc_html_e( 'Watch on YouTube', 'panelra-dashboard-builder' ); ?></span>
					</a>
					<a class="button" href="https://wordpress.org/plugins/panelra-dashboard-builder/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Plugin page', 'panelra-dashboard-builder' ); ?></a>
				</div>
			</div>
		</div>

		<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:18px;padding:18px;">
			<h3 style="margin:0 0 12px;font-size:15px;color:#0f172a;"><?php esc_html_e( 'Quick start', 'panelra-dashboard-builder' ); ?></h3>
			<ol style="margin:0;padding-left:18px;color:#334155;line-height:1.8;font-size:13px;">
				<li><?php esc_html_e( 'Open the Appearance tab to adjust colors, typography, and dark mode.', 'panelra-dashboard-builder' ); ?></li>
				<li><?php esc_html_e( 'Use Menu, Admin Bar, Notices, and Roles to simplify the backend for clients and teams.', 'panelra-dashboard-builder' ); ?></li>
				<li><?php esc_html_e( 'Visit Dashboard Builder to create a custom control panel and replace the default dashboard widgets.', 'panelra-dashboard-builder' ); ?></li>
			</ol>
		</div>
	</div>
</div>
