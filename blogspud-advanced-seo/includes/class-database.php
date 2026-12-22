<?php
/**
 * Database schema and table migrations manager.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Database {

	public const DB_VERSION = '1.0.0';

	/**
	 * Create or upgrade custom database tables using dbDelta.
	 */
	public static function create_tables(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		// 1. Redirects table.
		$table_redirects = $wpdb->prefix . 'blogspud_redirects';
		$sql_redirects   = "CREATE TABLE {$table_redirects} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			source_url varchar(2048) NOT NULL,
			target_url varchar(2048) NOT NULL,
			redirect_type smallint(4) NOT NULL DEFAULT 301,
			status tinyint(1) NOT NULL DEFAULT 1,
			is_regex tinyint(1) NOT NULL DEFAULT 0,
			hit_count bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY source_url (source_url(191)),
			KEY status (status)
		) {$charset_collate};";
		dbDelta( $sql_redirects );

		// 2. 404 Monitor table.
		$table_404 = $wpdb->prefix . 'blogspud_404';
		$sql_404   = "CREATE TABLE {$table_404} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url varchar(2048) NOT NULL,
			hit_count bigint(20) unsigned NOT NULL DEFAULT 1,
			referrer varchar(1024) DEFAULT '',
			user_agent varchar(512) DEFAULT '',
			first_seen datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			last_seen datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			is_ignored tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY url (url(191)),
			KEY is_ignored (is_ignored),
			KEY last_seen (last_seen)
		) {$charset_collate};";
		dbDelta( $sql_404 );

		// 3. Keyword Rankings table.
		$table_rankings = $wpdb->prefix . 'blogspud_rankings';
		$sql_rankings   = "CREATE TABLE {$table_rankings} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			keyword varchar(255) NOT NULL,
			country varchar(10) NOT NULL DEFAULT 'IN',
			language varchar(10) NOT NULL DEFAULT 'en',
			device varchar(20) NOT NULL DEFAULT 'desktop',
			target_url varchar(2048) NOT NULL,
			current_position int(11) DEFAULT NULL,
			previous_position int(11) DEFAULT NULL,
			best_position int(11) DEFAULT NULL,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY keyword (keyword(191)),
			KEY updated_at (updated_at)
		) {$charset_collate};";
		dbDelta( $sql_rankings );

		// 4. Broken Links table.
		$table_broken = $wpdb->prefix . 'blogspud_broken_links';
		$sql_broken   = "CREATE TABLE {$table_broken} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			post_id bigint(20) unsigned NOT NULL,
			source_url varchar(2048) NOT NULL,
			target_url varchar(2048) NOT NULL,
			status_code int(5) DEFAULT 0,
			link_type varchar(20) NOT NULL DEFAULT 'internal',
			last_checked datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY post_id (post_id),
			KEY status_code (status_code)
		) {$charset_collate};";
		dbDelta( $sql_broken );

		// 5. Internal Links Automation rules.
		$table_internal = $wpdb->prefix . 'blogspud_internal_links';
		$sql_internal   = "CREATE TABLE {$table_internal} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			keyword varchar(255) NOT NULL,
			target_url varchar(2048) NOT NULL,
			max_replacements int(3) NOT NULL DEFAULT 1,
			match_case tinyint(1) NOT NULL DEFAULT 0,
			is_active tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY keyword (keyword(191)),
			KEY is_active (is_active)
		) {$charset_collate};";
		dbDelta( $sql_internal );

		// 6. SEO Logs.
		$table_logs = $wpdb->prefix . 'blogspud_seo_logs';
		$sql_logs   = "CREATE TABLE {$table_logs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_type varchar(50) NOT NULL,
			object_id bigint(20) unsigned DEFAULT 0,
			message text NOT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY event_type (event_type),
			KEY created_at (created_at)
		) {$charset_collate};";
		dbDelta( $sql_logs );

		update_option( 'blogspud_seo_db_version', self::DB_VERSION );
	}

	/**
	 * Log an SEO event safely into database.
	 *
	 * @param string $event_type Event type (e.g. 'job_auto_seo', 'redirect_hit').
	 * @param int $object_id Associated post or entity ID.
	 * @param string $message Descriptive log message.
	 */
	public static function log( string $event_type, int $object_id, string $message ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'blogspud_seo_logs';

		$wpdb->insert(
			$table,
			array(
				'event_type' => sanitize_key( $event_type ),
				'object_id'  => absint( $object_id ),
				'message'    => sanitize_textarea_field( $message ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s' )
		);
	}

	/**
	 * Clean up expired logs and 404 entries based on retention days setting.
	 *
	 * @param int $retention_days Days to keep. Default 30.
	 */
	public static function prune_old_records( int $retention_days = 30 ): void {
		global $wpdb;

		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $retention_days * DAY_IN_SECONDS ) );

		// Clean old 404 logs.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}blogspud_404 WHERE last_seen < %s",
				$cutoff
			)
		);

		// Clean old SEO audit logs.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}blogspud_seo_logs WHERE created_at < %s",
				$cutoff
			)
		);
	}
}
