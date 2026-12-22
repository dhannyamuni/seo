<?php
/**
 * Conflict detector, compatibility controller, and duplicate output diagnostic engine.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Conflict_Detector {

	/**
	 * Cached list of detected competing SEO plugins.
	 *
	 * @var array<string, string>|null
	 */
	private static ?array $active_conflicts = null;

	/**
	 * Register hooks for conflict detection and compatibility management.
	 */
	public function init(): void {
		add_action( 'admin_notices', array( $this, 'display_conflict_notices' ) );
		add_action( 'init', array( $this, 'enforce_compatibility_mode' ), 1 );
	}

	/**
	 * Detect active competing SEO suites.
	 *
	 * @return array<string, string> Key: slug, Value: Display name.
	 */
	public static function get_active_conflicts(): array {
		if ( null !== self::$active_conflicts ) {
			return self::$active_conflicts;
		}

		$conflicts = array();

		// 1. Rank Math Free / Pro (check constants, class, and plugin slug).
		$rank_math_active = defined( 'RANK_MATH_VERSION' )
			|| defined( 'RANK_MATH_FILE' )
			|| class_exists( 'RankMath' )
			|| self::is_plugin_slug_active( 'seo-by-rank-math/rank-math.php' );
		if ( $rank_math_active ) {
			$conflicts['rank-math'] = 'Rank Math SEO';
		}

		// 2. Yoast SEO.
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Options' ) ) {
			$conflicts['yoast'] = 'Yoast SEO';
		}

		// 3. All in One SEO.
		if ( defined( 'AIOSEO_VERSION' ) || class_exists( 'AIOSEO\Plugin\AIOSEO' ) ) {
			$conflicts['aioseo'] = 'All in One SEO (AIOSEO)';
		}

		// 4. SEOPress.
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			$conflicts['seopress'] = 'SEOPress';
		}

		// 5. The SEO Framework.
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			$conflicts['the-seo-framework'] = 'The SEO Framework';
		}

		self::$active_conflicts = $conflicts;
		return $conflicts;
	}

	/**
	 * Safely check whether a plugin basename is active without requiring wp-admin includes on frontend.
	 *
	 * @param string $plugin_file Plugin basename (e.g. 'seo-by-rank-math/rank-math.php').
	 * @return bool
	 */
	private static function is_plugin_slug_active( string $plugin_file ): bool {
		if ( function_exists( 'is_plugin_active' ) ) {
			return is_plugin_active( $plugin_file );
		}

		$active_plugins = (array) get_option( 'active_plugins', array() );
		if ( in_array( $plugin_file, $active_plugins, true ) ) {
			return true;
		}

		if ( is_multisite() ) {
			$network_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
			if ( isset( $network_plugins[ $plugin_file ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if any competing SEO plugin is active.
	 *
	 * @return bool
	 */
	public static function has_conflicts(): bool {
		return ! empty( self::get_active_conflicts() );
	}

	/**
	 * Get the currently configured compatibility mode.
	 * Options:
	 * - 'standalone': No other SEO plugin active; BlogSpud SEO handles all.
	 * - 'schema_superio_only': Another SEO plugin handles core meta; BlogSpud SEO powers JobPosting Schema, Superio privacy & specialized sitemaps.
	 * - 'takeover': BlogSpud SEO unhooks competing plugins from head to prevent duplication.
	 *
	 * @return string
	 */
	public static function get_compatibility_mode(): string {
		if ( ! self::has_conflicts() ) {
			return 'standalone';
		}

		$mode = (string) Settings::get( 'seo_compatibility_mode', 'schema_superio_only' );
		return in_array( $mode, array( 'schema_superio_only', 'takeover', 'standalone' ), true ) ? $mode : 'schema_superio_only';
	}

	/**
	 * Determine if BlogSpud SEO should output document title, meta description, and canonical.
	 *
	 * @return bool
	 */
	public static function should_output_core_meta(): bool {
		if ( ! self::has_conflicts() ) {
			return true;
		}

		$mode = self::get_compatibility_mode();
		if ( 'takeover' === $mode || 'standalone' === $mode ) {
			return true;
		}

		// In 'schema_superio_only' mode, let the primary SEO plugin output basic title/meta/canonical.
		return false;
	}

	/**
	 * Determine if BlogSpud SEO should output OpenGraph and Twitter cards.
	 *
	 * @return bool
	 */
	public static function should_output_social_meta(): bool {
		if ( ! self::has_conflicts() ) {
			return true;
		}

		$mode = self::get_compatibility_mode();
		if ( 'takeover' === $mode || 'standalone' === $mode ) {
			return true;
		}

		return false;
	}

	/**
	 * Determine if BlogSpud SEO should output JobPosting & Employer Schema.org structured data.
	 * Always returns true unless explicitly disabled in settings.
	 *
	 * @return bool
	 */
	public static function should_output_schema(): bool {
		return (bool) Settings::get( 'schema_enabled', 1 );
	}

	/**
	 * Enforce compatibility mode by unhooking competing tags if 'takeover' is chosen.
	 */
	public function enforce_compatibility_mode(): void {
		if ( is_admin() || ! self::has_conflicts() ) {
			return;
		}

		$mode = self::get_compatibility_mode();
		if ( 'takeover' !== $mode ) {
			return;
		}

		// If Takeover mode is selected, remove competing head actions to prevent duplicate tags.
		add_action( 'template_redirect', function () {
			// Rank Math head, OpenGraph, Twitter, and JSON-LD schema unhook.
			if ( isset( self::get_active_conflicts()['rank-math'] ) ) {
				remove_all_actions( 'rank_math/head' );
				remove_all_actions( 'rank_math/opengraph/facebook' );
				remove_all_actions( 'rank_math/opengraph/twitter' );
				add_filter( 'rank_math/json_ld', '__return_empty_array', 99 );
				add_filter( 'rank_math/frontend/title', '__return_empty_string', 99 );
				add_filter( 'rank_math/frontend/description', '__return_empty_string', 99 );
				add_filter( 'rank_math/frontend/canonical', '__return_false', 99 );
				add_filter( 'rank_math/frontend/robots', '__return_empty_array', 99 );
			}

			// Yoast SEO head unhook.
			if ( class_exists( 'WPSEO_Frontend' ) ) {
				$wpseo = \WPSEO_Frontend::get_instance();
				if ( $wpseo ) {
					remove_action( 'wp_head', array( $wpseo, 'head' ), 1 );
					remove_action( 'wp_head', array( $wpseo, 'call_wpseo_head' ), 1 );
				}
			}

			// AIOSEO head unhook.
			if ( function_exists( 'aioseo' ) ) {
				remove_all_actions( 'aioseo_head' );
			}
		}, 0 );
	}

	/**
	 * Display advisory notices in WordPress admin when competing plugins are detected.
	 */
	public function display_conflict_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$conflicts = self::get_active_conflicts();
		if ( empty( $conflicts ) ) {
			return;
		}

		$current_mode = self::get_compatibility_mode();
		$settings_url = admin_url( 'admin.php?page=blogspud-seo-settings' );
		?>
		<div class="notice notice-warning is-dismissible" style="border-left-color: #f59e0b;">
			<p>
				<strong><?php esc_html_e( 'BlogSpud Advanced SEO Pro — Multi-Plugin Compatibility Alert:', 'blogspud-advanced-seo' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Comma-separated list of active SEO plugins */
					esc_html__( 'Active SEO plugins detected: %s.', 'blogspud-advanced-seo' ),
					'<strong>' . esc_html( implode( ', ', $conflicts ) ) . '</strong>'
				);
				?>
			</p>
			<p>
				<?php
				if ( 'schema_superio_only' === $current_mode ) {
					esc_html_e( 'Current Mode: "Superio & Schema Enhanced Mode" (Active). Duplicate title, description, canonical, OpenGraph, WebSite, Organization, BreadcrumbList, and Article schema tags are automatically suppressed to avoid conflicts. BlogSpud SEO Pro only outputs specialized JobPosting, Employer, Candidate, and GEO hub schema plus Superio private page protection and job sitemaps.', 'blogspud-advanced-seo' );
				} elseif ( 'takeover' === $current_mode ) {
					esc_html_e( 'Current Mode: "Full Takeover Mode". BlogSpud SEO Pro is suppressing competing SEO head/OpenGraph/JSON-LD hooks and managing all titles, meta, canonicals, schema, and sitemaps.', 'blogspud-advanced-seo' );
				}
				?>
			</p>
			<?php if ( isset( $conflicts['rank-math'] ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Recommended:', 'blogspud-advanced-seo' ); ?></strong>
					<?php esc_html_e( 'For cleanest standalone operation with zero plugin overlap, deactivate Rank Math Free (Plugins → Installed Plugins → Rank Math SEO → Deactivate) when using BlogSpud Advanced SEO Pro as your primary SEO suite.', 'blogspud-advanced-seo' ); ?>
				</p>
			<?php endif; ?>
			<p>
				<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Configure SEO Compatibility Mode', 'blogspud-advanced-seo' ); ?>
				</a>
				<?php if ( isset( $conflicts['rank-math'] ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'plugins.php?s=rank-math' ) ); ?>" class="button button-link" style="margin-left: 8px;">
						<?php esc_html_e( 'Manage Rank Math Plugin', 'blogspud-advanced-seo' ); ?>
					</a>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Run an on-demand audit check for duplicate head tags on a given URL.
	 *
	 * @param string $url URL to inspect.
	 * @return array{success: bool, issues: array<string>, tags_found: array<string, int>}
	 */
	public static function inspect_url_for_duplicates( string $url ): array {
		if ( empty( $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) ) {
			return array(
				'success'    => false,
				'issues'     => array( 'Invalid URL supplied for duplicate tag inspection.' ),
				'tags_found' => array(),
			);
		}

		$parsed_url  = wp_parse_url( $url );
		$scheme      = strtolower( (string) ( $parsed_url['scheme'] ?? '' ) );
		$target_host = strtolower( (string) ( $parsed_url['host'] ?? '' ) );
		$site_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );

		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || empty( $target_host ) || $target_host !== $site_host ) {
			return array(
				'success'    => false,
				'issues'     => array( 'Only HTTP(S) URLs on this site may be inspected for duplicate tags.' ),
				'tags_found' => array(),
			);
		}

		$response = wp_safe_remote_get( $url, array(
			'timeout'     => 10,
			'sslverify'   => true,
			'redirection' => 3,
		) );

		if ( is_wp_error( $response ) ) {
			return array(
				'success'    => false,
				'issues'     => array( 'Failed to fetch URL: ' . $response->get_error_message() ),
				'tags_found' => array(),
			);
		}

		$html   = wp_remote_retrieve_body( $response );
		$issues = array();
		$counts = array();

		// 1. Title tags.
		preg_match_all( '/<title[^>]*>(.*?)<\/title>/is', $html, $titles );
		$counts['title'] = count( $titles[0] );
		if ( $counts['title'] > 1 ) {
			$issues[] = sprintf( 'Duplicate <title> tags detected (%d found). Only one document title should exist.', $counts['title'] );
		}

		// 2. Canonical tags.
		preg_match_all( '/<link[^>]+rel=["\']canonical["\'][^>]*>/is', $html, $canonicals );
		$counts['canonical'] = count( $canonicals[0] );
		if ( $counts['canonical'] > 1 ) {
			$issues[] = sprintf( 'Duplicate <link rel="canonical"> tags detected (%d found). Search engines may ignore conflicting canonicals.', $counts['canonical'] );
		}

		// 3. Meta descriptions.
		preg_match_all( '/<meta[^>]+name=["\']description["\'][^>]*>/is', $html, $descriptions );
		$counts['description'] = count( $descriptions[0] );
		if ( $counts['description'] > 1 ) {
			$issues[] = sprintf( 'Duplicate <meta name="description"> tags detected (%d found).', $counts['description'] );
		}

		// 4. Robots meta.
		preg_match_all( '/<meta[^>]+name=["\']robots["\'][^>]*>/is', $html, $robots );
		$counts['robots'] = count( $robots[0] );
		if ( $counts['robots'] > 1 ) {
			$issues[] = sprintf( 'Multiple <meta name="robots"> tags detected (%d found). Ensure directives do not conflict.', $counts['robots'] );
		}

		// 5. OpenGraph title.
		preg_match_all( '/<meta[^>]+property=["\']og:title["\'][^>]*>/is', $html, $og_titles );
		$counts['og:title'] = count( $og_titles[0] );
		if ( $counts['og:title'] > 1 ) {
			$issues[] = sprintf( 'Duplicate <meta property="og:title"> tags detected (%d found).', $counts['og:title'] );
		}

		// 6. JobPosting JSON-LD.
		preg_match_all( '/<script[^>]+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $json_scripts );
		$job_schema_count = 0;
		if ( ! empty( $json_scripts[1] ) ) {
			foreach ( $json_scripts[1] as $json_str ) {
				if ( stripos( $json_str, '"JobPosting"' ) !== false ) {
					$job_schema_count++;
				}
			}
		}
		$counts['job_posting_schema'] = $job_schema_count;
		if ( $job_schema_count > 1 ) {
			$issues[] = sprintf( 'Duplicate JobPosting schema blocks detected (%d found). Google Rich Results requires a single consolidated JobPosting entity per job page.', $job_schema_count );
		}

		return array(
			'success'    => true,
			'issues'     => $issues,
			'tags_found' => $counts,
		);
	}
}
