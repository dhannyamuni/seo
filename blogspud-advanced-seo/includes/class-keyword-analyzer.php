<?php
/**
 * Focus keyword, secondary keyword, and multi-location placement analyzer.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Keyword_Analyzer {

	/**
	 * Analyze keyword density and placement in document segments.
	 *
	 * @param string $primary_keyword Main keyword.
	 * @param array<string> $secondary_keywords Optional secondary keywords.
	 * @param string $title Page or Job title.
	 * @param string $slug Post slug / URL segment.
	 * @param string $meta_desc Meta description.
	 * @param string $content HTML or raw body content.
	 * @return array<string, mixed> Analysis report with actionable items.
	 */
	public static function analyze( string $primary_keyword, array $secondary_keywords = array(), string $title = '', string $slug = '', string $meta_desc = '', string $content = '' ): array {
		$kw = trim( mb_strtolower( $primary_keyword ) );
		if ( empty( $kw ) ) {
			return array(
				'has_keyword'     => false,
				'score'           => 0,
				'recommendations' => array(
					array(
						'severity' => 'critical',
						'label'    => esc_html__( 'No focus keyword set.', 'blogspud-advanced-seo' ),
						'desc'     => esc_html__( 'Specify a primary focus keyword (e.g. "Garment Jobs in Tiruppur") to evaluate placement and visibility.', 'blogspud-advanced-seo' ),
					),
				),
				'checks'          => array(),
			);
		}

		$plain_content = wp_strip_all_tags( $content );
		$word_count    = str_word_count( $plain_content );

		// 1. Keyword in Title.
		$in_title = str_contains( mb_strtolower( $title ), $kw );

		// 2. Keyword in URL slug.
		$slug_normalized = str_replace( '-', ' ', mb_strtolower( $slug ) );
		$in_slug         = str_contains( $slug_normalized, $kw );

		// 3. Keyword in Meta Description.
		$in_meta_desc = str_contains( mb_strtolower( $meta_desc ), $kw );

		// 4. Keyword in First 10% / First Paragraph.
		$first_10_percent = mb_substr( $plain_content, 0, (int) max( 200, mb_strlen( $plain_content ) * 0.15 ) );
		$in_first_para    = str_contains( mb_strtolower( $first_10_percent ), $kw );

		// 5. Keyword in Headings (H2 / H3).
		$in_headings = false;
		if ( preg_match_all( '/<h[23][^>]*>(.*?)<\/h[23]>/is', $content, $matches ) ) {
			foreach ( $matches[1] as $heading ) {
				if ( str_contains( mb_strtolower( wp_strip_all_tags( $heading ) ), $kw ) ) {
					$in_headings = true;
					break;
				}
			}
		}

		// 6. Keyword Occurrence & Density in Body.
		$occurrences = mb_substr_count( mb_strtolower( $plain_content ), $kw );
		$density     = $word_count > 0 ? round( ( $occurrences / $word_count ) * 100, 2 ) : 0;

		// 7. Keyword in Image Alt Text.
		$in_image_alt = false;
		if ( preg_match_all( '/<img[^>]+alt=[\'"]([^\'"]*)[\'"]/i', $content, $alt_matches ) ) {
			foreach ( $alt_matches[1] as $alt ) {
				if ( str_contains( mb_strtolower( $alt ), $kw ) ) {
					$in_image_alt = true;
					break;
				}
			}
		}

		// Secondary keywords check.
		$secondary_results = array();
		foreach ( $secondary_keywords as $sec_kw ) {
			$sec_kw_clean = trim( mb_strtolower( $sec_kw ) );
			if ( ! empty( $sec_kw_clean ) ) {
				$secondary_results[ $sec_kw ] = array(
					'in_title'   => str_contains( mb_strtolower( $title ), $sec_kw_clean ),
					'in_content' => str_contains( mb_strtolower( $plain_content ), $sec_kw_clean ),
					'count'      => mb_substr_count( mb_strtolower( $plain_content ), $sec_kw_clean ),
				);
			}
		}

		// Build Checks list.
		$checks = array(
			'in_title'       => array(
				'label'  => esc_html__( 'Focus keyword in SEO Title', 'blogspud-advanced-seo' ),
				'passed' => $in_title,
				'status' => $in_title ? 'good' : 'critical',
				'tip'    => esc_html__( 'Add your focus keyword near the beginning of your SEO title.', 'blogspud-advanced-seo' ),
			),
			'in_slug'        => array(
				'label'  => esc_html__( 'Focus keyword in URL slug', 'blogspud-advanced-seo' ),
				'passed' => $in_slug,
				'status' => $in_slug ? 'good' : 'warning',
				'tip'    => esc_html__( 'Include your target keyword in the permalink slug for better query relevance.', 'blogspud-advanced-seo' ),
			),
			'in_meta_desc'   => array(
				'label'  => esc_html__( 'Focus keyword in Meta Description', 'blogspud-advanced-seo' ),
				'passed' => $in_meta_desc,
				'status' => $in_meta_desc ? 'good' : 'warning',
				'tip'    => esc_html__( 'Ensure the meta description contains your focus keyword naturally.', 'blogspud-advanced-seo' ),
			),
			'in_first_para'  => array(
				'label'  => esc_html__( 'Focus keyword in opening paragraph', 'blogspud-advanced-seo' ),
				'passed' => $in_first_para,
				'status' => $in_first_para ? 'good' : 'warning',
				'tip'    => esc_html__( 'Introduce the primary topic or job title within the opening sentences.', 'blogspud-advanced-seo' ),
			),
			'in_headings'    => array(
				'label'  => esc_html__( 'Focus keyword in Subheadings (H2/H3)', 'blogspud-advanced-seo' ),
				'passed' => $in_headings,
				'status' => $in_headings ? 'good' : 'warning',
				'tip'    => esc_html__( 'Use the focus keyword or close variants in at least one H2 or H3 heading.', 'blogspud-advanced-seo' ),
			),
			'keyword_density' => array(
				'label'  => sprintf( esc_html__( 'Keyword Density (%s%%, %d occurrences)', 'blogspud-advanced-seo' ), $density, $occurrences ),
				'passed' => ( $occurrences >= 1 && $density <= 3.0 ),
				'status' => ( $occurrences === 0 ) ? 'critical' : ( ( $density > 3.0 ) ? 'warning' : 'good' ),
				'tip'    => ( $density > 3.0 )
					? esc_html__( 'Keyword density is high (>3%). Reduce repetition to prevent keyword stuffing.', 'blogspud-advanced-seo' )
					: esc_html__( 'Target 0.8% - 2.5% natural keyword density.', 'blogspud-advanced-seo' ),
			),
			'in_image_alt'   => array(
				'label'  => esc_html__( 'Focus keyword in Image Alt attribute', 'blogspud-advanced-seo' ),
				'passed' => $in_image_alt,
				'status' => $in_image_alt ? 'good' : 'warning',
				'tip'    => esc_html__( 'Include descriptive alt text containing your keyword on relevant job graphics or logos.', 'blogspud-advanced-seo' ),
			),
		);

		// Compute Keyword Score.
		$passed_count = count( array_filter( $checks, fn( $c ) => $c['passed'] ) );
		$total_checks = count( $checks );
		$score        = (int) round( ( $passed_count / $total_checks ) * 100 );

		return array(
			'has_keyword'        => true,
			'keyword'            => $primary_keyword,
			'score'              => $score,
			'word_count'         => $word_count,
			'occurrences'        => $occurrences,
			'density'            => $density,
			'checks'             => $checks,
			'secondary_keywords' => $secondary_results,
		);
	}
}
