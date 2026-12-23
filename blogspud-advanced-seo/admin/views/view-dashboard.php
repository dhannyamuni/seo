<?php
/**
 * Main SEO Dashboard View.
 *
 * Visualizes the SEO Health score, total indexed pages, duplicate titles,
 * missing meta descriptions, and crawler health, utilizing WordPress transients for performance.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

// Verify user capability.
if ( ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'blogspud-advanced-seo' ) );
}

// Handle manual transient purge & re-audit.
if ( isset( $_GET['refresh_audit'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'blogspud_refresh_audit' ) ) {
	delete_transient( 'blogspud_seo_audit_stats' );
	wp_safe_redirect( remove_query_arg( array( 'refresh_audit', '_wpnonce' ) ) );
	exit;
}

// Handle 1-click Auto-Fix All Posts (8 Keywords, Meta Title, Description, Backlinks, 404 Redirects).
$auto_fix_notice = '';
if ( isset( $_GET['auto_fix_all'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'blogspud_auto_fix_all' ) ) {
	$auto_fixer = new \BlogSpud\AdvancedSEO\Auto_Audit_Fixer();
	$fix_report = $auto_fixer->bulk_audit_and_fix(
		array(
			'force'              => false,
			'offset'             => 0,
			'limit'              => 15,
			'refresh_transient'  => true,
			'resolve_404s'       => true,
			'refresh_short_desc' => true,
		)
	);
	$auto_fix_notice = sprintf(
		/* translators: 1: processed count, 2: total posts, 3: keywords, 4: titles, 5: descriptions, 6: backlinks, 7: redirects */
		esc_html__( 'Processed batch of %1$d (out of %2$d total): %3$d keywords, %4$d titles, %5$d descriptions, %6$d backlinks, %7$d 404 redirects. Use the dashboard Auto-Fix button for full chunked processing.', 'blogspud-advanced-seo' ),
		$fix_report['total_processed'],
		$fix_report['total_posts'] ?? $fix_report['total_processed'],
		$fix_report['keywords_updated'],
		$fix_report['titles_updated'],
		$fix_report['desc_updated'],
		$fix_report['backlinks_linked'],
		$fix_report['redirects_created'] ?? 0
	);
}

// Handle 1-click Auto-Fix Single Post.
if ( isset( $_GET['auto_fix_post'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'blogspud_auto_fix_post_' . (int) $_GET['auto_fix_post'] ) ) {
	$target_post_id = (int) $_GET['auto_fix_post'];
	$auto_fixer     = new \BlogSpud\AdvancedSEO\Auto_Audit_Fixer();
	$single_res     = $auto_fixer->audit_and_fix_post( $target_post_id, true );
	delete_transient( 'blogspud_seo_audit_stats' );
	$auto_fix_notice = sprintf(
		/* translators: 1: post ID, 2: post title */
		esc_html__( 'Post #%1$d ("%2$s") successfully auto-audited and updated with 8 SEO keywords, unique title, snippet description, and backlinks.', 'blogspud-advanced-seo' ),
		$target_post_id,
		esc_html( $single_res['title'] ?? '' )
	);
}

$transient_key   = 'blogspud_seo_audit_stats';
$transient_ttl   = (int) apply_filters( 'blogspud_seo_audit_cache_ttl', 12 * HOUR_IN_SECONDS );
$audit_stats     = get_transient( $transient_key );
$loaded_from_cache = ( false !== $audit_stats && is_array( $audit_stats ) );

// Fetch auxiliary table metrics.
$redirect_count  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_redirects WHERE status = 1" );
$error_404_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_404 WHERE is_ignored = 0" );
$broken_links    = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_broken_links WHERE status_code >= 400" );
$tracked_kw      = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_rankings" );

// If transient cache is missing or expired, compute fresh audit statistics.
if ( ! $loaded_from_cache ) {
	$post_types = apply_filters(
		'blogspud_seo_audit_post_types',
		array(
			'post',
			'page',
			'job_listing',
			'job',
			'superio_job',
			'employer',
			'employers',
			'superio_employer',
			'job_search_employer',
			'candidate',
			'candidates',
			'superio_candidate',
			'employee',
			'resume',
		)
	);
	$placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );

	// 1. Total Published Content Count.
	$total_published = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($placeholders)",
			$post_types
		)
	);

	// 2. Total Indexed Pages (published minus explicit noindex).
	$total_indexed = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(p.ID)
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_robots')
			WHERE p.post_status = 'publish'
				AND p.post_type IN ($placeholders)
				AND (pm.meta_value IS NULL OR pm.meta_value NOT LIKE '%noindex%')",
			$post_types
		)
	);
	$noindex_count = max( 0, $total_published - $total_indexed );

	// 3. Missing Meta Descriptions Count & Sample Posts (bounded query to avoid loading thousands of rows into memory).
	$missing_desc_count = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(p.ID)
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_description')
			WHERE p.post_status = 'publish'
				AND p.post_type IN ($placeholders)
				AND (pm.meta_value IS NULL OR TRIM(pm.meta_value) = '')",
			$post_types
		)
	);
	$missing_desc_samples = $missing_desc_count > 0
		? $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_title, p.post_type, p.post_date
				FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_description')
				WHERE p.post_status = 'publish'
					AND p.post_type IN ($placeholders)
					AND (pm.meta_value IS NULL OR TRIM(pm.meta_value) = '')
				ORDER BY p.post_date DESC
				LIMIT 15",
				$post_types
			)
		)
		: array();
	$missing_desc_samples = is_array( $missing_desc_samples ) ? $missing_desc_samples : array();

	// 4. Duplicate Titles Detection & Occurrence Counts.
	$dup_titles_query = $wpdb->prepare(
		"SELECT effective_title, COUNT(*) as occurrence_count, GROUP_CONCAT(ID ORDER BY ID ASC SEPARATOR ',') as post_ids
		FROM (
			SELECT p.ID,
				CASE
					WHEN pm.meta_value IS NOT NULL AND TRIM(pm.meta_value) != '' THEN TRIM(pm.meta_value)
					ELSE TRIM(p.post_title)
				END as effective_title
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_title')
			WHERE p.post_status = 'publish'
				AND p.post_type IN ($placeholders)
		) sub
		WHERE effective_title != ''
		GROUP BY effective_title
		HAVING occurrence_count > 1
		ORDER BY occurrence_count DESC
		LIMIT 50",
		$post_types
	);
	$dup_titles_results = $wpdb->get_results( $dup_titles_query );
	$dup_clusters_count = is_array( $dup_titles_results ) ? count( $dup_titles_results ) : 0;
	$total_dup_posts    = 0;
	$dup_title_samples  = array();

	if ( ! empty( $dup_titles_results ) ) {
		foreach ( $dup_titles_results as $dup_row ) {
			$count = (int) $dup_row->occurrence_count;
			$total_dup_posts += $count;
			$dup_title_samples[] = array(
				'title'      => $dup_row->effective_title,
				'count'      => $count,
				'post_ids'   => explode( ',', $dup_row->post_ids ),
			);
		}
	}

	// 5. Calculate Weighted SEO Health Score (0 - 100).
	if ( $total_published === 0 ) {
		$score = 100;
	} else {
		// Description coverage: 30% max weight.
		$desc_covered = max( 0, $total_published - $missing_desc_count );
		$desc_score   = ( $desc_covered / $total_published ) * 30;

		// Title uniqueness: 30% max weight.
		$unique_titles = max( 0, $total_published - $total_dup_posts );
		$title_score   = ( $unique_titles / $total_published ) * 30;

		// Indexability ratio: 20% max weight.
		$indexable_score = ( $total_indexed / $total_published ) * 20;

		// Site health & 404 integrity: 20% max weight.
		$health_score_base = 20;
		if ( $error_404_count > 10 ) {
			$health_score_base -= min( 10, ( $error_404_count / 10 ) );
		}
		if ( $broken_links > 0 ) {
			$health_score_base -= min( 10, $broken_links * 2 );
		}
		$health_score_base = max( 0, $health_score_base );

		$score = (int) round( $desc_score + $title_score + $indexable_score + $health_score_base );
		$score = max( 0, min( 100, $score ) );
	}

	// Determine qualitative grade.
	if ( $score >= 90 ) {
		$grade_label = __( 'Optimal', 'blogspud-advanced-seo' );
		$grade_color = '#00a32a';
		$grade_class = 'status-good';
	} elseif ( $score >= 75 ) {
		$grade_label = __( 'Good', 'blogspud-advanced-seo' );
		$grade_color = '#2271b1';
		$grade_class = 'status-normal';
	} elseif ( $score >= 50 ) {
		$grade_label = __( 'Needs Improvement', 'blogspud-advanced-seo' );
		$grade_color = '#dba617';
		$grade_class = 'status-warning';
	} else {
		$grade_label = __( 'Critical Attention', 'blogspud-advanced-seo' );
		$grade_color = '#d63638';
		$grade_class = 'status-danger';
	}

	$audit_stats = array(
		'score'                => $score,
		'grade_label'          => $grade_label,
		'grade_color'          => $grade_color,
		'grade_class'          => $grade_class,
		'total_published'      => $total_published,
		'total_indexed'        => $total_indexed,
		'noindex_count'        => $noindex_count,
		'missing_desc_count'   => $missing_desc_count,
		'missing_desc_samples' => $missing_desc_samples,
		'dup_clusters_count'   => $dup_clusters_count,
		'total_dup_posts'      => $total_dup_posts,
		'dup_title_samples'    => array_slice( $dup_title_samples, 0, 15 ),
		'timestamp'            => current_time( 'timestamp' ),
		'post_types'           => $post_types,
	);

	// Persist in WordPress Transients for high-performance retrieval.
	set_transient( $transient_key, $audit_stats, $transient_ttl );
}

$refresh_nonce_url = wp_nonce_url(
	add_query_arg( array( 'refresh_audit' => '1' ) ),
	'blogspud_refresh_audit'
);

$auto_fix_all_nonce_url = wp_nonce_url(
	add_query_arg( array( 'auto_fix_all' => '1' ) ),
	'blogspud_auto_fix_all'
);

$cached_time_ago = human_time_diff( $audit_stats['timestamp'], current_time( 'timestamp' ) );
$desc_coverage_pct = $audit_stats['total_published'] > 0
	? round( ( ( $audit_stats['total_published'] - $audit_stats['missing_desc_count'] ) / $audit_stats['total_published'] ) * 100 )
	: 100;
$title_unique_pct = $audit_stats['total_published'] > 0
	? round( ( ( $audit_stats['total_published'] - $audit_stats['total_dup_posts'] ) / $audit_stats['total_published'] ) * 100 )
	: 100;
$indexable_pct = $audit_stats['total_published'] > 0
	? round( ( $audit_stats['total_indexed'] / $audit_stats['total_published'] ) * 100 )
	: 100;
?>

<div class="wrap blogspud-admin-wrap">
	<!-- Header with Action Controls -->
	<div class="blogspud-header">
		<div class="blogspud-brand">
			<h1>
				<?php esc_html_e( 'BlogSpud Advanced SEO Pro', 'blogspud-advanced-seo' ); ?>
				<span class="version-badge">v<?php echo esc_html( BLOGSPUD_SEO_VERSION ); ?></span>
			</h1>
			<p class="subtitle">
				<?php esc_html_e( 'Enterprise SEO Audit Dashboard: Health scoring, indexation tracking, and duplicate content detection with transient caching.', 'blogspud-advanced-seo' ); ?>
			</p>
		</div>
		<div class="blogspud-header-actions">
			<button type="button" class="button button-primary blogspud-js-autofix-all" data-batch-size="12" style="background:#059669;border-color:#047857;color:#fff;">
				<span class="dashicons dashicons-superhero"></span> <?php esc_html_e( 'Auto-Audit & Fix All Posts', 'blogspud-advanced-seo' ); ?>
			</button>
			<a href="<?php echo esc_url( $refresh_nonce_url ); ?>" class="button button-secondary" title="<?php esc_attr_e( 'Purge transient cache and recalculate metrics', 'blogspud-advanced-seo' ); ?>">
				<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Re-run SEO Audit', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( home_url( '/sitemap_index.xml' ) ); ?>" target="_blank" class="button button-secondary">
				<span class="dashicons dashicons-networking"></span> <?php esc_html_e( 'XML Sitemap', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-job-schema' ) ); ?>" class="button button-secondary">
				<span class="dashicons dashicons-businessman"></span> <?php esc_html_e( 'Job Schema', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-schema-linter' ) ); ?>" class="button button-secondary">
				<span class="dashicons dashicons-editor-code"></span> <?php esc_html_e( 'JSON-LD Linter', 'blogspud-advanced-seo' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=blogspud-seo-employer' ) ); ?>" class="button button-secondary">
				<span class="dashicons dashicons-building"></span> <?php esc_html_e( 'Employer Brand SEO', 'blogspud-advanced-seo' ); ?>
			</a>
		</div>
	</div>

	<?php if ( ! empty( $auto_fix_notice ) ) : ?>
		<div class="notice notice-success is-dismissible" style="border-left-color: #059669; margin: 15px 0;">
			<p><strong><span class="dashicons dashicons-yes-alt" style="color: #059669;"></span> <?php echo esc_html( $auto_fix_notice ); ?></strong></p>
		</div>
	<?php endif; ?>

	<!-- Chunked AJAX Auto-Fix Progress Panel (prevents Cloudflare Error 524 timeouts) -->
	<div id="blogspud-autofix-progress" class="blogspud-card" style="display:none; border-left:4px solid #059669; margin: 15px 0;">
		<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
			<strong id="blogspud-autofix-progress-title" style="font-size:14px; color:#0f172a;">
				<?php esc_html_e( 'Running chunked Auto-Audit & Fix (12 posts per batch)...', 'blogspud-advanced-seo' ); ?>
			</strong>
			<div style="display:flex; align-items:center; gap:8px;">
				<span id="blogspud-autofix-progress-pct" style="font-weight:700; color:#059669;">0%</span>
				<button type="button" id="blogspud-autofix-cancel-btn" class="button button-small"><?php esc_html_e( 'Cancel', 'blogspud-advanced-seo' ); ?></button>
			</div>
		</div>
		<div style="height:10px; background:#e2e8f0; border-radius:999px; overflow:hidden; margin:10px 0;">
			<div id="blogspud-autofix-progress-bar" style="height:100%; width:0%; background:#10b981; transition:width 0.25s ease;"></div>
		</div>
		<p id="blogspud-autofix-progress-meta" style="margin:0; font-size:12px; color:#475569;"></p>
	</div>

	<!-- Automated SEO Audit & Healing Engine Feature Banner -->
	<div class="blogspud-card" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #f8fafc; border: 1px solid #334155; margin-bottom: 20px;">
		<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
			<div>
				<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
					<span class="dashicons dashicons-admin-tools" style="color: #34d399; font-size: 22px;"></span>
					<h3 style="margin: 0; color: #f1f5f9; font-size: 16px; font-weight: 700;">
						<?php esc_html_e( 'Every Post Automated Audit & Healing Engine', 'blogspud-advanced-seo' ); ?>
					</h3>
					<span style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); font-size: 11px; padding: 2px 8px; border-radius: 9999px; font-weight: 600;">
						<?php esc_html_e( 'Active on Save & Bulk', 'blogspud-advanced-seo' ); ?>
					</span>
				</div>
				<p style="margin: 0; color: #94a3b8; font-size: 13px; max-width: 800px; line-height: 1.5;">
					<?php esc_html_e( 'Monitors every published post, page, and job listing. Automatically extracts 8 SEO keywords, resolves duplicate/missing meta titles (< 60 chars), generates CTR meta descriptions (140–160 chars), and establishes automated internal backlinks.', 'blogspud-advanced-seo' ); ?>
				</p>
			</div>
			<div>
				<button type="button" class="button button-primary button-hero blogspud-js-autofix-all" data-batch-size="12" style="background: #10b981; border-color: #059669; color: #fff; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3); font-weight: 700;">
					<span class="dashicons dashicons-update-alt"></span> <?php esc_html_e( 'Auto-Audit & Fix All Posts Now', 'blogspud-advanced-seo' ); ?>
				</button>
			</div>
		</div>

		<!-- 4 Core Pillars Grid -->
		<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-top: 18px; padding-top: 16px; border-top: 1px solid #334155;">
			<div style="background: rgba(15, 23, 42, 0.6); padding: 10px 14px; border-radius: 8px; border: 1px solid #334155;">
				<div style="color: #38bdf8; font-weight: 600; font-size: 12px; display: flex; align-items: center; gap: 6px;">
					<span class="dashicons dashicons-tag"></span> 1. 8 SEO Keywords
				</div>
				<div style="color: #cbd5e1; font-size: 12px; margin-top: 4px;">
					1 Primary focus keyword + 7 semantic LSI/long-tail keywords auto-assigned.
				</div>
			</div>
			<div style="background: rgba(15, 23, 42, 0.6); padding: 10px 14px; border-radius: 8px; border: 1px solid #334155;">
				<div style="color: #fbbf24; font-weight: 600; font-size: 12px; display: flex; align-items: center; gap: 6px;">
					<span class="dashicons dashicons-editor-textcolor"></span> 2. Meta Title
				</div>
				<div style="color: #cbd5e1; font-size: 12px; margin-top: 4px;">
					Keyword-frontloaded, character-guarded (&lt;60 chars) &amp; guaranteed unique.
				</div>
			</div>
			<div style="background: rgba(15, 23, 42, 0.6); padding: 10px 14px; border-radius: 8px; border: 1px solid #334155;">
				<div style="color: #a78bfa; font-weight: 600; font-size: 12px; display: flex; align-items: center; gap: 6px;">
					<span class="dashicons dashicons-text-page"></span> 3. Meta Description
				</div>
				<div style="color: #cbd5e1; font-size: 12px; margin-top: 4px;">
					High-CTR snippet with actionable CTA constrained strictly to 140–160 chars.
				</div>
			</div>
			<div style="background: rgba(15, 23, 42, 0.6); padding: 10px 14px; border-radius: 8px; border: 1px solid #334155;">
				<div style="color: #34d399; font-weight: 600; font-size: 12px; display: flex; align-items: center; gap: 6px;">
					<span class="dashicons dashicons-admin-links"></span> 4. Internal Backlinks
				</div>
				<div style="color: #cbd5e1; font-size: 12px; margin-top: 4px;">
					Automated internal backlink rules registered in database with canonical tagging.
				</div>
			</div>
		</div>
	</div>

	<!-- Transient Cache Notice Banner -->
	<div class="blogspud-card blogspud-transient-banner">
		<div class="transient-info-left">
			<span class="dashicons <?php echo $loaded_from_cache ? 'dashicons-database' : 'dashicons-clock'; ?>"></span>
			<div>
				<strong>
					<?php if ( $loaded_from_cache ) : ?>
						<?php esc_html_e( 'Loaded via WordPress Transients (High Performance Mode)', 'blogspud-advanced-seo' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Fresh Real-time Audit Calculated & Stored into Transient', 'blogspud-advanced-seo' ); ?>
					<?php endif; ?>
				</strong>
				<span class="transient-meta-text">
					<?php
					printf(
						/* translators: 1: time ago string, 2: transient key */
						esc_html__( 'Audited %1$s ago. Stored in transient `%2$s` (12-hour TTL). Automatically refreshed on post publish/save.', 'blogspud-advanced-seo' ),
						esc_html( $cached_time_ago ),
						'blogspud_seo_audit_stats'
					);
					?>
				</span>
			</div>
		</div>
		<div class="transient-info-right">
			<span class="badge <?php echo $loaded_from_cache ? 'badge-cache-hit' : 'badge-cache-miss'; ?>">
				<?php echo $loaded_from_cache ? esc_html__( 'Transient: HIT', 'blogspud-advanced-seo' ) : esc_html__( 'Transient: FRESH', 'blogspud-advanced-seo' ); ?>
			</span>
		</div>
	</div>

	<!-- Primary Metric KPI Grid -->
	<div class="blogspud-metric-grid blogspud-dashboard-kpi">
		<!-- 1. SEO Health Score -->
		<div class="blogspud-card metric-card <?php echo esc_attr( $audit_stats['grade_class'] ); ?>">
			<div class="metric-score-dial" style="border-color: <?php echo esc_attr( $audit_stats['grade_color'] ); ?>;">
				<span class="score-number"><?php echo esc_html( $audit_stats['score'] ); ?></span>
				<span class="score-unit">/100</span>
			</div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'SEO Health Score', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val" style="color: <?php echo esc_attr( $audit_stats['grade_color'] ); ?>;">
					<?php echo esc_html( $audit_stats['grade_label'] ); ?>
				</div>
				<div class="metric-sub">
					<?php
					printf(
						/* translators: %d: total published items */
						esc_html__( 'Evaluated across %d published assets', 'blogspud-advanced-seo' ),
						(int) $audit_stats['total_published']
					);
					?>
				</div>
			</div>
		</div>

		<!-- 2. Total Indexed Pages -->
		<div class="blogspud-card metric-card">
			<div class="metric-icon"><span class="dashicons dashicons-admin-site-alt3" style="color: #2271b1;"></span></div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Total Indexed Pages', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val"><?php echo esc_html( number_format_i18n( $audit_stats['total_indexed'] ) ); ?></div>
				<div class="metric-sub">
					<?php if ( $audit_stats['noindex_count'] > 0 ) : ?>
						<span class="text-warning">
							<?php
							printf(
								/* translators: %d: noindexed items */
								esc_html__( '%d pages marked noindex', 'blogspud-advanced-seo' ),
								(int) $audit_stats['noindex_count']
							);
							?>
						</span>
					<?php else : ?>
						<span class="text-success"><?php esc_html_e( '100% indexable by search engines', 'blogspud-advanced-seo' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<!-- 3. Duplicate Titles -->
		<div class="blogspud-card metric-card <?php echo $audit_stats['dup_clusters_count'] > 0 ? 'status-warning' : 'status-good'; ?>">
			<div class="metric-icon">
				<span class="dashicons <?php echo $audit_stats['dup_clusters_count'] > 0 ? 'dashicons-warning' : 'dashicons-yes-alt'; ?>"></span>
			</div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Duplicate Titles', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val"><?php echo esc_html( number_format_i18n( $audit_stats['dup_clusters_count'] ) ); ?></div>
				<div class="metric-sub">
					<?php if ( $audit_stats['total_dup_posts'] > 0 ) : ?>
						<span class="text-danger">
							<?php
							printf(
								/* translators: %d: count of affected posts */
								esc_html__( '%d posts share duplicate titles', 'blogspud-advanced-seo' ),
								(int) $audit_stats['total_dup_posts']
							);
							?>
						</span>
					<?php else : ?>
						<span class="text-success"><?php esc_html_e( 'Zero duplicate titles detected', 'blogspud-advanced-seo' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<!-- 4. Missing Meta Descriptions -->
		<div class="blogspud-card metric-card <?php echo $audit_stats['missing_desc_count'] > 0 ? 'status-warning' : 'status-good'; ?>">
			<div class="metric-icon">
				<span class="dashicons <?php echo $audit_stats['missing_desc_count'] > 0 ? 'dashicons-edit' : 'dashicons-yes-alt'; ?>"></span>
			</div>
			<div class="metric-content">
				<div class="metric-label"><?php esc_html_e( 'Missing Descriptions', 'blogspud-advanced-seo' ); ?></div>
				<div class="metric-val"><?php echo esc_html( number_format_i18n( $audit_stats['missing_desc_count'] ) ); ?></div>
				<div class="metric-sub">
					<?php if ( $audit_stats['missing_desc_count'] > 0 ) : ?>
						<span class="text-warning">
							<?php
							printf(
								/* translators: %d: coverage percentage */
								esc_html__( '%d%% snippet description coverage', 'blogspud-advanced-seo' ),
								(int) $desc_coverage_pct
							);
							?>
						</span>
					<?php else : ?>
						<span class="text-success"><?php esc_html_e( 'All published posts have snippets', 'blogspud-advanced-seo' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>

	<!-- Health Score Breakdown Bars -->
	<div class="blogspud-card">
		<div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
			<h2 style="margin: 0; display: flex; align-items: center; gap: 8px;">
				<span class="dashicons dashicons-analytics"></span>
				<?php esc_html_e( 'SEO Health & Quality Factors Breakdown', 'blogspud-advanced-seo' ); ?>
			</h2>
			<div>
				<button type="button" class="button button-primary button-large blogspud-js-autofix-all" data-batch-size="12" style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); border-color: #047857; color: #fff; font-weight: 700; box-shadow: 0 3px 10px rgba(16, 185, 129, 0.35); display: inline-flex; align-items: center; gap: 8px; padding: 4px 16px;">
					<span class="dashicons dashicons-superhero"></span>
					<strong><?php esc_html_e( '⚡ One-Click Auto Fix All Issues', 'blogspud-advanced-seo' ); ?></strong>
				</button>
			</div>
		</div>

		<?php
		$issues_list = array();
		if ( (int) $audit_stats['missing_desc_count'] > 0 ) {
			$issues_list[] = sprintf(
				/* translators: 1: count, 2: coverage percentage */
				_n( '%1$d post missing meta description (%2$d%% coverage)', '%1$d posts missing meta descriptions (%2$d%% coverage)', (int) $audit_stats['missing_desc_count'], 'blogspud-advanced-seo' ),
				(int) $audit_stats['missing_desc_count'],
				(int) $desc_coverage_pct
			);
		}
		if ( (int) $audit_stats['total_dup_posts'] > 0 ) {
			$issues_list[] = sprintf(
				/* translators: 1: duplicate posts summary, 2: duplicate clusters summary */
				__( '%1$s (%2$s)', 'blogspud-advanced-seo' ),
				sprintf(
					_n( '%d post sharing a duplicate title', '%d posts share duplicate titles', (int) $audit_stats['total_dup_posts'], 'blogspud-advanced-seo' ),
					(int) $audit_stats['total_dup_posts']
				),
				sprintf(
					_n( '%d cluster', '%d clusters', (int) $audit_stats['dup_clusters_count'], 'blogspud-advanced-seo' ),
					(int) $audit_stats['dup_clusters_count']
				)
			);
		}
		if ( (int) $error_404_count > 0 ) {
			$issues_list[] = sprintf(
				/* translators: %d: count */
				_n( '%d unresolved 404 error', '%d unresolved 404 errors', (int) $error_404_count, 'blogspud-advanced-seo' ),
				(int) $error_404_count
			);
		}

		$total_issue_categories = count( $issues_list );
		if ( $total_issue_categories > 0 ) :
		?>
			<div style="background: #fff1f2; border: 1px solid #fecdd3; border-left: 5px solid #e11d48; padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
				<div>
					<strong style="color: #9f1239; font-size: 14px; display: flex; align-items: center; gap: 6px;">
						<span class="dashicons dashicons-warning" style="color: #e11d48;"></span>
						<?php
						printf(
							/* translators: %d: issue count */
							_n( '%d Issue Affecting Your SEO Health Score', '%d Issues Affecting Your SEO Health Score', $total_issue_categories, 'blogspud-advanced-seo' ),
							$total_issue_categories
						);
						?>
					</strong>
					<p style="margin: 4px 0 0; color: #be123c; font-size: 13px;">
						<?php echo esc_html( implode( ' • ', $issues_list ) ); ?>.
						<?php esc_html_e( 'Click "Auto-Fix All Issues Now" to automatically resolve them to 100%!', 'blogspud-advanced-seo' ); ?>
					</p>
				</div>
				<button type="button" class="button button-primary blogspud-js-autofix-all" data-batch-size="12" style="background: #e11d48; border-color: #be123c; color: #fff; font-weight: 700;">
					<span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Auto-Fix All Issues Now', 'blogspud-advanced-seo' ); ?>
				</button>
			</div>
		<?php endif; ?>
		<div class="blogspud-factors-grid">
			<!-- Factor 1: Title Uniqueness -->
			<div class="factor-item">
				<div class="factor-header">
					<span class="factor-name"><?php esc_html_e( 'Title Uniqueness', 'blogspud-advanced-seo' ); ?></span>
					<span class="factor-pct"><?php echo esc_html( $title_unique_pct ); ?>%</span>
				</div>
				<div class="blogspud-progress-track">
					<div class="blogspud-progress-fill <?php echo $title_unique_pct >= 90 ? 'fill-good' : ( $title_unique_pct >= 70 ? 'fill-warning' : 'fill-danger' ); ?>" style="width: <?php echo esc_attr( $title_unique_pct ); ?>%;"></div>
				</div>
				<div class="factor-desc">
					<?php
					printf(
						/* translators: 1: unique count, 2: total count */
						esc_html__( '%1$d unique titles across %2$d assets', 'blogspud-advanced-seo' ),
						max( 0, (int) $audit_stats['total_published'] - (int) $audit_stats['total_dup_posts'] ),
						(int) $audit_stats['total_published']
					);
					?>
				</div>
			</div>

			<!-- Factor 2: Meta Description Coverage -->
			<div class="factor-item">
				<div class="factor-header">
					<span class="factor-name"><?php esc_html_e( 'Meta Description Coverage', 'blogspud-advanced-seo' ); ?></span>
					<span class="factor-pct"><?php echo esc_html( $desc_coverage_pct ); ?>%</span>
				</div>
				<div class="blogspud-progress-track">
					<div class="blogspud-progress-fill <?php echo $desc_coverage_pct >= 90 ? 'fill-good' : ( $desc_coverage_pct >= 70 ? 'fill-warning' : 'fill-danger' ); ?>" style="width: <?php echo esc_attr( $desc_coverage_pct ); ?>%;"></div>
				</div>
				<div class="factor-desc">
					<?php
					printf(
						/* translators: 1: covered count, 2: total count */
						esc_html__( '%1$d with custom snippets out of %2$d', 'blogspud-advanced-seo' ),
						max( 0, (int) $audit_stats['total_published'] - (int) $audit_stats['missing_desc_count'] ),
						(int) $audit_stats['total_published']
					);
					?>
				</div>
			</div>

			<!-- Factor 3: Search Engine Indexability -->
			<div class="factor-item">
				<div class="factor-header">
					<span class="factor-name"><?php esc_html_e( 'Search Engine Indexability', 'blogspud-advanced-seo' ); ?></span>
					<span class="factor-pct"><?php echo esc_html( $indexable_pct ); ?>%</span>
				</div>
				<div class="blogspud-progress-track">
					<div class="blogspud-progress-fill fill-good" style="width: <?php echo esc_attr( $indexable_pct ); ?>%;"></div>
				</div>
				<div class="factor-desc">
					<?php
					printf(
						/* translators: 1: indexed count, 2: noindexed count */
						esc_html__( '%1$d indexed (%2$d set to noindex)', 'blogspud-advanced-seo' ),
						(int) $audit_stats['total_indexed'],
						(int) $audit_stats['noindex_count']
					);
					?>
				</div>
			</div>

			<!-- Factor 4: Redirects & 404 Health -->
			<div class="factor-item">
				<div class="factor-header">
					<span class="factor-name"><?php esc_html_e( 'Crawl & Redirect Hygiene', 'blogspud-advanced-seo' ); ?></span>
					<span class="factor-pct"><?php echo $error_404_count === 0 ? '100%' : '90%'; ?></span>
				</div>
				<div class="blogspud-progress-track">
					<div class="blogspud-progress-fill <?php echo $error_404_count === 0 ? 'fill-good' : 'fill-warning'; ?>" style="width: <?php echo $error_404_count === 0 ? '100%' : '90%'; ?>;"></div>
				</div>
				<div class="factor-desc">
					<?php
					printf(
						/* translators: 1: active redirects, 2: unresolved 404s */
						esc_html__( '%1$d active redirects &bull; %2$d unresolved 404s', 'blogspud-advanced-seo' ),
						(int) $redirect_count,
						(int) $error_404_count
					);
					?>
				</div>
			</div>
		</div>
	</div>

	<!-- 2-Column Audit Inspections -->
	<div class="blogspud-grid-2col">
		<!-- Section: Duplicate Titles Inspector -->
		<div class="blogspud-card">
			<h2>
				<span class="dashicons dashicons-warning"></span>
				<?php esc_html_e( 'Duplicate Titles Audit', 'blogspud-advanced-seo' ); ?>
				<span class="badge <?php echo $audit_stats['dup_clusters_count'] > 0 ? 'badge-warning' : 'badge-success'; ?>">
					<?php echo esc_html( $audit_stats['dup_clusters_count'] ); ?> <?php esc_html_e( 'Clusters', 'blogspud-advanced-seo' ); ?>
				</span>
			</h2>

			<?php if ( empty( $audit_stats['dup_title_samples'] ) ) : ?>
				<div class="blogspud-empty-state-card text-success">
					<span class="dashicons dashicons-yes-alt"></span>
					<strong><?php esc_html_e( 'Zero Duplicate Titles Found!', 'blogspud-advanced-seo' ); ?></strong>
					<p><?php esc_html_e( 'Every published page, post, and job listing has an individual unique title tag. Search engines can distinguish each page clearly.', 'blogspud-advanced-seo' ); ?></p>
				</div>
			<?php else : ?>
				<p class="description">
					<?php esc_html_e( 'Pages with identical titles compete against each other on Google (keyword cannibalization). Fix by assigning distinct keywords.', 'blogspud-advanced-seo' ); ?>
				</p>
				<table class="widefat striped blogspud-audit-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Duplicate Title Tag', 'blogspud-advanced-seo' ); ?></th>
							<th style="width: 80px; text-align: center;"><?php esc_html_e( 'Hits', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Affected Post IDs / Actions', 'blogspud-advanced-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $audit_stats['dup_title_samples'] as $dup ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $dup['title'] ); ?></strong>
								</td>
								<td style="text-align: center;">
									<span class="badge badge-warning"><?php echo esc_html( $dup['count'] ); ?></span>
								</td>
								<td>
									<div class="post-id-chips">
										<?php
										foreach ( $dup['post_ids'] as $pid ) :
											$pid = (int) $pid;
											$edit_url = get_edit_post_link( $pid );
											$auto_fix_dup_url = wp_nonce_url(
												add_query_arg( array( 'auto_fix_post' => $pid ) ),
												'blogspud_auto_fix_post_' . $pid
											);
										?>
											<a href="<?php echo esc_url( $auto_fix_dup_url ); ?>" class="post-id-chip" style="color:#059669; border-color:#a7f3d0;" title="<?php esc_attr_e( 'Auto-Fix title uniqueness, 8 keywords, description & backlinks', 'blogspud-advanced-seo' ); ?>">
												#<?php echo esc_html( $pid ); ?>
												<span class="dashicons dashicons-magic"></span>
											</a>
											<a href="<?php echo esc_url( $edit_url ? $edit_url : '#' ); ?>" target="_blank" class="post-id-chip" title="<?php esc_attr_e( 'Edit this post manually in WordPress editor', 'blogspud-advanced-seo' ); ?>">
												<span class="dashicons dashicons-edit"></span>
											</a>
										<?php endforeach; ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>

		<!-- Section: Missing Meta Descriptions Queue -->
		<div class="blogspud-card">
			<h2>
				<span class="dashicons dashicons-edit"></span>
				<?php esc_html_e( 'Missing Meta Descriptions Queue', 'blogspud-advanced-seo' ); ?>
				<span class="badge <?php echo $audit_stats['missing_desc_count'] > 0 ? 'badge-warning' : 'badge-success'; ?>">
					<?php echo esc_html( $audit_stats['missing_desc_count'] ); ?> <?php esc_html_e( 'Posts', 'blogspud-advanced-seo' ); ?>
				</span>
			</h2>

			<?php if ( empty( $audit_stats['missing_desc_samples'] ) ) : ?>
				<div class="blogspud-empty-state-card text-success">
					<span class="dashicons dashicons-yes-alt"></span>
					<strong><?php esc_html_e( '100% Meta Description Coverage!', 'blogspud-advanced-seo' ); ?></strong>
					<p><?php esc_html_e( 'All published content has explicit meta description snippets configured. No auto-generated fallback excerpts needed.', 'blogspud-advanced-seo' ); ?></p>
				</div>
			<?php else : ?>
				<p class="description">
					<?php esc_html_e( 'Posts missing descriptions force Google to fabricate snippets. Add 140-160 character call-to-action descriptions below.', 'blogspud-advanced-seo' ); ?>
				</p>
				<table class="widefat striped blogspud-audit-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Post Title', 'blogspud-advanced-seo' ); ?></th>
							<th><?php esc_html_e( 'Type', 'blogspud-advanced-seo' ); ?></th>
							<th style="width: 100px; text-align: right;"><?php esc_html_e( 'Action', 'blogspud-advanced-seo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $audit_stats['missing_desc_samples'] as $item ) : ?>
							<?php
							$item_id   = (int) $item->ID;
							$edit_url  = get_edit_post_link( $item_id );
							$post_name = ! empty( $item->post_title ) ? $item->post_title : sprintf( __( '(no title #%d)', 'blogspud-advanced-seo' ), $item_id );
							?>
							<tr>
								<td>
									<strong><?php echo esc_html( $post_name ); ?></strong>
									<div class="row-actions-meta">ID: <?php echo esc_html( $item_id ); ?> &bull; <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $item->post_date ) ) ); ?></div>
								</td>
								<td>
									<code><?php echo esc_html( $item->post_type ); ?></code>
								</td>
								<td style="text-align: right; white-space: nowrap;">
									<?php
									$auto_fix_item_url = wp_nonce_url(
										add_query_arg( array( 'auto_fix_post' => $item_id ) ),
										'blogspud_auto_fix_post_' . $item_id
									);
									?>
									<a href="<?php echo esc_url( $auto_fix_item_url ); ?>" class="button button-small button-primary" style="background:#059669;border-color:#047857;color:#fff;margin-right:4px;" title="<?php esc_attr_e( 'Auto-generate 8 keywords, unique title, description, and internal backlinks', 'blogspud-advanced-seo' ); ?>">
										<span class="dashicons dashicons-magic"></span> <?php esc_html_e( 'Auto-Fix', 'blogspud-advanced-seo' ); ?>
									</a>
									<a href="<?php echo esc_url( $edit_url ? $edit_url : '#' ); ?>" target="_blank" class="button button-small button-secondary">
										<?php esc_html_e( 'Write', 'blogspud-advanced-seo' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>

	<!-- Bottom Row: Job Portal SEO Checklist & Recent Operations Audit -->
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
