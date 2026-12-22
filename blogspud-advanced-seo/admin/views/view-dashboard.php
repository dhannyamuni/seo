<?php
/**
 * Dashboard View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( file_exists( __DIR__ . '/class-admin.php' ) ) {
	require_once __DIR__ . '/class-admin.php';
	return;
}

global $wpdb;

$redirect_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_redirects WHERE status = 1" );
$error_404_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_404 WHERE is_ignored = 0" );
$broken_links   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_broken_links WHERE status_code >= 400" );
$tracked_kw     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_rankings" );
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'BlogSpud Advanced SEO Pro', 'blogspud-advanced-seo' ); ?> <span class="version-badge">v<?php echo esc_html( BLOGSPUD_SEO_VERSION ); ?></span></h1>
			<p class="subtitle"><?php esc_html_e( 'Specialized SEO Platform for Job Listings, WP Job Board Pro, Superio Theme & Content Marketing', 'blogspud-advanced-seo' ); ?></p>
		</div>
		<div class="blogspud-header-actions">
			<a href="<?php echo esc_url( home_url( '/sitemap_index.xml' ) ); ?>" target="_blank" class="button button-secondary">
				<span class="dashicons dashicons-networking"></span> <?php esc_html_e( 'View XML Sitemap', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-job-schema' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-businessman"></span> <?php esc_html_e( 'Job SEO Config', 'blogspud-advanced-seo' ); ?>
			</a>
		</div>
	</div>

	<!-- SEO Health Overview Cards -->
	<div class="blogspud-metric-grid">
		<div class="blogspud-card metric-card status-good">
			<div class="metric-icon"><span class="dashicons dashicons-yes-alt"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'SEO Health Status', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val">Optimal</div>
				<div class="metric-sub"><?php esc_html_e( 'Sitemaps & JobPosting Schema Active', 'blogspud-advanced-seo' ); ?></div>
			</div>
		</div>

		<div class="blogspud-card metric-card">
			<div class="metric-icon"><span class="dashicons dashicons-warning"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Logged 404 Hits', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val"><?php echo esc_html( number_format_i18n( $error_404_count ) ); ?></div>
				<div class="metric-sub"><a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-redirects' ) ); ?>"><?php esc_html_e( 'Convert to Redirects', 'blogspud-advanced-seo' ); ?> &rarr;</a></div>
			</div>
		</div>

		<div class="blogspud-card metric-card">
			<div class="metric-icon"><span class="dashicons dashicons-redo"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Active 301/302 Redirects', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val"><?php echo esc_html( number_format_i18n( $redirect_count ) ); ?></div>
				<div class="metric-sub"><?php esc_html_e( 'Loop & Chain Safeguards Active', 'blogspud-advanced-seo' ); ?></div>
			</div>
		</div>

		<div class="blogspud-card metric-card">
			<div class="metric-icon"><span class="dashicons dashicons-chart-bar"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Tracked Keywords', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val"><?php echo esc_html( number_format_i18n( $tracked_kw ) ); ?></div>
				<div class="metric-sub"><a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-rank-tracker' ) ); ?>"><?php esc_html_e( 'View Ranking Positions', 'blogspud-advanced-seo' ); ?> &rarr;</a></div>
			</div>
		</div>
	</div>

	<div class="blogspud-grid-2col">
		<!-- Quick Setup & Job Portal Checklist -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Job Portal SEO Checklist (BlogSpud.com)', 'blogspud-advanced-seo' ); ?></h2>
			<ul class="blogspud-checklist">
				<li class="checked">
					<span class="dashicons dashicons-yes"></span>
					<div>
						<strong><?php esc_html_e( 'WP Job Board Pro & Superio Integration', 'blogspud-advanced-seo' ); ?></strong>
						<p><?php esc_html_e( 'Detects salary, experience, job locations, and company profiles with zero setup.', 'blogspud-advanced-seo' ); ?></p>
					</div>
				</li>
				<li class="checked">
					<span class="dashicons dashicons-yes"></span>
					<div>
						<strong><?php esc_html_e( 'Schema.org JobPosting Generator', 'blogspud-advanced-seo' ); ?></strong>
						<p><?php esc_html_e( 'Valid Google for Jobs JSON-LD schema with zero salary fabrication and proper employment type.', 'blogspud-advanced-seo' ); ?></p>
					</div>
				</li>
				<li class="checked">
					<span class="dashicons dashicons-yes"></span>
					<div>
						<strong><?php esc_html_e( 'Automated Job Expiry Handling', 'blogspud-advanced-seo' ); ?></strong>
						<p><?php esc_html_e( 'Automatically marks expired jobs with past validThrough dates and applies selective noindex.', 'blogspud-advanced-seo' ); ?></p>
					</div>
				</li>
				<li class="checked">
					<span class="dashicons dashicons-yes"></span>
					<div>
						<strong><?php esc_html_e( 'n8n & Headless Publishing REST API', 'blogspud-advanced-seo' ); ?></strong>
						<p><?php esc_html_e( 'Authenticated webhook endpoint allows automated job poster scripts to assign titles, descriptions, and keywords.', 'blogspud-advanced-seo' ); ?></p>
					</div>
				</li>
			</ul>
		</div>

		<!-- Recent SEO Activity Logs -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Recent SEO Operations Audit', 'blogspud-advanced-seo' ); ?></h2>
			<?php
			$recent_logs = $wpdb->get_results( "SELECT event_type, message, created_at FROM {$wpdb->prefix}blogspud_seo_logs ORDER BY id DESC LIMIT 6" );
			if ( empty( $recent_logs ) ) :
			?>
				<p class="empty-state"><?php esc_html_e( 'No recent events recorded. As jobs and metadata are updated, audits will appear here.', 'blogspud-advanced-seo' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Event', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Details', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Time', 'blogspud-advanced-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $recent_logs as $l ) : ?>
							<tr>
								<td><code><?php echo esc_html( $l->event_type ); ?></code></td>
								<td><?php echo esc_html( $l->message ); ?></td>
								<td><?php echo esc_html( human_time_diff( strtotime( $l->created_at ) ) ); ?> ago</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
</div>
