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
	 * Minimum Rank Math Free version required for official Rank Math Pro compatibility.
	 */
	public const MIN_RANK_MATH_FREE_VERSION = '1.0.283';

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

		// 1. Rank Math Free (check constants, class, and plugin slug).
		$rank_math_free_active = defined( 'RANK_MATH_VERSION' )
			|| defined( 'RANK_MATH_FILE' )
			|| class_exists( 'RankMath' )
			|| self::is_plugin_slug_active( 'seo-by-rank-math/rank-math.php' );

		// 2. Official Rank Math Pro (requires Rank Math Free >= 1.0.283).
		$rank_math_pro_active = defined( 'RANK_MATH_PRO_VERSION' )
			|| defined( 'RANK_MATH_PRO_FILE' )
			|| class_exists( 'RankMathPro' )
			|| self::is_plugin_slug_active( 'seo-by-rank-math-pro/rank-math-pro.php' );

		if ( $rank_math_free_active ) {
			$free_ver = self::get_rank_math_free_version();
			$conflicts['rank-math'] = $free_ver ? sprintf( 'Rank Math SEO (v%s)', $free_ver ) : 'Rank Math SEO';
		}

		if ( $rank_math_pro_active ) {
			$pro_ver = defined( 'RANK_MATH_PRO_VERSION' ) ? (string) RANK_MATH_PRO_VERSION : '';
			$conflicts['rank-math-pro'] = $pro_ver ? sprintf( 'Rank Math SEO PRO (v%s)', $pro_ver ) : 'Rank Math SEO PRO';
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
	 * Check whether official Rank Math Pro is active.
	 *
	 * @return bool
	 */
	public static function is_rank_math_pro_active(): bool {
		return isset( self::get_active_conflicts()['rank-math-pro'] );
	}

	/**
	 * Retrieve installed/active Rank Math Free version if available.
	 *
	 * @return string
	 */
	public static function get_rank_math_free_version(): string {
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			return (string) RANK_MATH_VERSION;
		}
		if ( function_exists( 'get_file_data' ) && defined( 'WP_PLUGIN_DIR' ) ) {
			$main_file = WP_PLUGIN_DIR . '/seo-by-rank-math/rank-math.php';
			if ( file_exists( $main_file ) ) {
				$data = get_file_data( $main_file, array( 'Version' => 'Version' ) );
				if ( ! empty( $data['Version'] ) ) {
					return (string) $data['Version'];
				}
			}
		}
		return '';
	}

	/**
	 * Check if Rank Math Free meets Pro's minimum version requirement (>= 1.0.283).
	 *
	 * @return bool True if satisfied or Pro is not active.
	 */
	public static function is_rank_math_free_version_compatible(): bool {
		if ( ! self::is_rank_math_pro_active() ) {
			return true;
		}
		$ver = self::get_rank_math_free_version();
		if ( '' === $ver ) {
			return false;
		}
		return version_compare( $ver, self::MIN_RANK_MATH_FREE_VERSION, '>=' );
	}

	/**
	 * Check whether Rank Math Free or official Rank Math Pro is active.
	 *
	 * @return bool
	 */
	public static function is_rank_math_active(): bool {
		$conflicts = self::get_active_conflicts();
		return isset( $conflicts['rank-math'] ) || isset( $conflicts['rank-math-pro'] );
	}

	/**
	 * Detect whether Rank Math's Sitemap module specifically is active
	 * (not merely whether the Rank Math plugin itself is installed/active).
	 *
	 * @return bool
	 */
	public static function is_rank_math_sitemap_module_active(): bool {
		if ( ! self::is_rank_math_active() ) {
			return false;
		}

		$is_active = false;
		if ( class_exists( '\\RankMath\\Helper' ) && method_exists( '\\RankMath\\Helper', 'is_module_active' ) ) {
			$is_active = (bool) \RankMath\Helper::is_module_active( 'sitemap' );
		} else {
			$modules   = get_option( 'rank_math_modules', array() );
			$is_active = is_array( $modules ) && in_array( 'sitemap', $modules, true );
		}

		/**
		 * Filter whether Rank Math's Sitemap module is considered active.
		 *
		 * @param bool $is_active Detected module state.
		 */
		return (bool) apply_filters( 'blogspud_seo_rank_math_sitemap_active', $is_active );
	}

	/**
	 * Determine if BlogSpud SEO should output XML sitemaps.
	 *
	 * Prevents the 404 dead zone where Rank Math is active with its Sitemap module disabled:
	 * - Rank Math Sitemap module ON  -> defer to Rank Math (return false).
	 * - Rank Math Sitemap module OFF -> BlogSpud serves /sitemap_index.xml (return true).
	 * - Takeover / Standalone mode   -> BlogSpud serves /sitemap_index.xml (return true).
	 *
	 * @return bool
	 */
	public static function should_output_sitemaps(): bool {
		if ( ! self::has_conflicts() ) {
			return true;
		}

		$mode = self::get_compatibility_mode();
		if ( 'takeover' === $mode || 'standalone' === $mode ) {
			return true;
		}

		$conflicts = self::get_active_conflicts();
		$other_conflicts = array_diff_key(
			$conflicts,
			array(
				'rank-math'     => true,
				'rank-math-pro' => true,
			)
		);

		// If another non-Rank-Math SEO plugin is active, defer to it in enhanced mode.
		if ( ! empty( $other_conflicts ) ) {
			return false;
		}

		// When only Rank Math Free/Pro is active, yield ONLY if its Sitemap module is actually enabled.
		return ! self::is_rank_math_sitemap_module_active();
	}

	/**
	 * Determine if BlogSpud SEO should handle 301/302/404 redirect rules and 404 monitoring.
	 * Prevents competing redirect engines when Rank Math Free/Pro or another SEO plugin is active.
	 *
	 * @return bool
	 */
	public static function should_handle_redirects(): bool {
		if ( ! self::has_conflicts() ) {
			return true;
		}
		$mode = self::get_compatibility_mode();
		return ( 'takeover' === $mode || 'standalone' === $mode );
	}

	/**
	 * Determine if BlogSpud SEO should filter virtual robots.txt output.
	 *
	 * @return bool
	 */
	public static function should_output_robots(): bool {
		if ( ! self::has_conflicts() ) {
			return true;
		}
		$mode = self::get_compatibility_mode();
		return ( 'takeover' === $mode || 'standalone' === $mode );
	}

	/**
	 * Check whether BlogSpud SEO should emit JobPosting schema for a given post ID,
	 * skipping emission when Rank Math Free/Pro already defines its own JobPosting schema on that post.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function should_output_job_posting_schema( int $post_id ): bool {
		if ( ! self::should_output_schema() ) {
			return false;
		}
		if ( ! self::has_conflicts() || 'takeover' === self::get_compatibility_mode() ) {
			return true;
		}
		$conflicts = self::get_active_conflicts();
		if ( isset( $conflicts['rank-math'] ) || isset( $conflicts['rank-math-pro'] ) ) {
			$rm_job_schema = get_post_meta( $post_id, 'rank_math_schema_JobPosting', true );
			if ( ! empty( $rm_job_schema ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Return a map explaining which plugin owns each SEO layer in the current configuration.
	 *
	 * @return array<string, array{layer: string, owner: string, note: string}>
	 */
	public static function get_layer_ownership(): array {
		$conflicts    = self::get_active_conflicts();
		$primary_name = ! empty( $conflicts ) ? implode( ' + ', $conflicts ) : 'BlogSpud Advanced SEO Pro';
		$mode         = self::get_compatibility_mode();
		$blogspud_owns_core = ( 'standalone' === $mode || 'takeover' === $mode );

		$sitemap_setting_on     = (bool) Settings::get( 'sitemap_enabled', 1 );
		$blogspud_owns_sitemaps = $sitemap_setting_on && self::should_output_sitemaps();
		$rm_sitemap_off         = self::is_rank_math_active() && ! self::is_rank_math_sitemap_module_active();
		$other_conflicts        = array_diff_key(
			$conflicts,
			array(
				'rank-math'     => true,
				'rank-math-pro' => true,
			)
		);

		$rm_sitemap_on = self::is_rank_math_sitemap_module_active();

		if ( $rm_sitemap_on && ! empty( $other_conflicts ) ) {
			$sitemap_owner_name = $primary_name;
			$sitemap_defer_note = sprintf(
				/* translators: %s: Active competing SEO plugin names */
				__( 'Rank Math Sitemap module and %s are both active; BlogSpud sitemap rules/handlers are deferred cleanly.', 'blogspud-advanced-seo' ),
				implode( ' + ', $other_conflicts )
			);
		} elseif ( ! empty( $other_conflicts ) ) {
			$sitemap_owner_name = implode( ' + ', $other_conflicts );
			$sitemap_defer_note = sprintf(
				/* translators: %s: Active competing SEO plugin name(s) */
				__( '%s is active; BlogSpud sitemap rules/handlers are deferred cleanly.', 'blogspud-advanced-seo' ),
				$sitemap_owner_name
			);
		} elseif ( $rm_sitemap_on ) {
			$sitemap_owner_name = $primary_name;
			$sitemap_defer_note = __( 'Rank Math Sitemap module is ON; BlogSpud sitemap rules/handlers are deferred cleanly.', 'blogspud-advanced-seo' );
		} elseif ( ! $sitemap_setting_on ) {
			$sitemap_owner_name = __( 'Disabled', 'blogspud-advanced-seo' );
			$sitemap_defer_note = __( 'BlogSpud XML sitemaps are disabled in settings.', 'blogspud-advanced-seo' );
		} else {
			$sitemap_owner_name = __( 'Disabled', 'blogspud-advanced-seo' );
			$sitemap_defer_note = __( 'BlogSpud XML sitemaps are disabled via conflict detection or filter.', 'blogspud-advanced-seo' );
		}

		return array(
			'meta'      => array(
				'layer' => __( 'Title, Meta Description, Canonical, Robots, Open Graph & Twitter', 'blogspud-advanced-seo' ),
				'owner' => $blogspud_owns_core ? 'BlogSpud Advanced SEO Pro' : $primary_name,
				'note'  => $blogspud_owns_core
					? __( 'Single output enforced; competing head hooks suppressed.', 'blogspud-advanced-seo' )
					: __( 'BlogSpud duplicate head/OG/Twitter tags suppressed automatically.', 'blogspud-advanced-seo' ),
			),
			'sitemaps'  => array(
				'layer' => __( 'XML Sitemaps (including News & Video sitemaps when Pro is active)', 'blogspud-advanced-seo' ),
				'owner' => $blogspud_owns_sitemaps ? 'BlogSpud Advanced SEO Pro' : $sitemap_owner_name,
				'note'  => $blogspud_owns_sitemaps
					? ( $rm_sitemap_off
						? __( 'Rank Math Sitemap module is OFF; BlogSpud serves /sitemap_index.xml automatically to prevent 404s.', 'blogspud-advanced-seo' )
						: __( 'BlogSpud serves /sitemap_index.xml and sub-sitemaps (leaving /wp-sitemap.xml untouched).', 'blogspud-advanced-seo' ) )
					: $sitemap_defer_note,
			),
			'schema'    => array(
				'layer' => __( 'JSON-LD Schema (Core vs. JobPosting / Employer / Candidate / GEO)', 'blogspud-advanced-seo' ),
				'owner' => $blogspud_owns_core
					? 'BlogSpud Advanced SEO Pro'
					: sprintf( '%s (Core) + BlogSpud SEO Pro (Job/Superio)', $primary_name ),
				'note'  => $blogspud_owns_core
					? __( 'Single consolidated JSON-LD graph emitted by BlogSpud.', 'blogspud-advanced-seo' )
					: __( 'WebSite, Organization, LocalBusiness, Article & BreadcrumbList suppressed; JobPosting skipped if Rank Math already defines one.', 'blogspud-advanced-seo' ),
			),
			'redirects' => array(
				'layer' => __( '301/302 Redirects, 404 Monitor & robots.txt', 'blogspud-advanced-seo' ),
				'owner' => $blogspud_owns_core ? 'BlogSpud Advanced SEO Pro' : $primary_name,
				'note'  => $blogspud_owns_core
					? __( 'BlogSpud manages redirects, 404 logs, and robots.txt.', 'blogspud-advanced-seo' )
					: __( 'Competing BlogSpud redirect/404/robots hooks disabled automatically.', 'blogspud-advanced-seo' ),
			),
		);
	}

	/**
	 * Remove WordPress action/filter callbacks registered by objects matching a class prefix.
	 *
	 * @param string      $hook         Hook name.
	 * @param string      $class_prefix Class name prefix (leading backslash optional).
	 * @param string|null $method       Optional specific method name.
	 */
	private static function remove_object_hooks_by_class( string $hook, string $class_prefix, ?string $method = null ): void {
		global $wp_filter;
		if ( empty( $wp_filter[ $hook ] ) || ! isset( $wp_filter[ $hook ]->callbacks ) ) {
			return;
		}
		$normalized_prefix = ltrim( $class_prefix, '\\' );

		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $data ) {
				$fn = $data['function'] ?? null;
				if ( ! is_array( $fn ) || count( $fn ) < 2 ) {
					continue;
				}
				$target_class = is_object( $fn[0] ) ? get_class( $fn[0] ) : ( is_string( $fn[0] ) ? $fn[0] : '' );
				$target_class = ltrim( $target_class, '\\' );
				$target_meth  = (string) $fn[1];

				if ( '' !== $target_class && 0 === strpos( $target_class, $normalized_prefix ) ) {
					if ( null === $method || $method === $target_meth ) {
						remove_filter( $hook, $fn, (int) $priority );
					}
				}
			}
		}
	}

	/**
	 * Remove WordPress action/filter callbacks whose procedural function name starts with a prefix.
	 *
	 * @param string $hook            Hook name.
	 * @param string $function_prefix Function name prefix.
	 */
	private static function remove_function_hooks_by_prefix( string $hook, string $function_prefix ): void {
		global $wp_filter;
		if ( empty( $wp_filter[ $hook ] ) || ! isset( $wp_filter[ $hook ]->callbacks ) ) {
			return;
		}

		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $data ) {
				$fn = $data['function'] ?? null;
				if ( is_string( $fn ) && 0 === strpos( $fn, $function_prefix ) ) {
					remove_filter( $hook, $fn, (int) $priority );
				}
			}
		}
	}

	/**
	 * Strip competing plugin sitemap rewrite rules in takeover mode so /sitemap_index.xml never conflicts.
	 *
	 * @param array<string, string> $rules Existing rewrite rules.
	 * @return array<string, string>
	 */
	public function filter_competing_rewrite_rules( array $rules ): array {
		$conflicts = self::get_active_conflicts();
		$has_rm    = isset( $conflicts['rank-math'] ) || isset( $conflicts['rank-math-pro'] );
		$has_yoast = isset( $conflicts['yoast'] );
		$has_aio   = isset( $conflicts['aioseo'] );
		$has_seo_p = isset( $conflicts['seopress'] );
		$has_tsf   = isset( $conflicts['the-seo-framework'] );

		foreach ( $rules as $pattern => $target ) {
			if ( str_contains( $target, 'blogspud_sitemap=' ) ) {
				continue;
			}
			if ( ( $has_rm || $has_yoast ) && ( str_contains( $target, 'sitemap=1' ) || str_contains( $target, 'sitemap_n=' ) ) ) {
				unset( $rules[ $pattern ] );
			} elseif ( $has_aio && ( str_contains( $target, 'aiosp_sitemap' ) || str_contains( $target, 'aioseo-sitemap' ) || str_contains( $target, 'sitemap_name=' ) ) ) {
				unset( $rules[ $pattern ] );
			} elseif ( $has_seo_p && str_contains( $target, 'seopress_sitemap=' ) ) {
				unset( $rules[ $pattern ] );
			} elseif ( $has_tsf && str_contains( $target, 'tsf-sitemap=' ) ) {
				unset( $rules[ $pattern ] );
			}
		}

		return $rules;
	}

	/**
	 * Enforce compatibility mode by unhooking competing tags and sitemap routers when 'takeover' is chosen.
	 */
	public function enforce_compatibility_mode(): void {
		if ( ! self::has_conflicts() ) {
			return;
		}

		$mode      = self::get_compatibility_mode();
		$conflicts = self::get_active_conflicts();
		if ( 'takeover' !== $mode ) {
			return;
		}

		// Strip competing sitemap rewrite targets even when flushing permalinks from wp-admin.
		add_filter( 'rewrite_rules_array', array( $this, 'filter_competing_rewrite_rules' ), 99 );

		if ( is_admin() ) {
			return;
		}

		// Suppress Rank Math Free & Pro XML/News/Video sitemaps, sitemap router, & redirections in takeover mode.
		if ( isset( $conflicts['rank-math'] ) || isset( $conflicts['rank-math-pro'] ) ) {
			add_filter( 'rank_math/sitemap/enable', '__return_false', 99 );
			add_filter( 'rank_math/sitemap/enable_caching', '__return_false', 99 );
			add_filter( 'rank_math/sitemap/providers', '__return_empty_array', 99 );
			add_filter( 'rank_math/sitemap/news_sitemap_enabled', '__return_false', 99 );
			add_filter( 'rank_math/sitemap/video_sitemap_enabled', '__return_false', 99 );
			add_filter( 'rank_math/redirection/pre_search_redirection', '__return_false', 99 );

			// Unhook Rank Math's Sitemap Router cleanly from init, parse_query, request, and template_redirect.
			self::remove_object_hooks_by_class( 'init', 'RankMath\\Sitemap\\Router' );
			self::remove_object_hooks_by_class( 'parse_query', 'RankMath\\Sitemap\\Router' );
			self::remove_object_hooks_by_class( 'request', 'RankMath\\Sitemap\\Router' );
			self::remove_object_hooks_by_class( 'template_redirect', 'RankMath\\Sitemap\\Router' );
			self::remove_object_hooks_by_class( 'redirect_canonical', 'RankMath\\Sitemap\\Router' );
			add_action( 'init', static function (): void {
				self::remove_object_hooks_by_class( 'init', 'RankMath\\Sitemap\\Router' );
				self::remove_object_hooks_by_class( 'parse_query', 'RankMath\\Sitemap\\Router' );
				self::remove_object_hooks_by_class( 'request', 'RankMath\\Sitemap\\Router' );
				self::remove_object_hooks_by_class( 'template_redirect', 'RankMath\\Sitemap\\Router' );
				self::remove_object_hooks_by_class( 'redirect_canonical', 'RankMath\\Sitemap\\Router' );
			}, 9 );
		}

		// Suppress Yoast SEO XML sitemaps and router hooks in takeover mode.
		if ( isset( $conflicts['yoast'] ) ) {
			add_filter( 'wpseo_enable_xml_sitemap_transient_caching', '__return_false', 99 );
			add_filter( 'wpseo_sitemap_entries_per_page', '__return_zero', 99 );
			add_filter( 'wpseo_enable_xml_sitemap_post_types', '__return_empty_array', 99 );
			self::remove_object_hooks_by_class( 'init', 'WPSEO_Sitemaps' );
			self::remove_object_hooks_by_class( 'init', 'WPSEO_Sitemaps_Router' );
			self::remove_object_hooks_by_class( 'pre_get_posts', 'WPSEO_Sitemaps' );
			self::remove_object_hooks_by_class( 'template_redirect', 'WPSEO_Sitemaps' );
			self::remove_object_hooks_by_class( 'template_redirect', 'WPSEO_Sitemaps_Router' );
			self::remove_object_hooks_by_class( 'redirect_canonical', 'WPSEO_Sitemaps_Router' );
			add_action( 'init', static function (): void {
				self::remove_object_hooks_by_class( 'init', 'WPSEO_Sitemaps' );
				self::remove_object_hooks_by_class( 'init', 'WPSEO_Sitemaps_Router' );
				self::remove_object_hooks_by_class( 'pre_get_posts', 'WPSEO_Sitemaps' );
				self::remove_object_hooks_by_class( 'template_redirect', 'WPSEO_Sitemaps' );
				self::remove_object_hooks_by_class( 'template_redirect', 'WPSEO_Sitemaps_Router' );
				self::remove_object_hooks_by_class( 'redirect_canonical', 'WPSEO_Sitemaps_Router' );
			}, 9 );
		}

		// Suppress AIOSEO XML sitemaps in takeover mode.
		if ( isset( $conflicts['aioseo'] ) ) {
			add_filter( 'aioseo_sitemap_enabled', '__return_false', 99 );
			add_filter( 'aioseo_sitemap_indexes', '__return_empty_array', 99 );
			add_filter( 'aioseo_sitemap_post_types', '__return_empty_array', 99 );
			add_filter( 'aioseo_sitemap_taxonomies', '__return_empty_array', 99 );
			self::remove_object_hooks_by_class( 'init', 'AIOSEO\\Plugin\\Common\\Sitemap' );
			self::remove_object_hooks_by_class( 'parse_request', 'AIOSEO\\Plugin\\Common\\Sitemap' );
			self::remove_object_hooks_by_class( 'pre_get_posts', 'AIOSEO\\Plugin\\Common\\Sitemap' );
			self::remove_object_hooks_by_class( 'template_redirect', 'AIOSEO\\Plugin\\Common\\Sitemap' );
			self::remove_object_hooks_by_class( 'redirect_canonical', 'AIOSEO\\Plugin\\Common\\Sitemap' );
			add_action( 'init', static function (): void {
				self::remove_object_hooks_by_class( 'init', 'AIOSEO\\Plugin\\Common\\Sitemap' );
				self::remove_object_hooks_by_class( 'parse_request', 'AIOSEO\\Plugin\\Common\\Sitemap' );
				self::remove_object_hooks_by_class( 'pre_get_posts', 'AIOSEO\\Plugin\\Common\\Sitemap' );
				self::remove_object_hooks_by_class( 'template_redirect', 'AIOSEO\\Plugin\\Common\\Sitemap' );
				self::remove_object_hooks_by_class( 'redirect_canonical', 'AIOSEO\\Plugin\\Common\\Sitemap' );
			}, 9 );
		}

		// Suppress SEOPress XML sitemaps in takeover mode.
		if ( isset( $conflicts['seopress'] ) ) {
			add_filter( 'seopress_sitemaps_enabled', '__return_false', 99 );
			add_filter( 'seopress_sitemaps_xml_sitemap_index', '__return_false', 99 );
			self::remove_function_hooks_by_prefix( 'template_redirect', 'seopress_sitemaps_' );
			self::remove_function_hooks_by_prefix( 'init', 'seopress_sitemaps_' );
		}

		// Suppress The SEO Framework XML sitemaps in takeover mode.
		if ( isset( $conflicts['the-seo-framework'] ) ) {
			add_filter( 'the_seo_framework_sitemap_endpoint_list', '__return_empty_array', 99 );
			add_filter( 'the_seo_framework_do_meta_output', '__return_false', 99 );
			add_filter( 'the_seo_framework_ld_json_script', '__return_empty_string', 99 );
			add_filter( 'the_seo_framework_pre_get_document_title', '__return_empty_string', 99 );
			self::remove_object_hooks_by_class( 'template_redirect', 'The_SEO_Framework\\Sitemap' );
			self::remove_object_hooks_by_class( 'template_redirect', 'The_SEO_Framework\\Builders\\Sitemap' );
			self::remove_object_hooks_by_class( 'parse_request', 'The_SEO_Framework\\Sitemap' );
		}

		// If Takeover mode is selected, remove competing head actions to prevent duplicate tags.
		add_action( 'template_redirect', function () use ( $conflicts ) {
			// Rank Math head, OpenGraph, Twitter, sitemap router, and JSON-LD schema unhook.
			if ( isset( $conflicts['rank-math'] ) || isset( $conflicts['rank-math-pro'] ) ) {
				self::remove_object_hooks_by_class( 'template_redirect', 'RankMath\\Sitemap\\Router' );
				self::remove_object_hooks_by_class( 'parse_query', 'RankMath\\Sitemap\\Router' );
				remove_all_actions( 'rank_math/head' );
				remove_all_actions( 'rank_math/opengraph/facebook' );
				remove_all_actions( 'rank_math/opengraph/twitter' );
				add_filter( 'rank_math/json_ld', '__return_empty_array', 99 );
				add_filter( 'rank_math/frontend/title', '__return_empty_string', 99 );
				add_filter( 'rank_math/frontend/description', '__return_empty_string', 99 );
				add_filter( 'rank_math/frontend/canonical', '__return_false', 99 );
				add_filter( 'rank_math/frontend/robots', '__return_empty_array', 99 );
			}

			// Yoast SEO head and sitemap unhook.
			if ( isset( $conflicts['yoast'] ) || class_exists( 'WPSEO_Frontend' ) ) {
				if ( class_exists( 'WPSEO_Frontend' ) ) {
					$wpseo = \WPSEO_Frontend::get_instance();
					if ( $wpseo ) {
						remove_action( 'wp_head', array( $wpseo, 'head' ), 1 );
						remove_action( 'wp_head', array( $wpseo, 'call_wpseo_head' ), 1 );
					}
				}
				self::remove_object_hooks_by_class( 'template_redirect', 'WPSEO_Sitemaps' );
				self::remove_object_hooks_by_class( 'template_redirect', 'WPSEO_Sitemaps_Router' );
				self::remove_object_hooks_by_class( 'pre_get_posts', 'WPSEO_Sitemaps' );
			}

			// AIOSEO head and sitemap unhook.
			if ( isset( $conflicts['aioseo'] ) || function_exists( 'aioseo' ) ) {
				remove_all_actions( 'aioseo_head' );
				self::remove_object_hooks_by_class( 'template_redirect', 'AIOSEO\\Plugin\\Common\\Sitemap' );
				self::remove_object_hooks_by_class( 'parse_request', 'AIOSEO\\Plugin\\Common\\Sitemap' );
			}

			// SEOPress head, social, and schema unhook.
			if ( isset( $conflicts['seopress'] ) ) {
				self::remove_function_hooks_by_prefix( 'wp_head', 'seopress_titles_' );
				self::remove_function_hooks_by_prefix( 'wp_head', 'seopress_social_' );
				self::remove_function_hooks_by_prefix( 'wp_head', 'seopress_schemas_' );
				self::remove_function_hooks_by_prefix( 'template_redirect', 'seopress_sitemaps_' );
				add_filter( 'seopress_titles_title', '__return_empty_string', 99 );
				add_filter( 'seopress_titles_desc', '__return_empty_string', 99 );
				add_filter( 'seopress_titles_canonical', '__return_false', 99 );
				add_filter( 'seopress_titles_robots', '__return_empty_string', 99 );
				add_filter( 'seopress_social_og_title', '__return_empty_string', 99 );
				add_filter( 'seopress_social_og_desc', '__return_empty_string', 99 );
				add_filter( 'seopress_social_twitter_card_title', '__return_empty_string', 99 );
				add_filter( 'seopress_social_twitter_card_desc', '__return_empty_string', 99 );
				add_filter( 'seopress_schemas_auto_article_json', '__return_false', 99 );
			}

			// The SEO Framework head, schema, and sitemap unhook.
			if ( isset( $conflicts['the-seo-framework'] ) ) {
				add_filter( 'the_seo_framework_do_meta_output', '__return_false', 99 );
				add_filter( 'the_seo_framework_ld_json_script', '__return_empty_string', 99 );
				add_filter( 'the_seo_framework_pre_get_document_title', '__return_empty_string', 99 );
				self::remove_object_hooks_by_class( 'wp_head', 'The_SEO_Framework\\Load' );
				self::remove_object_hooks_by_class( 'wp_head', 'The_SEO_Framework\\Init' );
				self::remove_object_hooks_by_class( 'template_redirect', 'The_SEO_Framework\\Sitemap' );
				self::remove_object_hooks_by_class( 'template_redirect', 'The_SEO_Framework\\Builders\\Sitemap' );
			}
		}, 0 );
	}

	/**
	 * Display advisory notices in WordPress admin when competing plugins are detected,
	 * including a clear SEO layer ownership table.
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
		$ownership    = self::get_layer_ownership();
		$rm_compat    = self::is_rank_math_free_version_compatible();
		$rm_free_ver  = self::get_rank_math_free_version();
		?>
		<div class="notice notice-warning is-dismissible" style="border-left-color: #f59e0b;">
			<p>
				<strong><?php esc_html_e( 'BlogSpud Advanced SEO Pro — Multi-Plugin Compatibility Mode:', 'blogspud-advanced-seo' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Comma-separated list of active SEO plugins */
					esc_html__( 'Active SEO plugins detected: %s.', 'blogspud-advanced-seo' ),
					'<strong>' . esc_html( implode( ', ', $conflicts ) ) . '</strong>'
				);
				?>
				&mdash;
				<?php
				if ( 'schema_superio_only' === $current_mode ) {
					esc_html_e( 'Running in Superio & Schema Enhanced Mode (non-conflicting).', 'blogspud-advanced-seo' );
				} else {
					esc_html_e( 'Running in Full Takeover Mode.', 'blogspud-advanced-seo' );
				}
				?>
			</p>
			<?php if ( ! $rm_compat ) : ?>
				<p style="color: #b91c1c;">
					<strong><?php esc_html_e( 'Version Warning:', 'blogspud-advanced-seo' ); ?></strong>
					<?php
					printf(
						/* translators: 1: detected version, 2: minimum required version */
						esc_html__( 'Rank Math Pro requires Rank Math Free %2$s or higher (detected: %1$s). Please update Rank Math Free to avoid compatibility errors.', 'blogspud-advanced-seo' ),
						esc_html( $rm_free_ver ?: 'not found' ),
						esc_html( self::MIN_RANK_MATH_FREE_VERSION )
					);
					?>
				</p>
			<?php endif; ?>
			<table class="widefat striped" style="max-width: 920px; margin: 8px 0 10px; font-size: 12px;">
				<thead>
					<tr>
						<th style="padding: 6px 10px;"><?php esc_html_e( 'SEO Layer', 'blogspud-advanced-seo' ); ?></th>
						<th style="padding: 6px 10px;"><?php esc_html_e( 'Active Owner', 'blogspud-advanced-seo' ); ?></th>
						<th style="padding: 6px 10px;"><?php esc_html_e( 'Deduplication Status', 'blogspud-advanced-seo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $ownership as $row ) : ?>
						<tr>
							<td style="padding: 6px 10px;"><strong><?php echo esc_html( $row['layer'] ); ?></strong></td>
							<td style="padding: 6px 10px;"><?php echo esc_html( $row['owner'] ); ?></td>
							<td style="padding: 6px 10px;"><?php echo esc_html( $row['note'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p>
				<a href="<?php echo esc_url( $settings_url ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Configure SEO Compatibility Mode', 'blogspud-advanced-seo' ); ?>
				</a>
				<?php if ( isset( $conflicts['rank-math'] ) || isset( $conflicts['rank-math-pro'] ) ) : ?>
					<a href="<?php echo esc_url( admin_url( 'plugins.php?s=rank-math' ) ); ?>" class="button button-link" style="margin-left: 8px;">
						<?php esc_html_e( 'Manage Rank Math Plugins', 'blogspud-advanced-seo' ); ?>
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
