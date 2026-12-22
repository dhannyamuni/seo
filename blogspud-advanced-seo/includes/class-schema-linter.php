<?php
/**
 * Built-in JSON-LD Schema Linter & Google Rich Results (URL Inspection API) Validator.
 *
 * Validates raw JSON-LD or HTML <script type="application/ld+json"> blocks locally
 * against Schema.org and Google for Jobs / Rich Results rules, and optionally pings
 * the official Google Search Console URL Inspection API to check indexed rich results.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Schema_Linter {

	/**
	 * Official Google Search Console URL Inspection API endpoint.
	 */
	public const GOOGLE_INSPECTION_ENDPOINT = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';

	/**
	 * Google Rich Results Test web UI base URL.
	 */
	public const GOOGLE_RICH_RESULTS_TEST_URL = 'https://search.google.com/test/rich-results';

	/**
	 * Build a direct Google Rich Results Test web URL for interactive live testing.
	 *
	 * @param string $url Target page URL.
	 * @return string
	 */
	public static function get_rich_results_test_url( string $url ): string {
		$clean = esc_url_raw( trim( $url ) );
		if ( empty( $clean ) ) {
			return self::GOOGLE_RICH_RESULTS_TEST_URL;
		}
		return add_query_arg( 'url', $clean, self::GOOGLE_RICH_RESULTS_TEST_URL );
	}

	/**
	 * Extract JSON-LD blocks from raw HTML or return input directly when raw JSON is provided.
	 *
	 * @param string $input Raw JSON-LD string or HTML document.
	 * @return array<int, string>
	 */
	public static function extract_json_ld_blocks( string $input ): array {
		$trimmed = trim( $input );
		if ( '' === $trimmed ) {
			return array();
		}

		if ( preg_match_all( '/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $trimmed, $matches ) && ! empty( $matches[1] ) ) {
			$blocks = array();
			foreach ( $matches[1] as $block ) {
				$clean_block = trim( html_entity_decode( $block, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				if ( '' !== $clean_block ) {
					$blocks[] = $clean_block;
				}
			}
			return $blocks;
		}

		return array( $trimmed );
	}

	/**
	 * Lint raw JSON-LD or HTML markup containing JSON-LD script tags.
	 *
	 * @param string $raw_input Raw JSON-LD string or HTML snippet.
	 * @return array<string, mixed>
	 */
	public static function lint_json_ld( string $raw_input ): array {
		$blocks         = self::extract_json_ld_blocks( $raw_input );
		$errors         = array();
		$warnings       = array();
		$passed         = array();
		$detected_types = array();
		$entities       = array();
		$formatted      = array();

		if ( empty( $blocks ) ) {
			return array(
				'valid'          => false,
				'score'          => 0,
				'verdict'        => 'FAIL',
				'blocks_found'   => 0,
				'detected_types' => array(),
				'entities'       => array(),
				'errors'         => array(
					array(
						'field'   => '$',
						'entity'  => 'Input',
						'message' => 'No JSON-LD markup found. Paste a valid JSON-LD object or HTML containing <script type="application/ld+json">.',
						'fix'     => 'Include at least one JSON-LD script block with @context and @type.',
					),
				),
				'warnings'       => array(),
				'passed'         => array(),
				'formatted_json' => '',
			);
		}

		$job_posting_count = 0;

		foreach ( $blocks as $block_index => $block_raw ) {
			$label   = count( $blocks ) > 1 ? sprintf( 'Block #%d', $block_index + 1 ) : 'JSON-LD';
			$decoded = json_decode( $block_raw, true );

			if ( JSON_ERROR_NONE !== json_last_error() ) {
				$errors[] = array(
					'field'   => $label,
					'entity'  => $label,
					'message' => sprintf( 'Invalid JSON syntax: %s.', json_last_error_msg() ),
					'fix'     => 'Check for trailing commas, unquoted keys, unescaped quotes, or missing braces.',
				);
				continue;
			}

			if ( ! is_array( $decoded ) ) {
				$errors[] = array(
					'field'   => $label,
					'entity'  => $label,
					'message' => 'Root JSON-LD value must be an object or array of objects.',
					'fix'     => 'Wrap your schema properties inside { "@context": "https://schema.org", ... }.',
				);
				continue;
			}

			$formatted[] = wp_json_encode( $decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$passed[]    = sprintf( '%s: Valid JSON syntax parsed cleanly.', $label );

			// Check top-level @context (for single objects or @graph wrappers).
			$is_assoc = array_keys( $decoded ) !== range( 0, count( $decoded ) - 1 );
			if ( $is_assoc ) {
				$has_context = ! empty( $decoded['@context'] );
				$ctx_str     = is_string( $decoded['@context'] ?? '' ) ? strtolower( $decoded['@context'] ) : '';
				if ( ! $has_context ) {
					$errors[] = array(
						'field'   => '@context',
						'entity'  => $label,
						'message' => 'Missing required "@context" property.',
						'fix'     => 'Add "@context": "https://schema.org" at the root of the JSON-LD object.',
					);
				} elseif ( ! empty( $ctx_str ) && ! str_contains( $ctx_str, 'schema.org' ) ) {
					$warnings[] = array(
						'field'   => '@context',
						'entity'  => $label,
						'message' => sprintf( 'Non-standard @context value "%s".', sanitize_text_field( $decoded['@context'] ) ),
						'fix'     => 'Use "https://schema.org" for Google Rich Results eligibility.',
					);
				} else {
					$passed[] = sprintf( '%s: Valid "@context" references schema.org.', $label );
				}
			}

			// Flatten @graph or array roots into entities.
			$block_entities = array();
			if ( $is_assoc && isset( $decoded['@graph'] ) && is_array( $decoded['@graph'] ) ) {
				foreach ( $decoded['@graph'] as $node ) {
					if ( is_array( $node ) ) {
						$block_entities[] = $node;
					}
				}
			} elseif ( $is_assoc ) {
				$block_entities[] = $decoded;
			} else {
				foreach ( $decoded as $node ) {
					if ( is_array( $node ) ) {
						$block_entities[] = $node;
					}
				}
			}

			if ( empty( $block_entities ) ) {
				$errors[] = array(
					'field'   => '@graph',
					'entity'  => $label,
					'message' => 'No schema entities found inside JSON-LD block.',
					'fix'     => 'Populate @graph or define @type directly on the root object.',
				);
				continue;
			}

			foreach ( $block_entities as $entity ) {
				$raw_type = $entity['@type'] ?? '';
				$types    = is_array( $raw_type ) ? array_values( array_filter( $raw_type, 'is_string' ) ) : ( is_string( $raw_type ) && '' !== $raw_type ? array( $raw_type ) : array() );

				if ( empty( $types ) ) {
					$errors[] = array(
						'field'   => '@type',
						'entity'  => $label,
						'message' => 'Schema entity is missing "@type".',
						'fix'     => 'Specify a valid Schema.org type such as JobPosting, Organization, BreadcrumbList, or Article.',
					);
					continue;
				}

				$primary_type = $types[0];
				$entities[]   = $primary_type;
				foreach ( $types as $t ) {
					if ( ! in_array( $t, $detected_types, true ) ) {
						$detected_types[] = $t;
					}
				}

				if ( in_array( 'JobPosting', $types, true ) ) {
					$job_posting_count++;
					self::validate_job_posting( $entity, $errors, $warnings, $passed );
				} elseif ( in_array( 'LocalBusiness', $types, true ) || in_array( 'Organization', $types, true ) ) {
					self::validate_organization( $entity, $primary_type, $errors, $warnings, $passed );
				} elseif ( in_array( 'BreadcrumbList', $types, true ) ) {
					self::validate_breadcrumb_list( $entity, $errors, $warnings, $passed );
				} elseif ( in_array( 'Article', $types, true ) || in_array( 'NewsArticle', $types, true ) || in_array( 'BlogPosting', $types, true ) ) {
					self::validate_article( $entity, $primary_type, $errors, $warnings, $passed );
				} elseif ( in_array( 'WebSite', $types, true ) ) {
					self::validate_website( $entity, $errors, $warnings, $passed );
				} elseif ( in_array( 'Person', $types, true ) ) {
					self::validate_person( $entity, $errors, $warnings, $passed );
				} else {
					$passed[] = sprintf( '%s: Detected Schema.org entity with valid @type.', $primary_type );
				}
			}
		}

		if ( $job_posting_count > 1 ) {
			$warnings[] = array(
				'field'   => '@type: JobPosting',
				'entity'  => 'Document',
				'message' => sprintf( 'Found %d JobPosting entities on this page. Google recommends one consolidated JobPosting per job detail URL.', $job_posting_count ),
				'fix'     => 'Disable duplicate schema output from competing SEO plugins or themes.',
			);
		}

		$error_count   = count( $errors );
		$warning_count = count( $warnings );
		$score         = max( 0, min( 100, 100 - ( $error_count * 20 ) - ( $warning_count * 5 ) ) );

		if ( $error_count > 0 ) {
			$verdict = 'FAIL';
		} elseif ( $warning_count > 0 ) {
			$verdict = 'WARNING';
		} else {
			$verdict = 'PASS';
		}

		return array(
			'valid'          => ( 0 === $error_count ),
			'score'          => $score,
			'verdict'        => $verdict,
			'blocks_found'   => count( $blocks ),
			'detected_types' => $detected_types,
			'entities'       => $entities,
			'errors'         => $errors,
			'warnings'       => $warnings,
			'passed'         => array_values( array_unique( $passed ) ),
			'formatted_json' => implode( "\n\n", $formatted ),
		);
	}

	/**
	 * Fetch a same-site URL safely and lint all embedded JSON-LD schema blocks.
	 *
	 * @param string $url Same-site URL to inspect.
	 * @return array<string, mixed>
	 */
	public static function lint_url( string $url ): array {
		$clean_url = Security::sanitize_url( $url );
		if ( empty( $clean_url ) || ! filter_var( $clean_url, FILTER_VALIDATE_URL ) ) {
			return array(
				'success' => false,
				'message' => 'Please supply a valid HTTP(S) URL.',
			);
		}

		$target_host = strtolower( (string) wp_parse_url( $clean_url, PHP_URL_HOST ) );
		$site_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );

		if ( empty( $target_host ) || $target_host !== $site_host ) {
			return array(
				'success' => false,
				'message' => 'Only URLs on this WordPress site may be fetched directly for JSON-LD linting.',
			);
		}

		$response = wp_safe_remote_get(
			$clean_url,
			array(
				'timeout'     => 12,
				'sslverify'   => true,
				'redirection' => 3,
				'user-agent'  => 'BlogSpud-SEO-Schema-Linter/' . BLOGSPUD_SEO_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => 'Failed to fetch URL: ' . $response->get_error_message(),
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = (string) wp_remote_retrieve_body( $response );
		$lint        = self::lint_json_ld( $body );

		return array(
			'success'               => true,
			'url'                   => $clean_url,
			'http_status'           => $status_code,
			'rich_results_test_url' => self::get_rich_results_test_url( $clean_url ),
			'lint'                  => $lint,
		);
	}

	/**
	 * Ping the official Google Search Console URL Inspection API to retrieve
	 * Google's indexed Rich Results verdict and detected items for a URL.
	 *
	 * Token resolution order (never persisted to options or echoed in responses):
	 * 1. Explicit $access_token argument (runtime only)
	 * 2. `blogspud_seo_gsc_access_token` filter
	 * 3. `BLOGSPUD_GSC_ACCESS_TOKEN` PHP constant (wp-config.php)
	 *
	 * @param string $inspection_url Fully-qualified URL to inspect.
	 * @param string $site_url Search Console property URL (e.g. https://blogspud.com/ or sc-domain:blogspud.com).
	 * @param string $access_token Optional runtime OAuth 2.0 Bearer token with webmasters.readonly scope.
	 * @return array<string, mixed>
	 */
	public static function ping_google_rich_results_api( string $inspection_url, string $site_url = '', string $access_token = '' ): array {
		$clean_url = Security::sanitize_url( $inspection_url );
		if ( empty( $clean_url ) || ! filter_var( $clean_url, FILTER_VALIDATE_URL ) ) {
			return array(
				'success'               => false,
				'status'                => 'invalid_url',
				'message'               => 'Please enter a valid fully-qualified HTTP(S) URL to inspect.',
				'rich_results_test_url' => self::GOOGLE_RICH_RESULTS_TEST_URL,
			);
		}

		$property_url = trim( $site_url );
		if ( '' === $property_url ) {
			$property_url = trailingslashit( home_url( '/' ) );
		}

		$rich_test_url = self::get_rich_results_test_url( $clean_url );

		// Resolve OAuth token securely server-side.
		$token = trim( $access_token );
		if ( '' === $token ) {
			$token = trim( (string) apply_filters( 'blogspud_seo_gsc_access_token', '' ) );
		}
		if ( '' === $token && defined( 'BLOGSPUD_GSC_ACCESS_TOKEN' ) ) {
			$token = trim( (string) constant( 'BLOGSPUD_GSC_ACCESS_TOKEN' ) );
		}

		if ( '' === $token ) {
			return array(
				'success'               => false,
				'status'                => 'auth_required',
				'endpoint'              => self::GOOGLE_INSPECTION_ENDPOINT,
				'inspection_url'        => $clean_url,
				'site_url'              => $property_url,
				'rich_results_test_url' => $rich_test_url,
				'message'               => 'No Google Search Console OAuth token is configured on the server. Define BLOGSPUD_GSC_ACCESS_TOKEN in wp-config.php (or return it via the blogspud_seo_gsc_access_token filter) to ping the URL Inspection API, or use the direct Google Rich Results Test link for an immediate browser live test.',
			);
		}

		$payload = wp_json_encode(
			array(
				'inspectionUrl' => $clean_url,
				'siteUrl'       => $property_url,
				'languageCode'  => 'en-US',
			)
		);

		$response = wp_safe_remote_post(
			self::GOOGLE_INSPECTION_ENDPOINT,
			array(
				'timeout'   => 20,
				'sslverify' => true,
				'headers'   => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'      => $payload,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success'               => false,
				'status'                => 'network_error',
				'endpoint'              => self::GOOGLE_INSPECTION_ENDPOINT,
				'rich_results_test_url' => $rich_test_url,
				'message'               => 'Failed to reach Google Search Console API: ' . $response->get_error_message(),
			);
		}

		$http_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body  = (string) wp_remote_retrieve_body( $response );
		$data      = json_decode( $raw_body, true );

		if ( $http_code < 200 || $http_code >= 300 ) {
			$api_error = is_array( $data ) && isset( $data['error']['message'] )
				? sanitize_text_field( (string) $data['error']['message'] )
				: sprintf( 'HTTP %d returned by Google Search Console API.', $http_code );

			return array(
				'success'               => false,
				'status'                => 'api_error',
				'http_status'           => $http_code,
				'endpoint'              => self::GOOGLE_INSPECTION_ENDPOINT,
				'rich_results_test_url' => $rich_test_url,
				'message'               => $api_error,
			);
		}

		$inspection   = is_array( $data['inspectionResult'] ?? null ) ? $data['inspectionResult'] : array();
		$rich_results = is_array( $inspection['richResultsResult'] ?? null ) ? $inspection['richResultsResult'] : array();
		$index_status = is_array( $inspection['indexStatusResult'] ?? null ) ? $inspection['indexStatusResult'] : array();

		return array(
			'success'                => true,
			'status'                 => 'ok',
			'http_status'            => $http_code,
			'endpoint'               => self::GOOGLE_INSPECTION_ENDPOINT,
			'inspection_url'         => $clean_url,
			'site_url'               => $property_url,
			'verdict'                => sanitize_text_field( (string) ( $rich_results['verdict'] ?? 'VERDICT_UNSPECIFIED' ) ),
			'detected_items'         => is_array( $rich_results['detectedItems'] ?? null ) ? $rich_results['detectedItems'] : array(),
			'index_coverage_state'   => sanitize_text_field( (string) ( $index_status['coverageState'] ?? '' ) ),
			'indexing_state'         => sanitize_text_field( (string) ( $index_status['indexingState'] ?? '' ) ),
			'last_crawl_time'        => sanitize_text_field( (string) ( $index_status['lastCrawlTime'] ?? '' ) ),
			'inspection_result_link' => esc_url_raw( (string) ( $inspection['inspectionResultLink'] ?? '' ) ),
			'rich_results_test_url'  => $rich_test_url,
		);
	}

	/**
	 * Validate JobPosting schema against Google for Jobs required & recommended fields.
	 */
	private static function validate_job_posting( array $entity, array &$errors, array &$warnings, array &$passed ): void {
		$is_remote = isset( $entity['jobLocationType'] ) && 'TELECOMMUTE' === strtoupper( (string) $entity['jobLocationType'] );

		// Required fields.
		$required = array(
			'title'          => 'Add a concise job title without promotional text.',
			'description'    => 'Provide a full HTML or plain-text description of the job duties and requirements.',
			'datePosted'     => 'Use ISO 8601 format (e.g. 2026-12-21T09:00:00Z).',
			'hiringOrganization' => 'Include { "@type": "Organization", "name": "Company Name" }.',
			'employmentType' => 'Use FULL_TIME, PART_TIME, CONTRACTOR, INTERN, or TEMPORARY.',
		);

		foreach ( $required as $field => $fix ) {
			if ( empty( $entity[ $field ] ) ) {
				$errors[] = array(
					'field'   => $field,
					'entity'  => 'JobPosting',
					'message' => sprintf( 'Missing Google-required property "%s".', $field ),
					'fix'     => $fix,
				);
			} else {
				$passed[] = sprintf( 'JobPosting: Required "%s" present.', $field );
			}
		}

		if ( ! empty( $entity['hiringOrganization'] ) && is_array( $entity['hiringOrganization'] ) && empty( $entity['hiringOrganization']['name'] ) ) {
			$errors[] = array(
				'field'   => 'hiringOrganization.name',
				'entity'  => 'JobPosting',
				'message' => 'Missing "hiringOrganization.name".',
				'fix'     => 'Set the legal employer name inside hiringOrganization.',
			);
		}

		// Date format & expiration checks.
		$date_posted_ts = ! empty( $entity['datePosted'] ) && is_string( $entity['datePosted'] ) ? strtotime( $entity['datePosted'] ) : false;
		if ( ! empty( $entity['datePosted'] ) && false === $date_posted_ts ) {
			$errors[] = array(
				'field'   => 'datePosted',
				'entity'  => 'JobPosting',
				'message' => 'Invalid ISO 8601 date in "datePosted".',
				'fix'     => 'Format as YYYY-MM-DD or YYYY-MM-DDTHH:MM:SSZ.',
			);
		}

		if ( empty( $entity['validThrough'] ) ) {
			$warnings[] = array(
				'field'   => 'validThrough',
				'entity'  => 'JobPosting',
				'message' => 'Missing "validThrough" expiration date (strongly required for jobs with deadlines).',
				'fix'     => 'Add an ISO 8601 expiration date so Google removes expired listings automatically.',
			);
		} elseif ( is_string( $entity['validThrough'] ) ) {
			$valid_ts = strtotime( $entity['validThrough'] );
			if ( false === $valid_ts ) {
				$errors[] = array(
					'field'   => 'validThrough',
					'entity'  => 'JobPosting',
					'message' => 'Invalid ISO 8601 date in "validThrough".',
					'fix'     => 'Format as YYYY-MM-DD or YYYY-MM-DDTHH:MM:SSZ.',
				);
			} else {
				if ( $date_posted_ts && $valid_ts < $date_posted_ts ) {
					$errors[] = array(
						'field'   => 'validThrough',
						'entity'  => 'JobPosting',
						'message' => '"validThrough" is earlier than "datePosted".',
						'fix'     => 'Ensure the job expiration date is on or after the posting date.',
					);
				}
				if ( $valid_ts < time() ) {
					$warnings[] = array(
						'field'   => 'validThrough',
						'entity'  => 'JobPosting',
						'message' => 'This JobPosting is already expired (validThrough is in the past).',
						'fix'     => 'Update the expiration date if the role is still open, or apply noindex / remove the listing.',
					);
				} else {
					$passed[] = 'JobPosting: validThrough is active and properly formatted.';
				}
			}
		}

		// Location / remote validation.
		if ( $is_remote ) {
			if ( empty( $entity['applicantLocationRequirements'] ) ) {
				$errors[] = array(
					'field'   => 'applicantLocationRequirements',
					'entity'  => 'JobPosting',
					'message' => 'Remote (TELECOMMUTE) jobs require "applicantLocationRequirements".',
					'fix'     => 'Add { "@type": "Country", "name": "India" } (or the eligible country/region).',
				);
			} else {
				$passed[] = 'JobPosting: TELECOMMUTE remote requirements configured.';
			}
		} elseif ( empty( $entity['jobLocation'] ) ) {
			$errors[] = array(
				'field'   => 'jobLocation',
				'entity'  => 'JobPosting',
				'message' => 'Missing Google-required property "jobLocation".',
				'fix'     => 'Add a Place object with PostalAddress (addressLocality, addressRegion, addressCountry).',
			);
		} else {
			$address = is_array( $entity['jobLocation'] ) && isset( $entity['jobLocation']['address'] ) ? $entity['jobLocation']['address'] : null;
			if ( ! is_array( $address ) || empty( $address['addressLocality'] ) || empty( $address['addressCountry'] ) ) {
				$warnings[] = array(
					'field'   => 'jobLocation.address',
					'entity'  => 'JobPosting',
					'message' => 'Incomplete PostalAddress in "jobLocation".',
					'fix'     => 'Include addressLocality, addressRegion, and addressCountry (e.g. Tiruppur, Tamil Nadu, IN).',
				);
			} else {
				$passed[] = 'JobPosting: jobLocation PostalAddress is valid.';
			}
		}

		// Recommended properties.
		if ( empty( $entity['baseSalary'] ) ) {
			$warnings[] = array(
				'field'   => 'baseSalary',
				'entity'  => 'JobPosting',
				'message' => 'Recommended field "baseSalary" is omitted (only include when real salary is disclosed).',
				'fix'     => 'Add MonetaryAmount with currency and QuantitativeValue when salary data is available.',
			);
		} elseif ( is_array( $entity['baseSalary'] ) ) {
			if ( empty( $entity['baseSalary']['currency'] ) || empty( $entity['baseSalary']['value'] ) ) {
				$errors[] = array(
					'field'   => 'baseSalary',
					'entity'  => 'JobPosting',
					'message' => 'baseSalary is missing "currency" or "value".',
					'fix'     => 'Include currency (e.g. INR) and QuantitativeValue (value or minValue/maxValue + unitText).',
				);
			} else {
				$passed[] = 'JobPosting: baseSalary structure is valid.';
			}
		}

		foreach ( array( 'directApply', 'identifier', 'url' ) as $rec ) {
			if ( ! isset( $entity[ $rec ] ) ) {
				$warnings[] = array(
					'field'   => $rec,
					'entity'  => 'JobPosting',
					'message' => sprintf( 'Recommended field "%s" is missing.', $rec ),
					'fix'     => sprintf( 'Adding "%s" improves Google for Jobs matching and CTR.', $rec ),
				);
			}
		}
	}

	/**
	 * Validate Organization or LocalBusiness schema.
	 */
	private static function validate_organization( array $entity, string $type, array &$errors, array &$warnings, array &$passed ): void {
		if ( empty( $entity['name'] ) ) {
			$errors[] = array(
				'field'   => 'name',
				'entity'  => $type,
				'message' => sprintf( 'Missing required "%s.name".', $type ),
				'fix'     => 'Provide the official organization or business name.',
			);
		} else {
			$passed[] = sprintf( '%s: Required "name" present.', $type );
		}

		if ( empty( $entity['url'] ) || ! filter_var( $entity['url'], FILTER_VALIDATE_URL ) ) {
			$warnings[] = array(
				'field'   => 'url',
				'entity'  => $type,
				'message' => sprintf( 'Missing or invalid "%s.url".', $type ),
				'fix'     => 'Use a full HTTPS URL for the entity website.',
			);
		}

		if ( 'LocalBusiness' === $type && empty( $entity['address'] ) ) {
			$errors[] = array(
				'field'   => 'address',
				'entity'  => 'LocalBusiness',
				'message' => 'LocalBusiness schema requires a PostalAddress in "address".',
				'fix'     => 'Add addressLocality, addressRegion, and addressCountry.',
			);
		}

		if ( empty( $entity['logo'] ) ) {
			$warnings[] = array(
				'field'   => 'logo',
				'entity'  => $type,
				'message' => sprintf( 'Recommended field "%s.logo" is missing.', $type ),
				'fix'     => 'Add a publicly crawlable logo URL (at least 112x112px).',
			);
		}
	}

	/**
	 * Validate BreadcrumbList schema.
	 */
	private static function validate_breadcrumb_list( array $entity, array &$errors, array &$warnings, array &$passed ): void {
		$items = $entity['itemListElement'] ?? null;
		if ( ! is_array( $items ) || empty( $items ) ) {
			$errors[] = array(
				'field'   => 'itemListElement',
				'entity'  => 'BreadcrumbList',
				'message' => 'BreadcrumbList requires a non-empty "itemListElement" array.',
				'fix'     => 'Provide ListItem entries with position, name, and item URL.',
			);
			return;
		}

		foreach ( $items as $idx => $item ) {
			if ( ! is_array( $item ) || empty( $item['position'] ) || empty( $item['name'] ) ) {
				$errors[] = array(
					'field'   => sprintf( 'itemListElement[%d]', $idx ),
					'entity'  => 'BreadcrumbList',
					'message' => sprintf( 'Breadcrumb item #%d is missing "position" or "name".', $idx + 1 ),
					'fix'     => 'Each ListItem requires integer position (1-based) and name.',
				);
			}
		}

		if ( count( $items ) < 2 ) {
			$warnings[] = array(
				'field'   => 'itemListElement',
				'entity'  => 'BreadcrumbList',
				'message' => 'BreadcrumbList has fewer than 2 items.',
				'fix'     => 'Google requires at least 2 breadcrumb steps to display a trail.',
			);
		} else {
			$passed[] = sprintf( 'BreadcrumbList: %d valid trail items found.', count( $items ) );
		}
	}

	/**
	 * Validate Article / BlogPosting / NewsArticle schema.
	 */
	private static function validate_article( array $entity, string $type, array &$errors, array &$warnings, array &$passed ): void {
		foreach ( array( 'headline', 'datePublished', 'author' ) as $field ) {
			if ( empty( $entity[ $field ] ) ) {
				$errors[] = array(
					'field'   => $field,
					'entity'  => $type,
					'message' => sprintf( 'Missing required "%s.%s".', $type, $field ),
					'fix'     => sprintf( 'Provide a valid value for "%s".', $field ),
				);
			} else {
				$passed[] = sprintf( '%s: "%s" present.', $type, $field );
			}
		}

		foreach ( array( 'image', 'dateModified', 'publisher' ) as $rec ) {
			if ( empty( $entity[ $rec ] ) ) {
				$warnings[] = array(
					'field'   => $rec,
					'entity'  => $type,
					'message' => sprintf( 'Recommended field "%s.%s" is missing.', $type, $rec ),
					'fix'     => sprintf( 'Adding "%s" strengthens Article Rich Results eligibility.', $rec ),
				);
			}
		}
	}

	/**
	 * Validate WebSite schema.
	 */
	private static function validate_website( array $entity, array &$errors, array &$warnings, array &$passed ): void {
		if ( empty( $entity['name'] ) || empty( $entity['url'] ) ) {
			$errors[] = array(
				'field'   => 'name/url',
				'entity'  => 'WebSite',
				'message' => 'WebSite schema should include both "name" and "url".',
				'fix'     => 'Add the site name and canonical homepage URL.',
			);
		} else {
			$passed[] = 'WebSite: name and url are present.';
		}

		if ( empty( $entity['potentialAction'] ) ) {
			$warnings[] = array(
				'field'   => 'potentialAction',
				'entity'  => 'WebSite',
				'message' => 'Optional SearchAction is not configured.',
				'fix'     => 'Include a SearchAction targeting /?s={search_term_string}.',
			);
		}
	}

	/**
	 * Validate Person schema.
	 */
	private static function validate_person( array $entity, array &$errors, array &$warnings, array &$passed ): void {
		if ( empty( $entity['name'] ) ) {
			$errors[] = array(
				'field'   => 'name',
				'entity'  => 'Person',
				'message' => 'Person schema requires "name".',
				'fix'     => 'Provide the full name of the person or candidate.',
			);
		} else {
			$passed[] = 'Person: Required "name" present.';
		}
	}
}
