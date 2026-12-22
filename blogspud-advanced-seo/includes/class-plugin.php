<?php
/**
 * Main plugin orchestrator and lifecycle coordinator.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Retrieve singleton instance.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: initialize modular components.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->register_hooks();
	}

	/**
	 * Instantiate modules and register core hooks.
	 */
	private function load_dependencies(): void {
		// Public head metadata.
		$seo_meta = new SEO_Meta();
		$seo_meta->init();

		// Schema.org output.
		$schema = new Schema();
		$schema->init();

		// XML Sitemaps.
		$sitemap = new Sitemap();
		$sitemap->init();

		// Image SEO.
		$image_seo = new Image_SEO();
		$image_seo->init();

		// Social / Open Graph & Twitter Cards.
		$og = new OpenGraph();
		$og->init();

		// Breadcrumbs.
		$breadcrumbs = new Breadcrumbs();
		$breadcrumbs->init();

		// Redirections.
		$redirects = new Redirects();
		$redirects->init();

		// 404 Monitor.
		$monitor_404 = new Monitor_404();
		$monitor_404->init();

		// Internal Link Automation.
		$internal_links = new Internal_Links();
		$internal_links->init();

		// Broken Link Scanner.
		$broken_links = new Broken_Links();
		$broken_links->init();

		// Google Analytics 4.
		$analytics = new Analytics();
		$analytics->init();

		// REST API.
		$rest_api = new Rest_API();
		$rest_api->init();

		// Conflict Detector & Compatibility Controller.
		$conflict = new Conflict_Detector();
		$conflict->init();

		// Robots.txt Safe Generator & Crawl Protection.
		$robots_txt = new Robots_Txt();
		$robots_txt->init();

		// Security, HTTP Response Headers & Bot Hardening.
		$security = new Security();
		$security->init();

		// Automated Post SEO Audit & Healing Engine (8 Keywords, Meta Title, Description, Backlinks).
		$auto_fixer = new Auto_Audit_Fixer();
		$auto_fixer->init();

		// Google Instant Indexing API Client.
		$instant_indexing = new Instant_Indexing();
		$instant_indexing->init();

		// RSS Feed Enhancer & Content Scraper Protection.
		$rss_protector = new RSS_Protector();
		$rss_protector->init();

		// Admin interface.
		if ( is_admin() ) {
			require_once BLOGSPUD_SEO_PATH . 'admin/class-admin.php';
			$admin = new Admin\Admin();
			$admin->init();
		}
	}

	/**
	 * Register global lifecycle hooks.
	 */
	private function register_hooks(): void {
		// Automated Job SEO generation on post save.
		add_action( 'save_post', array( $this, 'maybe_auto_generate_job_seo' ), 20, 2 );

		// Scheduled cron maintenance.
		add_action( 'blogspud_seo_daily_cron', array( $this, 'run_daily_maintenance' ) );

		// Enqueue public styling for breadcrumbs.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Automatically generate SEO title, meta description, and focus keyword on new job, employer, or candidate publication.
	 *
	 * @param int|string $post_id Post ID.
	 * @param \WP_Post|null $post Post object.
	 */
	public function maybe_auto_generate_job_seo( $post_id, $post = null ): void {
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

		// Bail on autosave, revisions, or unconfigured auto-generation.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! Settings::get( 'auto_job_seo', 1 ) ) {
			return;
		}

		$job_types       = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		$employer_types  = (array) Settings::get( 'employer_post_types', array( 'employer', 'employers', 'superio_employer', 'job_search_employer' ) );
		$candidate_types = (array) Settings::get( 'candidate_post_types', array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ) );

		$is_job       = in_array( $post->post_type, $job_types, true );
		$is_employer  = in_array( $post->post_type, $employer_types, true );
		$is_candidate = in_array( $post->post_type, $candidate_types, true );

		if ( ! $is_job && ! $is_employer && ! $is_candidate ) {
			return;
		}

		// Check if user already manually customized metadata and overwrite is disabled.
		$existing_title = get_post_meta( $post_id, '_blogspud_seo_title', true );
		if ( ! empty( $existing_title ) && ! Settings::get( 'auto_job_overwrite', 0 ) ) {
			return;
		}

		$seo_meta = new SEO_Meta();

		if ( $is_job ) {
			// 1. Generate SEO Title.
			$title_template  = Settings::get( 'title_template_job', '%title% Jobs in %location% | %site_title%' );
			$generated_title = $seo_meta->replace_variables( $title_template, $post_id );
			update_post_meta( $post_id, '_blogspud_seo_title', $generated_title );

			// 2. Generate Meta Description.
			$desc_template  = Settings::get( 'desc_template_job', 'Apply for %title% jobs in %location%. View salary, experience, company details and application information on BlogSpud.' );
			$generated_desc = $seo_meta->replace_variables( $desc_template, $post_id );
			update_post_meta( $post_id, '_blogspud_seo_description', $generated_desc );

			// 3. Generate Focus Keyword.
			$raw_location  = $this->get_first_location_term( $post_id );
			$focus_keyword = trim( $post->post_title . ( ! empty( $raw_location ) ? ' in ' . $raw_location : '' ) );
			update_post_meta( $post_id, '_blogspud_seo_focus_keyword', $focus_keyword );

			// 4. Default Schema Type.
			update_post_meta( $post_id, '_blogspud_seo_schema_type', 'JobPosting' );

			// Log automated operation.
			Database::log( 'auto_job_seo_generated', $post_id, "Generated automated Job SEO metadata for: {$post->post_title}" );
		} elseif ( $is_employer ) {
			// 1. Generate SEO Title.
			$title_template  = Settings::get( 'title_template_employer', '%title% Jobs, Company Profile & Vacancies in %location% | %site_title%' );
			$generated_title = $seo_meta->replace_variables( $title_template, $post_id );
			update_post_meta( $post_id, '_blogspud_seo_title', $generated_title );

			// 2. Generate Meta Description.
			$desc_template  = Settings::get( 'desc_template_employer', 'Explore career opportunities at %title% in %location%. Browse current vacancies, company background, factory address & contact details on BlogSpud.' );
			$generated_desc = $seo_meta->replace_variables( $desc_template, $post_id );
			update_post_meta( $post_id, '_blogspud_seo_description', $generated_desc );

			// 3. Generate Focus Keyword.
			$raw_location  = $this->get_first_location_term( $post_id );
			$focus_keyword = trim( $post->post_title . ( ! empty( $raw_location ) ? ' ' . $raw_location : ' Tiruppur' ) . ' Garment Manufacturer' );
			update_post_meta( $post_id, '_blogspud_seo_focus_keyword', $focus_keyword );

			// 4. Default Schema Type.
			update_post_meta( $post_id, '_blogspud_seo_schema_type', 'Organization' );

			// Log automated operation.
			Database::log( 'auto_employer_seo_generated', $post_id, "Generated automated Employer SEO metadata for: {$post->post_title}" );
		} elseif ( $is_candidate ) {
			// 1. Generate SEO Title.
			$title_template  = Settings::get( 'title_template_candidate', '%title% - Candidate Profile & Resume in %location% | %site_title%' );
			$generated_title = $seo_meta->replace_variables( $title_template, $post_id );
			update_post_meta( $post_id, '_blogspud_seo_title', $generated_title );

			// 2. Generate Meta Description.
			$desc_template  = Settings::get( 'desc_template_candidate', 'View verified candidate profile and resume for %title% in %location%. Browse skills, experience, and contact options on BlogSpud.' );
			$generated_desc = $seo_meta->replace_variables( $desc_template, $post_id );
			update_post_meta( $post_id, '_blogspud_seo_description', $generated_desc );

			// 3. Generate Focus Keyword.
			$raw_location  = $this->get_first_location_term( $post_id );
			$role          = get_post_meta( $post_id, '_candidate_title', true ) ?: ( get_post_meta( $post_id, 'candidate_title', true ) ?: 'Garment Professional' );
			$focus_keyword = trim( $post->post_title . ' - ' . $role . ( ! empty( $raw_location ) ? ' ' . $raw_location : ' Tiruppur' ) );
			update_post_meta( $post_id, '_blogspud_seo_focus_keyword', $focus_keyword );

			// 4. Default Schema Type.
			update_post_meta( $post_id, '_blogspud_seo_schema_type', 'Person' );

			// Log automated operation.
			Database::log( 'auto_candidate_seo_generated', $post_id, "Generated automated Candidate SEO metadata for: {$post->post_title}" );
		}
	}

	/**
	 * Daily maintenance worker: prune expired logs and 404s.
	 */
	public function run_daily_maintenance(): void {
		$days = (int) Settings::get( 'log_retention_days', 30 );
		Database::prune_old_records( $days );
	}

	/**
	 * Frontend assets.
	 */
	public function enqueue_frontend_assets(): void {
		wp_enqueue_style(
			'blogspud-seo-frontend',
			BLOGSPUD_SEO_URL . 'frontend/css/frontend.css',
			array(),
			BLOGSPUD_SEO_VERSION
		);
	}

	/**
	 * Helper to get first location taxonomy name.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function get_first_location_term( int $post_id ): string {
		foreach ( array( 'job_location', 'job_listing_location' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					return $terms[0];
				}
			}
		}
		return 'Tiruppur';
	}
}
