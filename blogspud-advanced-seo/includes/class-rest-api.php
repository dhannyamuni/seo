<?php
/**
 * Secure REST API endpoints for n8n automation, headless publishing, and Job SEO updates.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rest_API {

	public const NAMESPACE = 'blogspud-seo/v1';

	/**
	 * Register REST routes.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register secure endpoints.
	 */
	public function register_routes(): void {
		// 1. Job SEO Update endpoint for n8n / automation workflows.
		register_rest_route(
			self::NAMESPACE,
			'/job-seo',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'update_job_seo' ),
				'permission_callback' => array( $this, 'check_job_edit_permissions' ),
				'args'                => array(
					'post_id'            => array(
						'required'          => true,
						'type'              => 'integer',
						'validate_callback' => fn( $param ) => is_numeric( $param ) && $param > 0,
					),
					'seo_title'          => array(
						'type'              => 'string',
						'sanitize_callback' => array( Security::class, 'sanitize_string' ),
					),
					'meta_description'   => array(
						'type'              => 'string',
						'sanitize_callback' => array( Security::class, 'sanitize_textarea' ),
					),
					'focus_keyword'      => array(
						'type'              => 'string',
						'sanitize_callback' => array( Security::class, 'sanitize_string' ),
					),
					'secondary_keywords' => array(
						'type'              => 'array',
						'items'             => array( 'type' => 'string' ),
						'sanitize_callback' => array( Security::class, 'sanitize_string_array' ),
					),
					'schema_type'        => array(
						'type'              => 'string',
						'default'           => 'JobPosting',
						'sanitize_callback' => array( Security::class, 'sanitize_string' ),
					),
					'force_overwrite'    => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);

		// 2. Health & Audit status endpoint (Admin only).
		register_rest_route(
			self::NAMESPACE,
			'/health',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_health_status' ),
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
			)
		);

		// 3. Manual Rebuild Sitemap endpoint (Admin only, secured via REST auth / nonce).
		register_rest_route(
			self::NAMESPACE,
			'/sitemap/rebuild',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rebuild_sitemap' ),
				'permission_callback' => array( $this, 'check_admin_permissions' ),
			)
		);

		// 3. Automated Post SEO Audit & Fixer (8 Keywords, Meta Title, Description, Backlinks).
		register_rest_route(
			self::NAMESPACE,
			'/auto-audit-fix',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_auto_audit_fix' ),
				'permission_callback' => array( $this, 'check_admin_permissions' ),
				'args'                => array(
					'post_id' => array(
						'type'     => 'integer',
						'required' => false,
					),
					'bulk'    => array(
						'type'     => 'boolean',
						'required' => false,
						'default'  => false,
					),
					'force'   => array(
						'type'     => 'boolean',
						'required' => false,
						'default'  => false,
					),
				),
			)
		);
	}

	/**
	 * Handle automated audit and fix request.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function handle_auto_audit_fix( \WP_REST_Request $request ) {
		$auto_fixer = new Auto_Audit_Fixer();
		$post_id    = (int) $request->get_param( 'post_id' );
		$bulk       = (bool) $request->get_param( 'bulk' );
		$force      = (bool) $request->get_param( 'force' );

		if ( $post_id > 0 ) {
			$result = $auto_fixer->audit_and_fix_post( $post_id, $force );
			return rest_ensure_response(
				array(
					'success' => true,
					'mode'    => 'single',
					'data'    => $result,
				)
			);
		}

		// Run bulk audit and fix.
		$report = $auto_fixer->bulk_audit_and_fix( array( 'force' => $force, 'limit' => 100 ) );
		return rest_ensure_response(
			array(
				'success' => true,
				'mode'    => 'bulk',
				'report'  => $report,
			)
		);
	}

	/**
	 * Permission callback for admin operations like sitemap rebuild.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool|\WP_Error
	 */
	public function check_admin_permissions( \WP_REST_Request $request ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error(
				'rest_forbidden',
				esc_html__( 'You do not have permission to rebuild sitemaps. Administrator access is required.', 'blogspud-advanced-seo' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Permission callback for n8n/headless job updates.
	 * Requires authenticated user with edit_post capability on the target job.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return bool|\WP_Error
	 */
	public function check_job_edit_permissions( \WP_REST_Request $request ) {
		if ( ! Settings::get( 'n8n_api_enabled', 1 ) ) {
			return new \WP_Error(
				'rest_api_disabled',
				esc_html__( 'BlogSpud SEO REST automation is disabled by site administrator.', 'blogspud-advanced-seo' ),
				array( 'status' => 403 )
			);
		}

		if ( ! is_user_logged_in() ) {
			return new \WP_Error(
				'rest_not_logged_in',
				esc_html__( 'Authentication required. Use WordPress Application Passwords or OAuth.', 'blogspud-advanced-seo' ),
				array( 'status' => 401 )
			);
		}

		$post_id = (int) $request->get_param( 'post_id' );
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new \WP_Error(
				'rest_forbidden',
				esc_html__( 'Insufficient permissions to modify SEO metadata for this job.', 'blogspud-advanced-seo' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Process and save SEO data sent from n8n or automation worker.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response
	 */
	public function update_job_seo( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id         = (int) $request->get_param( 'post_id' );
		$seo_title       = $request->get_param( 'seo_title' );
		$meta_desc       = $request->get_param( 'meta_description' );
		$focus_kw        = $request->get_param( 'focus_keyword' );
		$secondary_kw    = $request->get_param( 'secondary_keywords' );
		$schema_type     = $request->get_param( 'schema_type' );
		$force_overwrite = (bool) $request->get_param( 'force_overwrite' );

		// Check if manual edits already exist and overwrite is disabled.
		$existing_title = get_post_meta( $post_id, '_blogspud_seo_title', true );
		$allow_overwrite = $force_overwrite || (bool) Settings::get( 'auto_job_overwrite', 0 ) || empty( $existing_title );

		if ( ! $allow_overwrite ) {
			return new \WP_REST_Response(
				array(
					'success' => false,
					'message' => esc_html__( 'Post has manual SEO overrides and force_overwrite is false.', 'blogspud-advanced-seo' ),
					'post_id' => $post_id,
				),
				200
			);
		}

		if ( ! empty( $seo_title ) ) {
			update_post_meta( $post_id, '_blogspud_seo_title', $seo_title );
		}
		if ( ! empty( $meta_desc ) ) {
			update_post_meta( $post_id, '_blogspud_seo_description', $meta_desc );
		}
		if ( ! empty( $focus_kw ) ) {
			update_post_meta( $post_id, '_blogspud_seo_focus_keyword', $focus_kw );
		}
		if ( ! empty( $secondary_kw ) ) {
			$secondary_str = is_array( $secondary_kw ) ? implode( ', ', array_filter( array_map( 'trim', $secondary_kw ) ) ) : sanitize_text_field( (string) $secondary_kw );
			update_post_meta( $post_id, '_blogspud_seo_secondary_keywords', $secondary_str );
		}
		if ( ! empty( $schema_type ) ) {
			update_post_meta( $post_id, '_blogspud_seo_schema_type', $schema_type );
		}

		// Refresh cached dashboard SEO health stats.
		delete_transient( Auto_Audit_Fixer::AUDIT_TRANSIENT );

		// Log operation for audit compliance.
		Database::log( 'n8n_job_seo_update', $post_id, "Updated SEO metadata via authenticated n8n automation for post ID {$post_id}" );

		return new \WP_REST_Response(
			array(
				'success'   => true,
				'post_id'   => $post_id,
				'permalink' => get_permalink( $post_id ),
				'metadata'  => array(
					'seo_title'        => get_post_meta( $post_id, '_blogspud_seo_title', true ),
					'meta_description' => get_post_meta( $post_id, '_blogspud_seo_description', true ),
					'focus_keyword'    => get_post_meta( $post_id, '_blogspud_seo_focus_keyword', true ),
					'schema_type'      => get_post_meta( $post_id, '_blogspud_seo_schema_type', true ),
				),
			),
			200
		);
	}

	/**
	 * Get system health check status.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_health_status(): \WP_REST_Response {
		global $wpdb;

		$redirect_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_redirects" );
		$error_404_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_404 WHERE is_ignored = 0" );
		$broken_count   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}blogspud_broken_links" );

		return new \WP_REST_Response(
			array(
				'version'        => BLOGSPUD_SEO_VERSION,
				'php_version'    => PHP_VERSION,
				'sitemap_status' => Settings::get( 'sitemap_enabled', 1 ) ? 'active' : 'disabled',
				'stats'          => array(
					'active_redirects' => $redirect_count,
					'logged_404s'      => $error_404_count,
					'broken_links'     => $broken_count,
				),
			),
			200
		);
	}

	/**
	 * Manually trigger sitemap rebuild, flush transients, and return regenerated sitemaps.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response
	 */
	public function rebuild_sitemap( \WP_REST_Request $request ): \WP_REST_Response {
		$start_time = microtime( true );

		// Optional post types update passed in body.
		$post_types = $request->get_param( 'post_types' );
		if ( ! empty( $post_types ) && is_array( $post_types ) ) {
			$sanitized_types = array_map( 'sanitize_key', $post_types );
			$all_settings = Settings::get_all();
			$all_settings['sitemap_post_types'] = $sanitized_types;
			Settings::update_all( $all_settings );
		}

		// Instantiate Sitemap service and trigger rebuild.
		$sitemap_service = new Sitemap();
		$rebuild_data = $sitemap_service->rebuild_sitemaps();

		$execution_time_ms = round( ( microtime( true ) - $start_time ) * 1000, 2 );

		// Audit log.
		Database::log(
			'sitemap_rebuild',
			0,
			sprintf(
				'Rebuilt XML sitemaps with %d sub-sitemaps (%d URLs) in %s ms',
				count( $rebuild_data['sitemaps'] ?? array() ),
				$rebuild_data['total_urls'] ?? 0,
				$execution_time_ms
			)
		);

		return new \WP_REST_Response(
			array(
				'success'           => true,
				'message'           => esc_html__( 'Sitemaps rebuilt successfully.', 'blogspud-advanced-seo' ),
				'timestamp'         => gmdate( 'c' ),
				'execution_time_ms' => $execution_time_ms,
				'sitemap_index_url' => home_url( '/sitemap_index.xml' ),
				'sitemaps'          => $rebuild_data['sitemaps'] ?? array(),
				'total_urls'        => $rebuild_data['total_urls'] ?? 0,
				'post_types'        => Settings::get( 'sitemap_post_types', array( 'job_listing', 'job', 'post', 'page' ) ),
			),
			200
		);
	}
}
