<?php
/**
 * Keyword rank tracking manager and historical performance logger.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rank_Tracker {

	/**
	 * Retrieve all tracked keywords from database.
	 *
	 * @return array<object>
	 */
	public static function get_all(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_rankings';
		return (array) $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC" );
	}

	/**
	 * Add a new keyword for tracking.
	 *
	 * @param array<string, mixed> $data Keyword configuration.
	 * @return int|\WP_Error Insert ID or error.
	 */
	public static function add_keyword( array $data ) {
		$kw     = sanitize_text_field( $data['keyword'] ?? '' );
		$target = Security::sanitize_url( $data['target_url'] ?? '' );
		$country = sanitize_text_field( $data['country'] ?? 'IN' );
		$lang   = sanitize_text_field( $data['language'] ?? 'en' );
		$device = sanitize_key( $data['device'] ?? 'desktop' );

		if ( empty( $kw ) || empty( $target ) ) {
			return new \WP_Error( 'invalid_data', esc_html__( 'Keyword and Target URL are required.', 'blogspud-advanced-seo' ) );
		}

		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_rankings';

		$initial_pos = ! empty( $data['current_position'] ) ? absint( $data['current_position'] ) : null;

		$inserted = $wpdb->insert(
			$table,
			array(
				'keyword'           => $kw,
				'country'           => $country,
				'language'          => $lang,
				'device'            => $device,
				'target_url'        => $target,
				'current_position'  => $initial_pos,
				'previous_position' => null,
				'best_position'     => $initial_pos,
				'updated_at'        => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s' )
		);

		if ( false === $inserted ) {
			return new \WP_Error( 'db_error', esc_html__( 'Database error while adding keyword.', 'blogspud-advanced-seo' ) );
		}

		return $wpdb->insert_id;
	}

	/**
	 * Update keyword position.
	 *
	 * @param int $id Keyword ID.
	 * @param int $new_position New observed position.
	 * @return bool
	 */
	public static function update_position( int $id, int $new_position ): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_rankings';

		$row = $wpdb->get_row( $wpdb->prepare( "SELECT current_position, best_position FROM {$table} WHERE id = %d", $id ) );
		if ( ! $row ) {
			return false;
		}

		$current = (int) $row->current_position;
		$best    = (int) $row->best_position;
		$new_best = ( $best === 0 || $new_position < $best ) ? $new_position : $best;

		return (bool) $wpdb->update(
			$table,
			array(
				'previous_position' => $current,
				'current_position'  => $new_position,
				'best_position'     => $new_best,
				'updated_at'        => current_time( 'mysql' ),
			),
			array( 'id' => $id ),
			array( '%d', '%d', '%d', '%s' ),
			array( '%d' )
		);
	}
}
