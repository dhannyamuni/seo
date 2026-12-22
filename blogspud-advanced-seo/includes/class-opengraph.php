<?php
/**
 * Open Graph and Twitter/X Cards meta tags generator.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class OpenGraph {

	/**
	 * Register head action hook.
	 */
	public function init(): void {
		if ( ! Settings::get( 'og_enabled', 1 ) ) {
			return;
		}

		// Only output social meta if not suppressed by compatibility mode.
		if ( Conflict_Detector::should_output_social_meta() ) {
			add_action( 'wp_head', array( $this, 'output_social_meta' ), 5 );
		}
	}

	/**
	 * Output Open Graph and Twitter meta tags.
	 */
	public function output_social_meta(): void {
		// Do not output social tags on 404 or internal search pages.
		if ( is_404() || is_search() || SEO_Meta::is_superio_private_page() ) {
			return;
		}

		$seo_meta  = new SEO_Meta();
		$title     = $seo_meta->get_document_title();
		$desc      = $seo_meta->get_meta_description();
		$url       = $seo_meta->get_canonical_url();
		$site_name = Settings::get( 'site_brand_name', 'BlogSpud' );
		$card_type = Settings::get( 'twitter_card_type', 'summary_large_image' );
		$handle    = Settings::get( 'twitter_site_handle', '@BlogSpudJobs' );

		// Determine image.
		$image = $this->get_social_image();

		// Determine og:type.
		$og_type = ( is_singular() && ! is_front_page() ) ? 'article' : 'website';

		echo "\n<!-- Open Graph & Social Cards -->\n";
		printf( "<meta property=\"og:locale\" content=\"%s\" />\n", esc_attr( get_locale() ) );
		printf( "<meta property=\"og:type\" content=\"%s\" />\n", esc_attr( $og_type ) );
		printf( "<meta property=\"og:title\" content=\"%s\" />\n", esc_attr( $title ) );

		if ( ! empty( $desc ) ) {
			printf( "<meta property=\"og:description\" content=\"%s\" />\n", esc_attr( $desc ) );
		}
		if ( ! empty( $url ) ) {
			printf( "<meta property=\"og:url\" content=\"%s\" />\n", esc_url( $url ) );
		}
		printf( "<meta property=\"og:site_name\" content=\"%s\" />\n", esc_attr( $site_name ) );

		if ( ! empty( $image ) ) {
			printf( "<meta property=\"og:image\" content=\"%s\" />\n", esc_url( $image ) );
			printf( "<meta property=\"og:image:secure_url\" content=\"%s\" />\n", esc_url( $image ) );
		}

		// Twitter Cards.
		printf( "<meta name=\"twitter:card\" content=\"%s\" />\n", esc_attr( $card_type ) );
		if ( ! empty( $handle ) ) {
			printf( "<meta name=\"twitter:site\" content=\"%s\" />\n", esc_attr( $handle ) );
		}
		printf( "<meta name=\"twitter:title\" content=\"%s\" />\n", esc_attr( $title ) );
		if ( ! empty( $desc ) ) {
			printf( "<meta name=\"twitter:description\" content=\"%s\" />\n", esc_attr( $desc ) );
		}
		if ( ! empty( $image ) ) {
			printf( "<meta name=\"twitter:image\" content=\"%s\" />\n", esc_url( $image ) );
		}
		echo "<!-- /Open Graph & Social Cards -->\n\n";
	}

	/**
	 * Resolve most relevant social share image.
	 *
	 * @return string
	 */
	public function get_social_image(): string {
		if ( is_singular() ) {
			$post_id = get_queried_object_id();

			// 1. Check custom social image override.
			$custom_img = get_post_meta( $post_id, '_blogspud_seo_og_image', true );
			if ( ! empty( $custom_img ) && filter_var( $custom_img, FILTER_VALIDATE_URL ) ) {
				return esc_url_raw( $custom_img );
			}

			// 2. Featured Image / Post thumbnail.
			if ( has_post_thumbnail( $post_id ) ) {
				$img_url = get_the_post_thumbnail_url( $post_id, 'large' );
				if ( $img_url ) {
					return esc_url_raw( $img_url );
				}
			}

			// 3. For jobs: check employer logo.
			$company_id = get_post_meta( $post_id, '_job_company_id', true ) ?: get_post_meta( $post_id, '_job_employer_id', true );
			if ( ! empty( $company_id ) && has_post_thumbnail( (int) $company_id ) ) {
				$logo_url = get_the_post_thumbnail_url( (int) $company_id, 'full' );
				if ( $logo_url ) {
					return esc_url_raw( $logo_url );
				}
			}
		} elseif ( is_tax() || is_category() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				// Superio / WP Job Board Pro category thumbnail meta keys.
				foreach ( array( '_thumbnail_id', 'thumbnail_id', 'image', '_image_id' ) as $k ) {
					$img_val = get_term_meta( $term->term_id, $k, true );
					if ( is_numeric( $img_val ) && $img_val > 0 ) {
						$src = wp_get_attachment_image_url( (int) $img_val, 'large' );
						if ( $src ) {
							return esc_url_raw( $src );
						}
					} elseif ( is_string( $img_val ) && filter_var( $img_val, FILTER_VALIDATE_URL ) ) {
						return esc_url_raw( $img_val );
					}
				}
			}
		}

		// 4. Default fallback image from settings.
		return esc_url_raw( Settings::get( 'og_default_image', '' ) );
	}
}
