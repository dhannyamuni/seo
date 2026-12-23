<?php
/**
 * Admin menus, post metaboxes, and settings controller.
 *
 * @package BlogSpud\AdvancedSEO\Admin
 */

namespace BlogSpud\AdvancedSEO\Admin;

use BlogSpud\AdvancedSEO\Database;
use BlogSpud\AdvancedSEO\Security;
use BlogSpud\AdvancedSEO\Settings;
use BlogSpud\AdvancedSEO\SEO_Meta;
use BlogSpud\AdvancedSEO\Job_Schema;
use BlogSpud\AdvancedSEO\Keyword_Analyzer;
use BlogSpud\AdvancedSEO\Content_Analysis;
use BlogSpud\AdvancedSEO\Redirects;
use BlogSpud\AdvancedSEO\Monitor_404;
use BlogSpud\AdvancedSEO\Rank_Tracker;
use BlogSpud\AdvancedSEO\Search_Console;
use BlogSpud\AdvancedSEO\Image_SEO;
use BlogSpud\AdvancedSEO\Auto_Audit_Fixer;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin {

	/**
	 * Register admin hooks.
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_admin_menus' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save_post_seo_metabox' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

		// AJAX endpoints.
		add_action( 'wp_ajax_blogspud_seo_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_blogspud_seo_quick_connect_webmasters', array( $this, 'ajax_quick_connect_webmasters' ) );
		add_action( 'wp_ajax_blogspud_seo_add_redirect', array( $this, 'ajax_add_redirect' ) );
		add_action( 'wp_ajax_blogspud_seo_ignore_404', array( $this, 'ajax_ignore_404' ) );
		add_action( 'wp_ajax_blogspud_seo_add_keyword', array( $this, 'ajax_add_keyword' ) );
		add_action( 'wp_ajax_blogspud_seo_reset_settings', array( $this, 'ajax_reset_settings' ) );
		add_action( 'wp_ajax_blogspud_seo_auto_fix_all', array( $this, 'ajax_auto_fix_all' ) );
		add_action( 'wp_ajax_blogspud_seo_auto_fix_post', array( $this, 'ajax_auto_fix_post' ) );
		add_action( 'wp_ajax_blogspud_seo_inspect_duplicates', array( $this, 'ajax_inspect_duplicates' ) );
		add_action( 'wp_ajax_blogspud_seo_instant_index', array( $this, 'ajax_instant_index' ) );
		add_action( 'wp_ajax_blogspud_seo_lint_schema', array( $this, 'ajax_lint_schema' ) );
		add_action( 'wp_ajax_blogspud_seo_ping_rich_results', array( $this, 'ajax_ping_rich_results' ) );

		// Invalidate SEO health audit transient on content changes (including REST / n8n).
		add_action( 'save_post', array( $this, 'flush_audit_transient' ) );
		add_action( 'save_post_job_listing', array( $this, 'flush_audit_transient' ) );
		add_action( 'wp_after_insert_post', array( $this, 'flush_audit_transient' ) );
		add_action( 'rest_after_insert_job_listing', array( $this, 'flush_audit_transient' ) );
		add_action( 'deleted_post', array( $this, 'flush_audit_transient' ) );

		// Live Schema & Meta description columns on wp-admin/edit.php?post_type=job_listing.
		$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		if ( ! in_array( 'job_listing', $job_types, true ) ) {
			$job_types[] = 'job_listing';
		}
		foreach ( $job_types as $job_pt ) {
			add_filter( "manage_{$job_pt}_posts_columns", array( $this, 'register_job_listing_columns' ), 20 );
			add_action( "manage_{$job_pt}_posts_custom_column", array( $this, 'render_job_listing_column' ), 20, 2 );
		}
	}

	/**
	 * Flush SEO health audit transient cache safely.
	 */
	public function flush_audit_transient(): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		delete_transient( Auto_Audit_Fixer::AUDIT_TRANSIENT );
	}

	/**
	 * Register live Schema and Meta description columns on job listing tables.
	 *
	 * @param array<string, string> $columns Existing columns.
	 * @return array<string, string>
	 */
	public function register_job_listing_columns( array $columns ): array {
		// Remove any empty duplicate generic labels if not managed here.
		$columns['blogspud_seo_schema']    = esc_html__( 'Schema', 'blogspud-advanced-seo' );
		$columns['blogspud_seo_meta_desc'] = esc_html__( 'Meta description', 'blogspud-advanced-seo' );
		return $columns;
	}

	/**
	 * Render live JobPosting Schema and Meta description cells on job listing tables.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Post ID.
	 */
	public function render_job_listing_column( string $column, int $post_id ): void {
		if ( 'blogspud_seo_schema' === $column ) {
			$status = Job_Schema::get_schema_column_status( $post_id );
			if ( empty( $status['active'] ) ) {
				echo '<span style="color:#64748b;" title="' . esc_attr__( 'Publish this job listing to emit JobPosting JSON-LD.', 'blogspud-advanced-seo' ) . '">—</span>';
				return;
			}

			if ( 'valid' === $status['status'] ) {
				$tooltip = sprintf(
					/* translators: 1: employer name, 2: job location */
					__( 'Active JobPosting JSON-LD ready for Google for Jobs (%1$s — %2$s)', 'blogspud-advanced-seo' ),
					$status['company'] ?: 'BlogSpud',
					$status['location'] ?: 'Tiruppur'
				);
				echo '<span title="' . esc_attr( $tooltip ) . '" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:600;background:#dcfce7;color:#166534;border:1px solid #86efac;">&#10003; ' . esc_html( $status['label'] ) . '</span>';
				return;
			}

			$reasons = array();
			if ( ! empty( $status['expired'] ) ) {
				$reasons[] = __( 'Expired', 'blogspud-advanced-seo' );
			}
			if ( ! empty( $status['missing'] ) ) {
				$reasons[] = sprintf(
					/* translators: %s: comma-separated list of missing fields */
					__( 'Missing: %s', 'blogspud-advanced-seo' ),
					implode( ', ', $status['missing'] )
				);
			}
			$note = implode( ' • ', $reasons );
			echo '<span title="' . esc_attr( $note ) . '" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:600;background:#fef3c7;color:#92400e;border:1px solid #fcd34d;">&#9888; ' . esc_html( $status['label'] ) . '</span>';
			if ( '' !== $note ) {
				echo '<div style="font-size:11px;color:#92400e;margin-top:2px;">' . esc_html( $note ) . '</div>';
			}
			return;
		}

		if ( 'blogspud_seo_meta_desc' === $column ) {
			// Read strictly from the same canonical meta key used by Auto_Audit_Fixer and SEO_Meta.
			$desc = SEO_Meta::get_post_meta_description( $post_id );
			if ( '' === $desc ) {
				echo '<span style="color:#94a3b8;font-style:italic;">' . esc_html__( 'Not set', 'blogspud-advanced-seo' ) . '</span>';
				return;
			}

			$len     = mb_strlen( $desc );
			$preview = $len > 90 ? mb_substr( $desc, 0, 87 ) . '…' : $desc;
			$color   = ( $len >= 120 && $len <= 165 ) ? '#166534' : '#92400e';
			echo '<div title="' . esc_attr( $desc ) . '" style="font-size:12px;line-height:1.35;color:#1e293b;">' . esc_html( $preview ) . '</div>';
			echo '<div style="font-size:11px;color:' . esc_attr( $color ) . ';margin-top:2px;">' . esc_html( sprintf( __( '%d chars', 'blogspud-advanced-seo' ), $len ) ) . '</div>';
		}
	}

	/**
	 * Register admin menu and sub-pages.
	 */
	public function register_admin_menus(): void {
		$capability = Security::REQUIRED_CAPABILITY;

		add_menu_page(
			esc_html__( 'BlogSpud SEO Pro', 'blogspud-advanced-seo' ),
			esc_html__( 'BlogSpud SEO', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo',
			array( $this, 'render_dashboard_page' ),
			'dashicons-chart-line',
			30
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Dashboard — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Dashboard', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo',
			array( $this, 'render_dashboard_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Titles & Meta — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Titles & Meta', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-titles',
			array( $this, 'render_titles_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Job SEO & Schema — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Job SEO & Schema', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-job-schema',
			array( $this, 'render_job_schema_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'JSON-LD Linter & Rich Results — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'JSON-LD Linter', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-schema-linter',
			array( $this, 'render_schema_linter_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Employer Brand SEO — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Employer SEO', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-employer',
			array( $this, 'render_employer_seo_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'XML Sitemaps — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'XML Sitemaps', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-sitemaps',
			array( $this, 'render_sitemaps_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Search Console & GEO — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Search Console & GEO', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-gsc-geo',
			array( $this, 'render_gsc_geo_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Redirects & 404 — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Redirects & 404', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-redirects',
			array( $this, 'render_redirects_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Rank Tracker — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Rank Tracking', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-rank-tracker',
			array( $this, 'render_rank_tracker_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Local SEO & Schema — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Local SEO', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-local',
			array( $this, 'render_local_seo_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Tools & Emergency Reset', 'blogspud-advanced-seo' ),
			esc_html__( 'Tools & Reset', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-tools',
			array( $this, 'render_tools_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'Settings — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Settings', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-settings',
			array( $this, 'render_settings_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'SEO Action Audit Log — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Audit Log', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-audit-log',
			array( $this, 'render_audit_log_page' )
		);

		add_submenu_page(
			'blogspud-seo',
			esc_html__( 'SEO Security & Site Hardening — BlogSpud SEO', 'blogspud-advanced-seo' ),
			esc_html__( 'Security', 'blogspud-advanced-seo' ),
			$capability,
			'blogspud-seo-security',
			array( $this, 'render_security_page' )
		);
	}

	/**
	 * Register per-post SEO metabox.
	 */
	public function register_meta_boxes(): void {
		$default_screens = array(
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
		);
		$public_types = function_exists( 'get_post_types' ) ? get_post_types( array( 'public' => true ) ) : array();
		$screens = array_unique( array_merge( $default_screens, array_values( $public_types ) ) );
		$screens = array_diff( $screens, array( 'attachment', 'revision', 'nav_menu_item', 'custom_css', 'customize_changeset' ) );
		$screens = apply_filters( 'blogspud_seo_metabox_screens', $screens );

		foreach ( $screens as $screen ) {
			add_meta_box(
				'blogspud_seo_meta_box',
				esc_html__( 'BlogSpud Advanced SEO Pro', 'blogspud-advanced-seo' ),
				array( $this, 'render_meta_box_content' ),
				$screen,
				'normal',
				'high'
			);
		}
	}

	/**
	 * Render SEO metabox HTML on post editor screen.
	 *
	 * @param \WP_Post $post Current post.
	 */
	public function render_meta_box_content( \WP_Post $post ): void {
		wp_nonce_field( 'blogspud_seo_metabox_action', 'blogspud_seo_metabox_nonce' );

		$title     = get_post_meta( $post->ID, '_blogspud_seo_title', true );
		$desc      = get_post_meta( $post->ID, '_blogspud_seo_description', true );
		$keyword   = get_post_meta( $post->ID, '_blogspud_seo_focus_keyword', true );
		$secondary = get_post_meta( $post->ID, '_blogspud_seo_secondary_keywords', true );
		$canonical = get_post_meta( $post->ID, '_blogspud_seo_canonical', true );
		$robots    = get_post_meta( $post->ID, '_blogspud_seo_robots', true );
		$og_image  = get_post_meta( $post->ID, '_blogspud_seo_og_image', true );

		$seo_meta     = new SEO_Meta();
		$is_employer  = in_array( $post->post_type, array( 'employer', 'employers', 'superio_employer', 'job_search_employer' ), true );
		$is_candidate = in_array( $post->post_type, array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true );

		$clean_title = sanitize_text_field( $post->post_title );
		if ( $is_employer ) {
			$preview_title   = ! empty( $title ) ? $title : $seo_meta->replace_variables( Settings::get( 'title_template_employer', '%title% Jobs, Company Profile & Vacancies in %location% | %site_title%' ), $post->ID );
			$preview_desc    = ! empty( $desc ) ? $desc : $seo_meta->replace_variables( Settings::get( 'desc_template_employer', 'Explore career opportunities at %title% in %location%. Browse current vacancies, company background, factory address & contact details on BlogSpud.' ), $post->ID );
			$preview_keyword = ! empty( $keyword ) ? $keyword : $clean_title . ' Tiruppur Garment Manufacturer';
			$preview_sec_kws = ! empty( $secondary ) ? $secondary : $clean_title . ' Jobs, ' . $clean_title . ' Contact & Address, Garment Exporters in Tiruppur, ' . $clean_title . ' Careers';
			$entity_label    = __( 'Employer', 'blogspud-advanced-seo' );
		} elseif ( $is_candidate ) {
			$preview_title   = ! empty( $title ) ? $title : $seo_meta->replace_variables( Settings::get( 'title_template_candidate', '%title% - Candidate Profile & Resume in %location% | %site_title%' ), $post->ID );
			$preview_desc    = ! empty( $desc ) ? $desc : $seo_meta->replace_variables( Settings::get( 'desc_template_candidate', 'View verified candidate profile and resume for %title% in %location%. Browse skills, experience, and contact options on BlogSpud.' ), $post->ID );
			$preview_keyword = ! empty( $keyword ) ? $keyword : $clean_title . ' Candidate Profile';
			$preview_sec_kws = ! empty( $secondary ) ? $secondary : 'Hire ' . $clean_title . ', ' . $clean_title . ' Resume, Garment Specialist in Tiruppur';
			$entity_label    = __( 'Candidate / Employee', 'blogspud-advanced-seo' );
		} else {
			$preview_title   = ! empty( $title ) ? $title : $seo_meta->replace_variables( Settings::get( 'title_template_job', '%title% Jobs in %location% | %site_title%' ), $post->ID );
			$preview_desc    = ! empty( $desc ) ? $desc : $seo_meta->replace_variables( Settings::get( 'desc_template_job', 'Apply for %title% jobs in %location% on BlogSpud.' ), $post->ID );
			$preview_keyword = ! empty( $keyword ) ? $keyword : $clean_title . ' Jobs in Tiruppur';
			$preview_sec_kws = ! empty( $secondary ) ? $secondary : $clean_title . ' Vacancy, ' . $clean_title . ' Salary, Tiruppur Garment Jobs';
			$entity_label    = __( 'Listing', 'blogspud-advanced-seo' );
		}
		?>
		<div class="blogspud-metabox-wrapper">
			<!-- 1-Click Auto-Optimize & Clean SEO Action -->
			<div class="blogspud-metabox-actions" style="margin-bottom: 15px; padding: 10px 14px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px;">
				<div>
					<button type="button" class="button button-primary" id="blogspud-btn-autofix-post" data-post-id="<?php echo esc_attr( $post->ID ); ?>" style="font-weight: 600; background: #16a34a; border-color: #15803d;">
						<span class="dashicons dashicons-superhero" style="vertical-align: text-top; margin-right: 4px;"></span>
						<?php printf( esc_html__( 'Auto-Optimize & Clean SEO for %s (Title, Description & Focus Keyword)', 'blogspud-advanced-seo' ), esc_html( $entity_label ) ); ?>
					</button>
					<p class="description" style="margin: 4px 0 0; color: #166534;">
						<?php if ( $is_employer ) : ?>
							<?php esc_html_e( 'Auto-generates clean employer keywords, high-CTR manufacturer snippet, and Schema.org Organization structured data.', 'blogspud-advanced-seo' ); ?>
						<?php elseif ( $is_candidate ) : ?>
							<?php esc_html_e( 'Auto-generates candidate keywords, professional experience summary, and Schema.org Person structured data.', 'blogspud-advanced-seo' ); ?>
						<?php else : ?>
							<?php esc_html_e( 'Strips physical street addresses from focus keyword & builds high-CTR snippet with company, salary & experience.', 'blogspud-advanced-seo' ); ?>
						<?php endif; ?>
					</p>
				</div>
				<span id="blogspud-autofix-status" style="font-size: 12px; font-weight: 600;"></span>
			</div>

			<!-- Google SERP Snippet Preview -->
			<div class="blogspud-serp-preview">
				<div class="blogspud-serp-header">
					<span class="dashicons dashicons-google"></span>
					<strong><?php esc_html_e( 'Google Search Snippet Preview', 'blogspud-advanced-seo' ); ?></strong>
				</div>
				<div class="blogspud-serp-box">
					<div class="blogspud-serp-url"><?php echo esc_url( get_permalink( $post->ID ) ?: home_url( '/jobs/preview/' ) ); ?></div>
					<div class="blogspud-serp-title" id="blogspud-preview-title"><?php echo esc_html( $preview_title ); ?></div>
					<div class="blogspud-serp-desc" id="blogspud-preview-desc"><?php echo esc_html( $preview_desc ); ?></div>
				</div>
			</div>

			<div class="blogspud-form-grid">
				<div class="blogspud-form-field">
					<label for="blogspud_seo_title">
						<strong><?php esc_html_e( 'SEO Title', 'blogspud-advanced-seo' ); ?></strong>
						<span class="char-count">(<span id="title-count"><?php echo esc_html( mb_strlen( $title ) ); ?></span> / 60)</span>
					</label>
					<input type="text" id="blogspud_seo_title" name="blogspud_seo_title" value="<?php echo esc_attr( $title ); ?>" class="large-text" placeholder="<?php echo esc_attr( $preview_title ); ?>" />
					<p class="description"><?php esc_html_e( 'Variables allowed: %title%, %location%, %category%, %site_title%, %sep%', 'blogspud-advanced-seo' ); ?></p>
				</div>

				<div class="blogspud-form-field">
					<label for="blogspud_seo_description">
						<strong><?php esc_html_e( 'Meta Description', 'blogspud-advanced-seo' ); ?></strong>
						<span class="char-count">(<span id="desc-count"><?php echo esc_html( mb_strlen( $desc ) ); ?></span> / 160)</span>
					</label>
					<textarea id="blogspud_seo_description" name="blogspud_seo_description" rows="3" class="large-text" placeholder="<?php echo esc_attr( $preview_desc ); ?>"><?php echo esc_textarea( $desc ); ?></textarea>
				</div>

				<div class="blogspud-form-field">
					<label for="blogspud_seo_focus_keyword">
						<strong><?php esc_html_e( 'Focus Keyword (Primary Key #1)', 'blogspud-advanced-seo' ); ?></strong>
					</label>
					<input type="text" id="blogspud_seo_focus_keyword" name="blogspud_seo_focus_keyword" value="<?php echo esc_attr( $keyword ); ?>" class="large-text" placeholder="<?php echo esc_attr( $preview_keyword ); ?>" />
				</div>

				<div class="blogspud-form-field">
					<label for="blogspud_seo_secondary_keywords">
						<strong><?php esc_html_e( 'Secondary & LSI Keywords (Target 5+ Keywords Strategy)', 'blogspud-advanced-seo' ); ?></strong>
					</label>
					<input type="text" id="blogspud_seo_secondary_keywords" name="blogspud_seo_secondary_keywords" value="<?php echo esc_attr( $secondary ); ?>" class="large-text" placeholder="<?php echo esc_attr( $preview_sec_kws ); ?>" />
					<p class="description"><?php esc_html_e( 'Enter at least 4 comma-separated secondary keywords to target 5+ search intents simultaneously.', 'blogspud-advanced-seo' ); ?></p>
				</div>

				<div class="blogspud-form-row">
					<div class="blogspud-form-col">
						<label for="blogspud_seo_robots"><strong><?php esc_html_e( 'Robots Indexing', 'blogspud-advanced-seo' ); ?></strong></label>
						<select id="blogspud_seo_robots" name="blogspud_seo_robots">
							<option value="default" <?php selected( $robots, 'default' ); ?>><?php esc_html_e( 'Default (Index, Follow)', 'blogspud-advanced-seo' ); ?></option>
							<option value="noindex" <?php selected( $robots, 'noindex' ); ?>><?php esc_html_e( 'noindex, follow', 'blogspud-advanced-seo' ); ?></option>
							<option value="index" <?php selected( $robots, 'index' ); ?>><?php esc_html_e( 'Force Index', 'blogspud-advanced-seo' ); ?></option>
						</select>
					</div>
					<div class="blogspud-form-col">
						<label for="blogspud_seo_canonical"><strong><?php esc_html_e( 'Canonical URL Override', 'blogspud-advanced-seo' ); ?></strong></label>
						<input type="url" id="blogspud_seo_canonical" name="blogspud_seo_canonical" value="<?php echo esc_attr( $canonical ); ?>" class="regular-text" placeholder="<?php echo esc_url( get_permalink( $post->ID ) ); ?>" />
					</div>
				</div>

				<div class="blogspud-form-field">
					<label for="blogspud_seo_og_image"><strong><?php esc_html_e( 'Social Share Image (Open Graph / Twitter)', 'blogspud-advanced-seo' ); ?></strong></label>
					<input type="url" id="blogspud_seo_og_image" name="blogspud_seo_og_image" value="<?php echo esc_attr( $og_image ); ?>" class="large-text" placeholder="https://blogspud.com/wp-content/uploads/..." />
				</div>

				<!-- Image SEO & Google Discover Optimizer Card -->
				<?php
				$has_thumb = has_post_thumbnail( $post->ID );
				$smart_alt = class_exists( 'BlogSpud\AdvancedSEO\Image_SEO' )
					? ( new Image_SEO() )->generate_smart_alt_text( $post->ID )
					: sanitize_text_field( $post->post_title );
				$slug_base = sanitize_title( $post->post_title );
				?>
				<div class="blogspud-image-seo-box" style="margin-top: 15px; padding: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px;">
					<h4 style="margin: 0 0 10px; font-size: 13px; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 6px;">
						<span class="dashicons dashicons-format-image" style="color: #0284c7;"></span>
						<?php esc_html_e( 'Image SEO & Google Discover Guidelines', 'blogspud-advanced-seo' ); ?>
					</h4>
					<div style="display: grid; grid-template-columns: 1fr; gap: 8px; font-size: 12px; color: #475569;">
						<div>
							<strong><?php esc_html_e( 'Featured Image Status:', 'blogspud-advanced-seo' ); ?></strong>
							<?php if ( $has_thumb ) : ?>
								<span style="color: #16a34a; font-weight: 600;">✓ <?php esc_html_e( 'Featured image is set.', 'blogspud-advanced-seo' ); ?></span>
							<?php else : ?>
								<span style="color: #ea580c; font-weight: 600;">⚠️ <?php esc_html_e( 'No featured image set! Add one in the right sidebar under "Job → Set featured image".', 'blogspud-advanced-seo' ); ?></span>
							<?php endif; ?>
						</div>
						<div>
							<strong><?php esc_html_e( 'Automated Smart Alt-Text:', 'blogspud-advanced-seo' ); ?></strong>
							<code style="background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px; display: inline-block; font-size: 11px;"><?php echo esc_html( $smart_alt ); ?></code>
							<span class="description" style="display: block; margin-top: 2px;"><?php esc_html_e( 'BlogSpud SEO automatically injects this clean, address-free Alt Text into your image tags for Google Image Search.', 'blogspud-advanced-seo' ); ?></span>
						</div>
						<div>
							<strong><?php esc_html_e( 'Recommended Filename:', 'blogspud-advanced-seo' ); ?></strong>
							<code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px;"><?php echo esc_html( $slug_base ); ?>.webp</code>
						</div>
						<div>
							<strong><?php esc_html_e( 'Optimal Specs for Google & WhatsApp:', 'blogspud-advanced-seo' ); ?></strong>
							<span>1200 &times; 630 px (16:9 ratio) &bull; Format: WebP or PNG &bull; File size: &lt; 150 KB</span>
						</div>
					</div>
				</div>

				<!-- Generative Engine Optimization (GEO) & AI Search Citation Card -->
				<div class="blogspud-geo-ai-box" style="margin-top: 15px; padding: 14px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px;">
					<h4 style="margin: 0 0 10px; font-size: 13px; font-weight: 700; color: #166534; display: flex; align-items: center; justify-content: space-between;">
						<span style="display: flex; align-items: center; gap: 6px;">
							<span class="dashicons dashicons-superhero-alt" style="color: #16a34a;"></span>
							<?php esc_html_e( 'Generative Engine Optimization (GEO) Status', 'blogspud-advanced-seo' ); ?>
						</span>
						<span style="background: #16a34a; color: #fff; font-size: 10px; padding: 2px 7px; border-radius: 12px; text-transform: uppercase; font-weight: 700;">AI Grounded</span>
					</h4>
					<div style="font-size: 12px; color: #15803d; line-height: 1.5;">
						<p style="margin: 0 0 8px;">
							<strong>🤖 <?php esc_html_e( 'AI Engines (Google Gemini, Perplexity, ChatGPT):', 'blogspud-advanced-seo' ); ?></strong>
							<?php esc_html_e( 'Structured JSON-LD schema (JobPosting / Organization) and geographic meta tags are active on this page. AI engines use these direct data points to cite BlogSpud as the source in AI Search Summaries.', 'blogspud-advanced-seo' ); ?>
						</p>
						<div style="display: flex; flex-wrap: wrap; gap: 8px;">
							<span style="background: #dcfce7; border: 1px solid #86efac; padding: 3px 8px; border-radius: 4px; font-size: 11px;">✓ Entity Grounding (Tiruppur Cluster)</span>
							<span style="background: #dcfce7; border: 1px solid #86efac; padding: 3px 8px; border-radius: 4px; font-size: 11px;">✓ Zero-Click AI Salary/Role Extraction</span>
							<span style="background: #dcfce7; border: 1px solid #86efac; padding: 3px 8px; border-radius: 4px; font-size: 11px;">✓ High Citation Probability</span>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Save metabox data with strict nonce and permission verification.
	 * Includes automatic address filtering and SEO sanitization.
	 *
	 * @param int|string $post_id Post ID.
	 * @param \WP_Post|null $post Post object.
	 */
	public function save_post_seo_metabox( $post_id, $post = null ): void {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return;
		}

		if ( ! ( $post instanceof \WP_Post ) ) {
			$post = get_post( $post_id );
		}
		if ( ! $post ) {
			return;
		}

		if ( ! isset( $_POST['blogspud_seo_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['blogspud_seo_metabox_nonce'] ) ), 'blogspud_seo_metabox_action' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( isset( $_POST['blogspud_seo_title'] ) ) {
			$title = Security::sanitize_string( $_POST['blogspud_seo_title'] );
			// Remove trailing dots (...) and excessive duplicate spaces
			$title = preg_replace( '/\.{2,}/', '', $title );
			$title = preg_replace( '/\s{2,}/', ' ', trim( $title ) );
			update_post_meta( $post_id, '_blogspud_seo_title', $title );
		}

		if ( isset( $_POST['blogspud_seo_description'] ) ) {
			$desc = Security::sanitize_textarea( $_POST['blogspud_seo_description'] );
			// If empty, auto-generate clean description template
			if ( empty( $desc ) ) {
				if ( class_exists( 'BlogSpud\AdvancedSEO\Auto_Audit_Fixer' ) ) {
					$auto_fixer = new Auto_Audit_Fixer();
					$desc       = $auto_fixer->generate_optimized_description( $post, $post->post_title, array() );
				}
			} elseif ( preg_match( '/\b(S\.?F\.?|Plot|No\.|Door|Near|Club|Road|Kangeyam)\b/i', $desc ) && mb_strlen( $desc ) > 80 && substr( trim( $desc ), -3 ) === '...' ) {
				// If meta description is raw address pasted in and cut off with "...", auto-generate clean description
				if ( class_exists( 'BlogSpud\AdvancedSEO\Auto_Audit_Fixer' ) ) {
					$auto_fixer = new Auto_Audit_Fixer();
					$desc       = $auto_fixer->generate_optimized_description( $post, $post->post_title, array() );
				}
			}
			update_post_meta( $post_id, '_blogspud_seo_description', $desc );
		}

		if ( isset( $_POST['blogspud_seo_focus_keyword'] ) ) {
			$kw = Security::sanitize_string( $_POST['blogspud_seo_focus_keyword'] );
			// If empty, auto-extract 8 keywords
			if ( empty( $kw ) && class_exists( 'BlogSpud\AdvancedSEO\Auto_Audit_Fixer' ) ) {
				$auto_fixer = new Auto_Audit_Fixer();
				$kw_pack    = $auto_fixer->generate_8_keywords( $post );
				if ( ! empty( $kw_pack['primary'] ) ) {
					$kw = $kw_pack['primary'];
					if ( empty( $_POST['blogspud_seo_secondary_keywords'] ) && ! empty( $kw_pack['secondary'] ) ) {
						update_post_meta( $post_id, Auto_Audit_Fixer::META_SECONDARY_KEYWORDS, implode( ', ', $kw_pack['secondary'] ) );
					}
					update_post_meta( $post_id, Auto_Audit_Fixer::META_ALL_8_KEYWORDS, $kw_pack['all_8'] );
				}
			} elseif ( preg_match( '/\b(S\.?F\.?|Plot|No\.|Door|Near|Club|Road|Street|Kangeyam|Nagar|\d{6})\b/i', $kw ) || mb_strlen( $kw ) > 60 ) {
				// If focus keyword contains street address, door numbers, or is over 60 chars, clean it automatically
				$clean_kw = preg_replace( '/\s+(?:in\s+)?S\.?F\.?.*$/i', '', $kw );
				$clean_kw = preg_replace( '/\s+(?:in\s+)?(?:Near|Plot|Door|No\.).*$/i', '', $clean_kw );
				$clean_kw = preg_replace( '/[-\d\s,]+$/', '', $clean_kw );
				$clean_kw = trim( $clean_kw );
				if ( empty( $clean_kw ) || mb_strlen( $clean_kw ) < 5 ) {
					$clean_kw = sanitize_text_field( $post->post_title );
				}
				$kw = $clean_kw;
			}
			update_post_meta( $post_id, '_blogspud_seo_focus_keyword', $kw );
		}

		if ( isset( $_POST['blogspud_seo_secondary_keywords'] ) ) {
			$sec_kws = Security::sanitize_textarea( $_POST['blogspud_seo_secondary_keywords'] );
			update_post_meta( $post_id, '_blogspud_seo_secondary_keywords', $sec_kws );
		}

		if ( isset( $_POST['blogspud_seo_canonical'] ) ) {
			update_post_meta( $post_id, '_blogspud_seo_canonical', Security::sanitize_url( $_POST['blogspud_seo_canonical'] ) );
		}
		if ( isset( $_POST['blogspud_seo_robots'] ) ) {
			update_post_meta( $post_id, '_blogspud_seo_robots', sanitize_key( $_POST['blogspud_seo_robots'] ) );
		}
		if ( isset( $_POST['blogspud_seo_og_image'] ) ) {
			update_post_meta( $post_id, '_blogspud_seo_og_image', Security::sanitize_url( $_POST['blogspud_seo_og_image'] ) );
		}
	}

	/**
	 * Enqueue admin stylesheet and scripts.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		// Only enqueue on our plugin pages or post editor.
		if ( ! str_contains( $hook, 'blogspud-seo' ) && ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_style(
			'blogspud-seo-admin',
			BLOGSPUD_SEO_URL . 'admin/css/admin.css',
			array(),
			BLOGSPUD_SEO_VERSION
		);

		wp_enqueue_script(
			'blogspud-seo-admin',
			BLOGSPUD_SEO_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			BLOGSPUD_SEO_VERSION,
			true
		);

		wp_localize_script(
			'blogspud-seo-admin',
			'blogspudSeoData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'blogspud_seo_admin_action' ),
				'strings' => array(
					'saving'   => esc_html__( 'Saving...', 'blogspud-advanced-seo' ),
					'saved'    => esc_html__( 'Settings Saved!', 'blogspud-advanced-seo' ),
					'error'    => esc_html__( 'An error occurred. Please try again.', 'blogspud-advanced-seo' ),
					'confirm'  => esc_html__( 'Are you sure you want to perform this action?', 'blogspud-advanced-seo' ),
				),
			)
		);
	}

	/**
	 * Render main dashboard page.
	 */
	public function render_dashboard_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-dashboard.php';
	}

	public function render_titles_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-titles-meta.php';
	}

	public function render_job_schema_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-job-schema.php';
	}

	public function render_schema_linter_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-schema-linter.php';
	}

	public function render_employer_seo_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-employer-seo.php';
	}

	public function render_sitemaps_page(): void {
		if ( ! empty( $_POST['settings'] ) && current_user_can( Security::REQUIRED_CAPABILITY ) && check_admin_referer( 'blogspud_seo_admin_action', 'blogspud_nonce' ) ) {
			$new_settings = wp_unslash( $_POST['settings'] );
			if ( is_array( $new_settings ) ) {
				Settings::update_all( $new_settings );
				if ( Settings::get( 'sitemap_enabled', 1 ) && \BlogSpud\AdvancedSEO\Conflict_Detector::should_output_sitemaps() ) {
					\BlogSpud\AdvancedSEO\Sitemap::register_rewrite_rules();
					update_option( \BlogSpud\AdvancedSEO\Sitemap::REWRITE_VERSION_OPTION, \BlogSpud\AdvancedSEO\Sitemap::REWRITE_VERSION, false );
					update_option( \BlogSpud\AdvancedSEO\Sitemap::OWNER_STATE_OPTION, 'blogspud', false );
				} else {
					update_option( \BlogSpud\AdvancedSEO\Sitemap::OWNER_STATE_OPTION, 'deferred', false );
				}
				flush_rewrite_rules( false );
				echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Sitemap settings saved and rewrite rules flushed successfully!', 'blogspud-advanced-seo' ) . '</strong></p></div>';
			}
		}
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-sitemaps.php';
	}

	public function render_gsc_geo_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-gsc-geo.php';
	}

	public function render_redirects_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-redirects.php';
	}

	public function render_rank_tracker_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-rank-tracker.php';
	}

	public function render_local_seo_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-local-seo.php';
	}

	public function render_tools_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-tools.php';
	}

	public function render_settings_page(): void {
		if ( ! empty( $_POST['settings'] ) && current_user_can( Security::REQUIRED_CAPABILITY ) && check_admin_referer( 'blogspud_seo_admin_action', 'blogspud_nonce' ) ) {
			$new_settings = wp_unslash( $_POST['settings'] );
			if ( is_array( $new_settings ) ) {
				Settings::update_all( $new_settings );
				echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Settings saved successfully!', 'blogspud-advanced-seo' ) . '</strong></p></div>';
			}
		}
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-settings.php';
	}

	public function render_audit_log_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-audit-log.php';
	}

	public function render_security_page(): void {
		require_once BLOGSPUD_SEO_PATH . 'admin/views/view-security.php';
	}

	/**
	 * AJAX handler: Save settings.
	 */
	public function ajax_save_settings(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$settings = $_POST['settings'] ?? array();
		if ( ! is_array( $settings ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid payload.', 'blogspud-advanced-seo' ) ) );
		}

		Settings::update_all( $settings );
		wp_send_json_success( array( 'message' => esc_html__( 'Settings saved successfully.', 'blogspud-advanced-seo' ) ) );
	}

	/**
	 * AJAX handler: Add redirection rule.
	 */
	public function ajax_add_redirect(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$source = sanitize_text_field( wp_unslash( $_POST['source'] ?? '' ) );
		$target = Security::sanitize_url( $_POST['target'] ?? '' );
		$type   = absint( $_POST['type'] ?? 301 );

		$result = Redirects::add_redirect( $source, $target, $type );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => esc_html__( 'Redirect added.', 'blogspud-advanced-seo' ), 'id' => $result ) );
	}

	/**
	 * AJAX handler: Ignore 404 URL.
	 */
	public function ajax_ignore_404(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$id = absint( $_POST['id'] ?? 0 );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid ID.', 'blogspud-advanced-seo' ) ) );
		}

		Monitor_404::ignore( $id );
		wp_send_json_success( array( 'message' => esc_html__( 'URL marked as ignored.', 'blogspud-advanced-seo' ) ) );
	}

	/**
	 * AJAX handler: Add tracked keyword.
	 */
	public function ajax_add_keyword(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$kw     = sanitize_text_field( wp_unslash( $_POST['keyword'] ?? '' ) );
		$target = Security::sanitize_url( $_POST['target_url'] ?? '' );

		$res = Rank_Tracker::add_keyword( array(
			'keyword'    => $kw,
			'target_url' => $target,
			'country'    => 'IN',
			'device'     => 'mobile',
		) );

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => esc_html__( 'Keyword added to rank tracking.', 'blogspud-advanced-seo' ) ) );
	}

	/**
	 * AJAX handler: Reset plugin settings.
	 */
	public function ajax_reset_settings(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		delete_option( Settings::OPTION_KEY );
		Settings::flush_cache();
		Settings::set_defaults();

		wp_send_json_success( array( 'message' => esc_html__( 'Plugin settings restored to defaults.', 'blogspud-advanced-seo' ) ) );
	}

	/**
	 * AJAX handler: Run chunked automated SEO audit and fix (10-15 posts per request)
	 * to prevent Cloudflare Error 524 (>100s) timeouts. Refreshes audit transient once at completion.
	 */
	public function ajax_auto_fix_all(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$force      = ! empty( $_POST['force'] );
		$offset     = isset( $_POST['offset'] ) ? max( 0, (int) $_POST['offset'] ) : 0;
		$batch_size = isset( $_POST['batch_size'] ) ? max( 10, min( 15, (int) $_POST['batch_size'] ) ) : 12;

		$auto_fixer = new \BlogSpud\AdvancedSEO\Auto_Audit_Fixer();
		$report     = $auto_fixer->bulk_audit_and_fix(
			array(
				'force'              => $force,
				'offset'             => $offset,
				'limit'              => $batch_size,
				'refresh_transient'  => false,
				'resolve_404s'       => false,
				'refresh_short_desc' => true,
			)
		);

		if ( ! empty( $report['done'] ) ) {
			$report['redirects_created'] = $auto_fixer->resolve_unresolved_404s( 200 );
			delete_transient( Auto_Audit_Fixer::AUDIT_TRANSIENT );
			$message = esc_html__( 'Automated SEO audit and fix complete! Audit cache refreshed.', 'blogspud-advanced-seo' );
		} else {
			$message = sprintf(
				/* translators: 1: processed offset, 2: total posts */
				esc_html__( 'Processed %1$d of %2$d posts...', 'blogspud-advanced-seo' ),
				(int) $report['next_offset'],
				(int) $report['total_posts']
			);
		}

		wp_send_json_success( array(
			'message' => $message,
			'report'  => $report,
		) );
	}

	/**
	 * AJAX handler: Run automated SEO audit and fix on a single post.
	 */
	public function ajax_auto_fix_post(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? (int) $_POST['post_id'] : 0;
		if ( $post_id <= 0 ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid post ID provided.', 'blogspud-advanced-seo' ) ) );
		}

		$force      = ! empty( $_POST['force'] );
		$auto_fixer = new \BlogSpud\AdvancedSEO\Auto_Audit_Fixer();
		$result     = $auto_fixer->audit_and_fix_post( $post_id, $force );

		wp_send_json_success( array(
			'message' => esc_html__( 'Post SEO automatically audited and updated!', 'blogspud-advanced-seo' ),
			'data'    => $result,
		) );
	}

	/**
	 * AJAX handler: Inspect a live URL for duplicate SEO tags, canonicals, or JSON-LD.
	 */
	public function ajax_inspect_duplicates(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : home_url( '/' );
		$result = \BlogSpud\AdvancedSEO\Conflict_Detector::inspect_url_for_duplicates( $url );

		wp_send_json_success( $result );
	}

	/**
	 * AJAX handler: 1-Click connect & verify Google Search Console, Bing, and Pinterest.
	 */
	public function ajax_quick_connect_webmasters(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$google    = sanitize_text_field( wp_unslash( $_POST['google_site_verification'] ?? '' ) );
		$bing      = sanitize_text_field( wp_unslash( $_POST['bing_site_verification'] ?? '' ) );
		$pinterest = sanitize_text_field( wp_unslash( $_POST['pinterest_verification'] ?? '' ) );

		// Helper to extract content value if full <meta ... content="..."> tag is supplied
		$extract_meta = function( string $val ): string {
			$val = trim( $val );
			if ( preg_match( '/content=[\'"]([^\'"]+)[\'"]/i', $val, $matches ) ) {
				return trim( $matches[1] );
			}
			return $val;
		};

		$google    = $extract_meta( $google );
		$bing      = $extract_meta( $bing );
		$pinterest = $extract_meta( $pinterest );

		// Do not fabricate placeholder verification tokens; require real codes from each webmaster dashboard.
		if ( '' === $google && '' === $bing && '' === $pinterest ) {
			wp_send_json_error(
				array(
					'message' => esc_html__( 'Please paste at least one real verification code from Google Search Console, Bing Webmaster Tools, or Pinterest.', 'blogspud-advanced-seo' ),
				)
			);
		}

		$current = Settings::get_all();
		$current['google_site_verification'] = $google;
		$current['bing_site_verification']   = $bing;
		$current['pinterest_verification']   = $pinterest;
		Settings::update_all( $current );

		// Also ping sitemaps if requested
		$sitemap_pinged = false;
		if ( ! empty( $_POST['ping_sitemaps'] ) ) {
			try {
				if ( class_exists( '\\BlogSpud\\AdvancedSEO\\Sitemap' ) && method_exists( '\\BlogSpud\\AdvancedSEO\\Sitemap', 'ping_search_engines' ) ) {
					\BlogSpud\AdvancedSEO\Sitemap::ping_search_engines();
					$sitemap_pinged = true;
				}
			} catch ( \Throwable $e ) {
				error_log( 'BlogSpud SEO Sitemap Ping Notice: ' . $e->getMessage() );
				$sitemap_pinged = false;
			}
		}

		wp_send_json_success( array(
			'message'          => esc_html__( 'Verification codes saved! Active tags will render on your homepage <head>.', 'blogspud-advanced-seo' ),
			'google'           => $google,
			'bing'             => $bing,
			'pinterest'        => $pinterest,
			'sitemap_pinged'   => $sitemap_pinged,
			'google_active'    => ! empty( $google ),
			'bing_active'      => ! empty( $bing ),
			'pinterest_active' => ! empty( $pinterest ),
		) );
	}

	/**
	 * AJAX handler: Trigger Instant Indexing API submission for a URL.
	 */
	public function ajax_instant_index(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$url    = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$action = isset( $_POST['action_type'] ) && 'URL_DELETED' === $_POST['action_type'] ? 'URL_DELETED' : 'URL_UPDATED';

		$result = \BlogSpud\AdvancedSEO\Instant_Indexing::notify_url( $url, $action );

		if ( $result['success'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}

	/**
	 * AJAX handler: Lint pasted JSON-LD/HTML markup or fetch and lint a same-site URL.
	 */
	public function ajax_lint_schema(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'markup';
		if ( 'url' === $mode ) {
			$url    = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
			$result = \BlogSpud\AdvancedSEO\Schema_Linter::lint_url( $url );
			if ( ! empty( $result['success'] ) ) {
				wp_send_json_success( $result );
			} else {
				wp_send_json_error( $result );
			}
		}

		// Preserve raw JSON-LD/HTML markup for accurate syntax linting (never echoed unescaped).
		$raw_markup = isset( $_POST['markup'] ) ? (string) wp_unslash( $_POST['markup'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$result     = \BlogSpud\AdvancedSEO\Schema_Linter::lint_json_ld( $raw_markup );

		wp_send_json_success( $result );
	}

	/**
	 * AJAX handler: Ping Google Search Console URL Inspection API for Rich Results validation.
	 */
	public function ajax_ping_rich_results(): void {
		Security::verify_ajax_request( 'blogspud_seo_admin_action', 'nonce' );

		$url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$site_url = isset( $_POST['site_url'] ) ? sanitize_text_field( wp_unslash( $_POST['site_url'] ) ) : '';

		$result = \BlogSpud\AdvancedSEO\Schema_Linter::ping_google_rich_results_api( $url, $site_url );

		if ( ! empty( $result['success'] ) ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}
}

