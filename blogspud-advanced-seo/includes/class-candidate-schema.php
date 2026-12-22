<?php
/**
 * Candidate & Professional Profile Schema.org Generator (Person, ProfilePage, Occupation).
 *
 * Generates rich, privacy-compliant structured data for job seekers and textile professionals
 * registered in Superio / WP Job Board Pro on BlogSpud.
 *
 * PRIVACY GUARANTEE: Never exposes private user contact details (personal telephone, personal email)
 * in publicly crawlable JSON-LD.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Candidate_Schema {

	/**
	 * Generate complete Schema.org Person & ProfilePage structured data for a Candidate profile.
	 * Protects personal private contact details from public web scrapers.
	 *
	 * @param int $post_id Candidate post ID.
	 * @return array<string, mixed>
	 */
	public static function generate_candidate_schema( int $post_id ): array {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return array();
		}

		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return array();
		}

		$permalink = get_permalink( $post_id );

		// 1. Candidate Full Name & Professional Title.
		$candidate_name = trim( sanitize_text_field( $post->post_title ) );
		if ( empty( $candidate_name ) ) {
			return array();
		}

		$job_title = get_post_meta( $post_id, '_candidate_title', true ) ?:
		             get_post_meta( $post_id, 'candidate_title', true ) ?:
		             get_post_meta( $post_id, '_candidate_job_title', true );

		// 2. Profile Photo / Avatar.
		$photo_url = '';
		$thumb_id  = get_post_thumbnail_id( $post_id );
		if ( $thumb_id ) {
			$img = wp_get_attachment_image_src( $thumb_id, 'full' );
			if ( $img && ! empty( $img[0] ) ) {
				$photo_url = esc_url_raw( $img[0] );
			}
		}

		if ( empty( $photo_url ) ) {
			foreach ( array( '_candidate_avatar', 'candidate_avatar', '_candidate_photo', 'avatar' ) as $k ) {
				$val = get_post_meta( $post_id, $k, true );
				if ( ! empty( $val ) ) {
					if ( is_numeric( $val ) ) {
						$src = wp_get_attachment_image_url( (int) $val, 'full' );
						if ( $src ) {
							$photo_url = esc_url_raw( $src );
							break;
						}
					} elseif ( is_string( $val ) && filter_var( $val, FILTER_VALIDATE_URL ) ) {
						$photo_url = esc_url_raw( $val );
						break;
					}
				}
			}
		}

		// 3. Location (City / Region only; omit exact street address to protect personal home privacy).
		$raw_address = get_post_meta( $post_id, '_candidate_address', true ) ?:
		               get_post_meta( $post_id, 'candidate_address', true ) ?:
		               get_post_meta( $post_id, 'address', true );

		$clean_locality = ! empty( $raw_address ) ? SEO_Meta::clean_location_string( (string) $raw_address ) : '';

		// 4. Skills & Competencies.
		$skills = self::get_candidate_skills( $post_id );

		// 5. Bio / Description.
		$desc = ! empty( $post->post_excerpt ) ? wp_strip_all_tags( $post->post_excerpt ) : '';
		if ( empty( $desc ) && ! empty( $post->post_content ) ) {
			$desc = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 40, '...' );
		}

		// 6. Professional Socials / Portfolios (LinkedIn, GitHub, Portfolio).
		$same_as = array();
		$social_keys = array( '_candidate_linkedin', '_candidate_twitter', '_candidate_github', 'linkedin', '_candidate_portfolio' );
		foreach ( $social_keys as $sk ) {
			$sval = get_post_meta( $post_id, $sk, true );
			if ( ! empty( $sval ) && filter_var( $sval, FILTER_VALIDATE_URL ) ) {
				$same_as[] = esc_url_raw( $sval );
			}
		}

		// Assemble Schema.org Person & ProfilePage graph without exposing personal phone or email.
		$person = array(
			'@type' => 'Person',
			'@id'   => rtrim( $permalink, '/' ) . '#person',
			'name'  => $candidate_name,
			'url'   => esc_url_raw( $permalink ),
		);

		if ( ! empty( $job_title ) ) {
			$person['jobTitle'] = sanitize_text_field( $job_title );
		}
		if ( ! empty( $photo_url ) ) {
			$person['image'] = $photo_url;
		}
		if ( ! empty( $desc ) ) {
			$person['description'] = sanitize_text_field( $desc );
		}
		if ( ! empty( $clean_locality ) ) {
			$person['address'] = array(
				'@type'           => 'PostalAddress',
				'addressLocality' => $clean_locality,
				'addressRegion'   => 'Tamil Nadu',
				'addressCountry'  => 'IN',
			);
		}
		if ( ! empty( $skills ) ) {
			$person['knowsAbout'] = $skills;
		}
		if ( ! empty( $same_as ) ) {
			$person['sameAs'] = array_values( array_unique( $same_as ) );
		}

		// Experience / Education credentials.
		$education = get_post_meta( $post_id, '_candidate_qualification', true ) ?: get_post_meta( $post_id, 'qualification', true );
		if ( ! empty( $education ) && is_string( $education ) ) {
			$person['alumniOf'] = sanitize_text_field( trim( $education ) );
		}

		$schema = array(
			'@type'       => 'ProfilePage',
			'@id'         => rtrim( $permalink, '/' ) . '#profilepage',
			'url'         => esc_url_raw( $permalink ),
			'name'        => sprintf( '%s%s', $candidate_name, ! empty( $job_title ) ? ' - ' . $job_title : '' ),
			'mainEntity'  => $person,
		);

		if ( ! empty( $desc ) ) {
			$schema['description'] = sanitize_text_field( $desc );
		}

		return apply_filters( 'blogspud_seo_candidate_schema', $schema, $post_id );
	}

	/**
	 * Extract candidate skills from taxonomy or custom fields.
	 *
	 * @param int $post_id Candidate post ID.
	 * @return array<string>
	 */
	public static function get_candidate_skills( int $post_id ): array {
		$skills = array();

		foreach ( array( 'candidate_skill', 'candidate_skills', 'job_listing_tag', 'skill' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					$skills = array_merge( $skills, $terms );
				}
			}
		}

		if ( empty( $skills ) ) {
			$meta_skills = get_post_meta( $post_id, '_candidate_skills', true ) ?: get_post_meta( $post_id, 'skills', true );
			if ( is_array( $meta_skills ) ) {
				$skills = $meta_skills;
			} elseif ( is_string( $meta_skills ) && ! empty( $meta_skills ) ) {
				$skills = array_map( 'trim', explode( ',', $meta_skills ) );
			}
		}

		return array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $skills ) ) ) );
	}
}
