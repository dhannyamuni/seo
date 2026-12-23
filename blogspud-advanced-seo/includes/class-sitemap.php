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
	public const REWRITE_VERSION = '2.0.2';

	/**
	 * Option key storing the last flushed rewrite rule version.
	 */
	public const REWRITE_VERSION_OPTION = 'blogspud_seo_sitemap_rewrite_version';

	/**
	 * Option key storing whether BlogSpud last registered active sitemap ownership ('blogspud' or 'deferred').
	 */
	public const OWNER_STATE_OPTION = 'blogspud_seo_sitemap_owner_state';

	/**
	 * Maximum URLs per sub-sitemap page.
	 */
	public const DEFAULT_ENTRIES_PER_PAGE = 1000;

	/**
	 * Private Superio/WooCommerce page slugs excluded from page sitemaps.
	 *
	 * @var array<string>
	 */
	private const PRIVATE_PAGE_SLUGS = array(
		'candidate-dashboard', 'employer-dashboard', 'my-profile', 'my-account',
		'applied-jobs', 'cv-manager', 'manage-jobs', 'post-a-job',
		'all-applicants', 'shortlisted-resumes', 'packages', 'change-password',
		'job-application', 'cart', 'checkout', 'login', 'register', 'messages', 'notifications',
	);

	/**
	 * Register rewrite rules and query vars for sitemaps.
	 */
	public function init(): void {
		$is_enabled = (bool) Settings::get( 'sitemap_enabled', 1 );
		$should_own = $is_enabled && Conflict_Detector::should_output_sitemaps();

		// Yield /sitemap_index.xml cleanly and flush stale BlogSpud rules once if ownership flips away.
		if ( ! $should_own ) {
			add_action( 'init', array( $this, 'maybe_flush_on_yield' ), 20 );
			return;
		}

		add_action( 'init', array( $this, 'add_rewrite_rules' ), 10 );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'render_sitemap' ), 0 );
	}

	/**
	 * Flush stale rewrite rules once when ownership switches from BlogSpud to deferred/disabled.
	 */
	public function maybe_flush_on_yield(): void {
		$saved_owner = (string) get_option( self::OWNER_STATE_OPTION, '' );
		if ( 'blogspud' === $saved_owner ) {
			update_option( self::OWNER_STATE_OPTION, 'deferred', false );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * Register BlogSpud XML sitemap rewrite rules without colliding with WordPress core /wp-sitemap.xml.
	 */
	public static function register_rewrite_rules(): void {
		add_rewrite_rule( '^sitemap_index\.xml$', 'index.php?blogspud_sitemap=index', 'top' );
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?blogspud_sitemap=index', 'top' );
		add_rewrite_rule( '^([a-z0-9_-]+)-sitemap([0-9]+)\.xml$', 'index.php?blogspud_sitemap=$matches[1]&blogspud_sitemap_page=$matches[2]', 'top' );
		add_rewrite_rule( '^([a-z0-9_-]+)-sitemap\.xml$', 'index.php?blogspud_sitemap=$matches[1]', 'top' );
	}

	/**
	 * Register rewrite rules on init and flush once on activation, ownership flip, or rewrite version bump.
	 */
	public function add_rewrite_rules(): void {
		self::register_rewrite_rules();

		$needs_flush   = (bool) get_transient( 'blogspud_seo_flush_rewrite_rules' );
		$saved_version = (string) get_option( self::REWRITE_VERSION_OPTION, '' );
		$saved_owner   = (string) get_option( self::OWNER_STATE_OPTION, '' );

		if ( $needs_flush || $saved_version !== self::REWRITE_VERSION || 'blogspud' !== $saved_owner ) {
			if ( $needs_flush ) {
				delete_transient( 'blogspud_seo_flush_rewrite_rules' );
			}
			flush_rewrite_rules( false );
			update_option( self::REWRITE_VERSION_OPTION, self::REWRITE_VERSION, false );
			update_option( self::OWNER_STATE_OPTION, 'blogspud', false );
		}
	}

	/**
	 * Register query vars for sitemap routing and pagination.
	 *
	 * @param array<string> $vars Query variables.
	 * @return array<string>
	 */
	public function add_query_vars( array $vars ): array {
		$vars[] = 'blogspud_sitemap';
		$vars[] = 'blogspud_sitemap_page';
		return $vars;
	}

	/**
	 * Return configured entries per sub-sitemap page (clamped 1..1000).
	 *
	 * @return int
	 */
	private static function get_entries_per_page(): int {
		$configured = (int) Settings::get( 'sitemap_entries_per_page', self::DEFAULT_ENTRIES_PER_PAGE );
		return max( 1, min( 1000, $configured ) );
	}

	/**
	 * Return normalized configured post types for a given sitemap segment.
	 *
	 * @param string $type Sitemap segment key.
	 * @return array<string>
	 */
	private static function get_post_types_for_sitemap_type( string $type ): array {
		switch ( $type ) {
			case 'post':
				return array( 'post' );
			case 'page':
				return array( 'page' );
			case 'job':
			case 'job_listing':
				$raw = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
				return array_values( array_unique( array_filter( array_map( 'strval', $raw ) ) ) );
			case 'employer':
				$raw = (array) Settings::get( 'employer_post_types', array( 'employer', 'employers', 'superio_employer', 'job_listing_employer', 'job_search_employer' ) );
				return array_values( array_unique( array_filter( array_map( 'strval', $raw ) ) ) );
			case 'candidate':
				$raw = (array) Settings::get( 'candidate_post_types', array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ) );
				return array_values( array_unique( array_filter( array_map( 'strval', $raw ) ) ) );
			case 'image':
				$job_types = self::get_post_types_for_sitemap_type( 'job_listing' );
				return array_values( array_unique( array_merge( array( 'post' ), $job_types ) ) );
			default:
				return array();
		}
	}

	/**
	 * Return taxonomies associated with a taxonomy sitemap segment.
	 *
	 * @param string $type Taxonomy sitemap segment ('category' or 'location').
	 * @return array<string>
	 */
	private static function get_taxonomies_for_sitemap_type( string $type ): array {
		if ( 'location' === $type ) {
			return array( 'job_location', 'job_listing_location' );
		}
		if ( 'category' === $type ) {
			return array( 'job_listing_category', 'job_category', 'category' );
		}
		return array();
	}

	/**
	 * Return the canonical map of registered sub-sitemaps (type => base filename).
	 *
	 * @return array<string, string>
	 */
	private function get_registered_sub_sitemaps(): array {
		$raw_enabled_pt = (array) Settings::get( 'sitemap_post_types', array( 'job_listing', 'job', 'post', 'page', 'employer', 'candidate' ) );
		// Normalize 'job' alias to canonical 'job_listing' and deduplicate.
		$enabled_post_types = array_values(
			array_unique(
				array_map(
					static function ( $pt ): string {
						$slug = sanitize_key( (string) $pt );
						return ( 'job' === $slug ) ? 'job_listing' : $slug;
					},
					$raw_enabled_pt
				)
			)
		);

		$sub_sitemaps = array();
		$candidates   = array();

		if ( in_array( 'post', $enabled_post_types, true ) ) {
			$candidates['post'] = 'post-sitemap.xml';
		}
		if ( in_array( 'page', $enabled_post_types, true ) ) {
			$candidates['page'] = 'page-sitemap.xml';
		}
		if ( in_array( 'job_listing', $enabled_post_types, true ) ) {
			$candidates['job_listing'] = 'job_listing-sitemap.xml';
		}
		if ( in_array( 'employer', $enabled_post_types, true ) ) {
			$candidates['employer'] = 'employer-sitemap.xml';
		}
		if ( in_array( 'candidate', $enabled_post_types, true ) ) {
			$candidates['candidate'] = 'candidate-sitemap.xml';
		}

		$enabled_taxonomies = (array) Settings::get( 'sitemap_taxonomies', array( 'category', 'job_category', 'job_location' ) );
		if ( in_array( 'category', $enabled_taxonomies, true ) || in_array( 'job_category', $enabled_taxonomies, true ) ) {
			$candidates['category'] = 'category-sitemap.xml';
		}
		if ( in_array( 'job_location', $enabled_taxonomies, true ) ) {
			$candidates['location'] = 'location-sitemap.xml';
		}

		if ( Settings::get( 'sitemap_include_images', 1 ) ) {
			$candidates['image'] = 'image-sitemap.xml';
		}

		// Gate every sub-sitemap consistently on count > 0 so empty 0-URL sitemaps are never listed.
		foreach ( $candidates as $key => $filename ) {
			if ( $this->count_sitemap_urls( $key ) > 0 ) {
				$sub_sitemaps[ $key ] = $filename;
			}
		}

		/**
		 * Filter registered sub-sitemaps map (type => base filename).
		 *
		 * @param array<string, string> $sub_sitemaps Map of sitemap keys to base XML filenames.
		 */
		$filtered = apply_filters( 'blogspud_seo_sitemap_index_list', $sub_sitemaps );
		return is_array( $filtered ) ? $filtered : $sub_sitemaps;
	}

	/**
	 * Send XML no-cache headers for valid sitemap responses.
	 */
	private function send_xml_headers(): void {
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
	}

	/**
	 * Send a proper HTTP 404 response for unknown or out-of-range sub-sitemaps.
	 */
	private function send_404_response(): void {
		global $wp_query;
		if ( isset( $wp_query ) && $wp_query instanceof \WP_Query ) {
			$wp_query->set_404();
		}
		if ( function_exists( 'status_header' ) ) {
			status_header( 404 );
		}
		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}
		if ( ! headers_sent() ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'X-Robots-Tag: noindex, follow' );
		}
		echo '404 Not Found: Invalid sitemap.';
	}

	/**
	 * Intercept sitemap request and render valid XML (or HTTP 404 for invalid sub-sitemaps).
	 */
	public function render_sitemap(): void {
		$sitemap_type = get_query_var( 'blogspud_sitemap' );
		if ( empty( $sitemap_type ) ) {
			return;
		}

		$sitemap_type = sanitize_key( (string) $sitemap_type );
		$raw_page     = get_query_var( 'blogspud_sitemap_page', '' );
		$page         = ( '' === $raw_page ) ? 1 : max( 1, (int) $raw_page );

		// Alias /job-sitemap*.xml to /job_listing-sitemap*.xml before sending XML headers.
		if ( 'job' === $sitemap_type ) {
			$target = ( $page > 1 ) ? "/job_listing-sitemap{$page}.xml" : '/job_listing-sitemap.xml';
			wp_safe_redirect( home_url( $target ), 301 );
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

		if ( 'index' === $sitemap_type ) {
			$this->send_xml_headers();
			$this->output_sitemap_index();
		} else {
			$this->output_sub_sitemap( $sitemap_type, $page );
		}
		exit;
	}

	/**
	 * Format a paginated sitemap filename (page 1 keeps base filename; page >= 2 appends page number).
	 *
	 * @param string $base_filename Base filename like 'job_listing-sitemap.xml'.
	 * @param int    $page          1-indexed page number.
	 * @return string
	 */
	private static function format_sitemap_filename( string $base_filename, int $page ): string {
		if ( $page <= 1 ) {
			return $base_filename;
		}
		return (string) preg_replace( '/\.xml$/i', $page . '.xml', $base_filename );
	}

	/**
	 * Output master sitemap index with pagination entries when a type exceeds entries per page.
	 */
	public function output_sitemap_index(): void {
		$home         = home_url( '/' );
		$per_page     = self::get_entries_per_page();
		$sub_sitemaps = $this->get_registered_sub_sitemaps();

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		foreach ( $sub_sitemaps as $type => $filename ) {
			$url_count = $this->count_sitemap_urls( (string) $type );
			if ( $url_count <= 0 ) {
				continue;
			}
			$lastmod   = $this->get_last_modified_date( (string) $type );
			$num_pages = max( 1, (int) ceil( $url_count / $per_page ) );

			for ( $p = 1; $p <= $num_pages; $p++ ) {
				$page_file = self::format_sitemap_filename( (string) $filename, $p );
				echo "  <sitemap>\n";
				echo '    <loc>' . esc_url( $home . $page_file ) . "</loc>\n";
				if ( '' !== $lastmod ) {
					echo '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
				}
				echo "  </sitemap>\n";
			}
		}

		echo '</sitemapindex>';
	}

	/**
	 * Output individual segmented sitemap or send HTTP 404 when type or page is invalid.
	 *
	 * @param string $type Type of sitemap.
	 * @param int    $page 1-indexed page number.
	 */
	public function output_sub_sitemap( string $type, int $page = 1 ): void {
		$type         = sanitize_key( $type );
		$page         = max( 1, $page );
		$sub_sitemaps = $this->get_registered_sub_sitemaps();
		$is_post_type = in_array( $type, array( 'post', 'page', 'job_listing', 'employer', 'candidate', 'image' ), true );
		$is_taxonomy  = in_array( $type, array( 'category', 'location' ), true );

		// Validate requested type against registered/allowed sitemap types.
		if ( ! isset( $sub_sitemaps[ $type ] ) || ( ! $is_post_type && ! $is_taxonomy ) ) {
			$this->send_404_response();
			return;
		}

		// Validate pagination range so bogus page numbers (e.g. -sitemap99.xml) return 404.
		if ( $page > 1 ) {
			$per_page  = self::get_entries_per_page();
			$max_pages = max( 1, (int) ceil( $this->count_sitemap_urls( $type ) / $per_page ) );
			if ( $page > $max_pages ) {
				$this->send_404_response();
				return;
			}
		}

		if ( ! headers_sent() ) {
			$this->send_xml_headers();
		}

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

		// Always declare the image namespace to prevent Google Search Console XML validation errors.
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

		if ( $is_post_type ) {
			$this->render_post_type_urls( $type, $page );
		} else {
			$this->render_taxonomy_urls( $type, $page );
		}

		echo '</urlset>';
	}

	/**
	 * Build shared WP_Query arguments for indexable posts in a post-type sitemap segment.
	 *
	 * @param string $type Post-type sitemap segment.
	 * @param int    $page 1-indexed page number.
	 * @return array<string, mixed>
	 */
	private function build_post_type_query_args( string $type, int $page = 1 ): array {
		$post_types = self::get_post_types_for_sitemap_type( $type );
		$per_page   = self::get_entries_per_page();

		$robots_clause = array(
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
		);

		$meta_query = $robots_clause;
		if ( 'image' === $type ) {
			// Image sitemap includes only posts/jobs that actually have a featured image (_thumbnail_id).
			$meta_query = array(
				'relation' => 'AND',
				$robots_clause,
				array(
					'key'     => '_thumbnail_id',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_thumbnail_id',
					'value'   => array( '', '0' ),
					'compare' => 'NOT IN',
				),
			);
		}

		return array(
			'post_type'      => $post_types,
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => max( 1, $page ),
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'meta_query'     => $meta_query,
		);
	}

	/**
	 * Determine whether a post should be excluded from its sitemap segment.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $type    Sitemap segment key.
	 * @return bool
	 */
	private function should_exclude_post( int $post_id, string $type ): bool {
		// Check expired job setting.
		if ( ( 'job' === $type || 'job_listing' === $type ) && Job_Schema::is_job_expired( $post_id ) ) {
			if ( 'noindex' === Settings::get( 'job_expiry_action', 'noindex' ) ) {
				return true;
			}
		}

		$slug = (string) get_post_field( 'post_name', $post_id );

		// Exclude private Superio pages from page sitemap.
		if ( 'page' === $type ) {
			if ( in_array( $slug, self::PRIVATE_PAGE_SLUGS, true ) ) {
				return true;
			}
			$template = get_page_template_slug( $post_id );
			if ( ! empty( $template ) ) {
				$lower_tmpl = strtolower( (string) $template );
				if ( str_contains( $lower_tmpl, 'dashboard' ) || str_contains( $lower_tmpl, 'candidate' ) || str_contains( $lower_tmpl, 'employer' ) ) {
					return true;
				}
			}
		}

		// Exclude noindex posts.
		$noindex = get_post_meta( $post_id, '_blogspud_seo_robots', true );
		if ( 'noindex' === $noindex ) {
			return true;
		}

		// Custom Exclude Rules (exact, wildcard, or path-segment matching).
		$permalink = (string) get_permalink( $post_id );
		if ( self::is_url_or_slug_excluded( $permalink, $slug ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Count total eligible URLs for a sitemap segment (post type or taxonomy).
	 *
	 * @param string $type Sitemap segment key.
	 * @return int
	 */
	private function count_sitemap_urls( string $type ): int {
		if ( in_array( $type, array( 'category', 'location' ), true ) ) {
			return count( $this->get_eligible_taxonomy_terms( $type ) );
		}

		$post_types = self::get_post_types_for_sitemap_type( $type );
		if ( empty( $post_types ) ) {
			return 0;
		}

		$args = $this->build_post_type_query_args( $type, 1 );
		unset( $args['paged'] );
		$args['posts_per_page']         = -1;
		$args['fields']                 = 'ids';
		$args['update_post_term_cache'] = false;

		$query = new \WP_Query( $args );
		$count = 0;

		foreach ( (array) $query->posts as $post_id ) {
			$pid = (int) $post_id;
			if ( $pid > 0 && ! $this->should_exclude_post( $pid, $type ) ) {
				$count++;
			}
		}
		wp_reset_postdata();

		return $count;
	}

	/**
	 * Render post entries in sitemap for the requested page.
	 *
	 * @param string $type Type ('post', 'page', 'job_listing', 'employer', 'candidate', 'image').
	 * @param int    $page 1-indexed page number.
	 */
	private function render_post_type_urls( string $type, int $page = 1 ): void {
		$post_types = self::get_post_types_for_sitemap_type( $type );
		if ( empty( $post_types ) ) {
			return;
		}

		$query       = new \WP_Query( $this->build_post_type_query_args( $type, $page ) );
		$priorities  = (array) Settings::get( 'sitemap_priorities', array() );
		$frequencies = (array) Settings::get( 'sitemap_frequencies', array() );

		$post_type_key      = ( 'job' === $type || 'job_listing' === $type ) ? 'job_listing' : $type;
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

		while ( $query->have_posts() ) {
			$query->the_post();
			$post_id = (int) get_the_ID();

			if ( $this->should_exclude_post( $post_id, $type ) ) {
				continue;
			}

			$permalink = (string) get_permalink( $post_id );
			$modified  = (string) get_the_modified_date( 'c', $post_id );

			echo "  <url>\n";
			echo '    <loc>' . esc_url( $permalink ) . "</loc>\n";
			echo '    <lastmod>' . esc_html( $modified ) . "</lastmod>\n";
			echo '    <changefreq>' . esc_html( $freq ) . "</changefreq>\n";
			echo '    <priority>' . esc_html( $priority ) . "</priority>\n";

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
	 * Return eligible taxonomy terms (filtered by min count, noindex, and custom exclusion rules).
	 *
	 * @param string $type ('category' or 'location').
	 * @return array<int, array{term_id: int, taxonomy: string, link: string, slug: string}>
	 */
	private function get_eligible_taxonomy_terms( string $type ): array {
		$taxonomies = self::get_taxonomies_for_sitemap_type( $type );
		$eligible   = array();

		foreach ( $taxonomies as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				continue;
			}

			$min_count = ( 'location' === $type ) ? (int) Settings::get( 'min_location_jobs_for_index', 1 ) : 1;
			$terms     = get_terms( array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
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

				// Custom Exclude Rules (exact, wildcard, or path-segment matching).
				if ( self::is_url_or_slug_excluded( (string) $term_link, $term->slug ) ) {
					continue;
				}

				$eligible[] = array(
					'term_id'  => (int) $term->term_id,
					'taxonomy' => (string) $tax,
					'link'     => (string) $term_link,
					'slug'     => (string) $term->slug,
				);
			}
		}

		return $eligible;
	}

	/**
	 * Fetch the latest post_modified_gmt ISO date for published posts assigned to a specific term.
	 * Returns empty string if no published posts exist for the term.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy slug.
	 * @return string
	 */
	private function get_term_last_modified_date( int $term_id, string $taxonomy ): string {
		global $wpdb;

		if ( $term_id <= 0 || '' === $taxonomy ) {
			return '';
		}

		$latest = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT MAX(p.post_modified_gmt)
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
				INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
				WHERE tt.term_id = %d
					AND tt.taxonomy = %s
					AND p.post_status = 'publish'",
				$term_id,
				$taxonomy
			)
		);

		if ( $latest ) {
			$timestamp = strtotime( (string) $latest );
			if ( false !== $timestamp && $timestamp > 0 ) {
				return gmdate( 'c', $timestamp );
			}
		}

		return '';
	}

	/**
	 * Render taxonomy terms in sitemap with real per-term lastmod dates and pagination support.
	 *
	 * @param string $type ('category' or 'location').
	 * @param int    $page 1-indexed page number.
	 */
	private function render_taxonomy_urls( string $type, int $page = 1 ): void {
		$eligible = $this->get_eligible_taxonomy_terms( $type );
		if ( empty( $eligible ) ) {
			return;
		}

		$per_page = self::get_entries_per_page();
		$offset   = ( max( 1, $page ) - 1 ) * $per_page;
		$slice    = array_slice( $eligible, $offset, $per_page );

		$tax_priorities  = (array) Settings::get( 'sitemap_priorities', array() );
		$tax_frequencies = (array) Settings::get( 'sitemap_frequencies', array() );
		$tax_key         = ( 'location' === $type ) ? 'job_location' : 'job_category';
		$tax_priority    = $tax_priorities[ $tax_key ] ?? '0.8';
		$tax_freq        = $tax_frequencies[ $tax_key ] ?? 'daily';

		foreach ( $slice as $item ) {
			$lastmod = $this->get_term_last_modified_date( (int) $item['term_id'], (string) $item['taxonomy'] );
			echo "  <url>\n";
			echo '    <loc>' . esc_url( $item['link'] ) . "</loc>\n";
			if ( '' !== $lastmod ) {
				echo '    <lastmod>' . esc_html( $lastmod ) . "</lastmod>\n";
			}
			echo '    <changefreq>' . esc_html( $tax_freq ) . "</changefreq>\n";
			echo '    <priority>' . esc_html( $tax_priority ) . "</priority>\n";
			echo "  </url>\n";
		}
	}

	/**
	 * Helper to get latest modified ISO date for a sitemap segment using real DB dates.
	 * Returns empty string when no matching published posts exist (caller omits <lastmod>).
	 *
	 * @param string $type Type name.
	 * @return string
	 */
	private function get_last_modified_date( string $type ): string {
		global $wpdb;

		if ( in_array( $type, array( 'category', 'location' ), true ) ) {
			$taxonomies = self::get_taxonomies_for_sitemap_type( $type );
			$taxonomies = array_values( array_filter( $taxonomies, 'taxonomy_exists' ) );
			if ( empty( $taxonomies ) ) {
				return '';
			}
			$placeholders = implode( ', ', array_fill( 0, count( $taxonomies ), '%s' ) );
			$sql          = "SELECT MAX(p.post_modified_gmt)
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
				INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
				WHERE tt.taxonomy IN ({$placeholders})
					AND p.post_status = 'publish'";
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$latest = $wpdb->get_var( $wpdb->prepare( $sql, $taxonomies ) );
			if ( $latest ) {
				$timestamp = strtotime( (string) $latest );
				if ( false !== $timestamp && $timestamp > 0 ) {
					return gmdate( 'c', $timestamp );
				}
			}
			return '';
		}

		if ( in_array( $type, array( 'post', 'page', 'job', 'job_listing', 'employer', 'candidate', 'image' ), true ) ) {
			$post_types = self::get_post_types_for_sitemap_type( $type );
			if ( ! empty( $post_types ) ) {
				$placeholders = implode( ', ', array_fill( 0, count( $post_types ), '%s' ) );
				if ( 'image' === $type ) {
					$sql = "SELECT MAX(p.post_modified_gmt)
						FROM {$wpdb->posts} p
						INNER JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_thumbnail_id' AND pm.meta_value != '' AND pm.meta_value != '0')
						WHERE p.post_type IN ({$placeholders})
							AND p.post_status = 'publish'";
				} else {
					$sql = "SELECT post_modified_gmt FROM {$wpdb->posts} WHERE post_type IN ({$placeholders}) AND post_status = 'publish' ORDER BY post_modified_gmt DESC LIMIT 1";
				}
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$latest = $wpdb->get_var( $wpdb->prepare( $sql, $post_types ) );
				if ( $latest ) {
					$timestamp = strtotime( (string) $latest );
					if ( false !== $timestamp && $timestamp > 0 ) {
						return gmdate( 'c', $timestamp );
					}
				}
			}
		}

		return '';
	}

	/**
	 * Rebuild all sitemap caches, flush rewrite rules, and return deduplicated sitemap summary.
	 *
	 * Respects noindex meta, expired jobs, exclude patterns, configured post types, image thumbnails, and taxonomy sitemaps.
	 *
	 * @return array<string, mixed>
	 */
	public function rebuild_sitemaps(): array {
		$now          = current_time( 'mysql' );
		$per_page     = self::get_entries_per_page();
		$registered   = $this->get_registered_sub_sitemaps();
		$sub_sitemaps = array();
		$total_urls   = 0;

		foreach ( $registered as $type => $filename ) {
			$type_key = (string) $type;
			$count    = $this->count_sitemap_urls( $type_key );
			if ( $count <= 0 ) {
				continue;
			}
			$lastmod = $this->get_last_modified_date( $type_key );
			$pages   = max( 1, (int) ceil( $count / $per_page ) );

			$sub_sitemaps[] = array(
				'type'     => $type_key,
				'filename' => (string) $filename,
				'count'    => $count,
				'pages'    => $pages,
				'lastmod'  => $lastmod,
			);
			// Avoid double-counting image sitemap URLs (they mirror post and job URLs).
			if ( 'image' !== $type_key ) {
				$total_urls += $count;
			}
		}

		// Ensure rewrite rules and ownership state are synced before flushing.
		if ( Settings::get( 'sitemap_enabled', 1 ) && Conflict_Detector::should_output_sitemaps() ) {
			self::register_rewrite_rules();
			update_option( self::REWRITE_VERSION_OPTION, self::REWRITE_VERSION, false );
			update_option( self::OWNER_STATE_OPTION, 'blogspud', false );
		} else {
			update_option( self::OWNER_STATE_OPTION, 'deferred', false );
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
	 * Uses exact URL/slug/path, anchored wildcard, or path-segment matching (never raw substring).
	 *
	 * @param string $url  Full permalink.
	 * @param string $slug Post or term slug.
	 * @return bool True if excluded, false otherwise.
	 */
	public static function is_url_or_slug_excluded( string $url, string $slug = '' ): bool {
		$raw_rules = (string) Settings::get( 'sitemap_exclude_patterns', '' );
		if ( '' === trim( $raw_rules ) ) {
			return false;
		}

		$split_rules = preg_split( '/[,\r\n]+/', $raw_rules );
		$patterns    = is_array( $split_rules ) ? array_filter( array_map( 'trim', $split_rules ) ) : array();
		if ( empty( $patterns ) ) {
			return false;
		}

		$normalized_url = rtrim( $url, '/' );
		$path           = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
		$segments       = '' !== $path ? explode( '/', $path ) : array();
		$lower_segments = array_map( 'strtolower', $segments );

		foreach ( $patterns as $raw_pattern ) {
			$pattern = trim( $raw_pattern );
			if ( '' === $pattern ) {
				continue;
			}

			// 1. Full URL rule (exact or wildcard).
			if ( 0 === stripos( $pattern, 'http://' ) || 0 === stripos( $pattern, 'https://' ) ) {
				$normalized_pattern = rtrim( $pattern, '/' );
				if ( str_contains( $normalized_pattern, '*' ) ) {
					$regex = '#^' . str_replace( '\*', '.*', preg_quote( $normalized_pattern, '#' ) ) . '$#i';
					if ( preg_match( $regex, $normalized_url ) ) {
						return true;
					}
				} elseif ( 0 === strcasecmp( $normalized_url, $normalized_pattern ) ) {
					return true;
				}
				continue;
			}

			$pattern = trim( $pattern, '/' );
			if ( '' === $pattern ) {
				continue;
			}

			// 2. Wildcard rule (e.g. 'private-*', 'test/*', '*/draft-*').
			if ( str_contains( $pattern, '*' ) ) {
				$regex = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . '$#i';
				if ( ( '' !== $path && preg_match( $regex, $path ) ) || ( '' !== $slug && preg_match( $regex, $slug ) ) ) {
					return true;
				}
				if ( ! str_contains( $pattern, '/' ) ) {
					foreach ( $segments as $segment ) {
						if ( preg_match( $regex, $segment ) ) {
							return true;
						}
					}
				}
				continue;
			}

			// 3. Exact slug match.
			if ( '' !== $slug && 0 === strcasecmp( $slug, $pattern ) ) {
				return true;
			}

			// 4. Exact full path match.
			if ( 0 === strcasecmp( $path, $pattern ) ) {
				return true;
			}

			// 5. Path-segment or exact sub-path prefix match (avoids raw substring collisions like 'job').
			if ( str_contains( $pattern, '/' ) ) {
				if ( 0 === stripos( $path, $pattern . '/' ) ) {
					return true;
				}
			} elseif ( in_array( strtolower( $pattern ), $lower_segments, true ) ) {
				return true;
			}
		}

		return false;
	}
}
