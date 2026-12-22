<?php
/**
 * Broken Link Scanner: batched WP-Cron background analyzer for internal/external 404s.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Broken_Links {

	/**
	 * Register cron worker hook.
	 */
	public function init(): void {
		add_action( 'blogspud_seo_daily_cron', array( $this, 'run_scan_batch' ) );
	}

	/**
	 * Scan a small batch of posts to avoid server timeouts.
	 *
	 * @param int $batch_size Number of posts to check per run.
	 */
	public function run_scan_batch( int $batch_size = 15 ): void {
		global $wpdb;

		// Fetch posts not checked in the last 7 days.
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( 7 * DAY_IN_SECONDS ) );
		$table  = $wpdb->prefix . 'blogspud_broken_links';
		$posts  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, p.post_content
				FROM {$wpdb->posts} p
				WHERE p.post_status = 'publish'
					AND p.post_type IN ('post', 'page', 'job_listing', 'job')
					AND NOT EXISTS (
						SELECT 1 FROM {$table} bl WHERE bl.post_id = p.ID AND bl.last_checked >= %s
					)
				ORDER BY p.post_modified_gmt DESC
				LIMIT %d",
				$cutoff,
				$batch_size
			)
		);

		if ( empty( $posts ) ) {
			return;
		}

		foreach ( $posts as $p ) {
			$source_url = get_permalink( $p->ID );
			if ( ! $source_url ) {
				continue;
			}

			// Extract all <a> hrefs.
			if ( ! preg_match_all( '/<a\s+[^>]*href=[\'"]([^\'"]+)[\'"][^>]*>/i', (string) $p->post_content, $matches ) ) {
				continue;
			}

			$links = array_unique( $matches[1] );
			foreach ( $links as $url ) {
				$lower_url = strtolower( trim( $url ) );
				if ( '' === $lower_url || str_starts_with( $lower_url, '#' ) || str_starts_with( $lower_url, 'mailto:' ) || str_starts_with( $lower_url, 'tel:' ) || str_starts_with( $lower_url, 'javascript:' ) || str_starts_with( $lower_url, 'data:' ) || str_starts_with( $lower_url, 'ftp:' ) ) {
					continue;
				}

				$abs_url = $url;
				if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
					$abs_url = home_url( $url );
				}

				$status = $this->check_link_status( $abs_url );

				if ( $status >= 400 || 0 === $status ) {
					$is_internal = str_starts_with( $abs_url, home_url() );

					// Record broken link.
					$wpdb->replace(
						$table,
						array(
							'post_id'      => $p->ID,
							'source_url'   => $source_url,
							'target_url'   => esc_url_raw( $abs_url ),
							'status_code'  => $status,
							'link_type'    => $is_internal ? 'internal' : 'external',
							'last_checked' => current_time( 'mysql' ),
						),
						array( '%d', '%s', '%s', '%d', '%s', '%s' )
					);
				}
			}
		}
	}

	/**
	 * Ping a URL safely with a 5-second timeout and head request.
	 *
	 * @param string $url URL to check.
	 * @return int HTTP status code.
	 */
	public function check_link_status( string $url ): int {
		$response = wp_safe_remote_head( $url, array(
			'timeout'     => 5,
			'redirection' => 3,
			'user-agent'  => 'BlogSpud Link Checker/' . BLOGSPUD_SEO_VERSION,
		) );

		if ( is_wp_error( $response ) ) {
			// Try GET if HEAD was disallowed.
			$response = wp_safe_remote_get( $url, array(
				'timeout'     => 5,
				'redirection' => 3,
				'user-agent'  => 'BlogSpud Link Checker/' . BLOGSPUD_SEO_VERSION,
			) );
		}

		if ( is_wp_error( $response ) ) {
			return 0; // Network unreachable or invalid domain.
		}

		return (int) wp_remote_retrieve_response_code( $response );
	}
}
