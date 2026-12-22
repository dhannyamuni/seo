<?php
/**
 * Safe Redirect Manager: 301, 302, 307, 308 redirection engine with loop & chain prevention.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Redirects {

	public const HAS_REDIRECTS_TRANSIENT = 'blogspud_seo_has_active_redirects';

	/**
	 * Register template redirect listener.
	 */
	public function init(): void {
		if ( ! Settings::get( 'redirects_enabled', 1 ) ) {
			return;
		}

		// Avoid competing redirect engines when Rank Math Free/Pro or another SEO plugin owns redirects.
		if ( ! Conflict_Detector::should_handle_redirects() ) {
			return;
		}

		add_action( 'template_redirect', array( $this, 'maybe_redirect' ), 1 );
	}

	/**
	 * Intercept incoming request and execute redirect if matched.
	 */
	public function maybe_redirect(): void {
		// Do not redirect wp-admin or cron requests.
		if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( empty( $request_uri ) ) {
			return;
		}

		$clean_path = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		if ( '' === $clean_path ) {
			$clean_path = '/';
		}

		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_redirects';

		// Skip DB lookups on every page load when cached state confirms zero active redirects.
		$has_active = get_transient( self::HAS_REDIRECTS_TRANSIENT );
		if ( '0' === $has_active ) {
			return;
		}
		if ( false === $has_active ) {
			$active_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE status = 1" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$has_active   = $active_count > 0 ? '1' : '0';
			set_transient( self::HAS_REDIRECTS_TRANSIENT, $has_active, HOUR_IN_SECONDS );
			if ( '0' === $has_active ) {
				return;
			}
		}

		// 1. Direct path lookup.
		$redirect = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, target_url, redirect_type, is_regex FROM {$table} WHERE (source_url = %s OR source_url = %s) AND status = 1 LIMIT 1",
				$clean_path,
				rtrim( $clean_path, '/' )
			)
		);

		// 2. Wildcard matching lookup if not found.
		if ( ! $redirect ) {
			$wildcards = $wpdb->get_results(
				"SELECT id, source_url, target_url, redirect_type, is_regex FROM {$table} WHERE status = 1 AND (source_url LIKE '%*%') LIMIT 50" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			);

			if ( is_array( $wildcards ) ) {
				foreach ( $wildcards as $wc ) {
					$pattern = '#^' . str_replace( '\*', '.*', preg_quote( $wc->source_url, '#' ) ) . '$#i';
					if ( preg_match( $pattern, $clean_path ) ) {
						$redirect = $wc;
						break;
					}
				}
			}
		}

		if ( ! $redirect ) {
			return;
		}

		$target_url = $redirect->target_url;
		$type       = (int) $redirect->redirect_type;
		if ( ! in_array( $type, array( 301, 302, 307, 308 ), true ) ) {
			$type = 301;
		}

		// Prevent self redirect or infinite loops!
		if ( self::detect_redirect_loop( $clean_path, $target_url ) ) {
			Database::log( 'redirect_loop_blocked', (int) $redirect->id, "Blocked circular redirect loop on {$clean_path}" );
			return;
		}

		// Ensure redirect target is safe.
		if ( ! Security::is_safe_redirect( $target_url ) ) {
			Database::log( 'unsafe_redirect_blocked', (int) $redirect->id, "Blocked unsafe redirect target {$target_url}" );
			return;
		}

		// Increment hit count asynchronously.
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET hit_count = hit_count + 1, updated_at = %s WHERE id = %d",
				current_time( 'mysql' ),
				$redirect->id
			)
		);

		// Execute redirect cleanly.
		wp_safe_redirect( $target_url, $type, 'BlogSpud SEO Pro' );
		exit;
	}

	/**
	 * Detect if a source and target URL would trigger a circular redirect loop.
	 *
	 * @param string $source Source path.
	 * @param string $target Target URL.
	 * @return bool True if loop detected.
	 */
	public static function detect_redirect_loop( string $source, string $target ): bool {
		$norm_source = untrailingslashit( strtolower( trim( $source ) ) );
		$target_path = wp_parse_url( $target, PHP_URL_PATH ) ?: $target;
		$norm_target = untrailingslashit( strtolower( trim( $target_path ) ) );

		if ( $norm_source === $norm_target ) {
			return true;
		}

		// Check if target points back to source in database (2-step chain).
		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_redirects';
		$back_redirect = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT target_url FROM {$table} WHERE source_url = %s AND status = 1 LIMIT 1",
				$norm_target
			)
		);

		if ( $back_redirect ) {
			$back_path = untrailingslashit( strtolower( wp_parse_url( $back_redirect, PHP_URL_PATH ) ?: $back_redirect ) );
			if ( $back_path === $norm_source ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Add or update a redirect rule safely.
	 *
	 * @param string $source Source path.
	 * @param string $target Target URL.
	 * @param int $type 301, 302, 307, 308.
	 * @return int|\WP_Error Insert ID or error.
	 */
	public static function add_redirect( string $source, string $target, int $type = 301 ) {
		$source = trim( $source );
		$target = trim( $target );

		if ( empty( $source ) || empty( $target ) ) {
			return new \WP_Error( 'empty_fields', esc_html__( 'Source and target URLs are required.', 'blogspud-advanced-seo' ) );
		}

		if ( ! str_starts_with( $source, '/' ) ) {
			$source = '/' . $source;
		}

		if ( self::detect_redirect_loop( $source, $target ) ) {
			return new \WP_Error( 'loop_detected', esc_html__( 'Redirect loop detected: Source and target would loop infinitely.', 'blogspud-advanced-seo' ) );
		}

		if ( ! Security::is_safe_redirect( $target ) ) {
			return new \WP_Error( 'unsafe_target', esc_html__( 'Target URL is not an allowed safe redirect destination.', 'blogspud-advanced-seo' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_redirects';

		$result = $wpdb->insert(
			$table,
			array(
				'source_url'    => $source,
				'target_url'    => $target,
				'redirect_type' => in_array( $type, array( 301, 302, 307, 308 ), true ) ? $type : 301,
				'status'        => 1,
				'is_regex'      => str_contains( $source, '*' ) ? 1 : 0,
				'hit_count'     => 0,
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%d', '%d', '%d', '%d', '%s' )
		);

		if ( false === $result ) {
			return new \WP_Error( 'db_error', esc_html__( 'Database error while saving redirect.', 'blogspud-advanced-seo' ) );
		}

		delete_transient( self::HAS_REDIRECTS_TRANSIENT );
		return $wpdb->insert_id;
	}
}
