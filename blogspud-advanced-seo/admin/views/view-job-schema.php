<?php
/**
 * Job SEO & Schema Configuration View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

use BlogSpud\AdvancedSEO\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings = Settings::get_all();
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'Job SEO & Schema.org Controller', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Tailored for WP Job Board Pro, Superio Theme, and Google for Jobs Indexing', 'blogspud-advanced-seo' ); ?></p>
		</div>
	</div>

	<form method="post" id="blogspud-job-schema-form">
		<?php wp_nonce_field( 'blogspud_seo_admin_action', 'blogspud_nonce' ); ?>

		<!-- WP Job Board Pro Auto Integration Status -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'WP Job Board Pro Compatibility Engine', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="auto_job_seo"><?php esc_html_e( 'Automatic Job SEO Generation', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<label class="switch">
							<input type="checkbox" id="auto_job_seo" name="settings[auto_job_seo]" value="1" <?php checked( $settings['auto_job_seo'], 1 ); ?> />
							<span class="slider round"></span>
						</label>
						<p class="description"><?php esc_html_e( 'When a new job is published via admin, frontend submission, or n8n, automatically generate SEO title, meta description, and JobPosting schema.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="auto_job_overwrite"><?php esc_html_e( 'Overwrite Manually Edited Job SEO', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="checkbox" id="auto_job_overwrite" name="settings[auto_job_overwrite]" value="1" <?php checked( $settings['auto_job_overwrite'], 1 ); ?> />
						<span class="description"><?php esc_html_e( 'Keep unchecked to ensure user-customized meta is never lost during updates.', 'blogspud-advanced-seo' ); ?></span>
					</td>
				</tr>
			</table>
		</div>

		<!-- Schema.org JobPosting Controls -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-media-code"></span> <?php esc_html_e( 'Google for Jobs Schema.org Rules', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="job_default_valid_days"><?php esc_html_e( 'Default Expiry (validThrough Days)', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="number" id="job_default_valid_days" name="settings[job_default_valid_days]" value="<?php echo esc_attr( $settings['job_default_valid_days'] ); ?>" min="1" max="365" class="small-text" />
						<span class="description"><?php esc_html_e( 'Days until job expires if no specific expiration date was provided.', 'blogspud-advanced-seo' ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="job_expiry_action"><?php esc_html_e( 'Expired Job Indexing Action', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<select id="job_expiry_action" name="settings[job_expiry_action]">
							<option value="noindex" <?php selected( $settings['job_expiry_action'], 'noindex' ); ?>><?php esc_html_e( 'Apply noindex, keep page accessible with Expired Notice', 'blogspud-advanced-seo' ); ?></option>
							<option value="keep_indexed" <?php selected( $settings['job_expiry_action'], 'keep_indexed' ); ?>><?php esc_html_e( 'Keep indexed for historical salary and career trends', 'blogspud-advanced-seo' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Never automatically redirect every expired job to the homepage (per Google Webmaster Guidelines).', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Employer Fallback -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-building"></span> <?php esc_html_e( 'Hiring Organization & Publisher Fallback', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="site_brand_name"><?php esc_html_e( 'Site Brand / Portal Name', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="site_brand_name" name="settings[site_brand_name]" value="<?php echo esc_attr( $settings['site_brand_name'] ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="schema_org_name"><?php esc_html_e( 'Organization Schema Fallback Name', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="schema_org_name" name="settings[schema_org_name]" value="<?php echo esc_attr( $settings['schema_org_name'] ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Used when an employer name is withheld in confidential job listings.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-hero" id="blogspud-save-job-schema-btn"><?php esc_html_e( 'Save Job Schema Configuration', 'blogspud-advanced-seo' ); ?></button>
		</p>
	</form>
</div>
