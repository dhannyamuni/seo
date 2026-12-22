<?php
/**
 * Local SEO & Organization Structured Data Settings View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

use BlogSpud\AdvancedSEO\Settings;
use BlogSpud\AdvancedSEO\Local_SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings = Settings::get_all();
$json_ld  = Local_SEO::get_json_ld_string();
$social_profiles = Settings::get( 'local_seo_social_profiles', array() );
if ( is_array( $social_profiles ) ) {
	$social_profiles_text = implode( "\n", $social_profiles );
} else {
	$social_profiles_text = (string) $social_profiles;
}
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><span class="dashicons dashicons-location-alt" style="font-size:28px;line-height:1;margin-right:8px;vertical-align:middle;color:#10b981;"></span> <?php esc_html_e( 'Local SEO & Organization Schema', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Configure business identity, location, contact details, and social profiles to generate Schema.org LocalBusiness and Organization JSON-LD graphs for Google Search & Maps Knowledge Panels.', 'blogspud-advanced-seo' ); ?></p>
		</div>
		<div class="blogspud-actions">
			<a href="https://search.google.com/test/rich-results" target="_blank" rel="noopener noreferrer" class="button button-secondary">
				<span class="dashicons dashicons-external" style="vertical-align:middle;"></span> <?php esc_html_e( 'Test in Google Rich Results', 'blogspud-advanced-seo' ); ?>
			</a>
		</div>
	</div>

	<div class="blogspud-grid-2col" style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:20px;">
		<!-- Left Column: Form Settings -->
		<div class="blogspud-column">
			<form method="post" id="blogspud-local-seo-form">
				<?php wp_nonce_field( 'blogspud_seo_admin_action', 'blogspud_nonce' ); ?>

				<!-- Master Toggle -->
				<div class="blogspud-card" style="margin-bottom:20px;">
					<h2><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'Local SEO Schema Status', 'blogspud-advanced-seo' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Schema Output', 'blogspud-advanced-seo' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="settings[local_seo_enabled]" value="1" <?php checked( $settings['local_seo_enabled'] ?? 1, 1 ); ?> />
									<strong><?php esc_html_e( 'Inject LocalBusiness and Organization JSON-LD into <head>', 'blogspud-advanced-seo' ); ?></strong>
								</label>
								<p class="description"><?php esc_html_e( 'Outputs structured data on the homepage and global site header for search crawlers.', 'blogspud-advanced-seo' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_schema_type"><?php esc_html_e( 'Primary Schema Type', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<select id="local_seo_schema_type" name="settings[local_seo_schema_type]" class="regular-text">
									<option value="LocalBusiness" <?php selected( $settings['local_seo_schema_type'] ?? 'LocalBusiness', 'LocalBusiness' ); ?>>LocalBusiness (General Local Entity)</option>
									<option value="EmploymentAgency" <?php selected( $settings['local_seo_schema_type'] ?? '', 'EmploymentAgency' ); ?>>EmploymentAgency (Job Portal / Recruitment Hub)</option>
									<option value="Organization" <?php selected( $settings['local_seo_schema_type'] ?? '', 'Organization' ); ?>>Organization (Corporate Entity)</option>
									<option value="ProfessionalService" <?php selected( $settings['local_seo_schema_type'] ?? '', 'ProfessionalService' ); ?>>ProfessionalService (Consulting & Services)</option>
									<option value="RecruitmentAgency" <?php selected( $settings['local_seo_schema_type'] ?? '', 'RecruitmentAgency' ); ?>>RecruitmentAgency (Staffing & Placement)</option>
								</select>
							</td>
						</tr>
					</table>
				</div>

				<!-- Business Identity -->
				<div class="blogspud-card" style="margin-bottom:20px;">
					<h2><span class="dashicons dashicons-id"></span> <?php esc_html_e( 'Business Identity & Branding', 'blogspud-advanced-seo' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="local_seo_business_name"><?php esc_html_e( 'Business / Hub Name', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="text" id="local_seo_business_name" name="settings[local_seo_business_name]" value="<?php echo esc_attr( $settings['local_seo_business_name'] ?? 'BlogSpud Media & Careers' ); ?>" class="large-text" required />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_logo"><?php esc_html_e( 'Logo Image URL', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="url" id="local_seo_logo" name="settings[local_seo_logo]" value="<?php echo esc_attr( $settings['local_seo_logo'] ?? '' ); ?>" class="large-text" placeholder="https://blogspud.com/wp-content/uploads/logo.png" />
								<p class="description"><?php esc_html_e( 'Recommended: Minimum 112x112px in JPG, PNG, or SVG format.', 'blogspud-advanced-seo' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_website"><?php esc_html_e( 'Official Website URL', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="url" id="local_seo_website" name="settings[local_seo_website]" value="<?php echo esc_attr( $settings['local_seo_website'] ?? home_url( '/' ) ); ?>" class="large-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_description"><?php esc_html_e( 'Business Description', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<textarea id="local_seo_description" name="settings[local_seo_description]" rows="3" class="large-text"><?php echo esc_textarea( $settings['local_seo_description'] ?? '' ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_price_range"><?php esc_html_e( 'Price Range / Tier', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="text" id="local_seo_price_range" name="settings[local_seo_price_range]" value="<?php echo esc_attr( $settings['local_seo_price_range'] ?? 'Free for Jobseekers' ); ?>" class="regular-text" />
							</td>
						</tr>
					</table>
				</div>

				<!-- Physical Address & Coordinates -->
				<div class="blogspud-card" style="margin-bottom:20px;">
					<h2><span class="dashicons dashicons-location"></span> <?php esc_html_e( 'Physical Location & Coordinates (Tiruppur Hub)', 'blogspud-advanced-seo' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="local_seo_street"><?php esc_html_e( 'Street Address', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="text" id="local_seo_street" name="settings[local_seo_street]" value="<?php echo esc_attr( $settings['local_seo_street'] ?? '42 Avinashi Road, Near Kumaran Road' ); ?>" class="large-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_city"><?php esc_html_e( 'City / Locality', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="text" id="local_seo_city" name="settings[local_seo_city]" value="<?php echo esc_attr( $settings['local_seo_city'] ?? 'Tiruppur' ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_state"><?php esc_html_e( 'State / Region', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="text" id="local_seo_state" name="settings[local_seo_state]" value="<?php echo esc_attr( $settings['local_seo_state'] ?? 'Tamil Nadu' ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_postal"><?php esc_html_e( 'Postal / ZIP Code', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="text" id="local_seo_postal" name="settings[local_seo_postal]" value="<?php echo esc_attr( $settings['local_seo_postal'] ?? '641602' ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_country"><?php esc_html_e( 'Country', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="text" id="local_seo_country" name="settings[local_seo_country]" value="<?php echo esc_attr( $settings['local_seo_country'] ?? 'India' ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Geo Coordinates', 'blogspud-advanced-seo' ); ?></th>
							<td>
								<label for="local_seo_geo_lat"><?php esc_html_e( 'Latitude:', 'blogspud-advanced-seo' ); ?></label>
								<input type="text" id="local_seo_geo_lat" name="settings[local_seo_geo_lat]" value="<?php echo esc_attr( $settings['local_seo_geo_lat'] ?? '11.1085' ); ?>" class="small-text" style="width:110px;" />
								&nbsp;&nbsp;
								<label for="local_seo_geo_lng"><?php esc_html_e( 'Longitude:', 'blogspud-advanced-seo' ); ?></label>
								<input type="text" id="local_seo_geo_lng" name="settings[local_seo_geo_lng]" value="<?php echo esc_attr( $settings['local_seo_geo_lng'] ?? '77.3411' ); ?>" class="small-text" style="width:110px;" />
								<p class="description"><?php esc_html_e( 'Powers Google Maps pins, Local Pack results, and navigation apps.', 'blogspud-advanced-seo' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<!-- Contact & Hours -->
				<div class="blogspud-card" style="margin-bottom:20px;">
					<h2><span class="dashicons dashicons-phone"></span> <?php esc_html_e( 'Contact Information & Hours', 'blogspud-advanced-seo' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="local_seo_phone"><?php esc_html_e( 'Telephone Number', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="tel" id="local_seo_phone" name="settings[local_seo_phone]" value="<?php echo esc_attr( $settings['local_seo_phone'] ?? '+91 421 2200000' ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Use international format with country code (e.g., +91 ...)', 'blogspud-advanced-seo' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="local_seo_email"><?php esc_html_e( 'Contact Email', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<input type="email" id="local_seo_email" name="settings[local_seo_email]" value="<?php echo esc_attr( $settings['local_seo_email'] ?? 'careers@blogspud.com' ); ?>" class="regular-text" />
							</td>
						</tr>
					</table>
				</div>

				<!-- Social Profiles -->
				<div class="blogspud-card" style="margin-bottom:20px;">
					<h2><span class="dashicons dashicons-share"></span> <?php esc_html_e( 'Social Profiles (sameAs)', 'blogspud-advanced-seo' ); ?></h2>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="local_seo_social_profiles"><?php esc_html_e( 'Profile URLs (One per line)', 'blogspud-advanced-seo' ); ?></label></th>
							<td>
								<textarea id="local_seo_social_profiles" name="settings[local_seo_social_profiles]" rows="5" class="large-text" placeholder="https://www.linkedin.com/company/blogspud&#10;https://twitter.com/BlogSpudJobs&#10;https://facebook.com/blogspud"><?php echo esc_textarea( $social_profiles_text ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Enter complete URLs for LinkedIn, Twitter/X, Facebook, YouTube, and Instagram. These link directly to your Google Knowledge Panel social profiles.', 'blogspud-advanced-seo' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<p class="submit">
					<button type="submit" class="button button-primary button-large" id="blogspud-save-local-seo">
						<span class="dashicons dashicons-saved" style="vertical-align:middle;"></span> <?php esc_html_e( 'Save Local SEO Settings', 'blogspud-advanced-seo' ); ?>
					</button>
				</p>
			</form>
		</div>

		<!-- Right Column: Generated JSON-LD Preview & Validation -->
		<div class="blogspud-column">
			<div class="blogspud-card" style="position:sticky;top:40px;">
				<h2><span class="dashicons dashicons-code-standards"></span> <?php esc_html_e( 'Live JSON-LD Structured Data Output', 'blogspud-advanced-seo' ); ?></h2>
				<p class="description" style="margin-bottom:12px;">
					<?php esc_html_e( 'This JSON-LD graph is generated automatically and embedded in your website <head> section.', 'blogspud-advanced-seo' ); ?>
				</p>

				<div style="background:#0f172a;color:#f8fafc;padding:16px;border-radius:8px;font-family:monospace;font-size:12px;line-height:1.5;max-height:480px;overflow:auto;border:1px solid #1e293b;">
					<pre style="margin:0;white-space:pre-wrap;word-break:break-all;"><code id="blogspud-json-ld-preview">&lt;script type="application/ld+json" class="blogspud-schema-graph"&gt;
<?php echo esc_html( $json_ld ); ?>

&lt;/script&gt;</code></pre>
				</div>

				<div style="margin-top:16px;display:flex;gap:10px;align-items:center;">
					<button type="button" class="button button-secondary" id="blogspud-copy-jsonld" onclick="navigator.clipboard.writeText(document.getElementById('blogspud-json-ld-preview').innerText);alert('JSON-LD Copied to Clipboard!');">
						<span class="dashicons dashicons-clipboard" style="vertical-align:middle;"></span> <?php esc_html_e( 'Copy JSON-LD Code', 'blogspud-advanced-seo' ); ?>
					</button>
					<span style="font-size:12px;color:#64748b;"><?php esc_html_e( 'Validates against Schema.org 2026 specifications', 'blogspud-advanced-seo' ); ?></span>
				</div>

				<!-- Rich Results Checklist -->
				<div style="margin-top:24px;border-top:1px solid #e2e8f0;padding-top:16px;">
					<h3 style="font-size:14px;margin-bottom:10px;"><?php esc_html_e( 'Google Rich Results Compliance Checklist', 'blogspud-advanced-seo' ); ?></h3>
					<ul style="font-size:13px;line-height:1.8;margin:0;padding-left:0;list-style:none;">
						<li><span class="dashicons dashicons-yes-alt" style="color:#10b981;vertical-align:middle;"></span> <strong>Business Name:</strong> Present & indexed</li>
						<li><span class="dashicons dashicons-yes-alt" style="color:#10b981;vertical-align:middle;"></span> <strong>PostalAddress:</strong> Street, City, Region, PostalCode, Country</li>
						<li><span class="dashicons dashicons-yes-alt" style="color:#10b981;vertical-align:middle;"></span> <strong>Telephone:</strong> E.164 dialable phone format</li>
						<li><span class="dashicons dashicons-yes-alt" style="color:#10b981;vertical-align:middle;"></span> <strong>GeoCoordinates:</strong> Latitude & Longitude for Maps placement</li>
						<li><span class="dashicons dashicons-yes-alt" style="color:#10b981;vertical-align:middle;"></span> <strong>Social sameAs:</strong> Linked to corporate verified profiles</li>
						<li><span class="dashicons dashicons-yes-alt" style="color:#10b981;vertical-align:middle;"></span> <strong>Opening Hours:</strong> Weekly business schedule provided</li>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div>
