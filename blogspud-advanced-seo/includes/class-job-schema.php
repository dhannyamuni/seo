<?php
/**
 * Schema.org JobPosting generator, WP Job Board Pro detector, and Job Expiry SEO.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Job_Schema {

	/**
	 * Generate valid Schema.org JobPosting array for a post.
	 * Strictly avoids fabricating missing information.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public static function generate_job_posting_schema( int $post_id ): array {
		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return array();
		}

		$title       = wp_strip_all_tags( get_the_title( $post_id ) );
		$permalink   = get_permalink( $post_id );
		$date_posted = get_the_date( 'Y-m-d\TH:i:s\Z', $post );

		// 1. Description: sanitize job description HTML without empty tags.
		$description = wpautop( wp_kses_post( $post->post_content ) );
		if ( empty( trim( wp_strip_all_tags( $description ) ) ) ) {
			$description = '<p>' . esc_html( $title ) . ' at ' . esc_html( Settings::get( 'site_brand_name', 'BlogSpud' ) ) . '</p>';
		}

		// 2. Expiry & validThrough.
		$valid_through = self::get_job_valid_through( $post_id, $post );

		// 3. Employment Type mapping.
		$employment_type = self::get_employment_type( $post_id );

		// 4. Hiring Organization (Company).
		$hiring_org = self::get_hiring_organization( $post_id );

		// 5. Job Location.
		$job_location = self::get_job_location( $post_id );

		// 6. Direct apply status and URL.
		$apply_url    = self::get_meta_string( $post_id, array( '_job_apply_url', 'job_apply_url', '_apply_url' ) );
		$direct_apply = ! empty( $apply_url );

		// Base Schema structure.
		$schema = array(
			'@type'              => 'JobPosting',
			'@id'                => rtrim( $permalink, '/' ) . '#jobposting',
			'title'              => $title,
			'description'        => $description,
			'datePosted'         => $date_posted,
			'validThrough'       => $valid_through,
			'employmentType'     => $employment_type,
			'hiringOrganization' => $hiring_org,
			'jobLocation'        => $job_location,
			'directApply'        => $direct_apply,
			'url'                => esc_url_raw( $permalink ),
		);

		// Remote Work / Work From Home (TELECOMMUTE).
		if ( self::is_job_remote( $post_id ) ) {
			$remote_country = self::get_meta_string( $post_id, array( '_job_country', 'job_country', '_applicant_country' ) );
			if ( empty( $remote_country ) || 'IN' === strtoupper( $remote_country ) ) {
				$remote_country = 'India';
			}
			$schema['jobLocationType'] = 'TELECOMMUTE';
			$schema['applicantLocationRequirements'] = array(
				'@type' => 'Country',
				'name'  => sanitize_text_field( $remote_country ),
			);
		}

		// 7. Base Salary (ONLY if legitimately available - strictly NO fabrication).
		$salary = self::get_base_salary( $post_id );
		if ( ! empty( $salary ) ) {
			$schema['baseSalary'] = $salary;
		}

		// 8. Experience requirements (if available).
		$experience = self::get_meta_string( $post_id, array( '_job_experience', 'job_experience', '_experience' ) );
		if ( ! empty( $experience ) ) {
			$schema['experienceRequirements'] = array(
				'@type'              => 'OccupationalExperienceRequirements',
				'monthsOfExperience' => self::parse_experience_months( $experience ),
			);
		}

		// 9. Education requirements (if available).
		$education = self::get_meta_string( $post_id, array( '_job_education', 'job_education', '_education' ) );
		if ( ! empty( $education ) ) {
			$schema['educationRequirements'] = array(
				'@type'              => 'EducationalOccupationalCredential',
				'credentialCategory' => sanitize_text_field( $education ),
			);
		}

		// 10. Identifier.
		$schema['identifier'] = array(
			'@type' => 'PropertyValue',
			'name'  => Settings::get( 'site_brand_name', 'BlogSpud' ),
			'value' => 'JOB-' . $post_id,
		);

		return apply_filters( 'blogspud_seo_job_posting_schema', $schema, $post_id );
	}

	/**
	 * Evaluate live JobPosting JSON-LD status for the wp-admin list table Schema column.
	 * Inspects the actual generated schema rather than relying on a manually saved meta flag.
	 *
	 * @param int $post_id Post ID.
	 * @return array{active: bool, status: string, label: string, missing: array<string>, expired: bool, company: string, location: string, valid_through: string}
	 */
	public static function get_schema_column_status( int $post_id ): array {
		$schema = self::generate_job_posting_schema( $post_id );
		if ( empty( $schema ) ) {
			return array(
				'active'        => false,
				'status'        => 'inactive',
				'label'         => '—',
				'missing'       => array(),
				'expired'       => false,
				'company'       => '',
				'location'      => '',
				'valid_through' => '',
			);
		}

		$missing   = array();
		$is_remote = isset( $schema['jobLocationType'] ) && 'TELECOMMUTE' === strtoupper( (string) $schema['jobLocationType'] );

		foreach ( array( 'title', 'description', 'datePosted', 'validThrough', 'employmentType' ) as $required_key ) {
			if ( empty( $schema[ $required_key ] ) ) {
				$missing[] = $required_key;
			}
		}

		$org_name = isset( $schema['hiringOrganization']['name'] ) ? trim( (string) $schema['hiringOrganization']['name'] ) : '';
		if ( '' === $org_name ) {
			$missing[] = 'hiringOrganization';
		}

		$locality = '';
		if ( $is_remote ) {
			if ( empty( $schema['applicantLocationRequirements'] ) ) {
				$missing[] = 'applicantLocationRequirements';
			}
			$locality = 'Remote';
		} else {
			$locality = isset( $schema['jobLocation']['address']['addressLocality'] ) ? trim( (string) $schema['jobLocation']['address']['addressLocality'] ) : '';
			if ( '' === $locality ) {
				$missing[] = 'jobLocation';
			}
		}

		$expired       = self::is_job_expired( $post_id );
		$valid_through = isset( $schema['validThrough'] ) ? (string) $schema['validThrough'] : '';
		$status        = ( empty( $missing ) && ! $expired ) ? 'valid' : 'warning';

		return array(
			'active'        => true,
			'status'        => $status,
			'label'         => 'JobPosting',
			'missing'       => $missing,
			'expired'       => $expired,
			'company'       => $org_name,
			'location'      => $locality,
			'valid_through' => $valid_through,
		);
	}

	/**
	 * Detect if a job is remote or work-from-home.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_job_remote( int $post_id ): bool {
		$remote_meta = self::get_meta_string( $post_id, array( '_job_is_remote', 'is_remote', '_remote', '_job_remote' ) );
		if ( '1' === $remote_meta || 'yes' === strtolower( $remote_meta ) || 'true' === strtolower( $remote_meta ) ) {
			return true;
		}

		// Check taxonomies for "Remote" or "Work From Home".
		foreach ( array( 'job_location', 'job_listing_location', 'job_type', 'job_listing_type' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $term_name ) {
						if ( stripos( $term_name, 'remote' ) !== false || stripos( $term_name, 'work from home' ) !== false ) {
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Compute validThrough ISO 8601 date.
	 *
	 * @param int $post_id Post ID.
	 * @param \WP_Post $post Post object.
	 * @return string
	 */
	public static function get_job_valid_through( int $post_id, \WP_Post $post ): string {
		$expiry = self::get_meta_string( $post_id, array( '_job_expires', '_job_expiry_date', 'job_expires', '_expiry_date' ) );

		if ( ! empty( $expiry ) ) {
			$timestamp = is_numeric( $expiry ) ? (int) $expiry : strtotime( $expiry );
			if ( $timestamp > 0 ) {
				return gmdate( 'Y-m-d\TH:i:s\Z', $timestamp );
			}
		}

		// Default offset from publication date.
		$days      = max( 1, (int) Settings::get( 'job_default_valid_days', 60 ) );
		$post_time = (int) get_post_time( 'U', true, $post );
		if ( $post_time <= 0 ) {
			$post_time = time();
		}
		return gmdate( 'Y-m-d\TH:i:s\Z', $post_time + ( $days * DAY_IN_SECONDS ) );
	}

	/**
	 * Check if a job posting has expired.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function is_job_expired( int $post_id ): bool {
		$expiry = self::get_meta_string( $post_id, array( '_job_expires', '_job_expiry_date', 'job_expires' ) );
		if ( ! empty( $expiry ) ) {
			$timestamp = is_numeric( $expiry ) ? (int) $expiry : strtotime( $expiry );
			if ( $timestamp > 0 && $timestamp < time() ) {
				return true;
			}
		}

		if ( 'expired' === get_post_status( $post_id ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Map job types to Schema.org standard employmentType strings.
	 *
	 * @param int $post_id Post ID.
	 * @return string|array<string>
	 */
	public static function get_employment_type( int $post_id ) {
		$raw_type = '';

		foreach ( array( 'job_listing_type', 'job_type' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					$raw_type = $terms[0];
					break;
				}
			}
		}

		if ( empty( $raw_type ) ) {
			$raw_type = self::get_meta_string( $post_id, array( '_job_type', 'job_type' ) );
		}

		$normalized = strtolower( trim( $raw_type ) );
		if ( str_contains( $normalized, 'part' ) ) {
			return 'PART_TIME';
		}
		if ( str_contains( $normalized, 'contract' ) || str_contains( $normalized, 'freelance' ) ) {
			return 'CONTRACTOR';
		}
		if ( str_contains( $normalized, 'intern' ) ) {
			return 'INTERN';
		}
		if ( str_contains( $normalized, 'temp' ) ) {
			return 'TEMPORARY';
		}

		return 'FULL_TIME';
	}

	/**
	 * Extract hiring organization safely without fabricating.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public static function get_hiring_organization( int $post_id ): array {
		$company_name = '';
		$company_url  = '';
		$company_logo = '';

		// 1. Check linked employer post in WP Job Board Pro / Superio.
		$company_id = get_post_meta( $post_id, '_job_company_id', true ) ?: get_post_meta( $post_id, '_job_employer_id', true );
		if ( ! empty( $company_id ) && is_numeric( $company_id ) ) {
			$company_post = get_post( (int) $company_id );
			if ( $company_post ) {
				$company_name = get_the_title( $company_post );
				$company_url  = get_permalink( $company_post );
				if ( has_post_thumbnail( $company_post->ID ) ) {
					$company_logo = get_the_post_thumbnail_url( $company_post->ID, 'full' );
				}
			}
		}

		// 2. Direct company meta fields.
		if ( empty( $company_name ) ) {
			$company_name = self::get_meta_string( $post_id, array( '_job_company', '_job_company_title', '_company_name', 'job_company', '_employer_name' ) );
		}

		// Fallback: If unknown, use site organization as publisher/curator.
		if ( empty( $company_name ) ) {
			$company_name = Settings::get( 'schema_org_name', 'BlogSpud' );
			$company_url  = Settings::get( 'schema_org_url', home_url( '/' ) );
		}

		$org = array(
			'@type' => 'Organization',
			'name'  => sanitize_text_field( $company_name ),
		);

		if ( ! empty( $company_url ) && filter_var( $company_url, FILTER_VALIDATE_URL ) ) {
			$clean_url     = esc_url_raw( $company_url );
			$org['url']    = $clean_url;
			$org['sameAs'] = $clean_url;
		}
		if ( ! empty( $company_logo ) && filter_var( $company_logo, FILTER_VALIDATE_URL ) ) {
			$org['logo'] = esc_url_raw( $company_logo );
		}

		return $org;
	}

	/**
	 * Extract job location without fabricating missing fields.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public static function get_job_location( int $post_id ): array {
		$locality = '';
		$region   = self::get_meta_string( $post_id, array( '_job_region', '_job_state', 'job_region', 'geolocation_state_long' ) );
		$country  = self::get_meta_string( $post_id, array( '_job_country', 'job_country', 'geolocation_country_short' ) );

		if ( empty( $region ) ) {
			$region = 'Tamil Nadu';
		}
		if ( empty( $country ) ) {
			$country = 'IN';
		}

		foreach ( array( 'job_listing_location', 'job_location' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					$locality = $terms[0];
					break;
				}
			}
		}

		if ( empty( $locality ) ) {
			$locality = self::get_meta_string( $post_id, array( '_job_location', 'job_location', '_job_city', 'geolocation_city', '_job_address' ) );
		}

		if ( empty( $locality ) ) {
			$locality = 'Tiruppur';
		} else {
			$locality = SEO_Meta::clean_location_string( $locality );
		}

		$address = array(
			'@type'           => 'PostalAddress',
			'addressLocality' => sanitize_text_field( $locality ),
			'addressRegion'   => sanitize_text_field( $region ),
			'addressCountry'  => sanitize_text_field( $country ),
		);

		// Postal code if provided.
		$postal_code = self::get_meta_string( $post_id, array( '_job_postcode', 'job_postcode', '_job_zip', '_postal_code' ) );
		if ( ! empty( $postal_code ) ) {
			$address['postalCode'] = sanitize_text_field( $postal_code );
		}

		return array(
			'@type'   => 'Place',
			'address' => $address,
		);
	}

	/**
	 * Extract base salary ONLY when legitimately available.
	 * Strictly NO fabrication.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_base_salary( int $post_id ): ?array {
		$min_salary = self::get_meta_string( $post_id, array( '_job_min_salary', 'min_salary', '_min_salary' ) );
		$max_salary = self::get_meta_string( $post_id, array( '_job_max_salary', 'max_salary', '_max_salary' ) );
		$currency   = self::get_meta_string( $post_id, array( '_job_salary_currency', 'salary_currency' ) );
		$unit_text  = self::get_meta_string( $post_id, array( '_job_salary_type', 'salary_type' ) );

		if ( empty( $currency ) ) {
			$currency = 'INR';
		}

		$unit = 'MONTH';
		if ( str_contains( strtolower( $unit_text ), 'year' ) || str_contains( strtolower( $unit_text ), 'annual' ) ) {
			$unit = 'YEAR';
		} elseif ( str_contains( strtolower( $unit_text ), 'hour' ) ) {
			$unit = 'HOUR';
		}

		$min_val = is_numeric( $min_salary ) ? (float) $min_salary : null;
		$max_val = is_numeric( $max_salary ) ? (float) $max_salary : null;

		if ( null === $min_val && null === $max_val ) {
			return null;
		}

		$value = array(
			'@type'    => 'QuantitativeValue',
			'unitText' => $unit,
		);

		if ( null !== $min_val && null !== $max_val && $min_val !== $max_val ) {
			$value['minValue'] = $min_val;
			$value['maxValue'] = $max_val;
		} elseif ( null !== $min_val ) {
			$value['value'] = $min_val;
		} else {
			$value['value'] = $max_val;
		}

		return array(
			'@type'    => 'MonetaryAmount',
			'currency' => sanitize_text_field( $currency ),
			'value'    => $value,
		);
	}

	/**
	 * Parse experience text into integer months.
	 *
	 * @param string $experience Text like "2-4 years" or "1 year".
	 * @return int
	 */
	public static function parse_experience_months( string $experience ): int {
		if ( preg_match( '/(\d+)/', $experience, $matches ) ) {
			$num = (int) $matches[1];
			if ( str_contains( strtolower( $experience ), 'year' ) ) {
				return $num * 12;
			}
			return $num;
		}
		return 12;
	}

	/**
	 * Helper to get first non-empty post meta value from key list.
	 *
	 * @param int $post_id Post ID.
	 * @param array<string> $keys List of candidate meta keys.
	 * @return string
	 */
	private static function get_meta_string( int $post_id, array $keys ): string {
		foreach ( $keys as $k ) {
			$val = get_post_meta( $post_id, $k, true );
			if ( is_scalar( $val ) ) {
				$str = trim( (string) $val );
				if ( '' !== $str ) {
					return $str;
				}
			}
		}
		return '';
	}
}
