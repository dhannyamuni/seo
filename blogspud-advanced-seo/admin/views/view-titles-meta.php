<?php
/**
 * Titles & Meta View.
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
			<h1><?php esc_html_e( 'Titles & Meta Template System', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Configure dynamic title and meta description templates with full variable replacement across BlogSpud', 'blogspud-advanced-seo' ); ?></p>
		</div>
	</div>

	<form method="post" id="blogspud-titles-form">
		<?php wp_nonce_field( 'blogspud_seo_admin_action', 'blogspud_nonce' ); ?>

		<!-- Variable Cheatsheet -->
		<div class="blogspud-card blogspud-notice-info">
			<h3><span class="dashicons dashicons-editor-code"></span> <?php esc_html_e( 'Supported Dynamic Variables', 'blogspud-advanced-seo' ); ?></h3>
			<div class="variable-chips">
				<code>%title%</code>
				<code>%site_title%</code>
				<code>%location%</code>
				<code>%category%</code>
				<code>%author%</code>
				<code>%date%</code>
				<code>%excerpt%</code>
				<code>%focus_keyword%</code>
				<code>%sep%</code>
			</div>
			<p class="description"><?php esc_html_e( 'Example: "%title% Jobs in %location% | BlogSpud" dynamically generates "Garment Merchandiser Jobs in Tiruppur | BlogSpud"', 'blogspud-advanced-seo' ); ?></p>
		</div>

		<!-- Job Listings Template (WP Job Board Pro) -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Job Listings SEO Template (Primary)', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="title_template_job"><?php esc_html_e( 'Job SEO Title Template', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="title_template_job" name="settings[title_template_job]" value="<?php echo esc_attr( $settings['title_template_job'] ); ?>" class="large-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="desc_template_job"><?php esc_html_e( 'Job Meta Description Template', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<textarea id="desc_template_job" name="settings[desc_template_job]" rows="3" class="large-text"><?php echo esc_textarea( $settings['desc_template_job'] ); ?></textarea>
					</td>
				</tr>
			</table>
		</div>

		<!-- Job Taxonomies (Categories & Locations) -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Job Taxonomies & Hub Landing Pages', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="title_template_job_location"><?php esc_html_e( 'Job Location Title Template', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="title_template_job_location" name="settings[title_template_job_location]" value="<?php echo esc_attr( $settings['title_template_job_location'] ); ?>" class="large-text" />
						<p class="description"><?php esc_html_e( 'Used for Tiruppur, Coimbatore, Chennai, Erode job archives.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="desc_template_job_location"><?php esc_html_e( 'Job Location Meta Description', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<textarea id="desc_template_job_location" name="settings[desc_template_job_location]" rows="2" class="large-text"><?php echo esc_textarea( $settings['desc_template_job_location'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="title_template_job_category"><?php esc_html_e( 'Job Category Title Template', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="title_template_job_category" name="settings[title_template_job_category]" value="<?php echo esc_attr( $settings['title_template_job_category'] ); ?>" class="large-text" />
					</td>
				</tr>
			</table>
		</div>

		<!-- Global Site Defaults -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Global & Standard Post Types', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="title_separator"><?php esc_html_e( 'Title Separator', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="title_separator" name="settings[title_separator]" value="<?php echo esc_attr( $settings['title_separator'] ); ?>" class="small-text" />
						<span class="description"><?php esc_html_e( 'Default is "|" or "-".', 'blogspud-advanced-seo' ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="title_template_home"><?php esc_html_e( 'Homepage SEO Title', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="title_template_home" name="settings[title_template_home]" value="<?php echo esc_attr( $settings['title_template_home'] ); ?>" class="large-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="desc_template_home"><?php esc_html_e( 'Homepage Meta Description', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<textarea id="desc_template_home" name="settings[desc_template_home]" rows="2" class="large-text"><?php echo esc_textarea( $settings['desc_template_home'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="robots_default_index"><?php esc_html_e( 'Default Robots Tag', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<select id="robots_default_index" name="settings[robots_default_index]">
							<option value="index" <?php selected( $settings['robots_default_index'], 'index' ); ?>>index</option>
							<option value="noindex" <?php selected( $settings['robots_default_index'], 'noindex' ); ?>>noindex</option>
						</select>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-hero" id="blogspud-save-titles-btn"><?php esc_html_e( 'Save Titles & Meta Settings', 'blogspud-advanced-seo' ); ?></button>
		</p>
	</form>
</div>
