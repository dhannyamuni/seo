<?php
/**
 * Tools & Emergency Recovery View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'Tools, Maintenance & Emergency Recovery', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Safely re-run migrations, purge caches, export configuration, or restore factory defaults', 'blogspud-advanced-seo' ); ?></p>
		</div>
	</div>

	<div class="blogspud-grid-2col">
		<!-- Cache & Database Maintenance -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Database & Cache Optimization', 'blogspud-advanced-seo' ); ?></h2>
			<p><?php esc_html_e( 'Re-run dbDelta migrations to ensure all custom tables and schema indexes are aligned.', 'blogspud-advanced-seo' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'blogspud_seo_tools_action', 'blogspud_tools_nonce' ); ?>
				<input type="hidden" name="action" value="blogspud_seo_rerun_migrations" />
				<button type="submit" class="button button-secondary"><?php esc_html_e( 'Repair Database Tables', 'blogspud-advanced-seo' ); ?></button>
			</form>

			<hr />

			<h3><?php esc_html_e( 'Flush Transients & Sitemaps', 'blogspud-advanced-seo' ); ?></h3>
			<p><?php esc_html_e( 'Clears all cached SEO scores, sitemap transients, and rewrites.', 'blogspud-advanced-seo' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'blogspud_seo_tools_action', 'blogspud_tools_nonce' ); ?>
				<input type="hidden" name="action" value="blogspud_seo_flush_caches" />
				<button type="submit" class="button button-secondary"><?php esc_html_e( 'Flush SEO Caches', 'blogspud-advanced-seo' ); ?></button>
			</form>
		</div>

		<!-- Factory Reset & Emergency Recovery -->
		<div class="blogspud-card blogspud-danger-zone">
			<h2><span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'Emergency Recovery & Reset', 'blogspud-advanced-seo' ); ?></h2>
			<p><?php esc_html_e( 'If a settings misconfiguration occurs, restore BlogSpud Advanced SEO Pro to factory defaults.', 'blogspud-advanced-seo' ); ?></p>
			<button type="button" class="button button-link-delete" id="btn-emergency-reset"><?php esc_html_e( 'Reset Plugin Settings to Default', 'blogspud-advanced-seo' ); ?></button>
			<p class="description"><?php esc_html_e( 'This resets plugin options without deleting your published posts, pages, or job data.', 'blogspud-advanced-seo' ); ?></p>
		</div>
	</div>
</div>
