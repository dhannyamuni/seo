<?php
/**
 * Internal Link Automation Engine: keyword-to-target replacement and self-link safeguards.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Internal_Links {

	public const RULES_TRANSIENT = 'blogspud_seo_internal_link_rules';

	/**
	 * Per-request in-memory cache of active internal link rules.
	 *
	 * @var array<int, object>|null
	 */
	private static ?array $rules_cache = null;

	/**
	 * Register content filter hook.
	 */
	public function init(): void {
		if ( ! Settings::get( 'internal_links_enabled', 1 ) ) {
			return;
		}

		add_filter( 'the_content', array( $this, 'process_internal_links' ), 25 );
	}

	/**
	 * Fetch active internal link rules using per-request cache + WordPress transient.
	 *
	 * @return array<int, object>
	 */
	public static function get_active_rules(): array {
		if ( null !== self::$rules_cache ) {
			return self::$rules_cache;
		}

		$cached = get_transient( self::RULES_TRANSIENT );
		if ( is_array( $cached ) ) {
			self::$rules_cache = $cached;
			return self::$rules_cache;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'blogspud_internal_links';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			self::$rules_cache = array();
			return self::$rules_cache;
		}

		$rows = $wpdb->get_results(
			"SELECT keyword, target_url, max_replacements, match_case FROM `{$table_name}` WHERE is_active = 1 ORDER BY CHAR_LENGTH(keyword) DESC" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		self::$rules_cache = is_array( $rows ) ? $rows : array();
		set_transient( self::RULES_TRANSIENT, self::$rules_cache, HOUR_IN_SECONDS );

		return self::$rules_cache;
	}

	/**
	 * Clear cached internal link rules after rule inserts/updates/deletes.
	 */
	public static function flush_rules_cache(): void {
		self::$rules_cache = null;
		delete_transient( self::RULES_TRANSIENT );
	}

	/**
	 * Filter single post content to inject configured internal links.
	 *
	 * @param mixed $content Post content.
	 * @return string
	 */
	public function process_internal_links( $content ): string {
		if ( ! is_string( $content ) || empty( $content ) || ! is_singular() ) {
			return is_string( $content ) ? $content : '';
		}

		$current_id   = get_the_ID();
		$current_url  = get_permalink( $current_id );
		$prevent_self = (bool) Settings::get( 'internal_links_prevent_self', 1 );
		$max_per_post = (int) Settings::get( 'internal_links_max_per_post', 3 );

		$rules = self::get_active_rules();

		if ( empty( $rules ) ) {
			return $content;
		}

		$total_injected = 0;

		// Tokenize content into HTML tags, existing <a> blocks, and text nodes.
		$parts = preg_split( '/(<a\b[^>]*>.*?<\/a>|<[^>]*>)/is', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $parts ) || empty( $parts ) ) {
			return $content;
		}

		foreach ( $rules as $rule ) {
			if ( $total_injected >= $max_per_post ) {
				break;
			}

			if ( empty( trim( (string) $rule->keyword ) ) || empty( trim( (string) $rule->target_url ) ) ) {
				continue;
			}

			// Prevent linking current page to itself.
			if ( $prevent_self && self::urls_match( $current_url, $rule->target_url ) ) {
				continue;
			}

			$kw       = preg_quote( trim( $rule->keyword ), '/' );
			$case_mod = ! empty( $rule->match_case ) ? '' : 'i';
			$limit    = max( 1, (int) $rule->max_replacements );
			$replaced = 0;

			foreach ( $parts as $i => $part ) {
				// Skip empty parts, HTML tags, or existing <a>...</a> blocks.
				if ( '' === $part || str_starts_with( $part, '<' ) ) {
					continue;
				}

				if ( $replaced >= $limit || $total_injected >= $max_per_post ) {
					break;
				}

				$remaining = min( $limit - $replaced, $max_per_post - $total_injected );
				$pattern   = '/\b(' . $kw . ')\b/' . $case_mod;
				$repl      = '<a href="' . esc_url( $rule->target_url ) . '" class="blogspud-internal-link" data-seo-keyword="' . esc_attr( $rule->keyword ) . '">$1</a>';
				$new_part  = preg_replace( $pattern, $repl, $part, $remaining, $count );

				if ( null !== $new_part && $count > 0 ) {
					$parts[ $i ]    = $new_part;
					$replaced      += $count;
					$total_injected += $count;
				}
			}
		}

		return implode( '', $parts );
	}

	/**
	 * Check if two URLs point to the same resource.
	 *
	 * @param string $url1 First URL.
	 * @param string $url2 Second URL.
	 * @return bool
	 */
	public static function urls_match( string $url1, string $url2 ): bool {
		$p1 = untrailingslashit( strtolower( wp_parse_url( $url1, PHP_URL_PATH ) ?: $url1 ) );
		$p2 = untrailingslashit( strtolower( wp_parse_url( $url2, PHP_URL_PATH ) ?: $url2 ) );
		return $p1 === $p2;
	}
}
