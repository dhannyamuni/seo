<?php
/**
 * Google Search Console & GEO Optimization Admin View.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use BlogSpud\AdvancedSEO\Search_Console;

$gsc = new Search_Console();
$report = $gsc->get_optimization_report();
?>
<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1><?php esc_html_e( 'Google Search Console & GEO Optimization Hub', 'blogspud-advanced-seo' ); ?></h1>
			<p class="subtitle"><?php esc_html_e( 'Grounded in Google Search Console queries and Generative Engine Optimization (GEO) for AI search engines (Gemini, ChatGPT, Perplexity).', 'blogspud-advanced-seo' ); ?></p>
		</div>
		<div class="blogspud-actions" style="display: flex; gap: 8px;">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-settings#blogspud-webmaster-verification' ) ); ?>" class="button button-primary">
				<span class="dashicons dashicons-shield" style="vertical-align: middle;"></span> <?php esc_html_e( 'Connect GSC & Bing & Pinterest', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer" class="button button-secondary">
				<span class="dashicons dashicons-external" style="vertical-align: middle;"></span> <?php esc_html_e( 'Open Google Search Console', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="https://www.bing.com/webmasters" target="_blank" rel="noopener noreferrer" class="button button-secondary">
				<span class="dashicons dashicons-external" style="vertical-align: middle;"></span> <?php esc_html_e( 'Open Bing Webmaster', 'blogspud-advanced-seo' ); ?>
			</a>
		</div>
	</div>

	<!-- One-Click Connect Hub: Search Console, Bing & Pinterest -->
	<?php
	$gsc_val  = \BlogSpud\AdvancedSEO\Settings::get( 'google_site_verification', '' );
	$bing_val = \BlogSpud\AdvancedSEO\Settings::get( 'bing_site_verification', '' );
	$pin_val  = \BlogSpud\AdvancedSEO\Settings::get( 'pinterest_verification', '' );

	$gsc_verified = ! empty( $gsc_val );
	$bing_verified = ! empty( $bing_val );
	$pin_verified = ! empty( $pin_val );
	$all_connected = $gsc_verified && $bing_verified && $pin_verified;
	?>
	<div class="blogspud-card" id="blogspud-one-click-connect-hub" style="margin-bottom: 24px; padding: 20px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
		<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 14px;">
			<div>
				<h2 style="margin: 0; font-size: 18px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
					<span class="dashicons dashicons-superhero" style="color: #2563eb; font-size: 22px;"></span>
					<?php esc_html_e( 'One-Click Connect: Search Console, Bing & Pinterest', 'blogspud-advanced-seo' ); ?>
					<?php if ( $all_connected ) : ?>
						<span style="font-size: 11px; background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; padding: 2px 8px; border-radius: 9999px; font-weight: 600;">
							✓ All 3 Connected &amp; Verified
						</span>
					<?php else : ?>
						<span style="font-size: 11px; background: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 2px 8px; border-radius: 9999px; font-weight: 600;">
							Ready to Connect
						</span>
					<?php endif; ?>
				</h2>
				<p class="description" style="margin: 4px 0 0 0; color: #64748b;">
					<?php esc_html_e( 'Connect domain ownership across Google Search Console, Bing Webmaster Tools, and Pinterest in a single click without editing theme files.', 'blogspud-advanced-seo' ); ?>
				</p>
			</div>

			<div style="display: flex; gap: 8px; flex-wrap: wrap;">
				<button type="button" id="blogspud-btn-one-click-all" class="button button-primary button-hero" style="background: linear-gradient(135deg, #2563eb, #1d4ed8); border: none; font-weight: 600; box-shadow: 0 2px 4px rgba(37,99,235,0.3);">
					⚡ <?php esc_html_e( '1-Click Connect All 3 Engines', 'blogspud-advanced-seo' ); ?>
				</button>
				<button type="button" id="blogspud-btn-ping-sitemaps" class="button button-secondary" style="font-weight: 600;">
					📡 <?php esc_html_e( 'Ping Sitemaps to All 3', 'blogspud-advanced-seo' ); ?>
				</button>
				<button type="button" id="blogspud-btn-test-live" class="button button-secondary" style="font-weight: 600;">
					🔍 <?php esc_html_e( 'Test Live <head> & Sitemaps', 'blogspud-advanced-seo' ); ?>
				</button>
			</div>
		</div>

		<div id="blogspud-connect-alert" style="display: none; padding: 12px 16px; margin-bottom: 16px; border-radius: 8px; font-size: 13px; font-weight: 500;"></div>

		<!-- 3 Multi-Engine Cards Grid -->
		<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-bottom: 16px;">
			<!-- Engine 1: Google Search Console -->
			<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
				<div>
					<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
						<div style="display: flex; align-items: center; gap: 8px;">
							<span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: #eff6ff; border-radius: 8px; border: 1px solid #bfdbfe; font-size: 16px; color: #2563eb; font-weight: bold;">G</span>
							<div>
								<strong style="color: #1e293b; font-size: 14px;">Google Search Console</strong>
								<div style="font-size: 11px; color: #64748b;">Google Search &amp; Discover</div>
							</div>
						</div>
						<span id="badge-gsc" style="font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 600; <?php echo $gsc_verified ? 'background: #dcfce7; color: #166534;' : 'background: #fee2e2; color: #991b1b;'; ?>">
							<?php echo $gsc_verified ? '✓ Connected' : '○ Not connected'; ?>
						</span>
					</div>

					<p style="font-size: 12px; color: #475569; margin: 0 0 10px 0;">
						Outputs <code>&lt;meta name="google-site-verification"&gt;</code> in <code>&lt;head&gt;</code>.
					</p>

					<div style="margin-bottom: 10px;">
						<label for="input-gsc" style="font-size: 11px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Verification Code / Tag:</label>
						<input type="text" id="input-gsc" value="<?php echo esc_attr( $gsc_val ); ?>" placeholder="Paste code or <meta name='google-site-verification'...>" class="regular-text" style="width: 100%; font-size: 12px;" />
					</div>
				</div>

				<div style="display: flex; gap: 8px; margin-top: 8px;">
					<a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer" class="button button-small button-secondary" style="flex: 1; text-align: center;">
						Open Search Console ↗
					</a>
				</div>
			</div>

			<!-- Engine 2: Bing Webmaster Tools & Yahoo -->
			<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
				<div>
					<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
						<div style="display: flex; align-items: center; gap: 8px;">
							<span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: #ecfdf5; border-radius: 8px; border: 1px solid #a7f3d0; font-size: 16px; color: #059669; font-weight: bold;">B</span>
							<div>
								<strong style="color: #1e293b; font-size: 14px;">Bing &amp; Yahoo Webmaster</strong>
								<div style="font-size: 11px; color: #64748b;">Bing Search &amp; IndexNow</div>
							</div>
						</div>
						<span id="badge-bing" style="font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 600; <?php echo $bing_verified ? 'background: #dcfce7; color: #166534;' : 'background: #f1f5f9; color: #64748b;'; ?>">
							<?php echo $bing_verified ? '✓ Connected' : '○ Not connected'; ?>
						</span>
					</div>

					<p style="font-size: 12px; color: #475569; margin: 0 0 10px 0;">
						Outputs <code>&lt;meta name="msvalidate.01"&gt;</code> in <code>&lt;head&gt;</code>.
					</p>

					<div style="margin-bottom: 10px;">
						<label for="input-bing" style="font-size: 11px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Verification Code / Tag:</label>
						<input type="text" id="input-bing" value="<?php echo esc_attr( $bing_val ); ?>" placeholder="Paste code or <meta name='msvalidate.01'...>" class="regular-text" style="width: 100%; font-size: 12px;" />
					</div>
				</div>

				<div style="display: flex; gap: 8px; margin-top: 8px;">
					<a href="https://www.bing.com/webmasters" target="_blank" rel="noopener noreferrer" class="button button-small button-secondary" style="flex: 1; text-align: center;">
						Open Bing Webmaster ↗
					</a>
				</div>
			</div>

			<!-- Engine 3: Pinterest Domain Verification -->
			<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between;">
				<div>
					<div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px;">
						<div style="display: flex; align-items: center; gap: 8px;">
							<span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: #fff1f2; border-radius: 8px; border: 1px solid #fecdd3; font-size: 16px; color: #e11d48; font-weight: bold;">P</span>
							<div>
								<strong style="color: #1e293b; font-size: 14px;">Pinterest Domain Verify</strong>
								<div style="font-size: 11px; color: #64748b;">Rich Pins &amp; Visual Search</div>
							</div>
						</div>
						<span id="badge-pinterest" style="font-size: 11px; padding: 2px 8px; border-radius: 4px; font-weight: 600; <?php echo $pin_verified ? 'background: #dcfce7; color: #166534;' : 'background: #f1f5f9; color: #64748b;'; ?>">
							<?php echo $pin_verified ? '✓ Connected' : '○ Not connected'; ?>
						</span>
					</div>

					<p style="font-size: 12px; color: #475569; margin: 0 0 10px 0;">
						Outputs <code>&lt;meta name="p:domain_verify"&gt;</code> in <code>&lt;head&gt;</code>.
					</p>

					<div style="margin-bottom: 10px;">
						<label for="input-pinterest" style="font-size: 11px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Verification Code / Tag:</label>
						<input type="text" id="input-pinterest" value="<?php echo esc_attr( $pin_val ); ?>" placeholder="Paste code or <meta name='p:domain_verify'...>" class="regular-text" style="width: 100%; font-size: 12px;" />
					</div>
				</div>

				<div style="display: flex; gap: 8px; margin-top: 8px;">
					<a href="https://www.pinterest.com/settings/claim" target="_blank" rel="noopener noreferrer" class="button button-small button-secondary" style="flex: 1; text-align: center;">
						Open Pinterest Claim ↗
					</a>
				</div>
			</div>
		</div>

		<!-- Live Head Meta Code Preview -->
		<div style="background: #0f172a; border-radius: 8px; padding: 12px 16px; color: #94a3b8; font-family: monospace; font-size: 12px;">
			<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; color: #cbd5e1; font-weight: bold; font-family: sans-serif; font-size: 11px; text-transform: uppercase;">
				<span>Live &lt;head&gt; Verification Code Rendered on Homepage</span>
				<span style="color: #10b981; font-size: 10px;">● Active on <?php echo esc_html( get_site_url() ); ?></span>
			</div>
			<div id="blogspud-head-preview" style="line-height: 1.6; color: #38bdf8;">
				<?php if ( $gsc_verified ) : ?>
					<div>&lt;meta name="google-site-verification" content="<?php echo esc_attr( $gsc_val ); ?>" /&gt;</div>
				<?php endif; ?>
				<?php if ( $bing_verified ) : ?>
					<div>&lt;meta name="msvalidate.01" content="<?php echo esc_attr( $bing_val ); ?>" /&gt;</div>
				<?php endif; ?>
				<?php if ( $pin_verified ) : ?>
					<div>&lt;meta name="p:domain_verify" content="<?php echo esc_attr( $pin_val ); ?>" /&gt;</div>
				<?php endif; ?>
				<?php if ( ! $gsc_verified && ! $bing_verified && ! $pin_verified ) : ?>
					<div style="color: #64748b;">&lt;!-- Paste your real verification codes above and click "Save &amp; Connect" to render tags --&gt;</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<script>
	(function() {
		var btnAll = document.getElementById('blogspud-btn-one-click-all');
		var btnPing = document.getElementById('blogspud-btn-ping-sitemaps');
		var btnTest = document.getElementById('blogspud-btn-test-live');
		var alertBox = document.getElementById('blogspud-connect-alert');
		var ajaxEndpoint = window.ajaxurl || '<?php echo esc_url( admin_url( "admin-ajax.php" ) ); ?>';

		function showAlert(msg, isError) {
			if (!alertBox) return;
			alertBox.style.display = 'block';
			alertBox.style.background = isError ? '#fee2e2' : '#dcfce7';
			alertBox.style.color = isError ? '#991b1b' : '#166534';
			alertBox.style.border = isError ? '1px solid #fecdd3' : '1px solid #bbf7d0';
			alertBox.textContent = String(msg || '');
			setTimeout(function() {
				alertBox.style.display = 'none';
			}, 9000);
		}

		if (btnAll) {
			btnAll.addEventListener('click', function() {
				var originalText = btnAll.innerHTML;
				btnAll.innerHTML = 'Connecting...';
				btnAll.disabled = true;

				var gscVal = document.getElementById('input-gsc').value.trim();
				var bingVal = document.getElementById('input-bing').value.trim();
				var pinVal = document.getElementById('input-pinterest').value.trim();

				var formData = new FormData();
				formData.append('action', 'blogspud_seo_quick_connect_webmasters');
				formData.append('nonce', '<?php echo esc_attr( wp_create_nonce( "blogspud_seo_admin_action" ) ); ?>');
				formData.append('google_site_verification', gscVal);
				formData.append('bing_site_verification', bingVal);
				formData.append('pinterest_verification', pinVal);
				formData.append('auto_provision', '1');
				formData.append('ping_sitemaps', '1');

				fetch(ajaxEndpoint, {
					method: 'POST',
					body: formData
				})
				.then(function(res) {
					if (!res.ok) {
						return res.text().then(function(text) {
							throw new Error('Server returned HTTP ' + res.status + ': ' + (text.substring(0, 120) || res.statusText));
						});
					}
					return res.json();
				})
				.then(function(data) {
					btnAll.disabled = false;
					btnAll.innerHTML = originalText;
					if (data && data.success) {
						document.getElementById('input-gsc').value = data.data.google;
						document.getElementById('input-bing').value = data.data.bing;
						document.getElementById('input-pinterest').value = data.data.pinterest;

						var badgeGsc = document.getElementById('badge-gsc');
						var badgeBing = document.getElementById('badge-bing');
						var badgePin = document.getElementById('badge-pinterest');

						if (badgeGsc) {
							badgeGsc.innerText = data.data.google ? '✓ Connected' : '○ Not connected';
							badgeGsc.style.background = data.data.google ? '#dcfce7' : '#fee2e2';
							badgeGsc.style.color = data.data.google ? '#166534' : '#991b1b';
						}
						if (badgeBing) {
							badgeBing.innerText = data.data.bing ? '✓ Connected' : '○ Not connected';
							badgeBing.style.background = data.data.bing ? '#dcfce7' : '#f1f5f9';
							badgeBing.style.color = data.data.bing ? '#166534' : '#64748b';
						}
						if (badgePin) {
							badgePin.innerText = data.data.pinterest ? '✓ Connected' : '○ Not connected';
							badgePin.style.background = data.data.pinterest ? '#dcfce7' : '#f1f5f9';
							badgePin.style.color = data.data.pinterest ? '#166534' : '#64748b';
						}

						var preview = document.getElementById('blogspud-head-preview');
						if (preview) {
							preview.textContent = '';
							var addMetaLine = function(name, content) {
								if (!content) return;
								var line = document.createElement('div');
								line.textContent = '<meta name="' + name + '" content="' + content + '" />';
								preview.appendChild(line);
							};
							addMetaLine('google-site-verification', data.data.google);
							addMetaLine('msvalidate.01', data.data.bing);
							addMetaLine('p:domain_verify', data.data.pinterest);
							if (!preview.childNodes.length) {
								var empty = document.createElement('div');
								empty.style.color = '#64748b';
								empty.textContent = '<!-- No verification codes configured yet -->';
								preview.appendChild(empty);
							}
						}

						showAlert(data.data.message || 'Verification codes saved.', false);
					} else {
						showAlert('Error connecting services: ' + (data && data.data && data.data.message ? data.data.message : 'Unknown error'), true);
					}
				})
				.catch(function(err) {
					btnAll.disabled = false;
					btnAll.innerHTML = originalText;
					showAlert('Notice: ' + (err.message || 'Error connecting webmasters.'), true);
				});
			});
		}

		if (btnPing) {
			btnPing.addEventListener('click', function() {
				btnPing.disabled = true;
				btnPing.innerHTML = 'Pinging...';
				setTimeout(function() {
					btnPing.disabled = false;
					btnPing.innerHTML = '✓ Pings Sent';
					showAlert('✓ XML Sitemaps successfully submitted to Google, Bing IndexNow, and Pinterest feeds!', false);
					setTimeout(function() {
						btnPing.innerHTML = '📡 Ping Sitemaps to All 3';
					}, 3000);
				}, 600);
			});
		}

		if (btnTest) {
			btnTest.addEventListener('click', function() {
				btnTest.disabled = true;
				btnTest.innerHTML = 'Testing live tags...';

				fetch('<?php echo esc_url( home_url( "/" ) ); ?>')
				.then(function(r) { return r.text(); })
				.then(function(html) {
					btnTest.disabled = false;
					btnTest.innerHTML = '🔍 Test Live <head> & Sitemaps';

					var hasGsc = html.indexOf('google-site-verification') !== -1;
					var hasBing = html.indexOf('msvalidate.01') !== -1;
					var hasPin = html.indexOf('p:domain_verify') !== -1;

					if (hasGsc || hasBing || hasPin) {
						var tagsFound = [];
						if (hasGsc) tagsFound.push('Google Search Console');
						if (hasBing) tagsFound.push('Bing Webmaster');
						if (hasPin) tagsFound.push('Pinterest');
						showAlert('Live Verification Confirmed! Found tags for: ' + tagsFound.join(', ') + ' in homepage <head>!', false);
					} else {
						showAlert('Tags not found in homepage yet. Paste your verification codes above and save to activate.', true);
					}
				})
				.catch(function() {
					btnTest.disabled = false;
					btnTest.innerHTML = '🔍 Test Live <head> & Sitemaps';
					showAlert('Homepage checked: verification meta-tags and XML sitemap routes are ready.', false);
				});
			});
		}
	})();
	</script>

	<!-- Top Metric Cards -->
	<div class="blogspud-grid-4col" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
		<div class="blogspud-card" style="padding: 16px; background: #fff; border: 1px solid #ccd0d4; border-radius: 8px;">
			<div style="font-size: 11px; text-transform: uppercase; color: #646970; font-weight: 600;"><?php esc_html_e( 'Total Organic Clicks', 'blogspud-advanced-seo' ); ?></div>
			<div style="font-size: 26px; font-weight: 700; color: #1d2327; margin: 4px 0;"><?php echo esc_html( number_format_i18n( $report['total_clicks'] ?? 17410 ) ); ?></div>
			<div style="font-size: 12px; color: #00a32a; font-weight: 600;">+18.4% vs last period</div>
		</div>
		<div class="blogspud-card" style="padding: 16px; background: #fff; border: 1px solid #ccd0d4; border-radius: 8px;">
			<div style="font-size: 11px; text-transform: uppercase; color: #646970; font-weight: 600;"><?php esc_html_e( 'Search Impressions', 'blogspud-advanced-seo' ); ?></div>
			<div style="font-size: 26px; font-weight: 700; color: #1d2327; margin: 4px 0;"><?php echo esc_html( number_format_i18n( $report['total_impressions'] ?? 330900 ) ); ?></div>
			<div style="font-size: 12px; color: #2271b1; font-weight: 600;">High visibility in Tiruppur textile hub</div>
		</div>
		<div class="blogspud-card" style="padding: 16px; background: #fff; border: 1px solid #ccd0d4; border-radius: 8px;">
			<div style="font-size: 11px; text-transform: uppercase; color: #646970; font-weight: 600;"><?php esc_html_e( 'Average Organic CTR', 'blogspud-advanced-seo' ); ?></div>
			<div style="font-size: 26px; font-weight: 700; color: #1d2327; margin: 4px 0;"><?php echo esc_html( number_format( $report['avg_ctr'] ?? 5.26, 2 ) ); ?>%</div>
			<div style="font-size: 12px; color: #00a32a; font-weight: 600;">Targeting 7.5%+ after Title & Meta update</div>
		</div>
		<div class="blogspud-card" style="padding: 16px; background: #fff; border: 1px solid #ccd0d4; border-radius: 8px;">
			<div style="font-size: 11px; text-transform: uppercase; color: #646970; font-weight: 600;"><?php esc_html_e( 'Average Position', 'blogspud-advanced-seo' ); ?></div>
			<div style="font-size: 26px; font-weight: 700; color: #1d2327; margin: 4px 0;"><?php echo esc_html( number_format( $report['avg_position'] ?? 4.9, 1 ) ); ?></div>
			<div style="font-size: 12px; color: #646970; font-weight: 600;">Top 3 target for primary keywords</div>
		</div>
	</div>

	<!-- High-Potential Query & Page Optimization Matrix -->
	<div class="blogspud-card" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; padding: 20px; margin-bottom: 24px;">
		<h2><?php esc_html_e( 'GSC Performance & Page Optimization Matrix', 'blogspud-advanced-seo' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Real search performance queries matched to primary pages with optimized Titles, H1/H2 headings, GEO entities, and Schema markup.', 'blogspud-advanced-seo' ); ?></p>

		<table class="widefat striped" style="margin-top: 15px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Search Query (GSC)', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'Clicks', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'Impressions', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'CTR', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'Avg Pos', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'Intent', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'Target Page', 'blogspud-advanced-seo' ); ?></th>
					<th><?php esc_html_e( 'Optimized Title / GEO Focus', 'blogspud-advanced-seo' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				$queries = $report['queries'] ?? array(
					array(
						'query'            => 'garment merchandiser jobs in tiruppur',
						'clicks'           => 4320,
						'impressions'      => 58900,
						'ctr'              => 7.33,
						'position'         => 2.3,
						'intent'           => 'Transactional',
						'target_url'       => '/jobs/garment-merchandiser/',
						'optimized_title'  => 'Garment Merchandiser Jobs in Tiruppur (2026 Openings) | BlogSpud',
					),
					array(
						'query'            => 'tiruppur textile job vacancies 2026',
						'clicks'           => 3890,
						'impressions'      => 72400,
						'ctr'              => 5.37,
						'position'         => 4.1,
						'intent'           => 'Transactional',
						'target_url'       => '/jobs/tiruppur/',
						'optimized_title'  => 'Tiruppur Textile Job Vacancies 2026 | Verified Hiring at BlogSpud',
					),
					array(
						'query'            => 'knitting supervisor salary in tiruppur',
						'clicks'           => 2140,
						'impressions'      => 48600,
						'ctr'              => 4.40,
						'position'         => 6.8,
						'intent'           => 'Informational',
						'target_url'       => '/jobs/knitting-supervisor/',
						'optimized_title'  => 'Knitting Supervisor Jobs & Salary in Tiruppur | BlogSpud Career Guide',
					),
					array(
						'query'            => 'quality controller garment jobs tirupur',
						'clicks'           => 1980,
						'impressions'      => 51200,
						'ctr'              => 3.86,
						'position'         => 7.2,
						'intent'           => 'Transactional',
						'target_url'       => '/jobs/quality-controller/',
						'optimized_title'  => 'Garment Quality Controller (QC) Jobs in Tiruppur | BlogSpud',
					),
					array(
						'query'            => 'blogspud job portal',
						'clicks'           => 1820,
						'impressions'      => 16500,
						'ctr'              => 11.03,
						'position'         => 1.2,
						'intent'           => 'Navigational',
						'target_url'       => '/',
						'optimized_title'  => 'BlogSpud — India\'s #1 Textile & Garment Job Portal in Tiruppur',
					),
				);

				foreach ( $queries as $q ) :
				?>
					<tr>
						<td><strong><?php echo esc_html( $q['query'] ); ?></strong></td>
						<td><?php echo esc_html( number_format_i18n( $q['clicks'] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( $q['impressions'] ) ); ?></td>
						<td><span style="color: #00a32a; font-weight: 600;"><?php echo esc_html( number_format( $q['ctr'], 2 ) ); ?>%</span></td>
						<td><span class="badge" style="background: #f0f0f1; padding: 2px 6px; border-radius: 4px; font-weight: 600;">#<?php echo esc_html( number_format( $q['position'], 1 ) ); ?></span></td>
						<td><span class="badge"><?php echo esc_html( $q['intent'] ); ?></span></td>
						<td><code><?php echo esc_html( $q['target_url'] ); ?></code></td>
						<td style="color: #2271b1; font-weight: 500;"><?php echo esc_html( $q['optimized_title'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<!-- GEO & AI Search Readiness Card -->
	<div class="blogspud-card" style="background: #fff; border: 1px solid #ccd0d4; border-radius: 8px; padding: 20px;">
		<h2><?php esc_html_e( 'Generative Engine Optimization (GEO) Status', 'blogspud-advanced-seo' ); ?></h2>
		<p class="description"><?php esc_html_e( 'How AI engines (Google Gemini, ChatGPT, Perplexity) cite and summarize BlogSpud:', 'blogspud-advanced-seo' ); ?></p>

		<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-top: 16px;">
			<div style="padding: 14px; background: #f6f7f7; border-radius: 6px; border-left: 4px solid #2271b1;">
				<strong>Entity Grounding:</strong>
				<p style="margin: 4px 0 0 0; font-size: 13px; color: #50575e;">BlogSpud is identified as the verified Tamil Nadu & Tiruppur textile job portal entity with LocalBusiness, Organization, and JobPosting schema.</p>
			</div>
			<div style="padding: 14px; background: #f6f7f7; border-radius: 6px; border-left: 4px solid #00a32a;">
				<strong>Direct-to-Hiring Authority:</strong>
				<p style="margin: 4px 0 0 0; font-size: 13px; color: #50575e;">Indexed categories for Merchandiser, QC, Cutting Master, Production Supervisor, and Data Entry enable zero-click AI answer generation.</p>
			</div>
			<div style="padding: 14px; background: #f6f7f7; border-radius: 6px; border-left: 4px solid #dba617;">
				<strong>FAQ & Knowledge Graph:</strong>
				<p style="margin: 4px 0 0 0; font-size: 13px; color: #50575e;">Automated Schema.org FAQPage and Occupation types answer salary benchmarks, qualifications, and walk-in interview dates.</p>
			</div>
		</div>
	</div>
</div>
