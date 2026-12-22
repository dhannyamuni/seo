<?php
/**
 * Original content quality, readability, and structural SEO score engine.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Content_Analysis {

	/**
	 * Perform full SEO content evaluation.
	 *
	 * @param array<string, mixed> $data Data to evaluate: title, description, content, slug, focus_keyword, post_type, has_schema.
	 * @return array<string, mixed>
	 */
	public static function evaluate( array $data ): array {
		$title         = trim( $data['title'] ?? '' );
		$desc          = trim( $data['description'] ?? '' );
		$content       = trim( $data['content'] ?? '' );
		$slug          = trim( $data['slug'] ?? '' );
		$focus_keyword = trim( $data['focus_keyword'] ?? '' );
		$post_type     = $data['post_type'] ?? 'post';
		$has_schema    = ! empty( $data['has_schema'] );

		$plain_text = wp_strip_all_tags( $content );
		$word_count = str_word_count( $plain_text );
		$title_len  = mb_strlen( $title );
		$desc_len   = mb_strlen( $desc );

		$results = array(
			'critical'          => array(),
			'needs_improvement' => array(),
			'good'              => array(),
		);

		// 1. Title Checks.
		if ( empty( $title ) ) {
			$results['critical'][] = array(
				'id'    => 'title_missing',
				'title' => esc_html__( 'SEO Title is missing', 'blogspud-advanced-seo' ),
				'desc'  => esc_html__( 'Add a descriptive SEO title to define how your content appears in search results.', 'blogspud-advanced-seo' ),
			);
		} elseif ( $title_len < 30 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'title_short',
				'title' => sprintf( esc_html__( 'Title is too short (%d characters)', 'blogspud-advanced-seo' ), $title_len ),
				'desc'  => esc_html__( 'Expand your title to between 45 and 60 characters for optimal display in SERPs.', 'blogspud-advanced-seo' ),
			);
		} elseif ( $title_len > 65 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'title_long',
				'title' => sprintf( esc_html__( 'Title exceeds recommended length (%d characters)', 'blogspud-advanced-seo' ), $title_len ),
				'desc'  => esc_html__( 'Titles over 60 characters may be truncated on search result pages.', 'blogspud-advanced-seo' ),
			);
		} else {
			$results['good'][] = array(
				'id'    => 'title_optimal',
				'title' => sprintf( esc_html__( 'SEO Title length is optimal (%d characters)', 'blogspud-advanced-seo' ), $title_len ),
			);
		}

		// 2. Meta Description Checks.
		if ( empty( $desc ) ) {
			$results['critical'][] = array(
				'id'    => 'desc_missing',
				'title' => esc_html__( 'Meta Description is missing', 'blogspud-advanced-seo' ),
				'desc'  => esc_html__( 'Write a compelling summary (120 - 160 characters) to drive click-through rate.', 'blogspud-advanced-seo' ),
			);
		} elseif ( $desc_len < 80 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'desc_short',
				'title' => sprintf( esc_html__( 'Meta Description is short (%d characters)', 'blogspud-advanced-seo' ), $desc_len ),
				'desc'  => esc_html__( 'Expand your meta description to 120-160 characters with clear job/post details.', 'blogspud-advanced-seo' ),
			);
		} elseif ( $desc_len > 165 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'desc_long',
				'title' => sprintf( esc_html__( 'Meta Description may be cut off (%d characters)', 'blogspud-advanced-seo' ), $desc_len ),
				'desc'  => esc_html__( 'Search engines generally truncate descriptions longer than 160 characters.', 'blogspud-advanced-seo' ),
			);
		} else {
			$results['good'][] = array(
				'id'    => 'desc_optimal',
				'title' => sprintf( esc_html__( 'Meta description length is balanced (%d characters)', 'blogspud-advanced-seo' ), $desc_len ),
			);
		}

		// 3. Content Length Check (Jobs vs Posts).
		$min_words = in_array( $post_type, array( 'job_listing', 'job', 'superio_job' ), true ) ? 200 : 500;
		if ( $word_count < 100 ) {
			$results['critical'][] = array(
				'id'    => 'content_thin',
				'title' => sprintf( esc_html__( 'Content is very thin (%d words)', 'blogspud-advanced-seo' ), $word_count ),
				'desc'  => sprintf( esc_html__( 'Ensure this %s has comprehensive details. Target at least %d words.', 'blogspud-advanced-seo' ), $post_type, $min_words ),
			);
		} elseif ( $word_count < $min_words ) {
			$results['needs_improvement'][] = array(
				'id'    => 'content_short',
				'title' => sprintf( esc_html__( 'Content length could be expanded (%d words)', 'blogspud-advanced-seo' ), $word_count ),
				'desc'  => sprintf( esc_html__( 'Recommended minimum for %s is %d words.', 'blogspud-advanced-seo' ), $post_type, $min_words ),
			);
		} else {
			$results['good'][] = array(
				'id'    => 'content_good',
				'title' => sprintf( esc_html__( 'Content length meets depth recommendations (%d words)', 'blogspud-advanced-seo' ), $word_count ),
			);
		}

		// 4. Headings Structure (H2, H3).
		$has_h2 = (bool) preg_match( '/<h2[^>]*>/i', $content );
		if ( ! $has_h2 && $word_count > 150 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'headings_missing',
				'title' => esc_html__( 'No H2 subheadings found', 'blogspud-advanced-seo' ),
				'desc'  => esc_html__( 'Organize your text with H2 headings (e.g. "Job Requirements", "Responsibilities", "Company Overview").', 'blogspud-advanced-seo' ),
			);
		} else {
			$results['good'][] = array(
				'id'    => 'headings_present',
				'title' => esc_html__( 'Structured heading hierarchy present', 'blogspud-advanced-seo' ),
			);
		}

		// 5. Image & Alt Attributes.
		$has_img = (bool) preg_match( '/<img[^>]+>/i', $content );
		if ( $has_img ) {
			$missing_alt = preg_match( '/<img(?![^>]*\balt=)[^>]*>/i', $content );
			if ( $missing_alt ) {
				$results['needs_improvement'][] = array(
					'id'    => 'img_alt_missing',
					'title' => esc_html__( 'Images found without alt attributes', 'blogspud-advanced-seo' ),
					'desc'  => esc_html__( 'All images should have descriptive alt text for accessibility and search indexing.', 'blogspud-advanced-seo' ),
				);
			} else {
				$results['good'][] = array(
					'id'    => 'img_alt_good',
					'title' => esc_html__( 'Images have descriptive alt attributes', 'blogspud-advanced-seo' ),
				);
			}
		}

		// 6. Links (Internal & External).
		preg_match_all( '/<a\s+[^>]*href=[\'"]([^\'"]+)[\'"][^>]*>/i', $content, $link_matches );
		$all_links      = $link_matches[1] ?? array();
		$site_url       = home_url();
		$internal_count = 0;
		$external_count = 0;

		foreach ( $all_links as $link ) {
			if ( str_starts_with( $link, '/' ) || str_starts_with( $link, $site_url ) ) {
				$internal_count++;
			} elseif ( str_starts_with( $link, 'http' ) ) {
				$external_count++;
			}
		}

		if ( $internal_count === 0 && $word_count > 150 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'no_internal_links',
				'title' => esc_html__( 'No internal links in content', 'blogspud-advanced-seo' ),
				'desc'  => esc_html__( 'Link to related jobs, location hub pages, or category archives to pass authority.', 'blogspud-advanced-seo' ),
			);
		} else {
			$results['good'][] = array(
				'id'    => 'internal_links_good',
				'title' => sprintf( esc_html__( 'Internal linking active (%d internal links)', 'blogspud-advanced-seo' ), $internal_count ),
			);
		}

		// 7. Schema Integration.
		if ( $has_schema ) {
			$results['good'][] = array(
				'id'    => 'schema_active',
				'title' => esc_html__( 'Valid Schema.org structured data attached', 'blogspud-advanced-seo' ),
			);
		} else {
			$results['needs_improvement'][] = array(
				'id'    => 'schema_missing',
				'title' => esc_html__( 'No structured schema detected for this content', 'blogspud-advanced-seo' ),
			);
		}

		// 8. Flesch-Kincaid Readability & Sentence Flow.
		$readability = self::calculate_readability( $plain_text );
		if ( $readability['flesch_score'] >= 60 ) {
			$results['good'][] = array(
				'id'    => 'readability_good',
				'title' => sprintf(
					esc_html__( 'Flesch Reading Ease is optimal (Score: %s/100, Grade %s)', 'blogspud-advanced-seo' ),
					$readability['flesch_score'],
					$readability['grade_level']
				),
			);
		} elseif ( $readability['flesch_score'] >= 50 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'readability_moderate',
				'title' => sprintf(
					esc_html__( 'Readability is moderate (Score: %s/100, Grade %s)', 'blogspud-advanced-seo' ),
					$readability['flesch_score'],
					$readability['grade_level']
				),
				'desc'  => esc_html__( 'Shorten sentences with over 18 words and replace multi-syllable jargon to improve mobile engagement.', 'blogspud-advanced-seo' ),
			);
		} elseif ( $word_count > 50 ) {
			$results['needs_improvement'][] = array(
				'id'    => 'readability_difficult',
				'title' => sprintf(
					esc_html__( 'Text is difficult to read (Score: %s/100, Grade %s)', 'blogspud-advanced-seo' ),
					$readability['flesch_score'],
					$readability['grade_level']
				),
				'desc'  => esc_html__( 'High cognitive complexity detected. Break long compound sentences into concise, punchy statements.', 'blogspud-advanced-seo' ),
			);
		}

		// Calculate 0-100 Score.
		$critical_count = count( $results['critical'] );
		$warning_count  = count( $results['needs_improvement'] );
		$good_count     = count( $results['good'] );

		$raw_score = ( $good_count * 15 ) - ( $critical_count * 20 ) - ( $warning_count * 8 ) + 20;
		$score     = max( 10, min( 100, (int) round( $raw_score ) ) );

		return array(
			'score'              => $score,
			'word_count'         => $word_count,
			'readability'        => $readability,
			'critical'           => $results['critical'],
			'needs_improvement'  => $results['needs_improvement'],
			'good'               => $results['good'],
			'disclaimer'         => esc_html__( 'Disclaimer: This score represents algorithmic content quality heuristics and does not guarantee specific search engine rank positions.', 'blogspud-advanced-seo' ),
		);
	}

	/**
	 * Calculate Flesch-Kincaid readability metrics and generate sentence simplification suggestions.
	 *
	 * @param string $text Plain text content.
	 * @return array<string, mixed>
	 */
	public static function calculate_readability( string $text ): array {
		$clean = trim( wp_strip_all_tags( $text ) );
		if ( empty( $clean ) ) {
			return array(
				'flesch_score'          => 0,
				'grade_level'           => 0,
				'reading_ease_label'    => 'Empty',
				'sentence_count'        => 0,
				'word_count'            => 0,
				'avg_words_per_sentence'=> 0,
				'complex_words_count'   => 0,
				'reading_time_sec'      => 0,
				'long_sentences'        => array(),
				'word_suggestions'      => array(),
			);
		}

		// Split sentences
		$sentences = preg_split( '/(?<=[.!?])\s+|\n+/', $clean, -1, PREG_SPLIT_NO_EMPTY );
		$valid_sentences = array();
		if ( is_array( $sentences ) ) {
			foreach ( $sentences as $s ) {
				$trimmed = trim( $s );
				if ( strlen( $trimmed ) > 3 && preg_match( '/[a-zA-Z]/', $trimmed ) ) {
					$valid_sentences[] = $trimmed;
				}
			}
		}

		$sentence_count = max( 1, count( $valid_sentences ) );

		// Split words
		$words = preg_split( '/\s+/', $clean, -1, PREG_SPLIT_NO_EMPTY );
		$valid_words = array();
		if ( is_array( $words ) ) {
			foreach ( $words as $w ) {
				if ( preg_match( '/[a-zA-Z0-9]/', $w ) ) {
					$valid_words[] = $w;
				}
			}
		}

		$word_count = max( 1, count( $valid_words ) );

		$total_syllables = 0;
		$complex_words   = 0;

		foreach ( $valid_words as $w ) {
			$clean_w = strtolower( preg_replace( '/[^a-z]/i', '', $w ) );
			$syl     = self::count_syllables( $clean_w );
			$total_syllables += $syl;
			if ( $syl >= 3 && strlen( $clean_w ) > 5 ) {
				$complex_words++;
			}
		}

		$asl = (float) ( $word_count / $sentence_count );
		$asw = (float) ( $total_syllables / $word_count );

		// Standard Flesch Reading Ease formula:
		// 206.835 - (1.015 * ASL) - (84.6 * ASW)
		$flesch = 206.835 - ( 1.015 * $asl ) - ( 84.6 * $asw );
		$flesch = max( 0.0, min( 100.0, round( $flesch, 1 ) ) );

		// Flesch-Kincaid Grade Level formula:
		// 0.39 * ASL + 11.8 * ASW - 15.59
		$grade = ( 0.39 * $asl ) + ( 11.8 * $asw ) - 15.59;
		$grade = max( 1.0, min( 16.0, round( $grade, 1 ) ) );

		// Qualitative label
		if ( $flesch >= 80 ) {
			$label = 'Very Easy & Conversational';
		} elseif ( $flesch >= 60 ) {
			$label = 'Standard / Plain English';
		} elseif ( $flesch >= 50 ) {
			$label = 'Fairly Difficult (High School)';
		} else {
			$label = 'Difficult / Academic';
		}

		// Identify long sentences (> 18 words)
		$long_sentences = array();
		foreach ( $valid_sentences as $sentence ) {
			$s_words = preg_split( '/\s+/', $sentence, -1, PREG_SPLIT_NO_EMPTY );
			$count   = is_array( $s_words ) ? count( $s_words ) : 0;
			if ( $count >= 18 ) {
				$long_sentences[] = array(
					'text'       => $sentence,
					'words'      => $count,
					'suggestion' => esc_html__( 'Break this sentence into 2 shorter clauses to reduce cognitive friction.', 'blogspud-advanced-seo' ),
				);
			}
		}

		// Detect complex words present with simpler alternatives
		$jargon_dict = array(
			'procurement'      => 'buying',
			'responsibilities' => 'duties',
			'consumption'      => 'usage',
			'supervise'        => 'manage',
			'requirements'     => 'qualifications',
			'utilize'          => 'use',
			'subsequently'     => 'then',
			'commence'         => 'start',
			'terminate'        => 'end',
			'assistance'       => 'help',
			'expedite'         => 'speed up',
			'facilitate'       => 'help with',
			'remuneration'     => 'pay',
			'demonstrate'      => 'show',
		);

		$suggestions = array();
		foreach ( $jargon_dict as $complex => $simpler ) {
			if ( preg_match( '/\b' . preg_quote( $complex, '/' ) . '\b/i', $clean ) ) {
				$suggestions[] = array(
					'complex' => $complex,
					'simpler' => $simpler,
				);
			}
		}

		return array(
			'flesch_score'           => $flesch,
			'grade_level'            => $grade,
			'reading_ease_label'     => $label,
			'sentence_count'         => $sentence_count,
			'word_count'             => $word_count,
			'avg_words_per_sentence' => round( $asl, 1 ),
			'complex_words_count'    => $complex_words,
			'reading_time_sec'       => (int) round( ( $word_count / 200 ) * 60 ),
			'long_sentences'         => $long_sentences,
			'word_suggestions'       => $suggestions,
		);
	}

	/**
	 * Helper to estimate syllable count in an English word.
	 *
	 * @param string $word Word to check.
	 * @return int
	 */
	public static function count_syllables( string $word ): int {
		$w = strtolower( trim( preg_replace( '/[^a-z]/i', '', $word ) ) );
		if ( empty( $w ) ) {
			return 0;
		}
		if ( strlen( $w ) <= 3 ) {
			return 1;
		}

		$w = preg_replace( '/(?:[^laeiouy]|ed|es|e)$/', '', $w );
		$w = preg_replace( '/^y/', '', $w );
		preg_match_all( '/[aeiouy]{1,2}/', $w, $matches );

		return ! empty( $matches[0] ) ? max( 1, count( $matches[0] ) ) : 1;
	}
}
