<?php
/**
 * Safe, production-grade Robots.txt integration for WordPress and Superio Job Board Theme.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Robots_Txt {

	/**
	 * Register robots_txt filter hook.
	 */
	public function init(): void {
		if ( ! Settings::get( 'robots_txt_enabled', 1 ) ) {
			return;
		}

		// Yield virtual robots.txt when another active SEO plugin owns sitemaps/robots.
		if ( ! Conflict_Detector::should_output_robots() ) {
			return;
		}

		add_filter( 'robots_txt', array( $this, 'filter_robots_txt' ), 10, 2 );
	}

	/**
	 * Filter virtual robots.txt output.
	 *
	 * @param string $output Default robots.txt content from WordPress.
	 * @param bool $public Whether the site is considered public.
	 * @return string Modified robots.txt content.
	 */
	public function filter_robots_txt( string $output, bool $public ): string {
		if ( ! $public ) {
			return $output; // Respect WordPress core 'discourage search engines' setting.
		}

		$home_url     = home_url( '/' );
		$sitemap_url  = esc_url( $home_url . 'sitemap_index.xml' );
		$custom_rules = (string) Settings::get( 'robots_txt_custom_rules', '' );

		$lines = array();
		$lines[] = '# ====================================================================';
		$lines[] = '# BlogSpud Advanced SEO Pro — Optimized Robots.txt for Superio Job Portal';
		$lines[] = '# ====================================================================';
		$lines[] = 'User-agent: *';
		$lines[] = '';

		// 1. Core WordPress Disallows.
		$lines[] = '# Core WordPress Admin (allowing AJAX for frontend rendering)';
		$lines[] = 'Disallow: /wp-admin/';
		$lines[] = 'Allow: /wp-admin/admin-ajax.php';
		$lines[] = 'Disallow: /wp-includes/';
		$lines[] = 'Allow: /wp-includes/js/';
		$lines[] = 'Allow: /wp-includes/css/';
		$lines[] = 'Allow: /wp-includes/images/';
		$lines[] = '';

		// 2. Protect Superio Private Dashboard & Account Endpoints from Wasting Crawl Budget.
		$lines[] = '# Superio Candidate & Employer Private Dashboards';
		$lines[] = 'Disallow: /candidate-dashboard/';
		$lines[] = 'Disallow: /employer-dashboard/';
		$lines[] = 'Disallow: /my-account/';
		$lines[] = 'Disallow: /my-profile/';
		$lines[] = 'Disallow: /applied-jobs/';
		$lines[] = 'Disallow: /manage-jobs/';
		$lines[] = 'Disallow: /post-a-job/';
		$lines[] = 'Disallow: /all-applicants/';
		$lines[] = 'Disallow: /shortlisted-resumes/';
		$lines[] = 'Disallow: /cv-manager/';
		$lines[] = 'Disallow: /messages/';
		$lines[] = 'Disallow: /job-application/';
		$lines[] = 'Disallow: /login/';
		$lines[] = 'Disallow: /register/';
		$lines[] = 'Disallow: /cart/';
		$lines[] = 'Disallow: /checkout/';
		$lines[] = '';

		// 3. Disallow Internal Search and Excessive Query Parameter Combinations.
		$lines[] = '# Internal Search Results & Dynamic Facet Filters';
		$lines[] = 'Disallow: /?s=';
		$lines[] = 'Disallow: /search/';
		$lines[] = 'Disallow: /*?*search_keywords=*';
		$lines[] = 'Disallow: /*?*search_location=*';
		$lines[] = 'Disallow: /*?*filter-job-type=*';
		$lines[] = '';

		// 4. Explicitly Allow Critical Assets for Googlebot Smartphone & Desktop Rendering.
		$lines[] = '# Allow Search Engine Rendering Assets (CSS, JS, WebP, SVG, Fonts)';
		$lines[] = 'Allow: /wp-content/uploads/';
		$lines[] = 'Allow: /wp-content/plugins/';
		$lines[] = 'Allow: /wp-content/themes/';
		$lines[] = 'Allow: /*.css$';
		$lines[] = 'Allow: /*.js$';
		$lines[] = 'Allow: /*.png$';
		$lines[] = 'Allow: /*.jpg$';
		$lines[] = 'Allow: /*.jpeg$';
		$lines[] = 'Allow: /*.webp$';
		$lines[] = 'Allow: /*.svg$';
		$lines[] = 'Allow: /*.woff$';
		$lines[] = 'Allow: /*.woff2$';
		$lines[] = '';

		// 5. Append Custom User Rules if configured.
		if ( ! empty( trim( $custom_rules ) ) ) {
			$lines[] = '# Custom Rules';
			$lines[] = trim( $custom_rules );
			$lines[] = '';
		}

		// 6. Master XML Sitemap Index Declaration.
		$lines[] = '# Master Sitemap Index';
		$lines[] = 'Sitemap: ' . $sitemap_url;
		$lines[] = '';

		return implode( "\n", $lines );
	}
}
