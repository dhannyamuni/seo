<?php
/**
 * 404 error monitor, logging, and redirect creation helper.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Monitor_404 {

	/**
	 * Register 404 logger in template_redirect.
	 */
	public function init(): void {
		if ( ! Settings::get( 'monitor_404_enabled', 1 ) ) {
			return;
		}

		// Yield 404 monitoring when another active SEO plugin owns redirects/404s.
		if ( ! Conflict_Detector::should_handle_redirects() ) {
			return;
		}

		add_action( 'template_redirect', array( $this, 'maybe_log_404' ), 99 );
	}

	/**
	 * Check if current query is 404 and log it.
	 */
	public function maybe_log_404(): void {
		if ( ! is_404() || is_admin() ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( empty( $request_uri ) ) {
			return;
		}

		// Filter out common bot scans for non-existent files to save DB space (.php, .env, wp-login).
		$url_path = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
		if ( '' === $url_path || preg_match( '/\.(env|git|bak|sql|php~)$/i', $url_path ) ) {
			return;
		}

		$referrer   = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		// Truncate user agent and sanitize to prevent storing private data.
		$user_agent = mb_substr( $user_agent, 0, 250 );

		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_404';

		// Check if URL already exists in 404 log.
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, hit_count, is_ignored FROM {$table} WHERE url = %s LIMIT 1",
				$url_path
			)
		);

		if ( $existing ) {
			if ( ! $existing->is_ignored ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$table} SET hit_count = hit_count + 1, last_seen = %s, referrer = %s WHERE id = %d",
						current_time( 'mysql' ),
						$referrer,
						$existing->id
					)
				);
			}
		} else {
			$wpdb->insert(
				$table,
				array(
					'url'        => $url_path,
					'hit_count'  => 1,
					'referrer'   => $referrer,
					'user_agent' => $user_agent,
					'first_seen' => current_time( 'mysql' ),
					'last_seen'  => current_time( 'mysql' ),
					'is_ignored' => 0,
				),
				array( '%s', '%d', '%s', '%s', '%s', '%s', '%d' )
			);
		}
	}

	/**
	 * Ignore a 404 URL pattern.
	 *
	 * @param int $id Log entry ID.
	 * @return bool
	 */
	public static function ignore( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->update(
			$wpdb->prefix . 'blogspud_404',
			array( 'is_ignored' => 1 ),
			array( 'id' => $id ),
			array( '%d' ),
			array( '%d' )
		);
	}

	/**
	 * Delete a 404 log entry.
	 *
	 * @param int $id Log entry ID.
	 * @return bool
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		return (bool) $wpdb->delete(
			$wpdb->prefix . 'blogspud_404',
			array( 'id' => $id ),
			array( '%d' )
		);
	}

	/**
	 * Clear all 404 logs.
	 *
	 * @return bool
	 */
	public static function clear_all(): bool {
		global $wpdb;
		return false !== $wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}blogspud_404" );
	}
}
