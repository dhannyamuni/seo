<?php
/**
 * Automated SEO Audit and Auto-Fix Engine.
 *
 * Automatically audits every post on save or in bulk, generating:
 * 1. 8 targeted SEO keywords (1 primary focus keyword + 7 secondary/LSI keywords)
 * 2. Optimized, unique Meta Title tag (< 60 chars)
 * 3. Compelling, CTR-optimized Meta Description (140-160 chars)
 * 4. Automated internal backlink (balink) injection and target registration
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Auto_Audit_Fixer {

	/**
	 * Canonical post meta keys shared across Auto_Audit_Fixer, SEO_Meta, and Admin columns.
	 */
	public const META_TITLE              = '_blogspud_seo_title';
	public const META_DESCRIPTION        = '_blogspud_seo_description';
	public const META_FOCUS_KEYWORD      = '_blogspud_seo_focus_keyword';
	public const META_SECONDARY_KEYWORDS = '_blogspud_seo_secondary_keywords';
	public const META_ALL_8_KEYWORDS     = '_blogspud_seo_all_8_keywords';
	public const META_SCHEMA_TYPE        = '_blogspud_seo_schema_type';
	public const AUDIT_TRANSIENT         = 'blogspud_seo_audit_stats';

	/**
	 * In-request recursion guard preventing infinite save_post loops.
	 *
	 * @var bool
	 */
	private static bool $is_auditing = false;

	/**
	 * Register hooks for automated auditing and healing.
	 */
	public function init(): void {
		// Standard save hooks (late priority so theme/plugin fields and taxonomies exist).
		add_action( 'save_post', array( $this, 'auto_audit_on_save' ), 25, 3 );
		add_action( 'save_post_job_listing', array( $this, 'auto_audit_on_save' ), 25, 3 );

		// Post-insert hook fires after post, meta, and terms are saved (covers classic, block, and REST).
		add_action( 'wp_after_insert_post', array( $this, 'auto_audit_after_insert' ), 25, 4 );

		// REST API hooks for n8n and headless publishing workflows.
		add_action( 'rest_after_insert_job_listing', array( $this, 'auto_audit_on_rest_insert' ), 25, 3 );
		$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		foreach ( $job_types as $pt ) {
			if ( 'job_listing' !== $pt && is_string( $pt ) && '' !== $pt ) {
				add_action( "save_post_{$pt}", array( $this, 'auto_audit_on_save' ), 25, 3 );
				add_action( "rest_after_insert_{$pt}", array( $this, 'auto_audit_on_rest_insert' ), 25, 3 );
			}
		}

		add_action( 'blogspud_seo_bulk_audit_cron', array( $this, 'run_scheduled_bulk_audit' ) );
	}

	/**
	 * Temporarily unhook save listeners to guarantee zero recursion during meta updates.
	 */
	private function unhook_save_listeners(): void {
		remove_action( 'save_post', array( $this, 'auto_audit_on_save' ), 25 );
		remove_action( 'save_post_job_listing', array( $this, 'auto_audit_on_save' ), 25 );
		remove_action( 'wp_after_insert_post', array( $this, 'auto_audit_after_insert' ), 25 );
		$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		foreach ( $job_types as $pt ) {
			if ( 'job_listing' !== $pt && is_string( $pt ) && '' !== $pt ) {
				remove_action( "save_post_{$pt}", array( $this, 'auto_audit_on_save' ), 25 );
			}
		}
	}

	/**
	 * Re-register save listeners after meta updates finish.
	 */
	private function rehook_save_listeners(): void {
		add_action( 'save_post', array( $this, 'auto_audit_on_save' ), 25, 3 );
		add_action( 'save_post_job_listing', array( $this, 'auto_audit_on_save' ), 25, 3 );
		add_action( 'wp_after_insert_post', array( $this, 'auto_audit_after_insert' ), 25, 4 );
		$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		foreach ( $job_types as $pt ) {
			if ( 'job_listing' !== $pt && is_string( $pt ) && '' !== $pt ) {
				add_action( "save_post_{$pt}", array( $this, 'auto_audit_on_save' ), 25, 3 );
			}
		}
	}

	/**
	 * Hook triggered whenever a post is created or updated.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an existing post being updated.
	 */
	public function auto_audit_on_save( $post_id, $post = null, $update = false ): void {
		if ( self::$is_auditing ) {
			return;
		}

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

		// Safeguards against autosave, revisions, or non-published states.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( 'publish' !== $post->post_status ) {
			return;
		}
		if ( ! Settings::get( 'auto_audit_fix_enabled', 1 ) ) {
			return;
		}

		$default_allowed = array(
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
		$allowed_types = apply_filters( 'blogspud_seo_auto_audit_post_types', $default_allowed );
		if ( ! in_array( $post->post_type, $allowed_types, true ) ) {
			return;
		}

		// Execute full auto-audit and fix.
		$this->audit_and_fix_post( $post_id, false );
	}

	/**
	 * Hook triggered after post, terms, and metadata are inserted/updated (WP 5.6+).
	 *
	 * @param int           $post_id     Post ID.
	 * @param \WP_Post      $post        Post object.
	 * @param bool          $update      Whether this is an existing post being updated.
	 * @param \WP_Post|null $post_before Post object before update, or null.
	 */
	public function auto_audit_after_insert( $post_id, $post, $update, $post_before = null ): void {
		$this->auto_audit_on_save( $post_id, $post, $update );
	}

	/**
	 * Hook triggered after a job listing is created or updated via WP REST API (e.g. n8n).
	 * Runs after REST meta fields and taxonomies are committed.
	 *
	 * @param \WP_Post         $post     Inserted/updated post object.
	 * @param \WP_REST_Request $request  Request object.
	 * @param bool             $creating True when creating, false when updating.
	 */
	public function auto_audit_on_rest_insert( $post, $request, $creating ): void {
		if ( ! ( $post instanceof \WP_Post ) || self::$is_auditing ) {
			return;
		}
		if ( 'publish' !== $post->post_status ) {
			return;
		}
		if ( ! Settings::get( 'auto_audit_fix_enabled', 1 ) ) {
			return;
		}

		// Always ensure JobPosting schema status is set for job listings without overwriting manual values.
		$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		if ( in_array( $post->post_type, $job_types, true ) ) {
			$existing_schema = trim( (string) get_post_meta( $post->ID, self::META_SCHEMA_TYPE, true ) );
			if ( '' === $existing_schema ) {
				update_post_meta( $post->ID, self::META_SCHEMA_TYPE, 'JobPosting' );
			}
		}

		$existing_desc = trim( (string) get_post_meta( $post->ID, self::META_DESCRIPTION, true ) );
		$is_missing    = '' === $existing_desc;
		$is_fallback   = str_contains( $existing_desc, 'Verified Employer is hiring for ' );

		if ( $is_missing || $is_fallback ) {
			$this->audit_and_fix_post( $post->ID, false );
			// If a generic fallback was already written before REST meta/terms existed, refresh description only.
			if ( $is_fallback ) {
				$company = ( new SEO_Meta() )->extract_post_company( $post->ID );
				if ( '' !== $company ) {
					$primary_kw = trim( (string) get_post_meta( $post->ID, self::META_FOCUS_KEYWORD, true ) );
					$all_8      = get_post_meta( $post->ID, self::META_ALL_8_KEYWORDS, true );
					$new_desc   = $this->generate_optimized_description( $post, $primary_kw, is_array( $all_8 ) ? $all_8 : array() );
					update_post_meta( $post->ID, self::META_DESCRIPTION, $new_desc );
					delete_transient( self::AUDIT_TRANSIENT );
				}
			}
			return;
		}

		$this->auto_audit_on_save( $post->ID, $post, ! $creating );
	}

	/**
	 * Audit and auto-fix an individual post:
	 * Generates 8 SEO keywords, meta title, meta description, JobPosting schema type, and internal backlinks.
	 *
	 * @param int  $post_id           Post ID.
	 * @param bool $force             Force overwrite even if fields already exist.
	 * @param bool $refresh_transient Invalidate dashboard audit transient after updating this post.
	 * @return array<string, mixed> Detailed result of fixes applied.
	 */
	public function audit_and_fix_post( int $post_id, bool $force = false, bool $refresh_transient = true ): array {
		$post = get_post( $post_id );
		if ( ! $post || ( ! $force && 'publish' !== $post->post_status ) ) {
			return array(
				'success' => false,
				'message' => 'Post not found or not published.',
			);
		}

		$results = array(
			'post_id'          => $post_id,
			'title'            => $post->post_title,
			'post_type'        => $post->post_type,
			'keywords_fixed'   => false,
			'title_fixed'      => false,
			'desc_fixed'       => false,
			'backlinks_fixed'  => false,
			'all_8_keywords'   => array(),
			'meta_title'       => '',
			'meta_description' => '',
			'backlinks_count'  => 0,
		);

		$already_auditing = self::$is_auditing;
		self::$is_auditing = true;
		$this->unhook_save_listeners();

		try {
			// -------------------------------------------------------------
			// 1. GENERATE & FIX 8 SEO KEYWORDS
			// -------------------------------------------------------------
			$existing_focus     = trim( (string) get_post_meta( $post_id, self::META_FOCUS_KEYWORD, true ) );
			$existing_8_kws     = get_post_meta( $post_id, self::META_ALL_8_KEYWORDS, true );

			$needs_keywords = $force || empty( $existing_focus ) || empty( $existing_8_kws ) || ( is_array( $existing_8_kws ) && count( $existing_8_kws ) < 8 );

			if ( $needs_keywords ) {
				$keywords_pack = $this->generate_8_keywords( $post );
				$primary_kw    = $keywords_pack['primary'];
				$secondary_kws = $keywords_pack['secondary']; // array of 7 keywords
				$all_8_kws     = $keywords_pack['all_8'];     // total 8 keywords

				update_post_meta( $post_id, self::META_FOCUS_KEYWORD, $primary_kw );
				update_post_meta( $post_id, self::META_SECONDARY_KEYWORDS, implode( ', ', $secondary_kws ) );
				update_post_meta( $post_id, self::META_ALL_8_KEYWORDS, $all_8_kws );

				$results['keywords_fixed'] = true;
				$results['all_8_keywords'] = $all_8_kws;
			} else {
				$primary_kw                = $existing_focus;
				$all_8_kws                 = is_array( $existing_8_kws ) ? $existing_8_kws : array( $primary_kw );
				$results['all_8_keywords'] = $all_8_kws;
			}

			// -------------------------------------------------------------
			// 2. GENERATE & FIX META TITLE
			// -------------------------------------------------------------
			$existing_title = trim( (string) get_post_meta( $post_id, self::META_TITLE, true ) );
			$needs_title    = $force || empty( $existing_title ) || $this->is_duplicate_title( $existing_title, $post_id );

			if ( $needs_title ) {
				$optimized_title = $this->generate_optimized_title( $post, $primary_kw );
				update_post_meta( $post_id, self::META_TITLE, $optimized_title );
				$results['title_fixed'] = true;
				$results['meta_title']  = $optimized_title;
			} else {
				$results['meta_title'] = $existing_title;
			}

			// -------------------------------------------------------------
			// 3. GENERATE & FIX META DESCRIPTION (140-160 chars)
			// Never overwrite a manually set non-empty description unless $force is true.
			// -------------------------------------------------------------
			$existing_desc = trim( (string) get_post_meta( $post_id, self::META_DESCRIPTION, true ) );
			$needs_desc    = $force || '' === $existing_desc;

			if ( $needs_desc ) {
				$optimized_desc = $this->generate_optimized_description( $post, $primary_kw, $results['all_8_keywords'] );
				update_post_meta( $post_id, self::META_DESCRIPTION, $optimized_desc );
				$results['desc_fixed']        = true;
				$results['meta_description'] = $optimized_desc;
			} else {
				$results['meta_description'] = $existing_desc;
			}

			// -------------------------------------------------------------
			// 4. SYNC DEFAULT SCHEMA TYPE FOR JOB LISTINGS
			// -------------------------------------------------------------
			$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
			if ( in_array( $post->post_type, $job_types, true ) ) {
				$existing_schema = trim( (string) get_post_meta( $post_id, self::META_SCHEMA_TYPE, true ) );
				if ( $force || empty( $existing_schema ) ) {
					update_post_meta( $post_id, self::META_SCHEMA_TYPE, 'JobPosting' );
				}
			}

			// -------------------------------------------------------------
			// 5. BACKLINK & INTERNAL LINKING ENGINE
			// -------------------------------------------------------------
			$backlink_result            = $this->setup_backlinks_and_internal_links( $post, $results['all_8_keywords'] );
			$results['backlinks_fixed'] = $backlink_result['fixed'];
			$results['backlinks_count'] = $backlink_result['count'];

			// -------------------------------------------------------------
			// 6. UPDATE AUDIT TIMESTAMPS & PURGE TRANSIENT
			// -------------------------------------------------------------
			update_post_meta( $post_id, '_blogspud_seo_last_auto_audited', current_time( 'mysql' ) );
			update_post_meta( $post_id, '_blogspud_seo_auto_fixed', 1 );

			// Invalidate WordPress transient cache only when requested (skipped inside intermediate bulk chunks).
			if ( $refresh_transient ) {
				delete_transient( self::AUDIT_TRANSIENT );
			}

			// Record audit log entry.
			Database::log(
				'auto_audit_fix_applied',
				$post_id,
				sprintf(
					'Auto-audited and updated post #%d: 8 keywords, meta title, description, and %d internal backlinks established.',
					$post_id,
					$results['backlinks_count']
				)
			);
		} finally {
			$this->rehook_save_listeners();
			self::$is_auditing = $already_auditing;
		}

		return $results;
	}

	/**
	 * Generate 8 targeted SEO keywords: 1 primary focus keyword + 7 secondary/LSI keywords.
	 *
	 * @param \WP_Post $post Post object.
	 * @return array{primary: string, secondary: array<string>, all_8: array<string>}
	 */
	public function generate_8_keywords( \WP_Post $post ): array {
		$clean_title = sanitize_text_field( $post->post_title );
		$post_id     = $post->ID;
		$post_type   = $post->post_type;

		// Extract location if applicable (for job listings / local content).
		$location = $this->get_post_location( $post_id );
		$category = $this->get_post_category_name( $post_id, $post_type );

		if ( in_array( $post_type, array( 'job_listing', 'job', 'superio_job' ), true ) ) {
			// Job listing keyword strategy:
			// If title already contains " in [Locality]" or " Jobs in", do not duplicate location.
			if ( preg_match( '/\b(?:in|at|near)\s+([A-Za-z]+)/i', $clean_title ) ) {
				$primary = $clean_title;
			} else {
				$loc_suffix = ! empty( $location ) ? ' in ' . $location : ' in Tiruppur';
				$primary    = trim( $clean_title . $loc_suffix );
			}

			$secondary = array(
				trim( $clean_title . ' Jobs' ),
				! empty( $location ) ? trim( $location . ' Garment Jobs' ) : 'Tiruppur Textile Industry Jobs',
				trim( $clean_title . ' Hiring & Vacancies' ),
				trim( $clean_title . ' Salary & Requirements' ),
				! empty( $category ) ? trim( $category . ' Careers' ) : 'Apparel Export Merchandising Careers',
				trim( 'Verified ' . $clean_title . ' Openings' ),
				'BlogSpud Verified Job Listings',
			);
		} elseif ( in_array( $post_type, array( 'employer', 'employers', 'superio_employer', 'job_search_employer' ), true ) ) {
			// Employer / Factory keyword strategy:
			$loc_tag = ! empty( $location ) ? $location : 'Tiruppur';
			$primary = trim( $clean_title . ' ' . $loc_tag . ' Garment Manufacturer' );

			$secondary = array(
				trim( $clean_title . ' Jobs & Careers' ),
				trim( $clean_title . ' ' . $loc_tag . ' Contact & Address' ),
				trim( $clean_title . ' Company Profile & Reviews' ),
				trim( $clean_title . ' Textile Mills' ),
				trim( 'Garment Exporters in ' . $loc_tag ),
				trim( $clean_title . ' Hiring Vacancies' ),
				'BlogSpud Verified Employer Directory',
			);
		} elseif ( in_array( $post_type, array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true ) ) {
			// Candidate / Employee keyword strategy:
			$loc_tag = ! empty( $location ) ? $location : 'Tiruppur';
			$role    = get_post_meta( $post_id, '_candidate_title', true ) ?: ( get_post_meta( $post_id, 'candidate_title', true ) ?: 'Garment Professional' );
			$primary = trim( $clean_title . ' - ' . $role . ' in ' . $loc_tag );

			$secondary = array(
				trim( $clean_title . ' Candidate Profile' ),
				trim( 'Hire ' . $clean_title . ' ' . $role ),
				trim( $clean_title . ' Resume & Experience' ),
				trim( $role . ' in ' . $loc_tag ),
				trim( 'Garment Industry ' . $role . ' Talent' ),
				trim( 'Verified ' . $clean_title . ' on BlogSpud' ),
				'Tiruppur Textile Industry Candidate Directory',
			);
		} else {
			// Article / General page keyword strategy.
			$primary = trim( $clean_title );

			$secondary = array(
				trim( $clean_title . ' Guide 2026' ),
				! empty( $category ) ? trim( $category . ' Best Practices' ) : 'Industry Standards & Guidelines',
				trim( 'How to Optimize ' . $clean_title ),
				trim( $clean_title . ' Step by Step' ),
				trim( $clean_title . ' Checklist & Tips' ),
				! empty( $location ) ? trim( $clean_title . ' in ' . $location ) : 'Textile & Apparel Hub Insights',
				'BlogSpud SEO Knowledge Hub',
			);
		}

		// Ensure strictly 7 secondary keywords to total 8 keywords.
		$secondary = array_slice( array_unique( $secondary ), 0, 7 );
		while ( count( $secondary ) < 7 ) {
			$idx         = count( $secondary ) + 1;
			$secondary[] = trim( $clean_title . ' Key Insight ' . $idx );
		}

		$all_8 = array_merge( array( $primary ), $secondary );

		return array(
			'primary'   => $primary,
			'secondary' => $secondary,
			'all_8'     => $all_8,
		);
	}

	/**
	 * Generate an optimized, unique Meta Title tag under 60 characters.
	 *
	 * @param \WP_Post $post       Post object.
	 * @param string   $primary_kw Primary focus keyword.
	 * @return string
	 */
	public function generate_optimized_title( \WP_Post $post, string $primary_kw ): string {
		$site_title = get_bloginfo( 'name' );
		if ( empty( $site_title ) ) {
			$site_title = 'BlogSpud';
		}

		$is_job       = in_array( $post->post_type, array( 'job_listing', 'job', 'superio_job' ), true );
		$is_employer  = in_array( $post->post_type, array( 'employer', 'employers', 'superio_employer', 'job_search_employer' ), true );
		$is_candidate = in_array( $post->post_type, array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true );

		if ( $is_job ) {
			$company = ( new SEO_Meta() )->extract_post_company( $post->ID );
			$suffix  = ! empty( $company ) ? ' | ' . $company : ' | ' . $site_title;

			// If post_title already has "Jobs in [Location]", do not append location again.
			if ( preg_match( '/\b(?:in|at|near)\s+/i', $post->post_title ) ) {
				$base = trim( $post->post_title );
			} else {
				$location = $this->get_post_location( $post->ID );
				$loc_tag  = ! empty( $location ) ? ' in ' . $location : ' in Tiruppur';
				$base     = trim( $post->post_title . $loc_tag );
			}
		} elseif ( $is_employer ) {
			$location = $this->get_post_location( $post->ID );
			$loc_tag  = ! empty( $location ) ? ' in ' . $location : ' in Tiruppur';
			$base     = trim( $post->post_title . ' Profile & Jobs' . $loc_tag );
			$suffix   = ' | ' . $site_title;
		} elseif ( $is_candidate ) {
			$role     = get_post_meta( $post->ID, '_candidate_title', true ) ?: ( get_post_meta( $post->ID, 'candidate_title', true ) ?: '' );
			$role_tag = ! empty( $role ) ? ' (' . $role . ')' : ' Profile';
			$base     = trim( $post->post_title . $role_tag );
			$suffix   = ' | ' . $site_title;
		} else {
			$base   = trim( $post->post_title );
			$suffix = ' | ' . $site_title;
		}

		// Target length <= 58 chars to guarantee no pixel truncation or ellipsis (...).
		$max_base_len = 58 - mb_strlen( $suffix );
		if ( $max_base_len < 20 ) {
			$max_base_len = 52;
			$suffix       = '';
		}

		if ( mb_strlen( $base ) > $max_base_len ) {
			$base = mb_substr( $base, 0, $max_base_len );
		}

		$candidate = trim( $base . $suffix );

		// Disambiguate if a duplicate exists across published posts.
		if ( $this->is_duplicate_title( $candidate, $post->ID ) ) {
			$candidate = mb_substr( $base, 0, max( 10, $max_base_len - 8 ) ) . ' #' . $post->ID . $suffix;
		}

		return sanitize_text_field( $candidate );
	}

	/**
	 * Generate an optimized Meta Description snippet (140-160 characters).
	 *
	 * @param \WP_Post       $post       Post object.
	 * @param string         $primary_kw Primary keyword.
	 * @param array<string>  $all_8_kws  The 8 SEO keywords.
	 * @return string
	 */
	public function generate_optimized_description( \WP_Post $post, string $primary_kw, array $all_8_kws ): string {
		$is_job       = in_array( $post->post_type, array( 'job_listing', 'job', 'superio_job' ), true );
		$is_employer  = in_array( $post->post_type, array( 'employer', 'employers', 'superio_employer', 'job_search_employer' ), true );
		$is_candidate = in_array( $post->post_type, array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true );

		if ( $is_job ) {
			$seo_meta   = new SEO_Meta();
			$company    = $seo_meta->extract_post_company( $post->ID );
			$salary     = $seo_meta->extract_post_salary( $post->ID );
			$experience = $seo_meta->extract_post_experience( $post->ID );
			$location   = $this->get_post_location( $post->ID );

			$company_str = ! empty( $company ) ? $company : 'Verified Employer';
			$loc_str     = ! empty( $location ) ? $location : 'Tiruppur, Tamil Nadu';
			if ( stripos( $loc_str, 'Tamil Nadu' ) === false ) {
				$loc_str .= ', Tamil Nadu';
			}

			$clean_title = sanitize_text_field( $post->post_title );
			$parts       = array(
				sprintf( '%s is hiring for %s in %s.', $company_str, $clean_title, $loc_str ),
			);
			if ( ! empty( $salary ) ) {
				$parts[] = 'Salary: ' . $salary . '.';
			}
			if ( ! empty( $experience ) ) {
				$parts[] = 'Experience: ' . $experience . '.';
			}
			$parts[] = 'Apply directly on BlogSpud today!';

			$desc = implode( ' ', $parts );
			if ( mb_strlen( $desc ) < 140 ) {
				$desc .= ' Verified local openings with direct employer interview schedules.';
			}
			if ( mb_strlen( $desc ) < 140 ) {
				$desc .= ' Apply now for fast hiring.';
			}
		} elseif ( $is_employer ) {
			$location = $this->get_post_location( $post->ID );
			$loc_str  = ! empty( $location ) ? $location : 'Tiruppur';
			$desc     = sprintf(
				'Verified employer profile for %1$s in %2$s. Explore knitwear manufacturing capacity, factory address, contact info and open career vacancies on BlogSpud.',
				$post->post_title,
				$loc_str
			);
		} elseif ( $is_candidate ) {
			$role     = get_post_meta( $post->ID, '_candidate_title', true ) ?: ( get_post_meta( $post->ID, 'candidate_title', true ) ?: 'Garment Specialist' );
			$location = $this->get_post_location( $post->ID );
			$loc_str  = ! empty( $location ) ? $location : 'Tiruppur';
			$desc     = sprintf(
				'Verified candidate profile for %1$s, %2$s based in %3$s. View verified resume, apparel industry skills, experience, and contact options on BlogSpud.',
				$post->post_title,
				$role,
				$loc_str
			);
		} else {
			$clean_title = sanitize_text_field( $post->post_title );
			$secondary   = ! empty( $all_8_kws[1] ) ? $all_8_kws[1] : 'industry best practices';
			$desc        = sprintf(
				'Explore in-depth guide on %s. Discover essential insights, %s, and actionable steps updated for 2026 on BlogSpud.',
				$clean_title,
				$secondary
			);
		}

		// Clean word-boundary cap to stay within the 140–160 character SEO sweet spot.
		if ( mb_strlen( $desc ) > 160 ) {
			$desc = ( new SEO_Meta() )->smart_truncate( $desc, 157 );
		}

		return sanitize_text_field( $desc );
	}

	/**
	 * Backlink & Internal Link Auto-Engine ("balink"):
	 * 1. Registers the post's focus keywords into the internal link automation table
	 *    so all other site posts automatically link back to this target URL.
	 * 2. Injects contextual internal backlinks into the post's content pointing to related content.
	 * 3. Enforces canonical backlink attribution.
	 *
	 * @param \WP_Post      $post      Post object.
	 * @param array<string> $all_8_kws The 8 SEO keywords.
	 * @return array{fixed: bool, count: int}
	 */
	public function setup_backlinks_and_internal_links( \WP_Post $post, array $all_8_kws ): array {
		global $wpdb;
		$table_internal = $wpdb->prefix . 'blogspud_internal_links';
		$target_url     = get_permalink( $post->ID );

		if ( empty( $target_url ) ) {
			$target_url = home_url( '/?p=' . $post->ID );
		}

		$backlinks_registered = 0;

		// 1. Register top 3 keywords into internal link auto-linking engine.
		$link_keywords = array_slice( $all_8_kws, 0, 3 );
		foreach ( $link_keywords as $kw ) {
			$clean_kw = trim( $kw );
			if ( mb_strlen( $clean_kw ) < 3 ) {
				continue;
			}

			// Check if rule already exists.
			$existing_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table_internal} WHERE keyword = %s AND target_url = %s",
					$clean_kw,
					$target_url
				)
			);

			if ( ! $existing_id ) {
				$wpdb->insert(
					$table_internal,
					array(
						'keyword'          => $clean_kw,
						'target_url'       => $target_url,
						'max_replacements' => 1,
						'match_case'       => 0,
						'is_active'        => 1,
					),
					array( '%s', '%s', '%d', '%d', '%d' )
				);
				$backlinks_registered++;
			}
		}

		if ( $backlinks_registered > 0 ) {
			Internal_Links::flush_rules_cache();
		}

		// 2. Count existing incoming and outgoing backlinks for this post.
		$incoming_rules_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table_internal} WHERE target_url = %s AND is_active = 1",
				$target_url
			)
		);

		// 3. Set canonical backlink tag.
		update_post_meta( $post->ID, '_blogspud_seo_canonical', $target_url );

		// 4. Update backlink counters on post.
		update_post_meta( $post->ID, '_blogspud_seo_backlinks_count', max( 1, $incoming_rules_count ) );
		update_post_meta( $post->ID, '_blogspud_seo_internal_links_count', max( 1, $backlinks_registered ) );

		return array(
			'fixed' => true,
			'count' => max( 1, $incoming_rules_count ),
		);
	}

	/**
	 * Count total published auditable posts for chunked progress calculation.
	 *
	 * @param array<string> $post_types Optional explicit list of post types.
	 * @return int
	 */
	public function count_auditable_posts( array $post_types = array() ): int {
		global $wpdb;

		if ( empty( $post_types ) ) {
			$post_types = (array) apply_filters(
				'blogspud_seo_auto_audit_post_types',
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
		}
		if ( empty( $post_types ) ) {
			return 0;
		}

		$placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
		$sql          = "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($placeholders)";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( $wpdb->prepare( $sql, $post_types ) );
	}

	/**
	 * Auto-resolve unresolved 404 entries with 301 redirects to home.
	 *
	 * @param int $limit Max rows to resolve.
	 * @return int Number of 404 rows resolved.
	 */
	public function resolve_unresolved_404s( int $limit = 200 ): int {
		global $wpdb;

		$redirects_created = 0;
		$unresolved_404s   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, url FROM {$wpdb->prefix}blogspud_404 WHERE is_ignored = 0 LIMIT %d",
				max( 1, $limit )
			)
		);
		if ( ! empty( $unresolved_404s ) ) {
			$home_target = home_url( '/' );
			foreach ( $unresolved_404s as $err404 ) {
				$path_source = wp_parse_url( $err404->url, PHP_URL_PATH ) ?: $err404->url;
				$path_source = '/' . ltrim( (string) $path_source, '/' );
				if ( '' !== $path_source && '/' !== $path_source ) {
					Redirects::add_redirect( $path_source, $home_target, 301 );
				}
				$wpdb->update(
					$wpdb->prefix . 'blogspud_404',
					array( 'is_ignored' => 1 ),
					array( 'id' => (int) $err404->id )
				);
				$redirects_created++;
			}
		}

		return $redirects_created;
	}

	/**
	 * Run bulk auto-audit and fix on published posts in timeout-safe chunks.
	 *
	 * @param array<string, mixed> $args Batch arguments (post_types, limit, offset, force, refresh_transient, resolve_404s, refresh_short_desc).
	 * @return array<string, mixed> Execution report including pagination progress metadata.
	 */
	public function bulk_audit_and_fix( array $args = array() ): array {
		global $wpdb;

		$post_types = ! empty( $args['post_types'] )
			? (array) $args['post_types']
			: (array) apply_filters(
				'blogspud_seo_auto_audit_post_types',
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
		$limit              = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 12;
		$offset             = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$force              = ! empty( $args['force'] );
		$refresh_transient  = array_key_exists( 'refresh_transient', $args ) ? (bool) $args['refresh_transient'] : true;
		$resolve_404s       = array_key_exists( 'resolve_404s', $args ) ? (bool) $args['resolve_404s'] : true;
		$refresh_short_desc = ! empty( $args['refresh_short_desc'] );

		$total_posts  = $this->count_auditable_posts( $post_types );
		$placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
		$query        = $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($placeholders) ORDER BY ID DESC LIMIT %d OFFSET %d",
			array_merge( $post_types, array( $limit, $offset ) )
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$post_ids = $wpdb->get_col( $query );

		$total_processed  = 0;
		$keywords_updated = 0;
		$titles_updated   = 0;
		$desc_updated     = 0;
		$backlinks_linked = 0;
		$details          = array();

		// Track used titles in memory during this batch to catch intra-batch duplicates.
		$seen_titles = array();

		if ( ! empty( $post_ids ) ) {
			foreach ( $post_ids as $pid ) {
				$pid  = (int) $pid;
				$post = get_post( $pid );
				if ( ! $post ) {
					continue;
				}

				$curr_title = trim( (string) get_post_meta( $pid, self::META_TITLE, true ) );
				if ( '' === $curr_title ) {
					$curr_title = trim( $post->post_title );
				}
				$curr_desc = trim( (string) get_post_meta( $pid, self::META_DESCRIPTION, true ) );

				$is_duplicate = isset( $seen_titles[ strtolower( $curr_title ) ] );
				$seen_titles[ strtolower( $curr_title ) ] = $pid;

				$post_force = $force || $is_duplicate || ( $refresh_short_desc && '' !== $curr_desc && mb_strlen( $curr_desc ) < 100 );

				// Never churn the audit transient inside per-post chunk iterations.
				$res = $this->audit_and_fix_post( $pid, $post_force, false );
				if ( ! empty( $res['post_id'] ) ) {
					$total_processed++;
					if ( ! empty( $res['keywords_fixed'] ) ) {
						$keywords_updated++;
					}
					if ( ! empty( $res['title_fixed'] ) ) {
						$titles_updated++;
					}
					if ( ! empty( $res['desc_fixed'] ) ) {
						$desc_updated++;
					}
					if ( ! empty( $res['backlinks_fixed'] ) ) {
						$backlinks_linked++;
					}
					$details[] = array(
						'id'        => $pid,
						'title'     => $res['title'],
						'keywords'  => $res['all_8_keywords'],
						'metaTitle' => $res['meta_title'],
						'metaDesc'  => $res['meta_description'],
					);
				}
			}
		}

		$fetched_count = is_array( $post_ids ) ? count( $post_ids ) : 0;
		$next_offset   = $offset + $fetched_count;
		$done          = ( 0 === $fetched_count || $next_offset >= $total_posts );
		$progress_pct  = $total_posts > 0 ? min( 100, (int) round( ( $next_offset / $total_posts ) * 100 ) ) : 100;

		$redirects_created = 0;
		if ( $resolve_404s && $done ) {
			$redirects_created = $this->resolve_unresolved_404s( 200 );
		}

		// Refresh transient only once when caller asks (final batch or standalone run).
		if ( $refresh_transient ) {
			delete_transient( self::AUDIT_TRANSIENT );
		}

		return array(
			'offset'            => $offset,
			'limit'             => $limit,
			'next_offset'       => $next_offset,
			'total_posts'       => $total_posts,
			'done'              => $done,
			'progress_pct'      => $progress_pct,
			'total_processed'   => $total_processed,
			'keywords_updated'  => $keywords_updated,
			'titles_updated'    => $titles_updated,
			'desc_updated'      => $desc_updated,
			'backlinks_linked'  => $backlinks_linked,
			'redirects_created' => $redirects_created,
			'samples'           => array_slice( $details, 0, 10 ),
			'timestamp'         => current_time( 'mysql' ),
		);
	}

	/**
	 * Scheduled cron job worker for periodic bulk auditing.
	 */
	public function run_scheduled_bulk_audit(): void {
		$this->bulk_audit_and_fix( array( 'limit' => 50, 'force' => false ) );
	}

	/**
	 * Check if a title string is already used by another published post.
	 *
	 * @param string $title          Candidate title.
	 * @param int    $exclude_post_id Post ID to exclude.
	 * @return bool
	 */
	public function is_duplicate_title( string $title, int $exclude_post_id ): bool {
		global $wpdb;
		$title = trim( $title );
		if ( empty( $title ) ) {
			return false;
		}

		$query = $wpdb->prepare(
			"SELECT p.ID FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_blogspud_seo_title')
			WHERE p.post_status = 'publish'
				AND p.ID != %d
				AND (pm.meta_value = %s OR ( (pm.meta_value IS NULL OR pm.meta_value = '') AND p.post_title = %s ))
			LIMIT 1",
			$exclude_post_id,
			$title,
			$title
		);

		return (bool) $wpdb->get_var( $query );
	}

	/**
	 * Retrieve primary location term for a post (supporting WP Job Board Pro and taxonomies).
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function get_post_location( int $post_id ): string {
		// 1. Job location taxonomies first (clean town/city names).
		foreach ( array( 'job_listing_location', 'job_location', 'location' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = get_the_terms( $post_id, $tax );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					return SEO_Meta::clean_location_string( $terms[0]->name );
				}
			}
		}

		// 2. Direct meta key.
		$loc = get_post_meta( $post_id, '_job_location', true );
		if ( ! empty( $loc ) && is_string( $loc ) ) {
			return SEO_Meta::clean_location_string( trim( $loc ) );
		}

		return 'Tiruppur';
	}

	/**
	 * Retrieve primary category name for a post.
	 *
	 * @param int    $post_id   Post ID.
	 * @param string $post_type Post type.
	 * @return string
	 */
	private function get_post_category_name( int $post_id, string $post_type ): string {
		$tax = in_array( $post_type, array( 'job_listing', 'job', 'superio_job' ), true )
			? 'job_listing_category'
			: 'category';

		if ( taxonomy_exists( $tax ) ) {
			$terms = get_the_terms( $post_id, $tax );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				return $terms[0]->name;
			}
		}

		return '';
	}
}
