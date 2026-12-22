<?php
/**
 * Settings and option registry.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings {

	public const OPTION_KEY = 'blogspud_seo_settings';

	/**
	 * Per-request in-memory cache for merged plugin settings.
	 *
	 * @var array<string, mixed>|null
	 */
	private static ?array $cache = null;

	/**
	 * Clear the per-request settings cache.
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Retrieve all plugin settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$saved = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		self::$cache = array_merge( self::get_defaults(), $saved );
		return self::$cache;
	}

	/**
	 * Get a specific setting value.
	 *
	 * @param string $key Setting key.
	 * @param mixed $default Fallback value.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		$settings = self::get_all();
		return $settings[ $key ] ?? $default;
	}

	/**
	 * Update settings safely with sanitization.
	 *
	 * @param array<string, mixed> $input Raw input.
	 * @return bool
	 */
	public static function update_all( array $input ): bool {
		$sanitized   = self::sanitize( $input );
		$updated     = update_option( self::OPTION_KEY, $sanitized, false );
		self::$cache = $sanitized;
		return $updated;
	}

	/**
	 * Default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			// General & Brand.
			'site_brand_name'             => 'BlogSpud',
			'title_separator'             => '|',
			'max_description_length'      => 160,

			// Global Titles & Meta.
			'title_template_home'         => '%site_title% - Find Jobs, Garment & Textile Careers in India',
			'desc_template_home'          => 'Explore the latest garment merchandiser, textile, quality controller, and industrial jobs across Tiruppur, Coimbatore, and all India on BlogSpud.',
			'title_template_post'         => '%title% %sep% %site_title%',
			'desc_template_post'          => '%excerpt%',
			'title_template_page'         => '%title% %sep% %site_title%',
			'desc_template_page'          => '%excerpt%',

			// Job Portal Specific (WP Job Board Pro / Superio).
			'job_post_types'              => array( 'job_listing', 'job', 'superio_job' ),
			'employer_post_types'         => array( 'employer', 'employers', 'superio_employer', 'job_listing_employer', 'job_search_employer' ),
			'candidate_post_types'        => array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ),
			'title_template_job'          => '%title% Jobs in %location% %sep% %site_title%',
			'desc_template_job'           => 'Apply for %title% jobs in %location%. View salary, experience, company details and application information on BlogSpud.',
			'title_template_employer'     => '%title% Jobs, Company Profile & Vacancies in %location% %sep% %site_title%',
			'desc_template_employer'      => 'Explore career opportunities at %title% in %location%. Browse current vacancies, company background, factory address & contact details on BlogSpud.',
			'title_template_candidate'    => '%title% - Candidate Profile & Resume in %location% %sep% %site_title%',
			'desc_template_candidate'     => 'View verified candidate profile and resume for %title% in %location%. Browse skills, experience, and contact options on BlogSpud.',
			'auto_job_seo'                => 1,
			'auto_job_overwrite'          => 0,
			'employer_schema_enabled'     => 1,
			'candidate_schema_enabled'    => 1,
			'job_expiry_action'           => 'noindex', // 'noindex', 'keep', 'redirect_parent'
			'job_default_valid_days'      => 60,

			// Taxonomies.
			'title_template_job_category' => '%category% Jobs & Career Vacancies %sep% %site_title%',
			'desc_template_job_category'  => 'Browse latest %category% job openings. Connect with verified employers and apply directly on BlogSpud.',
			'title_template_job_location' => '%location% Jobs - Vacancies in %location% %sep% %site_title%',
			'desc_template_job_location'  => 'Search verified job vacancies in %location%. Top textile, garment, manufacturing, and IT positions on BlogSpud.',
			'min_location_jobs_for_index' => 1,

			// Robots Defaults.
			'robots_default_index'        => 'index',
			'robots_default_follow'       => 'follow',
			'robots_noindex_tags'         => 1,
			'robots_noindex_archives'     => 1,

			// Open Graph & Social.
			'og_enabled'                  => 1,
			'og_default_image'            => '',
			'twitter_card_type'           => 'summary_large_image',
			'twitter_site_handle'         => '@BlogSpudJobs',

			// Schema.org.
			'schema_enabled'              => 1,
			'schema_org_name'             => 'BlogSpud',
			'schema_org_url'              => 'https://blogspud.com',
			'schema_org_logo'             => '',
			'schema_breadcrumbs'          => 1,

			// XML Sitemaps (Rank Math & Yoast style post-type configuration).
			'sitemap_enabled'             => 1,
			'sitemap_entries_per_page'    => 1000,
			'sitemap_include_images'      => 1,
			'sitemap_exclude_noindex'     => 1,
			'sitemap_post_types'          => array( 'post', 'page', 'job_listing', 'job', 'employer' ),
			'sitemap_taxonomies'          => array( 'category', 'job_category', 'job_location' ),
			'sitemap_priorities'          => array(
				'job_listing'  => '0.9',
				'job'          => '0.9',
				'post'         => '0.8',
				'page'         => '0.6',
				'employer'     => '0.7',
				'candidate'    => '0.5',
				'job_location' => '0.8',
				'job_category' => '0.8',
				'category'     => '0.7',
			),
			'sitemap_frequencies'         => array(
				'job_listing'  => 'daily',
				'job'          => 'daily',
				'post'         => 'weekly',
				'page'         => 'monthly',
				'employer'     => 'weekly',
				'candidate'    => 'weekly',
				'job_location' => 'daily',
				'job_category' => 'daily',
				'category'     => 'weekly',
			),
			'sitemap_exclude_patterns'    => '',

			// Image SEO.
			'image_seo_auto_alt'          => 1,
			'image_seo_job_alt_template'  => '%title% Job in %location%',
			'image_seo_preserve_existing' => 1,

			// Redirects & 404 Monitor.
			'redirects_enabled'           => 1,
			'monitor_404_enabled'         => 1,
			'monitor_404_retention_days'  => 30,
			'log_retention_days'          => 30,

			// Internal Linking.
			'internal_links_enabled'      => 1,
			'internal_links_max_per_post' => 3,
			'internal_links_prevent_self' => 1,

			// Local SEO.
			'local_seo_enabled'           => 1,
			'local_seo_business_name'     => 'BlogSpud Media & Careers Hub',
			'local_seo_schema_type'       => 'LocalBusiness',
			'local_seo_logo'              => 'https://blogspud.com/wp-content/uploads/blogspud-logo.png',
			'local_seo_description'       => 'Premier career portal and recruitment media hub connecting garment, knitwear, textile, and industrial professionals with top employers in Tiruppur and South India.',
			'local_seo_street'            => '42 Avinashi Road, Near Kumaran Road',
			'local_seo_city'              => 'Tiruppur',
			'local_seo_state'             => 'Tamil Nadu',
			'local_seo_postal'            => '641602',
			'local_seo_country'           => 'India',
			'local_seo_phone'             => '+91 421 2200000',
			'local_seo_email'             => 'careers@blogspud.com',
			'local_seo_website'           => 'https://blogspud.com',
			'local_seo_price_range'       => 'Free for Jobseekers',
			'local_seo_geo_lat'           => '11.1085',
			'local_seo_geo_lng'           => '77.3411',
			'local_seo_social_profiles'   => array(
				'https://www.linkedin.com/company/blogspud',
				'https://twitter.com/BlogSpudJobs',
				'https://facebook.com/blogspud',
				'https://instagram.com/blogspud_careers',
				'https://youtube.com/@BlogSpud',
			),

			// Analytics & Search Console & Webmaster Verification.
			'ga4_measurement_id'          => '',
			'ga4_exclude_admin'           => 1,
			'ga4_exclude_logged_in'       => 0,
			'gsc_property_url'            => 'https://blogspud.com',
			'google_site_verification'    => '',
			'bing_site_verification'      => '',
			'pinterest_verification'      => '',
			'baidu_verification'          => '',
			'yandex_verification'         => '',

			// n8n & REST Automation.
			'n8n_api_enabled'             => 1,

			// Compatibility & Competing SEO Suites (Rank Math, Yoast, AIOSEO).
			'seo_compatibility_mode'      => 'schema_superio_only', // 'schema_superio_only', 'takeover', 'standalone'

			// Robots.txt Management.
			'robots_txt_enabled'          => 1,
			'robots_txt_custom_rules'     => '',
			'superio_private_noindex'     => 1,

			// Google Instant Indexing API.
			'instant_indexing_enabled'    => 1,
			'google_indexing_service_json'=> '',

			// RSS Feed Content Protection.
			'rss_protection_enabled'      => 1,
			'rss_feed_footer'             => '',

			// Security & Hardening.
			'security_hsts_enabled'       => 1,
			'security_nosniff_enabled'    => 1,
			'security_sameorigin_enabled' => 1,
			'security_block_bad_bots'     => 1,
			'security_block_author_scans' => 1,
			'security_disable_xmlrpc_ping'=> 1,

			// Auto-audit toggle.
			'auto_audit_fix_enabled'      => 1,

			// Uninstall / Reset.
			'delete_data_on_uninstall'    => 0,
		);
	}

	/**
	 * Sanitize all submitted settings fields.
	 *
	 * @param array<string, mixed> $input Raw settings.
	 * @return array<string, mixed>
	 */
	public static function sanitize( array $input ): array {
		$clean = self::get_defaults();

		// Text inputs.
		$text_fields = array(
			'site_brand_name', 'title_separator', 'title_template_home', 'title_template_post',
			'title_template_page', 'title_template_job', 'title_template_employer', 'title_template_candidate',
			'title_template_job_category', 'title_template_job_location', 'twitter_site_handle', 'schema_org_name',
			'local_seo_business_name', 'local_seo_schema_type', 'local_seo_street', 'local_seo_city', 'local_seo_state',
			'local_seo_postal', 'local_seo_country', 'local_seo_phone', 'local_seo_price_range',
			'local_seo_geo_lat', 'local_seo_geo_lng', 'ga4_measurement_id',
			'google_site_verification', 'bing_site_verification', 'pinterest_verification', 'baidu_verification', 'yandex_verification',
			'robots_default_index', 'robots_default_follow', 'job_expiry_action',
			'twitter_card_type', 'image_seo_job_alt_template', 'seo_compatibility_mode'
		);

		foreach ( $text_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$clean[ $field ] = Security::sanitize_string( $input[ $field ] );
			}
		}

		// Textareas.
		$textarea_fields = array(
			'desc_template_home', 'desc_template_post', 'desc_template_page',
			'desc_template_job', 'desc_template_employer', 'desc_template_candidate',
			'desc_template_job_category', 'desc_template_job_location',
			'local_seo_description', 'robots_txt_custom_rules', 'sitemap_exclude_patterns',
			'google_indexing_service_json', 'rss_feed_footer'
		);

		foreach ( $textarea_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$clean[ $field ] = Security::sanitize_textarea( $input[ $field ] );
			}
		}

		// URLs.
		$url_fields = array( 'og_default_image', 'schema_org_url', 'schema_org_logo', 'gsc_property_url', 'local_seo_logo', 'local_seo_website' );
		foreach ( $url_fields as $field ) {
			if ( isset( $input[ $field ] ) ) {
				$clean[ $field ] = Security::sanitize_url( $input[ $field ] );
			}
		}

		// Email.
		if ( isset( $input['local_seo_email'] ) ) {
			$clean['local_seo_email'] = sanitize_email( $input['local_seo_email'] );
		}

		// Numbers.
		$number_fields = array(
			'max_description_length' => 160,
			'job_default_valid_days' => 60,
			'min_location_jobs_for_index' => 1,
			'sitemap_entries_per_page' => 1000,
			'monitor_404_retention_days' => 30,
			'log_retention_days' => 30,
			'internal_links_max_per_post' => 3,
		);

		foreach ( $number_fields as $field => $def ) {
			if ( isset( $input[ $field ] ) ) {
				$clean[ $field ] = absint( $input[ $field ] );
			}
		}

		// Booleans / Checkboxes.
		$bool_fields = array(
			'local_seo_enabled', 'auto_audit_fix_enabled',
			'auto_job_seo', 'auto_job_overwrite', 'employer_schema_enabled', 'candidate_schema_enabled',
			'robots_noindex_tags', 'robots_noindex_archives', 'robots_txt_enabled', 'superio_private_noindex',
			'og_enabled', 'schema_enabled', 'schema_breadcrumbs', 'sitemap_enabled',
			'sitemap_include_images', 'sitemap_exclude_noindex', 'image_seo_auto_alt', 'image_seo_preserve_existing',
			'redirects_enabled', 'monitor_404_enabled', 'internal_links_enabled',
			'internal_links_prevent_self', 'ga4_exclude_admin', 'ga4_exclude_logged_in',
			'n8n_api_enabled', 'instant_indexing_enabled', 'rss_protection_enabled',
			'security_hsts_enabled', 'security_nosniff_enabled', 'security_sameorigin_enabled',
			'security_block_bad_bots', 'security_block_author_scans', 'security_disable_xmlrpc_ping',
			'delete_data_on_uninstall'
		);

		foreach ( $bool_fields as $field ) {
			$clean[ $field ] = ! empty( $input[ $field ] ) ? 1 : 0;
		}

		// Array fields.
		foreach ( array( 'job_post_types', 'employer_post_types', 'candidate_post_types', 'sitemap_post_types', 'sitemap_taxonomies' ) as $array_field ) {
			if ( isset( $input[ $array_field ] ) && is_array( $input[ $array_field ] ) ) {
				$clean[ $array_field ] = array_values( array_filter( array_map( 'sanitize_key', $input[ $array_field ] ) ) );
			}
		}

		// Rank Math / Yoast style sitemap priorities.
		if ( isset( $input['sitemap_priorities'] ) && is_array( $input['sitemap_priorities'] ) ) {
			$clean_priorities = array();
			foreach ( $input['sitemap_priorities'] as $k => $v ) {
				$clean_priorities[ sanitize_key( $k ) ] = sanitize_text_field( $v );
			}
			$clean['sitemap_priorities'] = $clean_priorities;
		}

		// Rank Math / Yoast style sitemap frequencies.
		if ( isset( $input['sitemap_frequencies'] ) && is_array( $input['sitemap_frequencies'] ) ) {
			$clean_frequencies = array();
			$valid_freqs = array( 'always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never' );
			foreach ( $input['sitemap_frequencies'] as $k => $v ) {
				$v_clean = strtolower( trim( (string) $v ) );
				$clean_frequencies[ sanitize_key( $k ) ] = in_array( $v_clean, $valid_freqs, true ) ? $v_clean : 'weekly';
			}
			$clean['sitemap_frequencies'] = $clean_frequencies;
		}

		// Social profiles.
		if ( isset( $input['local_seo_social_profiles'] ) ) {
			if ( is_array( $input['local_seo_social_profiles'] ) ) {
				$clean['local_seo_social_profiles'] = array_values( array_filter( array_map( 'esc_url_raw', $input['local_seo_social_profiles'] ) ) );
			} elseif ( is_string( $input['local_seo_social_profiles'] ) ) {
				$lines = explode( "\n", str_replace( "\r", "", $input['local_seo_social_profiles'] ) );
				$clean['local_seo_social_profiles'] = array_values( array_filter( array_map( 'esc_url_raw', array_map( 'trim', $lines ) ) ) );
			}
		}

		return $clean;
	}

	/**
	 * Set default options if not already set.
	 */
	public static function set_defaults(): void {
		if ( false === get_option( self::OPTION_KEY ) ) {
			add_option( self::OPTION_KEY, self::get_defaults(), '', 'no' );
		}
	}
}
