<?php
/**
 * Security verification and sanitization service.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Security {

	/**
	 * Default required capability for administrative actions.
	 */
	public const REQUIRED_CAPABILITY = 'manage_options';

	/**
	 * Initialize security hardening hooks.
	 */
	public function init(): void {
		// 1. Send HTTP security headers on all frontend & API responses.
		add_action( 'send_headers', array( $this, 'send_security_headers' ) );

		// 2. Block author username enumeration scans (?author=N).
		add_action( 'template_redirect', array( $this, 'block_author_enumeration' ) );

		// 3. Disable XML-RPC pingback reflection DDoS abuse.
		add_filter( 'xmlrpc_methods', array( $this, 'disable_xmlrpc_pingbacks' ) );

		// 4. Block known aggressive scrapers and crawl-budget wasters.
		add_action( 'init', array( $this, 'block_malicious_scrapers' ) );
	}

	/**
	 * Injects recommended SEO HTTP Security headers.
	 */
	public function send_security_headers(): void {
		if ( headers_sent() ) {
			return;
		}

		// Prevent MIME-type confusion / sniffing.
		if ( Settings::get( 'security_nosniff_enabled', 1 ) ) {
			header( 'X-Content-Type-Options: nosniff' );
		}

		// Prevent clickjacking via unauthorized iframes.
		if ( Settings::get( 'security_sameorigin_enabled', 1 ) ) {
			header( 'X-Frame-Options: SAMEORIGIN' );
		}

		// Strict origin when cross-origin for referrer privacy & search analytics integrity.
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );

		// Permissions policy to disable unused browser sensors during crawl.
		header( 'Permissions-Policy: geolocation=(self), camera=(), microphone=()' );

		// If served over SSL and HSTS is enabled, enforce Strict-Transport-Security.
		if ( is_ssl() && Settings::get( 'security_hsts_enabled', 1 ) ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains; preload' );
		}
	}

	/**
	 * Blocks author enumeration scans to protect admin accounts from brute force.
	 */
	public function block_author_enumeration(): void {
		if ( ! Settings::get( 'security_block_author_scans', 1 ) ) {
			return;
		}
		if ( ! is_admin() && isset( $_REQUEST['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$author = sanitize_text_field( wp_unslash( $_REQUEST['author'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( is_numeric( $author ) ) {
				wp_safe_redirect( home_url( '/' ), 301 );
				exit;
			}
		}
	}

	/**
	 * Disables XML-RPC pingback reflection abuse.
	 *
	 * @param array<string, string> $methods Active XML-RPC methods.
	 * @return array<string, string>
	 */
	public function disable_xmlrpc_pingbacks( array $methods ): array {
		if ( ! Settings::get( 'security_disable_xmlrpc_ping', 1 ) ) {
			return $methods;
		}
		unset( $methods['pingback.ping'] );
		unset( $methods['pingback.extensions.getPingbacks'] );
		return $methods;
	}

	/**
	 * Neutralizes known scraper bots that steal job content or waste crawl budget.
	 */
	public function block_malicious_scrapers(): void {
		if ( is_admin() || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		if ( ! Settings::get( 'security_block_bad_bots', 1 ) ) {
			return;
		}
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return;
		}

		$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		$bad_bots   = array(
			'Bytespider',
			'PetalBot',
			'MJ12bot',
			'MegaIndex',
			'DotBot',
			'BLEXBot',
		);

		foreach ( $bad_bots as $bot ) {
			if ( stripos( $user_agent, $bot ) !== false ) {
				status_header( 403 );
				nocache_headers();
				wp_die(
					esc_html__( 'Access denied: Automated scraper bot blocked by BlogSpud SEO Security Shield.', 'blogspud-advanced-seo' ),
					esc_html__( 'Forbidden', 'blogspud-advanced-seo' ),
					array( 'response' => 403 )
				);
			}
		}
	}

	/**
	 * Verify admin request nonce and capability.
	 *
	 * @param string $action Nonce action name.
	 * @param string $nonce_key Nonce key in $_POST/$_GET. Default 'blogspud_nonce'.
	 * @param string $capability Required capability. Default 'manage_options'.
	 * @return bool True if valid, dies with wp_die if invalid.
	 */
	public static function verify_admin_request( string $action = 'blogspud_seo_admin_action', string $nonce_key = 'blogspud_nonce', string $capability = self::REQUIRED_CAPABILITY ): bool {
		if ( ! current_user_can( $capability ) ) {
			wp_die(
				esc_html__( 'Unauthorized: You do not have sufficient permissions to perform this action.', 'blogspud-advanced-seo' ),
				esc_html__( 'Security Check Failed', 'blogspud-advanced-seo' ),
				array( 'response' => 403 )
			);
		}

		$nonce = '';
		if ( isset( $_POST[ $nonce_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonce_key ] ) );
		} elseif ( isset( $_GET[ $nonce_key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$nonce = sanitize_text_field( wp_unslash( $_GET[ $nonce_key ] ) );
		}

		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $action ) ) {
			wp_die(
				esc_html__( 'Security error: Nonce verification failed. Please refresh the page and try again.', 'blogspud-advanced-seo' ),
				esc_html__( 'Invalid Nonce', 'blogspud-advanced-seo' ),
				array( 'response' => 403 )
			);
		}

		return true;
	}

	/**
	 * Verify AJAX request nonce and capability.
	 *
	 * @param string $action Nonce action name.
	 * @param string $nonce_key Nonce key. Default 'nonce'.
	 * @param string $capability Capability. Default 'manage_options'.
	 */
	public static function verify_ajax_request( string $action = 'blogspud_seo_ajax_action', string $nonce_key = 'nonce', string $capability = self::REQUIRED_CAPABILITY ): void {
		if ( ! current_user_can( $capability ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied.', 'blogspud-advanced-seo' ) ), 403 );
		}

		check_ajax_referer( $action, $nonce_key );
	}

	/**
	 * Strictly sanitize incoming text strings.
	 *
	 * @param mixed $input Input string.
	 * @return string
	 */
	public static function sanitize_string( $input ): string {
		if ( ! is_string( $input ) ) {
			return '';
		}
		return sanitize_text_field( wp_unslash( $input ) );
	}

	/**
	 * Sanitize multiline textarea inputs.
	 *
	 * @param mixed $input Input text.
	 * @return string
	 */
	public static function sanitize_textarea( $input ): string {
		if ( ! is_string( $input ) ) {
			return '';
		}
		return sanitize_textarea_field( wp_unslash( $input ) );
	}

	/**
	 * Strictly sanitize URLs with protocol validation.
	 *
	 * @param mixed $url URL input.
	 * @return string
	 */
	public static function sanitize_url( $url ): string {
		if ( ! is_string( $url ) ) {
			return '';
		}
		$clean = esc_url_raw( trim( wp_unslash( $url ) ) );
		// Block dangerous schemes.
		$scheme = wp_parse_url( $clean, PHP_URL_SCHEME );
		if ( $scheme && ! in_array( strtolower( $scheme ), array( 'http', 'https' ), true ) ) {
			return '';
		}
		return $clean;
	}

	/**
	 * Sanitize an array of strings.
	 *
	 * @param mixed $array Array input.
	 * @return array<string>
	 */
	public static function sanitize_string_array( $array ): array {
		if ( ! is_array( $array ) ) {
			return array();
		}
		return array_map( array( self::class, 'sanitize_string' ), $array );
	}

	/**
	 * Validate safe redirection target to prevent open redirect vulnerabilities.
	 *
	 * @param string $url Target redirect URL.
	 * @return bool
	 */
	public static function is_safe_redirect( string $url ): bool {
		if ( empty( $url ) ) {
			return false;
		}

		// Relative paths starting with / are always safe.
		if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
			return true;
		}

		$parsed = wp_parse_url( $url );
		if ( ! $parsed || empty( $parsed['scheme'] ) || ! in_array( $parsed['scheme'], array( 'http', 'https' ), true ) ) {
			return false;
		}

		// Validate against site host or allowed redirect hosts.
		$site_host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$target_host = isset( $parsed['host'] ) ? (string) $parsed['host'] : '';

		if ( '' !== $site_host && strtolower( $site_host ) === strtolower( $target_host ) ) {
			return true;
		}

		// Check filterable whitelist.
		$allowed_hosts = apply_filters( 'blogspud_seo_allowed_redirect_hosts', array( $site_host ) );
		return in_array( strtolower( $target_host ), array_map( 'strtolower', array_filter( (array) $allowed_hosts, 'is_string' ) ), true );
	}
}
