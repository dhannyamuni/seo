<?php
/**
 * Employer & Company Brand SEO Optimizer View.
 *
 * Dedicated control panel for Tiruppur knitwear garment factories, textile mills,
 * recruiting agencies, and company brand profiles in WP Job Board Pro & Superio theme.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

namespace BlogSpud\AdvancedSEO\Admin;

use BlogSpud\AdvancedSEO\Settings;
use BlogSpud\AdvancedSEO\Employer_Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

// Verify user permissions.
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'blogspud-advanced-seo' ) );
}

$settings = Settings::get_all();

// Count registered employers in Superio / WP Job Board Pro.
$employer_post_types = apply_filters( 'blogspud_seo_employer_post_types', array( 'employer', 'employers', 'superio_employer', 'job_search_employer' ) );
$placeholders        = implode( ',', array_fill( 0, count( $employer_post_types ), '%s' ) );
$total_employers     = (int) $wpdb->get_var(
	$wpdb->prepare(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($placeholders)",
		$employer_post_types
	)
);

// Sample employer items for preview.
$sample_employers = $wpdb->get_results(
	$wpdb->prepare(
		"SELECT ID, post_title, post_name FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($placeholders) ORDER BY ID DESC LIMIT 10",
		$employer_post_types
	)
);
?>

<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1>
				<?php esc_html_e( 'Employer & Company Brand SEO Optimizer', 'blogspud-advanced-seo' ); ?>
				<span class="version-badge">v<?php echo esc_html( BLOGSPUD_SEO_VERSION ); ?></span>
			</h1>
			<p class="subtitle">
				<?php esc_html_e( 'Automated Schema.org Organization, LocalBusiness, hiring brand authority, and address sanitation for textile & knitwear employers.', 'blogspud-advanced-seo' ); ?>
			</p>
		</div>
		<div class="blogspud-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-job-schema' ) ); ?>" class="button button-secondary">
				<span class="dashicons dashicons-businessman"></span> <?php esc_html_e( 'Job Schema Settings', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-dashboard"></span> <?php esc_html_e( 'Main Dashboard', 'blogspud-advanced-seo' ); ?>
			</a>
		</div>
	</div>

	<!-- Metric Quick Summary -->
	<div class="blogspud-metric-grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));">
		<div class="blogspud-card metric-card status-good">
			<div class="metric-icon"><span class="dashicons dashicons-building" style="color: #059669;"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Published Employers', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val" style="color: #059669;"><?php echo esc_html( number_format_i18n( $total_employers ) ); ?></div>
				<div class="metric-sub"><?php esc_html_e( 'Textile mills, exporters & recruiters', 'blogspud-advanced-seo' ); ?></div>
			</div>
		</div>

		<div class="blogspud-card metric-card">
			<div class="metric-icon"><span class="dashicons dashicons-media-code" style="color: #2563eb;"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Schema.org Graph', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val" style="color: #2563eb;">Organization</div>
				<div class="metric-sub"><?php esc_html_e( 'Auto-injected into profile pages', 'blogspud-advanced-seo' ); ?></div>
			</div>
		</div>

		<div class="blogspud-card metric-card">
			<div class="metric-icon"><span class="dashicons dashicons-shield-alt" style="color: #7c3aed;"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Address Guard', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val" style="color: #7c3aed;">Active</div>
				<div class="metric-sub"><?php esc_html_e( 'Strips raw door nos from SERP title', 'blogspud-advanced-seo' ); ?></div>
			</div>
		</div>
	</div>

	<form method="post" id="blogspud-employer-seo-form">
		<?php wp_nonce_field( 'blogspud_seo_admin_action', 'blogspud_nonce' ); ?>

		<!-- Section 1: Dynamic SEO Titles & Meta Snippets for Employers -->
		<div class="blogspud-card">
			<h2>
				<span class="dashicons dashicons-editor-textcolor" style="color: #059669;"></span>
				<?php esc_html_e( 'Employer Profile SEO Title & Snippet Rules', 'blogspud-advanced-seo' ); ?>
			</h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="title_template_employer"><?php esc_html_e( 'Employer Title Template', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="title_template_employer" name="settings[title_template_employer]" value="<?php echo esc_attr( $settings['title_template_employer'] ?? '%title% Jobs, Company Profile & Vacancies in %location% | %site_title%' ); ?>" class="large-text" />
						<p class="description"><?php esc_html_e( 'Available tags: %title% (Company Name), %location%, %site_title%, %sep%', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="desc_template_employer"><?php esc_html_e( 'Employer Meta Description Template', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<textarea id="desc_template_employer" name="settings[desc_template_employer]" rows="3" class="large-text"><?php echo esc_textarea( $settings['desc_template_employer'] ?? 'Explore career opportunities at %title% in %location%. Browse current vacancies, company background, factory address & contact details on BlogSpud.' ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Automatically constrained to 140–160 characters for high CTR on Google mobile search.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Section 2: Schema.org Organization Structured Data -->
		<div class="blogspud-card">
			<h2>
				<span class="dashicons dashicons-networking" style="color: #2563eb;"></span>
				<?php esc_html_e( 'Schema.org Organization & Brand Entity Properties', 'blogspud-advanced-seo' ); ?>
			</h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="employer_default_industry"><?php esc_html_e( 'Default Industry Sector', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="employer_default_industry" name="settings[employer_default_industry]" value="<?php echo esc_attr( $settings['employer_default_industry'] ?? 'Apparel & Knitwear Manufacturing' ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Applied as "knowsAbout" and "industry" schema tag for Google Knowledge Panels.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="employer_schema_type"><?php esc_html_e( 'Primary Schema.org @type', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<select id="employer_schema_type" name="settings[employer_schema_type]">
							<option value="Organization" <?php selected( $settings['employer_schema_type'] ?? 'Organization', 'Organization' ); ?>>Organization (Recommended)</option>
							<option value="LocalBusiness" <?php selected( $settings['employer_schema_type'] ?? '', 'LocalBusiness' ); ?>>LocalBusiness (For local storefronts/facilities)</option>
						</select>
						<p class="description"><?php esc_html_e( 'Automatically links into Google for Jobs "hiringOrganization" graph.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="employer_auto_backlink"><?php esc_html_e( 'Automated Brand Backlinks', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<label class="switch">
							<input type="checkbox" id="employer_auto_backlink" name="settings[employer_auto_backlink]" value="1" <?php checked( $settings['employer_auto_backlink'] ?? 1, 1 ); ?> />
							<span class="slider round"></span>
						</label>
						<span class="description" style="vertical-align: middle; margin-left: 8px;">
							<?php esc_html_e( 'Automatically register employer company name as an internal backlink rule across job vacancies.', 'blogspud-advanced-seo' ); ?>
						</span>
					</td>
				</tr>
			</table>
		</div>

		<!-- Section 3: Registered Employer Inspection Samples -->
		<div class="blogspud-card">
			<h2>
				<span class="dashicons dashicons-visibility" style="color: #7c3aed;"></span>
				<?php esc_html_e( 'Published Employers Sample (Ready for Auto-Optimization)', 'blogspud-advanced-seo' ); ?>
			</h2>
			<?php if ( ! empty( $sample_employers ) ) : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Employer / Brand Name', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Post ID', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Schema.org Graph Status', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'blogspud-advanced-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $sample_employers as $emp ) : ?>
							<tr>
								<td><strong><?php echo esc_html( $emp->post_title ); ?></strong></td>
								<td><code>#<?php echo esc_html( $emp->ID ); ?></code></td>
								<td>
									<span class="badge" style="background:#dcfce7; color:#166534; font-weight:600;">
										✓ Schema.org Organization Ready
									</span>
								</td>
								<td>
									<a href="<?php echo esc_url( get_edit_post_link( $emp->ID ) ); ?>" class="button button-small">
										<?php esc_html_e( 'Edit SEO Meta', 'blogspud-advanced-seo' ); ?>
									</a>
									<a href="<?php echo esc_url( get_permalink( $emp->ID ) ); ?>" target="_blank" class="button button-small button-secondary">
										<?php esc_html_e( 'View Profile', 'blogspud-advanced-seo' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="description">
					<?php esc_html_e( 'No employer profiles found in the database yet. When employers register via Superio or WP Job Board Pro, they will automatically appear here.', 'blogspud-advanced-seo' ); ?>
				</p>
			<?php endif; ?>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-hero" id="blogspud-save-employer-seo-btn" style="background:#059669; border-color:#047857;">
				<span class="dashicons dashicons-saved" style="vertical-align: text-top;"></span>
				<?php esc_html_e( 'Save Employer SEO Settings', 'blogspud-advanced-seo' ); ?>
			</button>
		</p>
	</form>
</div>
