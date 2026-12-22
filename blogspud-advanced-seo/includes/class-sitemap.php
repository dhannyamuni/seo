<?php
/**
 * XML Sitemap Index and Sub-sitemap generator.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Sitemap {

	/**
	 * Bump whenever rewrite rule patterns change to trigger a single automatic flush.
	 */
	public const REWRITE_VERSION = '2.0.1';

	/**
	 * Option key storing the last flushed rewrite rule version.
	 */
	public const REWRITE_VERSION_OPTION = 'blogspud_seo_sitemap_rewrite_version';

	/**
	 * Register rewrite rules and query vars for sitemaps.
	 */
	public function init(): void {
		if ( ! Settings::get( 'sitemap_enabled', 1 ) ) {
			return;
		}

		// Yield /sitemap_index.xml cleanly only when Rank Math's Sitemap module (or another SEO plugin's sitemap) is active.
		if ( ! Conflict_Detector::should_output_sitemaps() ) {
			return;
		}

		add_action( 'init', array( $this, 'add_rewrite_rules' ), 10 );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'render_sitemap' ), 0 );
	}

	/**
	 * Register BlogSpud XML sitemap rewrite rules without colliding with WordPress core /wp-sitemap.xml.
	 */
	public static function register_rewrite_rules(): void {
		add_rewrite_rule( '^sitemap_index\.xml$', 'index.php?blogspud_sitemap=index', 'top' );
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?blogspud_sitemap=index', 'top' );
		add_rewrite_rule( '^([a-z0-9_-]+)-sitemap\.xml$', 'index.php?blogspud_sitemap=$matches[1]', 'top' );
	}

	/**
	 * Register rewrite rules on init and flush once on activation or rewrite version bump.
	 */
	public function add_rewrite_rules(): void {
		self::register_rewrite_rules();

		$needs_flush   = (bool) get_transient( 'blogspud_seo_flush_rewrite_rules' );
		$saved_version = (string) get_option( self::REWRITE_VERSION_OPTION, '' );

		if ( $needs_flush || $saved_version !== self::REWRITE_VERSION ) {
			if ( $needs_flush ) {
				delete_transient( 'blogspud_seo_flush_rewrite_rules' );
			}
			flush_rewrite_rules( false );
			update_option( self::REWRITE_VERSION_OPTION, self::REWRITE_VERSION, false );
		}
	}

	/**
	 * Register query var.
	 *
	 * @param array<string> $vars Query variables.
	 * @return array<string>
	 */
	public function add_query_vars( array $vars ): array {
		$vars[] = 'blogspud_sitemap';
		return $vars;
	}

	/**
	 * Intercept sitemap request and render valid XML with HTTP 200 status.
	 */
	public function render_sitemap(): void {
		$sitemap_type = get_query_var( 'blogspud_sitemap' );
		if ( empty( $sitemap_type ) ) {
			return;
		}

		$sitemap_type = sanitize_key( (string) $sitemap_type );

		// Alias /job-sitemap.xml to /job_listing-sitemap.xml before sending XML headers.
		if ( 'job' === $sitemap_type ) {
			wp_safe_redirect( home_url( '/job_listing-sitemap.xml' ), 301 );
			exit;
		}

		// Redirect removed taxonomy sitemaps back to index to prevent GSC 'Couldn't fetch' errors.
		if ( in_array( $sitemap_type, array( 'job_listing_tag', 'job_listing_type' ), true ) ) {
			wp_safe_redirect( home_url( '/sitemap_index.xml' ), 301 );
			exit;
		}

		// Clear any output buffer to ensure valid XML without leading whitespace or notices.
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		if ( function_exists( 'status_header' ) ) {
			status_header( 200 );
		}
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}

		// Enforce XML content-type and bypass static HTML caching (Nginx FastCGI, LiteSpeed, Cloudflare, WP Rocket).
		header( 'Content-Type: application/xml; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, follow' );
		header( 'X-LiteSpeed-Cache-Control: no-cache' );
		header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );

		if ( 'index' === $sitemap_type ) {
			$this->output_sitemap_index();
		} else {
			$this->output_sub_sitemap( $sitemap_type );
		}
		exit;
	}

	/**
	 * Output master sitemap index.
	 */
	public function output_sitemap_index(): void {
		$home = home_url( '/' );

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		$enabled_post_types = (array) Settings::get( 'sitemap_post_types', array( 'job_listing', 'job', 'post', 'page', 'employer', 'candidate' ) );
		$sub_sitemaps = array();

		// Only include post sitemap if there is at least 1 published post (prevents empty feed 404s)
		if ( in_array( 'post', $enabled_post_types, true ) ) {
			$post_counts = wp_count_posts( 'post' );
			$post_count  = isset( $post_counts->publish ) ? (int) $post_counts->publish : 0;
			if ( $post_count > 0 ) {
				$sub_sitemaps['post'] = 'post-sitemap.xml';
			}
		}

		if ( in_array( 'page', $enabled_post_types, true ) ) {
			$sub_sitemaps['page'] = 'page-sitemap.xml';
		}
		if ( in_array( 'job_listing', $enabled_post_types, true ) || in_array( 'job', $enabled_post_types, true ) ) {
			$sub_sitemaps['job_listing'] = 'job_listing-sitemap.xml';
		}
		if ( in_array( 'employer', $enabled_post_types, true ) ) {
			$sub_sitemaps['employer'] = 'employer-sitemap.xml';
		}
		if ( in_array( 'candidate', $enabled_post_types, true ) ) {
			$sub_sitemaps['candidate'] = 'candidate-sitemap.xml';
		}

		$enabled_taxonomies = (array) Settings::get( 'sitemap_taxonomies', array( 'category', 'job_category', 'job_location' ) );
		if ( in_array( 'category', $enabled_taxonomies, true ) || in_array( 'job_category', $enabled_taxonomies, true ) ) {
			$sub_sitemaps['category'] = 'category-sitemap.xml';
		}
		if ( in_array( 'job_location', $enabled_taxonomies, true ) ) {
			$sub_sitemaps['location'] = 'location-sitemap.xml';
		}

		if ( Settings::get( 'sitemap_include_images', 1 ) ) {
			$sub_sitemaps['image'] = 'image-sitemap.xml';
		}

		$sub_sitemaps = apply_filters( 'blogspud_seo_sitemap_index_list', $sub_sitemaps );

		foreach ( $sub_sitemaps as $type => $filename ) {
			$lastmod = $this->get_last_modified_date( $type );
			echo "  <sitemap>\n";
			echo '    <loc>' . esc_url( $home . $filename ) . "</loc>\n";
			echo '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
			echo "  </sitemap>\n";
		}

		echo '</sitemapindex>';
	}

	/**
	 * Output individual segmented sitemap.
	 *
	 * @param string $type Type of sitemap.
	 */
	public function output_sub_sitemap( string $type ): void {
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

		// Always declare the image namespace to prevent Google Search Console XML validation errors.
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

		if ( in_array( $type, array( 'post', 'page', 'job', 'job_listing', 'employer', 'candidate', 'image' ), true ) ) {
			$this->render_post_type_urls( $type );
		} elseif ( in_array( $type, array( 'category', 'location' ), true ) ) {
			$this->render_taxonomy_urls( $type );
		}

		echo '</urlset>';
	}

	/**
	 * Render post entries in sitemap.
	 *
	 * @param string $type Type ('post', 'page', 'job', 'employer', 'candidate', 'image').
	 */
	private function render_post_type_urls( string $type ): void {
		$post_type = 'post';
		if ( 'page' === $type ) {
			$post_type = 'page';
		} elseif ( 'job' === $type || 'job_listing' === $type ) {
			$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
			$post_type = $job_types;
		} elseif ( 'employer' === $type ) {
			$post_type = (array) Settings::get( 'employer_post_types', array( 'employer', 'employers', 'superio_employer', 'job_listing_employer', 'job_search_employer' ) );
		} elseif ( 'candidate' === $type ) {
			$post_type = (array) Settings::get( 'candidate_post_types', array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ) );
		} elseif ( 'image' === $type ) {
			$post_type = array( 'post', 'job_listing', 'job' );
		}

		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => min( 1000, (int) Settings::get( 'sitemap_entries_per_page', 1000 ) ),
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'meta_query'     => array(
				'relation' => 'OR',
				array(
					'key'     => '_blogspud_seo_robots',
					'value'   => 'noindex',
					'compare' => '!=',
				),
				array(
					'key'     => '_blogspud_seo_robots',
					'compare' => 'NOT EXISTS',
				),
			),
		);

		$query = new \WP_Query( $args );

		$private_page_slugs = array(
			'candidate-dashboard', 'employer-dashboard', 'my-profile', 'my-account',
			'applied-jobs', 'cv-manager', 'manage-jobs', 'post-a-job',
			'all-applicants', 'shortlisted-resumes', 'packages', 'change-password',
			'job-application', 'cart', 'checkout', 'login', 'register', 'messages', 'notifications'
		);

		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id   = get_the_ID();
			$permalink = get_permalink();
			$modified  = get_the_modified_date( 'c' );

			// Check expired job setting.
			if ( ( 'job' === $type || 'job_listing' === $type ) && Job_Schema::is_job_expired( $post_id ) ) {
				if ( 'noindex' === Settings::get( 'job_expiry_action', 'noindex' ) ) {
					continue; // Exclude expired jobs if noindexed.
				}
			}

			// Exclude private Superio pages from page sitemap.
			if ( 'page' === $type ) {
				$slug = get_post_field( 'post_name', $post_id );
				if ( in_array( $slug, $private_page_slugs, true ) ) {
					continue;
				}
				$template = get_page_template_slug( $post_id );
				if ( ! empty( $template ) ) {
					$lower_tmpl = strtolower( $template );
					if ( str_contains( $lower_tmpl, 'dashboard' ) || str_contains( $lower_tmpl, 'candidate' ) || str_contains( $lower_tmpl, 'employer' ) ) {
						continue;
					}
				}
			}

			// Exclude noindex posts.
			$noindex = get_post_meta( $post_id, '_blogspud_seo_robots', true );
			if ( 'noindex' === $noindex ) {
				continue;
			}

			// Custom Exclude Rules (comma-separated URL patterns or slugs).
			if ( self::is_url_or_slug_excluded( $permalink, get_post_field( 'post_name', $post_id ) ) ) {
				continue;
			}

			echo "  <url>\n";
			echo '    <loc>' . esc_url( $permalink ) . "</loc>\n";
			echo '    <lastmod>' . esc_html( $modified ) . "</lastmod>\n";

			// Dynamic Rank Math style Priority and Change Frequency.
			$priorities  = (array) Settings::get( 'sitemap_priorities', array() );
			$frequencies = (array) Settings::get( 'sitemap_frequencies', array() );

			$post_type_key = ( 'job' === $type || 'job_listing' === $type ) ? 'job_listing' : $type;
			$default_priorities = array(
				'job_listing' => '0.9',
				'post'        => '0.8',
				'page'        => '0.6',
				'employer'    => '0.7',
				'candidate'   => '0.5',
			);
			$default_frequencies = array(
				'job_listing' => 'daily',
				'post'        => 'weekly',
				'page'        => 'monthly',
				'employer'    => 'weekly',
				'candidate'   => 'weekly',
			);

			$priority = $priorities[ $post_type_key ] ?? $default_priorities[ $post_type_key ] ?? '0.8';
			$freq     = $frequencies[ $post_type_key ] ?? $default_frequencies[ $post_type_key ] ?? 'weekly';

			echo "    <changefreq>" . esc_html( $freq ) . "</changefreq>\n";
			echo "    <priority>" . esc_html( $priority ) . "</priority>\n";

			// Include image tag if featured image present.
			if ( ( 'image' === $type || Settings::get( 'sitemap_include_images', 1 ) ) && has_post_thumbnail( $post_id ) ) {
				$img_url = get_the_post_thumbnail_url( $post_id, 'full' );
				if ( $img_url ) {
					$alt = get_post_meta( get_post_thumbnail_id( $post_id ), '_wp_attachment_image_alt', true );
					if ( empty( $alt ) ) {
						$alt = get_the_title( $post_id );
					}
					echo "    <image:image>\n";
					echo '      <image:loc>' . esc_url( $img_url ) . "</image:loc>\n";
					echo '      <image:title>' . esc_html( $alt ) . "</image:title>\n";
					echo "    </image:image>\n";
				}
			}

			echo "  </url>\n";
		}
		wp_reset_postdata();
	}

	/**
	 * Render taxonomy terms in sitemap.
	 *
	 * @param string $type ('category' or 'location').
	 */
	private function render_taxonomy_urls( string $type ): void {
		$taxonomies = ( 'location' === $type )
			? array( 'job_location', 'job_listing_location' )
			: array( 'job_listing_category', 'job_category', 'category' );

		foreach ( $taxonomies as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				continue;
			}

			$min_count = ( 'location' === $type ) ? (int) Settings::get( 'min_location_jobs_for_index', 1 ) : 1;
			$terms     = get_terms( array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
				'number'     => 1000,
			) );

			if ( empty( $terms ) || is_wp_error( $terms ) ) {
				continue;
			}

			foreach ( $terms as $term ) {
				if ( $term->count < $min_count ) {
					continue; // Prevent thin location landing pages!
				}

				// Check term robots.
				$noindex = get_term_meta( $term->term_id, '_blogspud_seo_robots', true );
				if ( 'noindex' === $noindex ) {
					continue;
				}

				$term_link = get_term_link( $term );
				if ( is_wp_error( $term_link ) ) {
					continue;
				}

				// Custom Exclude Rules (comma-separated URL patterns or slugs).
				if ( self::is_url_or_slug_excluded( (string) $term_link, $term->slug ) ) {
					continue;
				}

				// Dynamic Rank Math style Priority and Change Frequency for Taxonomies.
				$tax_priorities  = (array) Settings::get( 'sitemap_priorities', array() );
				$tax_frequencies = (array) Settings::get( 'sitemap_frequencies', array() );

				$tax_key = ( 'location' === $type ) ? 'job_location' : 'job_category';
				$tax_priority = $tax_priorities[ $tax_key ] ?? '0.8';
				$tax_freq     = $tax_frequencies[ $tax_key ] ?? 'daily';

				echo "  <url>\n";
				echo '    <loc>' . esc_url( $term_link ) . "</loc>\n";
				echo '    <lastmod>' . esc_html( gmdate( 'c' ) ) . "</lastmod>\n";
				echo "    <changefreq>" . esc_html( $tax_freq ) . "</changefreq>\n";
				echo "    <priority>" . esc_html( $tax_priority ) . "</priority>\n";
				echo "  </url>\n";
			}
		}
	}

	/**
	 * Helper to get latest modified ISO date for a sitemap segment.
	 *
	 * @param string $type Type name.
	 * @return string
	 */
	private function get_last_modified_date( string $type ): string {
		global $wpdb;

		if ( in_array( $type, array( 'post', 'page', 'job', 'job_listing', 'employer', 'image' ), true ) ) {
			$post_type = ( 'page' === $type ) ? 'page' : ( ( 'job' === $type || 'job_listing' === $type ) ? 'job_listing' : ( ( 'employer' === $type ) ? 'employer' : 'post' ) );
			$latest = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' ORDER BY post_modified_gmt DESC LIMIT 1",
					$post_type
				)
			);
			if ( $latest ) {
				return gmdate( 'c', strtotime( $latest ) );
			}
		}

		return gmdate( 'c' );
	}

	/**
	 * Rebuild all sitemap caches, flush rewrite rules, and return regenerated sitemaps summary.
	 *
	 * @return array<string, mixed>
	 */
	public function rebuild_sitemaps(): array {
		global $wpdb;

		$now   = current_time( 'mysql' );
		$types = (array) Settings::get( 'sitemap_post_types', array( 'job_listing', 'job', 'post', 'page', 'employer' ) );

		$sub_sitemaps = array();
		$total_urls   = 0;

		foreach ( $types as $t ) {
			$pt_name = ( 'job' === $t ) ? 'job_listing' : $t;
			$count   = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'",
					$pt_name
				)
			);

			if ( $count > 0 || 'job_listing' === $pt_name ) {
				$sub_sitemaps[] = array(
					'type'     => $t,
					'filename' => ( 'job_listing' === $t ? 'job_listing-sitemap.xml' : "{$t}-sitemap.xml" ),
					'count'    => $count,
					'lastmod'  => gmdate( 'c' ),
				);
				$total_urls += $count;
			}
		}

		// Ensure rewrite rules are registered before flushing.
		if ( Settings::get( 'sitemap_enabled', 1 ) && Conflict_Detector::should_output_sitemaps() ) {
			self::register_rewrite_rules();
			update_option( self::REWRITE_VERSION_OPTION, self::REWRITE_VERSION, false );
		}
		flush_rewrite_rules( false );

		return array(
			'success'    => true,
			'timestamp'  => $now,
			'total_urls' => $total_urls,
			'sitemaps'   => $sub_sitemaps,
		);
	}

	/**
	 * Check whether a URL, path, or slug matches user-configured custom exclusion rules.
	 *
	 * @param string $url Full permalink.
	 * @param string $slug Post or term slug.
	 * @return bool True if excluded, false otherwise.
	 */
	public static function is_url_or_slug_excluded( string $url, string $slug = '' ): bool {
		$raw_rules = (string) Settings::get( 'sitemap_exclude_patterns', '' );
		if ( empty( trim( $raw_rules ) ) ) {
			return false;
		}

		$split_rules = preg_split( '/[,\r\n]+/', $raw_rules );
		$patterns    = is_array( $split_rules ) ? array_filter( array_map( 'trim', $split_rules ) ) : array();
		if ( empty( $patterns ) ) {
			return false;
		}

		$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );

		foreach ( $patterns as $pattern ) {
			$pattern = trim( $pattern, '/' );
			if ( empty( $pattern ) ) {
				continue;
			}

			// 1. Direct slug match.
			if ( ! empty( $slug ) && 0 === strcasecmp( $slug, $pattern ) ) {
				return true;
			}

			// 2. Direct path match.
			if ( 0 === strcasecmp( $path, $pattern ) ) {
				return true;
			}

			// 3. Substring / wildcard pattern match.
			if ( false !== stripos( $url, $pattern ) || false !== stripos( $path, $pattern ) ) {
				return true;
			}

			// 4. Wildcard matching (e.g. 'private-*' or 'test/*').
			if ( str_contains( $pattern, '*' ) ) {
				$regex = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . '$#i';
				if ( preg_match( $regex, $path ) || ( ! empty( $slug ) && preg_match( $regex, $slug ) ) ) {
					return true;
				}
			}
		}

		return false;
	}
}
