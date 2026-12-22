<?php
/**
 * Plugin Name:       BlogSpud Advanced SEO Pro
 * Plugin URI:        https://blogspud.com
 * Description:       Enterprise-grade, clean-room WordPress SEO suite engineered specifically for BlogSpud job portal, Superio theme, WP Job Board Pro, WooCommerce, and Elementor. Includes JobPosting schema, XML sitemaps, focus keyword analysis, redirections, 404 monitor, internal linking, and n8n automation API.
 * Version:           2.0.0
 * Author:            BlogSpud Engineering Team
 * Author URI:        https://blogspud.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       blogspud-advanced-seo
 * Domain Path:       /languages
 * Requires at least: 6.2
 * Requires PHP:      8.1
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct script execution.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'Direct script execution prohibited.' );
}

// Define plugin constants.
define( 'BLOGSPUD_SEO_VERSION', '2.0.0' );
define( 'BLOGSPUD_SEO_MIN_PHP', '7.4' );
define( 'BLOGSPUD_SEO_MIN_WP', '6.0' );
define( 'BLOGSPUD_SEO_FILE', __FILE__ );
define( 'BLOGSPUD_SEO_PATH', plugin_dir_path( __FILE__ ) );
define( 'BLOGSPUD_SEO_URL', plugin_dir_url( __FILE__ ) );
define( 'BLOGSPUD_SEO_SLUG', 'blogspud-advanced-seo' );

// PHP 8 Compatibility Polyfills for PHP 7.4+ environments.
if ( ! function_exists( 'str_starts_with' ) ) {
	function str_starts_with( $haystack, $needle ) {
		return (string) $needle === '' || strncmp( (string) $haystack, (string) $needle, strlen( (string) $needle ) ) === 0;
	}
}
if ( ! function_exists( 'str_ends_with' ) ) {
	function str_ends_with( $haystack, $needle ) {
		return (string) $needle === '' || ( (string) $haystack !== '' && substr( (string) $haystack, -strlen( (string) $needle ) ) === (string) $needle );
	}
}
if ( ! function_exists( 'str_contains' ) ) {
	function str_contains( $haystack, $needle ) {
		return (string) $needle === '' || strpos( (string) $haystack, (string) $needle ) !== false;
	}
}

/**
 * Autoloader for BlogSpud\AdvancedSEO classes.
 *
 * @param string $class Class name.
 */
spl_autoload_register( function ( $class ) {
	$prefix   = 'BlogSpud\\AdvancedSEO\\';
	$base_dir = BLOGSPUD_SEO_PATH . 'includes/';

	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );

	// Support Admin namespace mapping.
	if ( str_starts_with( $relative_class, 'Admin\\' ) ) {
		$admin_class = substr( $relative_class, 6 );
		$file        = BLOGSPUD_SEO_PATH . 'admin/class-' . strtolower( str_replace( '_', '-', $admin_class ) ) . '.php';
		if ( file_exists( $file ) ) {
			require_once $file;
			return;
		}
	}

	// Standard includes mapping.
	$file = $base_dir . 'class-' . strtolower( str_replace( '_', '-', $relative_class ) ) . '.php';
	if ( file_exists( $file ) ) {
		require_once $file;
		return;
	}

	// Fallback for numeric prefixed classes (e.g. Monitor_404 -> class-404-monitor.php).
	if ( $relative_class === 'Monitor_404' ) {
		$fallback = $base_dir . 'class-404-monitor.php';
		if ( file_exists( $fallback ) ) {
			require_once $fallback;
			return;
		}
	}
} );

/**
 * Check requirements and initialize the plugin.
 */
function blogspud_seo_init() {
	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		add_action( 'admin_notices', function () {
			printf(
				'<div class="notice notice-error is-dismissible"><p><strong>%s</strong> %s</p></div>',
				esc_html__( 'BlogSpud Advanced SEO Pro:', 'blogspud-advanced-seo' ),
				esc_html__( 'This plugin requires PHP 7.4 or higher. Please upgrade your server PHP version.', 'blogspud-advanced-seo' )
			);
		} );
		return;
	}

	try {
		// Initialize the main plugin orchestrator singleton.
		Plugin::get_instance();
	} catch ( \Throwable $e ) {
		error_log( 'BlogSpud SEO Initialization Error: ' . $e->getMessage() );
		if ( is_admin() ) {
			add_action( 'admin_notices', function () use ( $e ) {
				printf(
					'<div class="notice notice-error is-dismissible"><p><strong>BlogSpud SEO Pro Warning:</strong> %s</p></div>',
					esc_html( $e->getMessage() )
				);
			} );
		}
	}
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\\blogspud_seo_init' );

/**
 * Activation hook: run database migrations and schedule crons.
 */
register_activation_hook( __FILE__, function ( $network_wide ) {
	ob_start();
	try {
		require_once BLOGSPUD_SEO_PATH . 'includes/class-database.php';
		require_once BLOGSPUD_SEO_PATH . 'includes/class-settings.php';

		if ( is_multisite() && $network_wide ) {
			global $wpdb;
			$site_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
			if ( is_array( $site_ids ) ) {
				foreach ( $site_ids as $site_id ) {
					switch_to_blog( $site_id );
					Database::create_tables();
					Settings::set_defaults();
					restore_current_blog();
				}
			}
		} else {
			Database::create_tables();
			Settings::set_defaults();
		}

		// Schedule link scan and rank check cron events safely.
		if ( function_exists( 'wp_next_scheduled' ) && function_exists( 'wp_schedule_event' ) ) {
			if ( ! wp_next_scheduled( 'blogspud_seo_daily_cron' ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'blogspud_seo_daily_cron' );
			}
			if ( ! wp_next_scheduled( 'blogspud_seo_hourly_cron' ) ) {
				wp_schedule_event( time() + 300, 'hourly', 'blogspud_seo_hourly_cron' );
			}
		}

		// Flush rewrite rules for custom sitemap endpoints.
		set_transient( 'blogspud_seo_flush_rewrite_rules', true, 60 );
	} catch ( \Throwable $e ) {
		error_log( 'BlogSpud SEO Activation Error: ' . $e->getMessage() );
	}
	ob_end_clean();
} );

/**
 * Deactivation hook: clear scheduled cron events.
 */
register_deactivation_hook( __FILE__, function () {
	try {
		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( 'blogspud_seo_daily_cron' );
			wp_clear_scheduled_hook( 'blogspud_seo_hourly_cron' );
		}
	} catch ( \Throwable $e ) {
		error_log( 'BlogSpud SEO Deactivation Error: ' . $e->getMessage() );
	}
} );
