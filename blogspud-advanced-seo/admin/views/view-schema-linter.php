<?php
/**
 * Admin View: JSON-LD Schema Linter & Google Rich Results API Validator.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

use BlogSpud\AdvancedSEO\Schema_Linter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'blogspud-advanced-seo' ) );
}

$default_url      = home_url( '/' );
$default_property = trailingslashit( home_url( '/' ) );
$has_gsc_token    = ( '' !== trim( (string) apply_filters( 'blogspud_seo_gsc_access_token', '' ) ) ) || ( defined( 'BLOGSPUD_GSC_ACCESS_TOKEN' ) && '' !== trim( (string) constant( 'BLOGSPUD_GSC_ACCESS_TOKEN' ) ) );
$rich_test_link   = Schema_Linter::get_rich_results_test_url( $default_url );
?>

<div class="wrap blogspud-admin-wrap">
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1>
				<?php esc_html_e( 'JSON-LD Linter & Google Rich Results Validator', 'blogspud-advanced-seo' ); ?>
				<span class="version-badge">v<?php echo esc_html( BLOGSPUD_SEO_VERSION ); ?></span>
			</h1>
			<p class="subtitle">
				<?php esc_html_e( 'Validate structured data directly inside WordPress and ping the official Google Search Console URL Inspection API for indexed rich results.', 'blogspud-advanced-seo' ); ?>
			</p>
		</div>
		<div class="blogspud-header-actions">
			<a href="<?php echo esc_url( $rich_test_link ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary" id="blogspud-open-rich-test">
				<span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Open Google Rich Results Test', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo' ) ); ?>" class="button button-secondary">
				<span class="dashicons dashicons-arrow-left-alt"></span> <?php esc_html_e( 'Back to Dashboard', 'blogspud-advanced-seo' ); ?>
			</a>
		</div>
	</div>

	<div class="blogspud-grid-2col" style="margin-top: 20px;">
		<!-- Left: Raw JSON-LD / HTML Linter -->
		<div class="blogspud-card">
			<h2>
				<span class="dashicons dashicons-editor-code"></span>
				<?php esc_html_e( '1. Paste JSON-LD or HTML Markup', 'blogspud-advanced-seo' ); ?>
			</h2>
			<p class="description">
				<?php esc_html_e( 'Supports raw JSON-LD objects, @graph arrays, or full HTML containing <script type="application/ld+json"> tags.', 'blogspud-advanced-seo' ); ?>
			</p>
			<textarea id="blogspud-jsonld-input" rows="14" class="large-text code" style="margin-top:10px; font-family: monospace;" placeholder='{ "@context": "https://schema.org", "@type": "JobPosting", ... }'></textarea>
			<div style="margin-top: 12px; display: flex; flex-wrap: wrap; gap: 8px;">
				<button type="button" class="button button-primary" id="blogspud-run-lint-btn">
					<span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Lint JSON-LD Markup', 'blogspud-advanced-seo' ); ?>
				</button>
				<button type="button" class="button button-secondary" id="blogspud-load-sample-btn">
					<?php esc_html_e( 'Load JobPosting Sample', 'blogspud-advanced-seo' ); ?>
				</button>
			</div>
		</div>

		<!-- Right: Live Site URL & Google Rich Results API Ping -->
		<div class="blogspud-card">
			<h2>
				<span class="dashicons dashicons-google"></span>
				<?php esc_html_e( '2. Inspect Site URL & Ping Google Rich Results API', 'blogspud-advanced-seo' ); ?>
			</h2>
			<p class="description">
				<?php esc_html_e( 'Uses Google Search Console URL Inspection API (urlInspection/index:inspect) to retrieve indexed richResultsResult verdicts and detected items.', 'blogspud-advanced-seo' ); ?>
			</p>
			<table class="form-table" role="presentation" style="margin-top: 6px;">
				<tr>
					<th scope="row"><label for="blogspud-inspect-url"><?php esc_html_e( 'Page URL', 'blogspud-advanced-seo' ); ?></label></th>
					<td><input type="url" id="blogspud-inspect-url" class="regular-text" value="<?php echo esc_attr( $default_url ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="blogspud-site-url"><?php esc_html_e( 'Search Console Property', 'blogspud-advanced-seo' ); ?></label></th>
					<td>
						<input type="text" id="blogspud-site-url" class="regular-text" value="<?php echo esc_attr( $default_property ); ?>" placeholder="https://blogspud.com/ or sc-domain:blogspud.com" />
					</td>
				</tr>
			</table>
			<div style="margin: 10px 0 14px; padding: 10px 12px; border-left: 4px solid <?php echo $has_gsc_token ? '#00a32a' : '#dba617'; ?>; background: #f8fafc;">
				<?php if ( $has_gsc_token ) : ?>
					<strong><?php esc_html_e( 'OAuth Token Detected:', 'blogspud-advanced-seo' ); ?></strong>
					<?php esc_html_e( 'Server-side Search Console credentials are active and ready to ping Google.', 'blogspud-advanced-seo' ); ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'Server OAuth Setup Required for API Ping:', 'blogspud-advanced-seo' ); ?></strong>
					<?php esc_html_e( 'Define BLOGSPUD_GSC_ACCESS_TOKEN in wp-config.php (or supply via the blogspud_seo_gsc_access_token filter). Local same-site JSON-LD linting works immediately without credentials.', 'blogspud-advanced-seo' ); ?>
				<?php endif; ?>
			</div>
			<div style="display: flex; flex-wrap: wrap; gap: 8px;">
				<button type="button" class="button button-secondary" id="blogspud-lint-url-btn">
					<span class="dashicons dashicons-search"></span> <?php esc_html_e( 'Fetch & Lint Live URL', 'blogspud-advanced-seo' ); ?>
				</button>
				<button type="button" class="button button-primary" id="blogspud-ping-google-btn" style="background:#059669; border-color:#047857;">
					<span class="dashicons dashicons-cloud-saved"></span> <?php esc_html_e( 'Ping Google Rich Results API', 'blogspud-advanced-seo' ); ?>
				</button>
			</div>
		</div>
	</div>

	<div id="blogspud-linter-results" class="blogspud-card" style="margin-top: 20px; display: none;">
		<h2 id="blogspud-linter-results-title"><?php esc_html_e( 'Validation Results', 'blogspud-advanced-seo' ); ?></h2>
		<div id="blogspud-linter-results-body"></div>
	</div>
</div>

<script>
(function () {
	var ajaxUrl = (window.blogspudSeoData && blogspudSeoData.ajaxUrl) ? blogspudSeoData.ajaxUrl : <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
	var nonce   = (window.blogspudSeoData && blogspudSeoData.nonce) ? blogspudSeoData.nonce : <?php echo wp_json_encode( wp_create_nonce( 'blogspud_seo_admin_action' ) ); ?>;
	var resultsCard  = document.getElementById('blogspud-linter-results');
	var resultsTitle = document.getElementById('blogspud-linter-results-title');
	var resultsBody  = document.getElementById('blogspud-linter-results-body');

	function escHtml(str) {
		var div = document.createElement('div');
		div.textContent = str == null ? '' : String(str);
		return div.innerHTML;
	}

	function renderLint(data, titlePrefix) {
		resultsCard.style.display = 'block';
		var lint = data.lint ? data.lint : data;
		var color = lint.verdict === 'PASS' ? '#00a32a' : (lint.verdict === 'WARNING' ? '#dba617' : '#d63638');
		resultsTitle.textContent = (titlePrefix || 'JSON-LD Lint Result') + ' — ' + lint.verdict + ' (' + lint.score + '/100)';

		var html = '<p><strong style="color:' + color + ';">Verdict: ' + escHtml(lint.verdict) + '</strong> • Score: ' + escHtml(lint.score) + '/100 • Blocks: ' + escHtml(lint.blocks_found) + ' • Types: ' + escHtml((lint.detected_types || []).join(', ') || 'None') + '</p>';

		if (lint.errors && lint.errors.length) {
			html += '<h3 style="color:#d63638;">Errors (' + lint.errors.length + ')</h3><ul>';
			lint.errors.forEach(function (err) {
				html += '<li><strong>[' + escHtml(err.entity) + ' → ' + escHtml(err.field) + ']</strong> ' + escHtml(err.message) + ' <em>Fix: ' + escHtml(err.fix) + '</em></li>';
			});
			html += '</ul>';
		}
		if (lint.warnings && lint.warnings.length) {
			html += '<h3 style="color:#9a6700;">Warnings (' + lint.warnings.length + ')</h3><ul>';
			lint.warnings.forEach(function (w) {
				html += '<li><strong>[' + escHtml(w.entity) + ' → ' + escHtml(w.field) + ']</strong> ' + escHtml(w.message) + ' <em>Fix: ' + escHtml(w.fix) + '</em></li>';
			});
			html += '</ul>';
		}
		if (lint.passed && lint.passed.length) {
			html += '<h3 style="color:#00a32a;">Passed Checks (' + lint.passed.length + ')</h3><ul>';
			lint.passed.forEach(function (p) {
				html += '<li>' + escHtml(p) + '</li>';
			});
			html += '</ul>';
		}
		resultsBody.innerHTML = html;
	}

	function renderApiResponse(res) {
		resultsCard.style.display = 'block';
		var payload = res.data || {};
		if (!res.success) {
			resultsTitle.textContent = 'Google Rich Results API — ' + (payload.status || 'Notice');
			var linkHtml = payload.rich_results_test_url ? '<p><a class="button button-secondary" target="_blank" rel="noopener noreferrer" href="' + escHtml(payload.rich_results_test_url) + '">Open in Google Rich Results Test</a></p>' : '';
			resultsBody.innerHTML = '<p><strong>' + escHtml(payload.message || 'Request failed.') + '</strong></p>' + linkHtml;
			return;
		}
		resultsTitle.textContent = 'Google Rich Results API — ' + (payload.verdict || 'OK');
		var itemsHtml = '';
		if (payload.detected_items && payload.detected_items.length) {
			itemsHtml = '<ul>' + payload.detected_items.map(function (it) {
				return '<li><strong>' + escHtml(it.richResultType || it.name || 'Item') + '</strong></li>';
			}).join('') + '</ul>';
		} else {
			itemsHtml = '<p>No rich result items reported in Google\'s current index for this URL.</p>';
		}
		resultsBody.innerHTML = '<p><strong>Verdict:</strong> ' + escHtml(payload.verdict) + ' • <strong>Index Coverage:</strong> ' + escHtml(payload.index_coverage_state || 'N/A') + '</p>' + itemsHtml +
			(payload.inspection_result_link ? '<p><a class="button button-secondary" target="_blank" rel="noopener noreferrer" href="' + escHtml(payload.inspection_result_link) + '">View in Search Console</a></p>' : '');
	}

	function postAjax(params, onDone) {
		var body = new URLSearchParams(Object.assign({ nonce: nonce }, params));
		fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(onDone)
			.catch(function (err) {
				resultsCard.style.display = 'block';
				resultsTitle.textContent = 'Request Error';
				resultsBody.innerHTML = '<p>' + escHtml(err.message || err) + '</p>';
			});
	}

	document.getElementById('blogspud-load-sample-btn').addEventListener('click', function () {
		document.getElementById('blogspud-jsonld-input').value = JSON.stringify({
			'@context': 'https://schema.org',
			'@type': 'JobPosting',
			title: 'Senior Garment Merchandiser',
			description: '<p>Manage export knitwear sampling, costing, and production schedules in Tiruppur.</p>',
			datePosted: '2026-12-21T09:00:00Z',
			validThrough: '2027-02-19T09:00:00Z',
			employmentType: 'FULL_TIME',
			directApply: true,
			url: <?php echo wp_json_encode( home_url( '/jobs/senior-garment-merchandiser/' ) ); ?>,
			hiringOrganization: {
				'@type': 'Organization',
				name: 'Classic Knitwear Exports',
				url: <?php echo wp_json_encode( home_url( '/' ) ); ?>
			},
			jobLocation: {
				'@type': 'Place',
				address: {
					'@type': 'PostalAddress',
					addressLocality: 'Tiruppur',
					addressRegion: 'Tamil Nadu',
					addressCountry: 'IN'
				}
			},
			baseSalary: {
				'@type': 'MonetaryAmount',
				currency: 'INR',
				value: { '@type': 'QuantitativeValue', minValue: 35000, maxValue: 55000, unitText: 'MONTH' }
			},
			identifier: { '@type': 'PropertyValue', name: 'BlogSpud', value: 'JOB-1024' }
		}, null, 2);
	});

	document.getElementById('blogspud-run-lint-btn').addEventListener('click', function () {
		postAjax({
			action: 'blogspud_seo_lint_schema',
			mode: 'markup',
			markup: document.getElementById('blogspud-jsonld-input').value
		}, function (res) {
			if (res.success) renderLint(res.data, 'Markup Lint');
			else renderApiResponse(res);
		});
	});

	document.getElementById('blogspud-lint-url-btn').addEventListener('click', function () {
		postAjax({
			action: 'blogspud_seo_lint_schema',
			mode: 'url',
			url: document.getElementById('blogspud-inspect-url').value
		}, function (res) {
			if (res.success) renderLint(res.data, 'Live URL Lint (' + (res.data.http_status || '') + ')');
			else renderApiResponse(res);
		});
	});

	document.getElementById('blogspud-ping-google-btn').addEventListener('click', function () {
		postAjax({
			action: 'blogspud_seo_ping_rich_results',
			url: document.getElementById('blogspud-inspect-url').value,
			site_url: document.getElementById('blogspud-site-url').value
		}, renderApiResponse);
	});
})();
</script>
