<?php
/**
 * Google Instant Indexing API Client for Job Listings & Posts.
 *
 * Implements real-time URL submission (URL_UPDATED / URL_DELETED) to Google Indexing API,
 * ensuring new job openings get indexed in search results within minutes.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Instant_Indexing {

	/**
	 * Google Indexing API Endpoint.
	 */
	public const API_ENDPOINT = 'https://indexing.googleapis.com/v3/urlNotifications:publish';

	/**
	 * Register hooks for instant indexing.
	 */
	public function init(): void {
		if ( ! Settings::get( 'instant_indexing_enabled', 1 ) ) {
			return;
		}

		// Auto-ping when job or post is published or updated.
		add_action( 'publish_job_listing', array( $this, 'on_job_published' ), 10, 2 );
		add_action( 'publish_job', array( $this, 'on_job_published' ), 10, 2 );
		add_action( 'publish_post', array( $this, 'on_post_published' ), 10, 2 );

		// Auto-ping URL_DELETED when job is trashed or marked expired.
		add_action( 'wp_trash_post', array( $this, 'on_post_trashed' ), 10, 1 );
	}

	/**
	 * Hook when a job listing is published or updated.
	 *
	 * @param int $post_id Post ID.
	 * @param \WP_Post $post Post object.
	 */
	public function on_job_published( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$url = get_permalink( $post_id );
		if ( ! empty( $url ) ) {
			self::notify_url( $url, 'URL_UPDATED' );
		}
	}

	/**
	 * Hook when a blog post is published or updated.
	 *
	 * @param int $post_id Post ID.
	 * @param \WP_Post $post Post object.
	 */
	public function on_post_published( int $post_id, \WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$url = get_permalink( $post_id );
		if ( ! empty( $url ) ) {
			self::notify_url( $url, 'URL_UPDATED' );
		}
	}

	/**
	 * Hook when a post or job is trashed.
	 *
	 * @param int $post_id Post ID.
	 */
	public function on_post_trashed( int $post_id ): void {
		$post_type = get_post_type( $post_id );
		$allowed   = array_merge( array( 'post', 'job_listing', 'job' ), (array) Settings::get( 'job_post_types', array() ) );
		if ( ! $post_type || ! in_array( $post_type, $allowed, true ) ) {
			return;
		}
		$url = get_permalink( $post_id );
		if ( ! empty( $url ) ) {
			self::notify_url( $url, 'URL_DELETED' );
		}
	}

	/**
	 * Send an Instant Indexing notification.
	 *
	 * @param string $url URL to publish or remove.
	 * @param string $action 'URL_UPDATED' or 'URL_DELETED'.
	 * @return array{success: bool, message: string, code?: int}
	 */
	public static function notify_url( string $url, string $action = 'URL_UPDATED' ): array {
		if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return array(
				'success' => false,
				'message' => 'Invalid URL supplied for Instant Indexing.',
			);
		}

		$service_account_json = (string) Settings::get( 'google_indexing_service_json', '' );

		// Fallback: Ping standard search engine sitemap ping services if no service account JSON is uploaded yet.
		if ( empty( trim( $service_account_json ) ) ) {
			$encoded_sitemap = rawurlencode( home_url( '/sitemap_index.xml' ) );
			wp_remote_get( "https://www.google.com/ping?sitemap={$encoded_sitemap}", array( 'blocking' => false ) );
			wp_remote_get( "https://www.bing.com/ping?sitemap={$encoded_sitemap}", array( 'blocking' => false ) );

			return array(
				'success' => true,
				'message' => sprintf( 'Standard search engine crawl ping sent for %s. (Add Google Cloud Service Account JSON for direct Google Indexing API push).', esc_html( $url ) ),
			);
		}

		// Authenticate with Google Cloud Service Account Key (OAuth 2.0 JWT).
		$credentials = json_decode( $service_account_json, true );
		if ( ! is_array( $credentials ) || empty( $credentials['client_email'] ) || empty( $credentials['private_key'] ) ) {
			return array(
				'success' => false,
				'message' => 'Invalid Google Service Account JSON key format.',
			);
		}

		$access_token = self::get_access_token( $credentials );
		if ( empty( $access_token ) ) {
			return array(
				'success' => false,
				'message' => 'Failed to obtain Google Cloud OAuth access token.',
			);
		}

		// Call Google Indexing API.
		$response = wp_remote_post( self::API_ENDPOINT, array(
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . $access_token,
			),
			'body'    => wp_json_encode( array(
				'url'  => esc_url_raw( $url ),
				'type' => ( 'URL_DELETED' === $action ? 'URL_DELETED' : 'URL_UPDATED' ),
			) ),
			'timeout' => 15,
		) );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => 'Google Indexing API error: ' . $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === $code ) {
			return array(
				'success' => true,
				'message' => sprintf( 'Successfully notified Google Indexing API (%s) for %s.', $action, esc_html( $url ) ),
				'code'    => $code,
			);
		}

		return array(
			'success' => false,
			'message' => $body['error']['message'] ?? ( 'Google Indexing API returned HTTP ' . $code ),
			'code'    => $code,
		);
	}

	/**
	 * Generate OAuth 2.0 JWT Access Token for Google Cloud Service Account.
	 *
	 * @param array<string, mixed> $creds Service account credentials.
	 * @return string|null
	 */
	private static function get_access_token( array $creds ): ?string {
		$cache_key = 'blogspud_seo_indexing_token';
		$cached    = get_transient( $cache_key );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$now = time();
		$header = array( 'alg' => 'RS256', 'typ' => 'JWT' );
		$claim  = array(
			'iss'   => $creds['client_email'],
			'scope' => 'https://www.googleapis.com/auth/indexing',
			'aud'   => 'https://oauth2.googleapis.com/token',
			'iat'   => $now,
			'exp'   => $now + 3600,
		);

		$base64_header = str_replace( array( '+', '/', '=' ), array( '-', '_', '' ), base64_encode( (string) wp_json_encode( $header ) ) );
		$base64_claim  = str_replace( array( '+', '/', '=' ), array( '-', '_', '' ), base64_encode( (string) wp_json_encode( $claim ) ) );
		$data_to_sign  = $base64_header . '.' . $base64_claim;

		$signature  = '';
		$binary_key = openssl_pkey_get_private( (string) $creds['private_key'] );
		if ( ! $binary_key ) {
			return null;
		}

		if ( ! openssl_sign( $data_to_sign, $signature, $binary_key, 'SHA256' ) ) {
			return null;
		}
		$base64_sig = str_replace( array( '+', '/', '=' ), array( '-', '_', '' ), base64_encode( $signature ) );
		$jwt = $data_to_sign . '.' . $base64_sig;

		$resp = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
			'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ),
			'body'    => array(
				'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
				'assertion'  => $jwt,
			),
			'timeout' => 10,
		) );

		if ( is_wp_error( $resp ) ) {
			return null;
		}

		$data  = json_decode( wp_remote_retrieve_body( $resp ), true );
		$token = isset( $data['access_token'] ) && is_string( $data['access_token'] ) ? $data['access_token'] : null;
		if ( $token ) {
			set_transient( $cache_key, $token, 50 * MINUTE_IN_SECONDS );
		}
		return $token;
	}
}
