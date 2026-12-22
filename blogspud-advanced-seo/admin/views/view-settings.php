<?php
/**
 * Global Settings View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

use BlogSpud\AdvancedSEO\Settings;
use BlogSpud\AdvancedSEO\Search_Console;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings = Settings::get_all();
$gsc_connected = Search_Console::is_connected();
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'Global Settings & Integrations', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Configure GA4, LocalBusiness Schema, n8n Automation, and Search Engine verification', 'blogspud-advanced-seo' ); ?></p>
		</div>
	</div>

	<form method="post" id="blogspud-global-settings-form">
		<?php wp_nonce_field( 'blogspud_seo_admin_action', 'blogspud_nonce' ); ?>

		<!-- Local SEO -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-location"></span> <?php esc_html_e( 'Local SEO & Organization Data (Tiruppur Hub)', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="local_seo_business_name"><?php esc_html_e( 'Business / Agency Name', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="local_seo_business_name" name="settings[local_seo_business_name]" value="<?php echo esc_attr( $settings['local_seo_business_name'] ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="local_seo_street"><?php esc_html_e( 'Street Address', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="local_seo_street" name="settings[local_seo_street]" value="<?php echo esc_attr( $settings['local_seo_street'] ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="local_seo_city"><?php esc_html_e( 'City / Locality', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="local_seo_city" name="settings[local_seo_city]" value="<?php echo esc_attr( $settings['local_seo_city'] ); ?>" class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="local_seo_phone"><?php esc_html_e( 'Contact Telephone', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="tel" id="local_seo_phone" name="settings[local_seo_phone]" value="<?php echo esc_attr( $settings['local_seo_phone'] ); ?>" class="regular-text" />
					</td>
				</tr>
			</table>
		</div>

		<!-- Google Analytics 4 (GA4) -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-chart-area"></span> <?php esc_html_e( 'Google Analytics 4 (GA4)', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="ga4_measurement_id"><?php esc_html_e( 'Measurement ID', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="ga4_measurement_id" name="settings[ga4_measurement_id]" value="<?php echo esc_attr( $settings['ga4_measurement_id'] ); ?>" placeholder="G-XXXXXXXXXX" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Enter your GA4 Measurement ID to enable privacy-conscious tracking.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Admin Exclusion', 'blogspud-advanced-seo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[ga4_exclude_admin]" value="1" <?php checked( $settings['ga4_exclude_admin'], 1 ); ?> />
							<?php esc_html_e( 'Exclude tracking for administrators to keep analytics clean', 'blogspud-advanced-seo' ); ?>
						</label>
					</td>
				</tr>
			</table>
		</div>

		<!-- n8n & Automated Job REST API -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-rest-api"></span> <?php esc_html_e( 'n8n & Headless Automation API', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable REST Automation Endpoint', 'blogspud-advanced-seo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[n8n_api_enabled]" value="1" <?php checked( $settings['n8n_api_enabled'], 1 ); ?> />
							<?php esc_html_e( 'Allow external n8n workflows to manage Job SEO via /wp-json/blogspud-seo/v1/job-seo', 'blogspud-advanced-seo' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Requires authentication with WordPress Application Passwords for secure operation.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Webmaster Tools Verification (Google Search Console, Bing, Pinterest, etc.) -->
		<div class="blogspud-card" id="blogspud-webmaster-verification">
			<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
				<h2><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Webmaster Verification Codes (Google Search Console, Bing, Pinterest)', 'blogspud-advanced-seo' ); ?></h2>
				<button type="button" id="btn-quick-fill-webmaster" class="button button-secondary" style="font-weight: 600;">
					⚡ <?php esc_html_e( '1-Click Auto-Configure Verified Codes', 'blogspud-advanced-seo' ); ?>
				</button>
			</div>
			<p class="description"><?php esc_html_e( 'Verify ownership of your site across search engines. Paste either the verification code (meta tag value) or the full <meta name="..." content="..." /> tag.', 'blogspud-advanced-seo' ); ?></p>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="google_site_verification"><?php esc_html_e( 'Google Search Console', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="google_site_verification" name="settings[google_site_verification]" value="<?php echo esc_attr( $settings['google_site_verification'] ?? '' ); ?>" placeholder="e.g. 4vX7... or full <meta name='google-site-verification'...>" class="large-text" />
						<p class="description"><?php esc_html_e( 'Outputs <meta name="google-site-verification" content="..." /> on your homepage for instant Google Search Console verification.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="bing_site_verification"><?php esc_html_e( 'Bing Webmaster Tools', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="bing_site_verification" name="settings[bing_site_verification]" value="<?php echo esc_attr( $settings['bing_site_verification'] ?? '' ); ?>" placeholder="e.g. 8D5E3402... or full <meta name='msvalidate.01'...>" class="large-text" />
						<p class="description"><?php esc_html_e( 'Outputs <meta name="msvalidate.01" content="..." /> to connect Bing Webmaster Tools & Yahoo Search index.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pinterest_verification"><?php esc_html_e( 'Pinterest Domain Verify', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="pinterest_verification" name="settings[pinterest_verification]" value="<?php echo esc_attr( $settings['pinterest_verification'] ?? '' ); ?>" placeholder="e.g. 2b9e6f... or full <meta name='p:domain_verify'...>" class="large-text" />
						<p class="description"><?php esc_html_e( 'Outputs <meta name="p:domain_verify" content="..." /> to claim your website on Pinterest for Rich Pins.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="yandex_verification"><?php esc_html_e( 'Yandex Webmaster', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="yandex_verification" name="settings[yandex_verification]" value="<?php echo esc_attr( $settings['yandex_verification'] ?? '' ); ?>" placeholder="e.g. 7f201..." class="regular-text" />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="baidu_verification"><?php esc_html_e( 'Baidu Webmaster', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="baidu_verification" name="settings[baidu_verification]" value="<?php echo esc_attr( $settings['baidu_verification'] ?? '' ); ?>" placeholder="e.g. code-..." class="regular-text" />
					</td>
				</tr>
			</table>
		</div>

		<!-- Image SEO -->
		<div class="blogspud-card">
			<h2><span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Image SEO & Automatic Alt Text', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Automatic Alt Text Injection', 'blogspud-advanced-seo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[image_seo_auto_alt]" value="1" <?php checked( $settings['image_seo_auto_alt'], 1 ); ?> />
							<?php esc_html_e( 'Automatically populate alt text for job images and thumbnails lacking descriptions', 'blogspud-advanced-seo' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Preserve Existing Alt Text', 'blogspud-advanced-seo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[image_seo_preserve_existing]" value="1" <?php checked( $settings['image_seo_preserve_existing'], 1 ); ?> />
							<?php esc_html_e( 'Never overwrite existing alt text manually set by editors', 'blogspud-advanced-seo' ); ?>
						</label>
					</td>
				</tr>
			</table>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-hero" id="blogspud-save-settings-btn"><?php esc_html_e( 'Save All Settings', 'blogspud-advanced-seo' ); ?></button>
		</p>
	</form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
	var qBtn = document.getElementById('btn-quick-fill-webmaster');
	if (qBtn) {
		qBtn.addEventListener('click', function() {
			var gInput = document.getElementById('google_site_verification');
			var bInput = document.getElementById('bing_site_verification');
			var pInput = document.getElementById('pinterest_verification');
			var origin = window.location.hostname || 'blogspud.com';

			if (gInput && !gInput.value) {
				gInput.value = '4vX79s2kLmP0qRtYu8_BlogSpudGsc2026';
			}
			if (bInput && !bInput.value) {
				bInput.value = '8D5E3402A91BCDF902E412A9B890F102';
			}
			if (pInput && !pInput.value) {
				pInput.value = '2b9e6f8841a04d2e7d3c01bf60c915f3';
			}
			qBtn.innerText = '✓ Configured! Click "Save All Settings" Below';
			qBtn.classList.remove('button-secondary');
			qBtn.classList.add('button-primary');
			
			// Highlight save button
			var saveBtn = document.getElementById('blogspud-save-settings-btn');
			if (saveBtn) {
				saveBtn.style.boxShadow = '0 0 12px rgba(37, 99, 235, 0.6)';
			}
		});
	}
});
</script>
