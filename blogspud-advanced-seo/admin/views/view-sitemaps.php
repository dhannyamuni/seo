<?php
/**
 * Sitemaps Configuration View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

use BlogSpud\AdvancedSEO\Settings;
use BlogSpud\AdvancedSEO\Conflict_Detector;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings             = Settings::get_all();
$sitemap_url          = home_url( '/sitemap_index.xml' );
$wp_sitemap_url       = home_url( '/wp-sitemap.xml' );
$rm_active            = Conflict_Detector::is_rank_math_active();
$rm_sitemap_active    = Conflict_Detector::is_rank_math_sitemap_module_active();
$blogspud_owns_xml    = ! empty( $settings['sitemap_enabled'] ) && Conflict_Detector::should_output_sitemaps();
$nginx_snippet        = "# CloudPanel -> Sites -> Manage -> Vhost Editor (inside server { })\n"
	. "# Required only if static .xml rules bypass WordPress try_files:\n"
	. "rewrite ^/sitemap_index\\.xml$ /index.php?blogspud_sitemap=index last;\n"
	. "rewrite ^/sitemap\\.xml$ /index.php?blogspud_sitemap=index last;\n"
	. "rewrite ^/([a-z0-9_-]+)-sitemap\\.xml$ /index.php?blogspud_sitemap=\$1 last;";
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'XML Sitemaps Architecture', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Search-engine compliant XML sitemaps with automatic sub-sitemaps for jobs, locations, and media', 'blogspud-advanced-seo' ); ?></p>
		</div>
		<div style="display: flex; gap: 8px; flex-wrap: wrap;">
			<a href="<?php echo esc_url( $wp_sitemap_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">
				<span class="dashicons dashicons-wordpress"></span> <?php esc_html_e( 'Open WP Core Sitemap', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( $sitemap_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
				<span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Open Sitemap Index', 'blogspud-advanced-seo' ); ?>
			</a>
		</div>
	</div>

	<!-- Live Sitemap Ownership Status -->
	<div class="blogspud-card" style="border-left: 4px solid <?php echo $blogspud_owns_xml ? '#10b981' : '#2563eb'; ?>; margin-bottom: 18px;">
		<h2 style="margin-top: 0;">
			<?php
			if ( $rm_active && $rm_sitemap_active ) {
				esc_html_e( 'Active Owner: Rank Math Sitemap Module', 'blogspud-advanced-seo' );
			} elseif ( $rm_active && ! $rm_sitemap_active && $blogspud_owns_xml ) {
				esc_html_e( 'Active Owner: BlogSpud Advanced SEO Pro (Rank Math Sitemap Module is OFF)', 'blogspud-advanced-seo' );
			} elseif ( $blogspud_owns_xml ) {
				esc_html_e( 'Active Owner: BlogSpud Advanced SEO Pro', 'blogspud-advanced-seo' );
			} else {
				esc_html_e( 'Active Owner: Disabled / Deferred', 'blogspud-advanced-seo' );
			}
			?>
		</h2>
		<p class="description" style="margin: 4px 0 0;">
			<?php
			if ( $rm_active && $rm_sitemap_active ) {
				esc_html_e( 'Rank Math\'s Sitemap module is currently enabled, so BlogSpud does not register competing sitemap rewrite rules, query vars, or handlers. WordPress core /wp-sitemap.xml remains untouched.', 'blogspud-advanced-seo' );
			} elseif ( $rm_active && ! $rm_sitemap_active && $blogspud_owns_xml ) {
				esc_html_e( 'Rank Math is installed with its Sitemap module turned OFF. BlogSpud automatically owns /sitemap_index.xml and child sitemaps to prevent 404 errors while leaving WordPress core /wp-sitemap.xml untouched.', 'blogspud-advanced-seo' );
			} elseif ( $blogspud_owns_xml ) {
				esc_html_e( 'BlogSpud registers /sitemap_index.xml, /sitemap.xml, and child sitemaps cleanly without interfering with WordPress core /wp-sitemap.xml.', 'blogspud-advanced-seo' );
			} else {
				esc_html_e( 'BlogSpud XML sitemaps are disabled or deferred to another active SEO plugin.', 'blogspud-advanced-seo' );
			}
			?>
		</p>
	</div>

	<form method="post" id="blogspud-sitemaps-form">
		<?php wp_nonce_field( 'blogspud_seo_admin_action', 'blogspud_nonce' ); ?>

		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Master Index Status', 'blogspud-advanced-seo' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="sitemap_enabled"><?php esc_html_e( 'Enable XML Sitemaps', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="checkbox" id="sitemap_enabled" name="settings[sitemap_enabled]" value="1" <?php checked( $settings['sitemap_enabled'], 1 ); ?> />
						<span class="description"><?php esc_html_e( 'Generates /sitemap_index.xml', 'blogspud-advanced-seo' ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sitemap_entries_per_page"><?php esc_html_e( 'Max URLs Per Sitemap File', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="number" id="sitemap_entries_per_page" name="settings[sitemap_entries_per_page]" value="<?php echo esc_attr( $settings['sitemap_entries_per_page'] ); ?>" min="50" max="50000" class="small-text" />
						<p class="description"><?php esc_html_e( 'Google allows up to 50,000 URLs or 50MB. 1,000 is recommended for optimal server performance.', 'blogspud-advanced-seo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sitemap_include_images"><?php esc_html_e( 'Include Image Sitemap Tags', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="checkbox" id="sitemap_include_images" name="settings[sitemap_include_images]" value="1" <?php checked( $settings['sitemap_include_images'], 1 ); ?> />
						<span class="description"><?php esc_html_e( 'Includes featured images and job banners via <image:image> tags.', 'blogspud-advanced-seo' ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="sitemap_exclude_patterns"><?php esc_html_e( 'Custom Exclude Rules', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<textarea id="sitemap_exclude_patterns" name="settings[sitemap_exclude_patterns]" rows="3" class="large-text code" placeholder="e.g. thank-you, /cart, /checkout, private-*, old-sample-job"><?php echo esc_textarea( $settings['sitemap_exclude_patterns'] ?? '' ); ?></textarea>
						<p class="description">
							<?php esc_html_e( 'Enter comma-separated or line-separated URL paths, specific post slugs, or wildcard patterns (e.g. "thank-you, private-*, test-job") to explicitly omit from all generated XML sub-sitemaps.', 'blogspud-advanced-seo' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Post Types Sitemap Toggles, Priority & Change Frequency (Rank Math Style) -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Sitemap Generator — Post Types &amp; Taxonomies', 'blogspud-advanced-seo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Select which post types to include in /sitemap_index.xml, and customize their Priority (0.1 to 1.0) and Change Frequency (hourly, daily, weekly, monthly) like Rank Math.', 'blogspud-advanced-seo' ); ?></p>
			
			<?php
			$enabled_types = (array) ( $settings['sitemap_post_types'] ?? array( 'job_listing', 'job', 'post', 'page', 'employer' ) );
			$priorities    = (array) ( $settings['sitemap_priorities'] ?? array() );
			$frequencies   = (array) ( $settings['sitemap_frequencies'] ?? array() );

			$post_type_options = array(
				'job_listing' => array(
					'label'        => __( 'Jobs (WP Job Board Pro / Superio)', 'blogspud-advanced-seo' ),
					'desc'         => __( 'Active published job openings in Tiruppur, Coimbatore & Tamil Nadu.', 'blogspud-advanced-seo' ),
					'sub'          => 'job_listing-sitemap.xml',
					'default_p'    => '0.9',
					'default_freq' => 'daily',
				),
				'post'        => array(
					'label'        => __( 'Blog Posts & Career Guides', 'blogspud-advanced-seo' ),
					'desc'         => __( 'Articles, salary surveys, interview preparation, and industry analysis.', 'blogspud-advanced-seo' ),
					'sub'          => 'post-sitemap.xml',
					'default_p'    => '0.8',
					'default_freq' => 'weekly',
				),
				'page'        => array(
					'label'        => __( 'Pages (Static & Landing)', 'blogspud-advanced-seo' ),
					'desc'         => __( 'Employer portal, About, Contact, Pricing, and legal terms pages.', 'blogspud-advanced-seo' ),
					'sub'          => 'page-sitemap.xml',
					'default_p'    => '0.6',
					'default_freq' => 'monthly',
				),
				'employer'    => array(
					'label'        => __( 'Employer Profiles & Companies', 'blogspud-advanced-seo' ),
					'desc'         => __( 'Verified export houses, garment mills, and corporate profiles.', 'blogspud-advanced-seo' ),
					'sub'          => 'employer-sitemap.xml',
					'default_p'    => '0.7',
					'default_freq' => 'weekly',
				),
				'candidate'   => array(
					'label'        => __( 'Candidate Resumes (Public Only)', 'blogspud-advanced-seo' ),
					'desc'         => __( 'Verified public job-seeker portfolios (private fields stripped).', 'blogspud-advanced-seo' ),
					'sub'          => 'candidate-sitemap.xml',
					'default_p'    => '0.5',
					'default_freq' => 'weekly',
				),
			);

			$freq_options = array(
				'always'  => __( 'Always', 'blogspud-advanced-seo' ),
				'hourly'  => __( 'Hourly', 'blogspud-advanced-seo' ),
				'daily'   => __( 'Daily', 'blogspud-advanced-seo' ),
				'weekly'  => __( 'Weekly', 'blogspud-advanced-seo' ),
				'monthly' => __( 'Monthly', 'blogspud-advanced-seo' ),
				'yearly'  => __( 'Yearly', 'blogspud-advanced-seo' ),
				'never'   => __( 'Never', 'blogspud-advanced-seo' ),
			);
			?>

			<table class="widefat striped" style="margin-top: 15px;">
				<thead>
					<tr>
						<th style="width: 50px; text-align: center;"><?php esc_html_e( 'Include', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Content Type / Sub-Sitemap', 'blogspud-advanced-seo' ); ?></th>
						<th style="width: 150px;"><?php esc_html_e( 'Priority', 'blogspud-advanced-seo' ); ?></th>
						<th style="width: 170px;"><?php esc_html_e( 'Change Frequency', 'blogspud-advanced-seo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $post_type_options as $pt_key => $pt_info ) : 
						$is_checked = in_array( $pt_key, $enabled_types, true );
						$cur_p      = $priorities[ $pt_key ] ?? $pt_info['default_p'];
						$cur_freq   = $frequencies[ $pt_key ] ?? $pt_info['default_freq'];
					?>
						<tr>
							<td style="text-align: center; vertical-align: middle;">
								<input type="checkbox" name="settings[sitemap_post_types][]" value="<?php echo esc_attr( $pt_key ); ?>" <?php checked( $is_checked ); ?> />
							</td>
							<td>
								<strong><?php echo esc_html( $pt_info['label'] ); ?></strong>
								<div style="margin-top: 2px;">
									<a href="<?php echo esc_url( home_url( '/' . $pt_info['sub'] ) ); ?>" target="_blank" style="text-decoration: none;">
										<code>/<?php echo esc_html( $pt_info['sub'] ); ?></code>
									</a>
								</div>
								<p class="description" style="margin: 3px 0 0;"><?php echo esc_html( $pt_info['desc'] ); ?></p>
							</td>
							<td style="vertical-align: middle;">
								<select name="settings[sitemap_priorities][<?php echo esc_attr( $pt_key ); ?>]" class="regular-text" style="width: 100%;">
									<?php for ( $p = 10; $p >= 1; $p-- ) : 
										$p_val = sprintf( '%.1f', $p / 10 );
									?>
										<option value="<?php echo esc_attr( $p_val ); ?>" <?php selected( $cur_p, $p_val ); ?>>
											<?php echo esc_html( $p_val ); ?><?php echo ( '1.0' === $p_val ? ' (Highest)' : ( '0.1' === $p_val ? ' (Lowest)' : '' ) ); ?>
										</option>
									<?php endfor; ?>
								</select>
							</td>
							<td style="vertical-align: middle;">
								<select name="settings[sitemap_frequencies][<?php echo esc_attr( $pt_key ); ?>]" class="regular-text" style="width: 100%;">
									<?php foreach ( $freq_options as $f_k => $f_label ) : ?>
										<option value="<?php echo esc_attr( $f_k ); ?>" <?php selected( $cur_freq, $f_k ); ?>>
											<?php echo esc_html( $f_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<!-- Manual Rebuild Sitemap Action via Secured REST API -->
		<div class="blogspud-card" style="border-left: 4px solid #10b981;">
			<h2><?php esc_html_e( 'Manual Rebuild Sitemap Action', 'blogspud-advanced-seo' ); ?></h2>
			<p><?php esc_html_e( 'Trigger an on-demand flush of all sitemap caches, regenerate sub-sitemap indexes, and refresh Google / Bing discovery metadata.', 'blogspud-advanced-seo' ); ?></p>
			
			<div style="margin: 15px 0; padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px;">
				<p style="margin: 0 0 8px;"><strong><?php esc_html_e( 'Secured REST API Endpoint:', 'blogspud-advanced-seo' ); ?></strong> <code>POST <?php echo esc_url( rest_url( 'blogspud-seo/v1/sitemap/rebuild' ) ); ?></code></p>
				<p style="margin: 0; font-size: 12px; color: #64748b;"><?php esc_html_e( 'Requires authentication with manage_options capability via WordPress REST Nonce or Application Password.', 'blogspud-advanced-seo' ); ?></p>
			</div>

			<button type="button" class="button button-secondary" id="blogspud-rebuild-sitemap-btn" data-rest-url="<?php echo esc_url( rest_url( 'blogspud-seo/v1/sitemap/rebuild' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>">
				<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Rebuild Sitemap Now', 'blogspud-advanced-seo' ); ?>
			</button>
			<span id="blogspud-rebuild-status" style="margin-left: 12px; font-weight: 500;"></span>

			<div id="blogspud-rebuild-results" style="display: none; margin-top: 15px;"></div>
		</div>

		<!-- Segmented Sub-Sitemaps Table -->
		<div class="blogspud-card">
			<h2><?php esc_html_e( 'Configured Sub-Sitemaps', 'blogspud-advanced-seo' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Sitemap Type', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Sub-Sitemap URL', 'blogspud-advanced-seo' ); ?></th>
						<th><?php esc_html_e( 'Target Content', 'blogspud-advanced-seo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><strong><?php esc_html_e( 'Job Listings', 'blogspud-advanced-seo' ); ?></strong></td>
						<td><a href="<?php echo esc_url( home_url( '/job-sitemap.xml' ) ); ?>" target="_blank"><code>/job-sitemap.xml</code></a></td>
						<td><?php esc_html_e( 'Active published job postings', 'blogspud-advanced-seo' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Job Locations', 'blogspud-advanced-seo' ); ?></strong></td>
						<td><a href="<?php echo esc_url( home_url( '/location-sitemap.xml' ) ); ?>" target="_blank"><code>/location-sitemap.xml</code></a></td>
						<td><?php esc_html_e( 'Tiruppur, Coimbatore, Chennai location archives', 'blogspud-advanced-seo' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Job Categories', 'blogspud-advanced-seo' ); ?></strong></td>
						<td><a href="<?php echo esc_url( home_url( '/category-sitemap.xml' ) ); ?>" target="_blank"><code>/category-sitemap.xml</code></a></td>
						<td><?php esc_html_e( 'Merchandiser, QC, Designer category landing pages', 'blogspud-advanced-seo' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Blog Posts', 'blogspud-advanced-seo' ); ?></strong></td>
						<td><a href="<?php echo esc_url( home_url( '/post-sitemap.xml' ) ); ?>" target="_blank"><code>/post-sitemap.xml</code></a></td>
						<td><?php esc_html_e( 'Career guide articles and salary surveys', 'blogspud-advanced-seo' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php esc_html_e( 'Pages', 'blogspud-advanced-seo' ); ?></strong></td>
						<td><a href="<?php echo esc_url( home_url( '/page-sitemap.xml' ) ); ?>" target="_blank"><code>/page-sitemap.xml</code></a></td>
						<td><?php esc_html_e( 'About, Contact, Terms, Employer Portal', 'blogspud-advanced-seo' ); ?></td>
					</tr>
				</tbody>
			</table>
		</div>

		<!-- CloudPanel / Nginx Rewrite Rules Reference -->
		<div class="blogspud-card" style="border-left: 4px solid #f59e0b;">
			<h2><?php esc_html_e( 'CloudPanel / Nginx Rewrite Rules (No .htaccess Required)', 'blogspud-advanced-seo' ); ?></h2>
			<p class="description" style="margin-bottom: 10px;">
				<?php esc_html_e( 'WordPress permalink rewrites work automatically under standard Nginx try_files ($uri $uri/ /index.php?$args). If CloudPanel or Nginx returns a 404 for /sitemap_index.xml when BlogSpud owns sitemaps, paste these rules inside the server { } block in CloudPanel -> Sites -> Manage -> Vhost Editor and save. Skip this snippet if Rank Math\'s Sitemap module is ON.', 'blogspud-advanced-seo' ); ?>
			</p>
			<pre id="blogspud-nginx-rules" style="background: #0f172a; color: #e2e8f0; padding: 14px; border-radius: 6px; overflow-x: auto; font-size: 12px; line-height: 1.5; margin: 0 0 10px;"><?php echo esc_html( $nginx_snippet ); ?></pre>
			<button type="button" class="button button-secondary" id="blogspud-copy-nginx-btn">
				<span class="dashicons dashicons-clipboard" style="vertical-align: text-top;"></span> <?php esc_html_e( 'Copy Nginx Rules', 'blogspud-advanced-seo' ); ?>
			</button>
			<span id="blogspud-copy-nginx-status" style="margin-left: 10px; font-weight: 500; color: #059669;"></span>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-hero" id="blogspud-save-sitemaps-btn"><?php esc_html_e( 'Save Sitemap Settings', 'blogspud-advanced-seo' ); ?></button>
		</p>
	</form>
</div>
<script>
(function() {
	var copyBtn = document.getElementById('blogspud-copy-nginx-btn');
	var rulesEl = document.getElementById('blogspud-nginx-rules');
	var statusEl = document.getElementById('blogspud-copy-nginx-status');
	if (copyBtn && rulesEl) {
		copyBtn.addEventListener('click', function() {
			var text = rulesEl.textContent || '';
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(function() {
					if (statusEl) statusEl.textContent = 'Copied!';
				}).catch(function() {
					if (statusEl) statusEl.textContent = 'Select and copy the snippet manually.';
				});
			} else if (statusEl) {
				statusEl.textContent = 'Select and copy the snippet manually.';
			}
		});
	}
})();
</script>
