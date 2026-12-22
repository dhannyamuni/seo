<?php
/**
 * Employer Profile Schema.org Generator (Organization, LocalBusiness, HiringOrganization).
 *
 * Generates rich, authentic structured data for company profiles, textile mills, and employers
 * registered in Superio / WP Job Board Pro without fabricating missing data.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Employer_Schema {

	/**
	 * Generate complete Schema.org Organization structured data for an Employer profile.
	 * Strictly avoids fabricating missing information.
	 *
	 * @param int $post_id Employer post ID.
	 * @return array<string, mixed>
	 */
	public static function generate_employer_schema( int $post_id ): array {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return array();
		}

		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return array();
		}

		$permalink = get_permalink( $post_id );

		// 1. Company Name & Legal Identity.
		$company_name = trim( sanitize_text_field( $post->post_title ) );
		if ( empty( $company_name ) ) {
			return array();
		}

		$legal_name = get_post_meta( $post_id, '_employer_legal_name', true );
		if ( empty( $legal_name ) ) {
			$legal_name = $company_name;
		}

		// 2. Company Logo & Featured Media.
		$logo_url = '';
		$thumb_id = get_post_thumbnail_id( $post_id );
		if ( $thumb_id ) {
			$img = wp_get_attachment_image_src( $thumb_id, 'full' );
			if ( $img && ! empty( $img[0] ) ) {
				$logo_url = esc_url_raw( $img[0] );
			}
		}

		if ( empty( $logo_url ) ) {
			foreach ( array( '_employer_logo', 'employer_logo', '_company_logo' ) as $k ) {
				$val = get_post_meta( $post_id, $k, true );
				if ( ! empty( $val ) ) {
					if ( is_numeric( $val ) ) {
						$src = wp_get_attachment_image_url( (int) $val, 'full' );
						if ( $src ) {
							$logo_url = esc_url_raw( $src );
							break;
						}
					} elseif ( is_string( $val ) && filter_var( $val, FILTER_VALIDATE_URL ) ) {
						$logo_url = esc_url_raw( $val );
						break;
					}
				}
			}
		}

		// 3. Official Website (Do not invent; fallback to profile URL).
		$website = get_post_meta( $post_id, '_employer_website', true );
		if ( empty( $website ) ) {
			$website = get_post_meta( $post_id, 'website', true );
		}
		$official_url = ( ! empty( $website ) && filter_var( $website, FILTER_VALIDATE_URL ) ) ? esc_url_raw( $website ) : esc_url_raw( $permalink );

		// 4. Contact Details (Strictly omit if not provided).
		$phone = get_post_meta( $post_id, '_employer_phone', true ) ?: get_post_meta( $post_id, 'phone', true );

		// 5. Address Details (Strictly omit if not provided).
		$raw_address = get_post_meta( $post_id, '_employer_address', true ) ?: get_post_meta( $post_id, 'address', true );

		// 6. Coordinates (Strictly omit if not provided; NO hardcoded fallback coordinates).
		$lat = get_post_meta( $post_id, '_employer_latitude', true );
		$lng = get_post_meta( $post_id, '_employer_longitude', true );

		// 7. Description.
		$description = wp_strip_all_tags( $post->post_excerpt );
		if ( empty( $description ) && ! empty( $post->post_content ) ) {
			$description = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 40, '...' );
		}

		// Assemble Schema.org entity.
		$schema = array(
			'@type' => 'Organization',
			'@id'   => rtrim( $permalink, '/' ) . '#organization',
			'name'  => $company_name,
			'url'   => $official_url,
		);

		if ( ! empty( $legal_name ) && $legal_name !== $company_name ) {
			$schema['legalName'] = sanitize_text_field( $legal_name );
		}

		if ( ! empty( $logo_url ) ) {
			$schema['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo_url,
			);
			$schema['image'] = $logo_url;
		}

		if ( ! empty( $description ) ) {
			$schema['description'] = sanitize_text_field( $description );
		}

		// Only include telephone if actually set by employer.
		if ( ! empty( $phone ) && is_string( $phone ) ) {
			$schema['telephone'] = sanitize_text_field( trim( $phone ) );
		}

		// Only include address if legitimately present.
		if ( ! empty( $raw_address ) && is_string( $raw_address ) ) {
			$clean_loc = SEO_Meta::clean_location_string( $raw_address );
			$postal_addr = array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => sanitize_text_field( $raw_address ),
				'addressLocality' => $clean_loc,
				'addressRegion'   => 'Tamil Nadu',
				'addressCountry'  => 'IN',
			);

			$postal_code = get_post_meta( $post_id, '_employer_postcode', true ) ?: get_post_meta( $post_id, 'postcode', true );
			if ( ! empty( $postal_code ) ) {
				$postal_addr['postalCode'] = sanitize_text_field( $postal_code );
			}

			$schema['address'] = $postal_addr;
		}

		// Only include geo coordinates if legitimately present.
		if ( is_numeric( $lat ) && is_numeric( $lng ) && ( (float) $lat !== 0.0 ) ) {
			$schema['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $lat,
				'longitude' => (float) $lng,
			);
		}

		// Social profiles (sameAs).
		$same_as = array();
		$social_keys = array( '_employer_facebook', '_employer_twitter', '_employer_linkedin', '_employer_instagram', '_employer_youtube', 'facebook', 'twitter', 'linkedin' );
		foreach ( $social_keys as $sk ) {
			$sval = get_post_meta( $post_id, $sk, true );
			if ( ! empty( $sval ) && filter_var( $sval, FILTER_VALIDATE_URL ) ) {
				$same_as[] = esc_url_raw( $sval );
			}
		}

		if ( ! empty( $same_as ) ) {
			$schema['sameAs'] = array_values( array_unique( $same_as ) );
		}

		// Founding Date (ONLY if present).
		$founded = get_post_meta( $post_id, '_employer_founded_date', true );
		if ( ! empty( $founded ) && is_string( $founded ) ) {
			$schema['foundingDate'] = sanitize_text_field( trim( $founded ) );
		}

		// Team size (ONLY if present).
		$team_size = get_post_meta( $post_id, '_employer_team_size', true );
		if ( ! empty( $team_size ) && is_string( $team_size ) ) {
			$schema['numberOfEmployees'] = array(
				'@type' => 'QuantitativeValue',
				'name'  => sanitize_text_field( trim( $team_size ) ),
			);
		}

		return apply_filters( 'blogspud_seo_employer_schema', $schema, $post_id );
	}
}
