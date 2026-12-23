<?php
/**
 * Fired when the plugin is deleted from WordPress admin.
 *
 * @package BlogSpud\AdvancedSEO
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit( 'Direct uninstall call prohibited.' );
}

$settings = get_option( 'blogspud_seo_settings', array() );
$delete_data = ! empty( $settings['delete_data_on_uninstall'] );

if ( ! $delete_data ) {
	// Preserve data by default to prevent accidental data loss.
	return;
}

global $wpdb;

// Tables to drop.
$tables = array(
	$wpdb->prefix . 'blogspud_redirects',
	$wpdb->prefix . 'blogspud_404',
	$wpdb->prefix . 'blogspud_rankings',
	$wpdb->prefix . 'blogspud_broken_links',
	$wpdb->prefix . 'blogspud_seo_logs',
	$wpdb->prefix . 'blogspud_internal_links',
);

foreach ( $tables as $table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

// Clear scheduled cron hooks.
if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
	wp_clear_scheduled_hook( 'blogspud_seo_daily_cron' );
	wp_clear_scheduled_hook( 'blogspud_seo_hourly_cron' );
	wp_clear_scheduled_hook( 'blogspud_seo_bulk_audit_cron' );
}

// Delete options.
delete_option( 'blogspud_seo_settings' );
delete_option( 'blogspud_seo_db_version' );
delete_option( 'blogspud_seo_version' );
delete_option( 'blogspud_seo_sitemap_rewrite_version' );
delete_option( 'blogspud_seo_sitemap_owner_state' );
delete_option( 'blogspud_seo_gsc_tokens' );
delete_option( 'blogspud_seo_ga4_config' );
delete_option( 'blogspud_seo_health_status' );
delete_option( 'blogspud_seo_geo_report' );

// Delete post meta & term meta.
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_blogspud_seo_%' OR meta_key LIKE '_blogspud_geo_%' OR meta_key IN ('_blogspud_focus_keyword', '_blogspud_secondary_keywords')" );
$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE '_blogspud_seo_%'" );

// Clear transients.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_blogspud_seo_%' OR option_name LIKE '_transient_timeout_blogspud_seo_%'" );
