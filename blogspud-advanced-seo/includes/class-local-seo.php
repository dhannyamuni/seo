<?php
/**
 * Local SEO structured data generator and Business schema.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Local_SEO {

	/**
	 * Build Schema.org LocalBusiness or EmploymentAgency data array.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_local_business_schema(): array {
		$name        = Settings::get( 'local_seo_business_name', 'BlogSpud Media & Careers' );
		$schema_type = Settings::get( 'local_seo_schema_type', 'LocalBusiness' );
		$logo        = Settings::get( 'local_seo_logo', '' );
		$description = Settings::get( 'local_seo_description', 'Leading job board and employment resource hub in Tiruppur textile region.' );
		$street      = Settings::get( 'local_seo_street', '42 Avinashi Road, Near Kumaran Road' );
		$city        = Settings::get( 'local_seo_city', 'Tiruppur' );
		$state       = Settings::get( 'local_seo_state', 'Tamil Nadu' );
		$postal      = Settings::get( 'local_seo_postal', '641602' );
		$country     = Settings::get( 'local_seo_country', 'India' );
		$phone       = Settings::get( 'local_seo_phone', '+91 421 2200000' );
		$email       = Settings::get( 'local_seo_email', 'careers@blogspud.com' );
		$price_range = Settings::get( 'local_seo_price_range', 'Free for Jobseekers' );
		$lat         = (float) Settings::get( 'local_seo_geo_lat', 11.1085 );
		$lng         = (float) Settings::get( 'local_seo_geo_lng', 77.3411 );
		$url         = Settings::get( 'local_seo_website', home_url( '/' ) );

		$allowed_types = array( 'LocalBusiness', 'EmploymentAgency', 'Organization', 'RecruitmentAgency', 'ProfessionalService' );
		if ( ! in_array( $schema_type, $allowed_types, true ) ) {
			$schema_type = 'LocalBusiness';
		}

		$schema = array(
			'@type'      => $schema_type,
			'@id'        => rtrim( $url, '/' ) . '#localbusiness',
			'name'       => sanitize_text_field( $name ),
			'url'        => esc_url_raw( $url ),
			'telephone'  => sanitize_text_field( $phone ),
			'email'      => sanitize_email( $email ),
			'priceRange' => sanitize_text_field( $price_range ),
		);

		if ( ! empty( $description ) ) {
			$schema['description'] = sanitize_text_field( $description );
		}

		if ( ! empty( $logo ) ) {
			$schema['logo'] = array(
				'@type'      => 'ImageObject',
				'@id'        => rtrim( $url, '/' ) . '#logo',
				'url'        => esc_url_raw( $logo ),
				'caption'    => sanitize_text_field( $name ),
			);
			$schema['image'] = esc_url_raw( $logo );
		}

		$schema['address'] = array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => sanitize_text_field( $street ),
			'addressLocality' => sanitize_text_field( $city ),
			'addressRegion'   => sanitize_text_field( $state ),
			'postalCode'      => sanitize_text_field( $postal ),
			'addressCountry'  => sanitize_text_field( $country ),
		);

		if ( $lat !== 0.0 || $lng !== 0.0 ) {
			$schema['geo'] = array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $lat,
				'longitude' => $lng,
			);
		}

		// Opening hours specification.
		$schema['openingHoursSpecification'] = array(
			array(
				'@type'     => 'OpeningHoursSpecification',
				'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' ),
				'opens'     => '09:00',
				'closes'    => '18:00',
			),
		);

		// Social profiles (sameAs).
		$social_profiles = self::get_social_profiles();
		if ( ! empty( $social_profiles ) ) {
			$schema['sameAs'] = $social_profiles;
		}

		return apply_filters( 'blogspud_seo_local_business_schema', $schema );
	}

	/**
	 * Build Organization schema linked to LocalBusiness.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_organization_schema(): array {
		$name = Settings::get( 'local_seo_business_name', 'BlogSpud Media & Careers' );
		$url  = Settings::get( 'local_seo_website', home_url( '/' ) );
		$logo = Settings::get( 'local_seo_logo', '' );
		$phone = Settings::get( 'local_seo_phone', '+91 421 2200000' );
		$email = Settings::get( 'local_seo_email', 'careers@blogspud.com' );

		$org = array(
			'@type' => 'Organization',
			'@id'   => rtrim( $url, '/' ) . '#organization',
			'name'  => sanitize_text_field( $name ),
			'url'   => esc_url_raw( $url ),
		);

		if ( ! empty( $logo ) ) {
			$org['logo'] = array(
				'@type'   => 'ImageObject',
				'@id'     => rtrim( $url, '/' ) . '#logo',
				'url'     => esc_url_raw( $logo ),
				'caption' => sanitize_text_field( $name ),
			);
		}

		if ( ! empty( $phone ) ) {
			$org['telephone'] = sanitize_text_field( $phone );
		}

		if ( ! empty( $email ) ) {
			$org['email'] = sanitize_email( $email );
		}

		$socials = self::get_social_profiles();
		if ( ! empty( $socials ) ) {
			$org['sameAs'] = $socials;
		}

		return apply_filters( 'blogspud_seo_organization_schema', $org );
	}

	/**
	 * Retrieve array of sanitized social profile URLs.
	 *
	 * @return array<int, string>
	 */
	public static function get_social_profiles(): array {
		$profiles = Settings::get( 'local_seo_social_profiles', array() );
		if ( is_string( $profiles ) ) {
			$lines = explode( "\n", str_replace( "\r", "", $profiles ) );
			$profiles = array_filter( array_map( 'trim', $lines ) );
		}

		if ( ! is_array( $profiles ) ) {
			return array();
		}

		$valid = array();
		foreach ( $profiles as $url ) {
			$clean = esc_url_raw( trim( (string) $url ) );
			if ( ! empty( $clean ) && filter_var( $clean, FILTER_VALIDATE_URL ) ) {
				$valid[] = $clean;
			}
		}

		return array_values( array_unique( $valid ) );
	}

	/**
	 * Generate formatted JSON-LD string ready for output.
	 *
	 * @return string
	 */
	public static function get_json_ld_string(): string {
		$schema = self::get_local_business_schema();
		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				$schema,
				self::get_organization_schema(),
			),
		);

		return wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
	}
}

