<?php
/**
 * SEO metadata, title replacement engine, canonical, and robots output.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEO_Meta {

	/**
	 * Recursion guard for title computation.
	 *
	 * @var bool
	 */
	private static bool $is_generating_title = false;

	/**
	 * Register frontend hooks for document title, meta tags, and canonical.
	 */
	public function init(): void {
		// Only register core title, meta description, and canonical if no competing SEO plugin suppresses them.
		if ( Conflict_Detector::should_output_core_meta() ) {
			// Replace WordPress document title.
			add_filter( 'pre_get_document_title', array( $this, 'get_document_title' ), 15 );

			// Output meta tags in <head>.
			add_action( 'wp_head', array( $this, 'output_head_meta' ), 1 );

			// Remove default WordPress canonical to prevent duplicate canonical tags.
			remove_action( 'wp_head', 'rel_canonical' );
		}

		// Handle attachment redirects to parent post only when no competing SEO plugin owns redirects.
		if ( Conflict_Detector::should_handle_redirects() ) {
			add_action( 'template_redirect', array( $this, 'maybe_redirect_attachment' ), 1 );
		}

		// Handle direct verification file endpoints (BingSiteAuth.xml, google*.html, pinterest-*.html).
		add_action( 'template_redirect', array( $this, 'handle_verification_file_requests' ), 0 );
	}

	/**
	 * Automatically redirect attachment pages to parent post to eliminate thin content and duplicate URLs.
	 */
	public function maybe_redirect_attachment(): void {
		if ( is_attachment() && ! is_admin() ) {
			$post = get_post();
			if ( $post && ! empty( $post->post_parent ) ) {
				$parent_url = get_permalink( $post->post_parent );
				if ( ! empty( $parent_url ) ) {
					wp_safe_redirect( $parent_url, 301 );
					exit;
				}
			} else {
				wp_safe_redirect( home_url( '/' ), 301 );
				exit;
			}
		}
	}

	/**
	 * Output SEO meta tags in head.
	 */
	public function output_head_meta(): void {
		$desc      = $this->get_meta_description();
		$robots    = $this->get_robots_meta();
		$canonical = $this->get_canonical_url();

		echo "\n<!-- BlogSpud Advanced SEO Pro v" . esc_html( BLOGSPUD_SEO_VERSION ) . " -->\n";

		if ( ! empty( $desc ) ) {
			printf( "<meta name=\"description\" content=\"%s\" />\n", esc_attr( $desc ) );
		}

		if ( ! empty( $robots ) ) {
			printf( "<meta name=\"robots\" content=\"%s\" />\n", esc_attr( $robots ) );
		}

		// Geographic & GEO Local Meta Tags for Tiruppur & Tamil Nadu
		$geo_enabled = Settings::get( 'local_seo_enabled', 1 );
		if ( $geo_enabled && ! is_404() && ! is_search() ) {
			$geo_city   = Settings::get( 'local_seo_city', 'Tiruppur' );
			$geo_region = Settings::get( 'local_seo_state', 'Tamil Nadu' );
			$geo_lat    = Settings::get( 'local_seo_geo_lat', '11.1085' );
			$geo_lng    = Settings::get( 'local_seo_geo_lng', '77.3411' );
			$geo_code   = 'IN-TN'; // ISO-3166-2 for Tamil Nadu, India

			printf( "<meta name=\"geo.region\" content=\"%s\" />\n", esc_attr( $geo_code ) );
			printf( "<meta name=\"geo.placename\" content=\"%s, %s\" />\n", esc_attr( $geo_city ), esc_attr( $geo_region ) );
			printf( "<meta name=\"geo.position\" content=\"%s;%s\" />\n", esc_attr( $geo_lat ), esc_attr( $geo_lng ) );
			printf( "<meta name=\"ICBM\" content=\"%s, %s\" />\n", esc_attr( $geo_lat ), esc_attr( $geo_lng ) );
		}

		if ( ! empty( $canonical ) ) {
			// Do not output canonical on noindexed URLs.
			if ( ! str_contains( $robots, 'noindex' ) ) {
				$filtered_canonical = apply_filters( 'blogspud_seo_canonical_url', $canonical, get_queried_object_id() );
				printf( "<link rel=\"canonical\" href=\"%s\" />\n", esc_url( $filtered_canonical ) );
			}
		}

		// Webmaster Tools Verification Meta Tags (Homepage and direct checks)
		$is_verification_page = is_front_page() || is_home();
		if ( ! $is_verification_page && isset( $_SERVER['REQUEST_URI'] ) ) {
			$req_uri  = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
			$req_path = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
			if ( '' === $req_path || 'index.php' === $req_path ) {
				$is_verification_page = true;
			}
		}

		$is_verification_page = apply_filters( 'blogspud_seo_is_verification_page', $is_verification_page );

		if ( $is_verification_page ) {
			$clean_tag = function( $raw ): string {
				$val = trim( html_entity_decode( (string) $raw, ENT_QUOTES, 'UTF-8' ) );
				if ( preg_match( '/content=["\']([^"\']+)["\']/i', $val, $m ) ) {
					return trim( $m[1] );
				}
				$val = preg_replace( '/^<meta[^>]+content=["\']?|["\']?\s*\/?>$/i', '', $val );
				return trim( (string) $val );
			};

			$gsc_code    = $clean_tag( Settings::get( 'google_site_verification', '' ) );
			$bing_code   = $clean_tag( Settings::get( 'bing_site_verification', '' ) );
			$pin_code    = $clean_tag( Settings::get( 'pinterest_verification', '' ) );
			$baidu_code  = $clean_tag( Settings::get( 'baidu_verification', '' ) );
			$yandex_code = $clean_tag( Settings::get( 'yandex_verification', '' ) );

			if ( ! empty( $gsc_code ) ) {
				printf( "<meta name=\"google-site-verification\" content=\"%s\" />\n", esc_attr( $gsc_code ) );
			}
			if ( ! empty( $bing_code ) ) {
				printf( "<meta name=\"msvalidate.01\" content=\"%s\" />\n", esc_attr( $bing_code ) );
			}
			if ( ! empty( $pin_code ) ) {
				printf( "<meta name=\"p:domain_verify\" content=\"%s\" />\n", esc_attr( $pin_code ) );
			}
			if ( ! empty( $baidu_code ) ) {
				printf( "<meta name=\"baidu-site-verification\" content=\"%s\" />\n", esc_attr( $baidu_code ) );
			}
			if ( ! empty( $yandex_code ) ) {
				printf( "<meta name=\"yandex-verification\" content=\"%s\" />\n", esc_attr( $yandex_code ) );
			}
		}

		echo "<!-- /BlogSpud Advanced SEO Pro -->\n\n";
	}

	/**
	 * Detect if current page is a private Superio / WP Job Board Pro dashboard or account page.
	 *
	 * @return bool
	 */
	public static function is_superio_private_page(): bool {
		if ( ! is_page() ) {
			return false;
		}

		$post_id = get_queried_object_id();
		$post    = get_post( $post_id );
		if ( ! $post ) {
			return false;
		}

		$slug = strtolower( trim( $post->post_name ) );

		// Superio theme and WP Job Board Pro reserved private slugs.
		$private_slugs = array(
			'candidate-dashboard',
			'employer-dashboard',
			'my-profile',
			'my-account',
			'applied-jobs',
			'cv-manager',
			'manage-jobs',
			'post-a-job',
			'all-applicants',
			'shortlisted-resumes',
			'packages',
			'change-password',
			'job-application',
			'cart',
			'checkout',
			'login',
			'register',
			'user-profile',
			'edit-profile',
			'messages',
			'notifications',
		);

		if ( in_array( $slug, $private_slugs, true ) ) {
			return true;
		}

		// Superio / WP Job Board Pro mapped settings IDs.
		$wjbp_options = array(
			'wp_job_board_pro_candidate_dashboard_page_id',
			'wp_job_board_pro_employer_dashboard_page_id',
			'wp_job_board_pro_post_job_page_id',
			'wp_job_board_pro_manage_jobs_page_id',
			'wp_job_board_pro_my_profile_page_id',
			'wp_job_board_pro_applied_jobs_page_id',
			'woocommerce_myaccount_page_id',
			'woocommerce_checkout_page_id',
		);

		foreach ( $wjbp_options as $opt ) {
			$mapped_id = (int) get_option( $opt, 0 );
			if ( $mapped_id > 0 && $mapped_id === $post_id ) {
				return true;
			}
		}

		// Template checks.
		$template = get_page_template_slug( $post_id );
		if ( ! empty( $template ) ) {
			$lower_tmpl = strtolower( $template );
			if ( str_contains( $lower_tmpl, 'dashboard' ) ||
			     str_contains( $lower_tmpl, 'candidate' ) ||
			     str_contains( $lower_tmpl, 'employer' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Handle direct file verification requests from Google, Bing, and Pinterest.
	 */
	public function handle_verification_file_requests(): void {
		if ( empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}

		$req_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$path    = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );

		$extract_token = static function ( string $raw ): string {
			$val = trim( html_entity_decode( $raw, ENT_QUOTES, 'UTF-8' ) );
			if ( preg_match( '/content=["\']([^"\']+)["\']/i', $val, $m ) ) {
				return trim( $m[1] );
			}
			$val = preg_replace( '/^<meta[^>]+content=["\']?|["\']?\s*\/?>$/i', '', $val );
			return trim( (string) $val );
		};

		// 1. Bing XML file: /BingSiteAuth.xml
		if ( 0 === strcasecmp( $path, 'BingSiteAuth.xml' ) ) {
			$bing_code = $extract_token( (string) Settings::get( 'bing_site_verification', '' ) );
			if ( ! empty( $bing_code ) ) {
				while ( ob_get_level() > 0 ) {
					ob_end_clean();
				}
				header( 'Content-Type: application/xml; charset=utf-8' );
				echo "<?xml version=\"1.0\"?>\n";
				echo "<users>\n";
				echo '  <user>' . esc_html( $bing_code ) . "</user>\n";
				echo '</users>';
				exit;
			}
		}

		// 2. Google HTML verification file: /google{token}.html (verify against configured token).
		if ( preg_match( '/^google([a-z0-9_-]+)\.html$/i', $path, $matches ) ) {
			$configured_gsc = $extract_token( (string) Settings::get( 'google_site_verification', '' ) );
			$expected_token = (string) preg_replace( '/^google/i', '', (string) preg_replace( '/\.html$/i', '', $configured_gsc ) );
			if ( '' !== $expected_token && hash_equals( strtolower( $expected_token ), strtolower( $matches[1] ) ) ) {
				while ( ob_get_level() > 0 ) {
					ob_end_clean();
				}
				header( 'Content-Type: text/html; charset=utf-8' );
				echo 'google-site-verification: ' . esc_html( 'google' . $expected_token . '.html' );
				exit;
			}
		}

		// 3. Pinterest HTML verification file: /pinterest-{token}.html (verify against configured token).
		if ( preg_match( '/^pinterest-([a-z0-9_-]+)\.html$/i', $path, $matches ) ) {
			$configured_pin = $extract_token( (string) Settings::get( 'pinterest_verification', '' ) );
			$expected_pin   = (string) preg_replace( '/^pinterest-/i', '', (string) preg_replace( '/\.html$/i', '', $configured_pin ) );
			if ( '' !== $expected_pin && hash_equals( strtolower( $expected_pin ), strtolower( $matches[1] ) ) ) {
				while ( ob_get_level() > 0 ) {
					ob_end_clean();
				}
				header( 'Content-Type: text/html; charset=utf-8' );
				echo 'pinterest-site-verification=' . esc_html( $expected_pin );
				exit;
			}
		}
	}

	/**
	 * Compute document title for current query.
	 *
	 * @return string
	 */
	public function get_document_title(): string {
		if ( self::$is_generating_title ) {
			return '';
		}
		self::$is_generating_title = true;

		$title = '';

		if ( is_front_page() || is_home() ) {
			$template = Settings::get( 'title_template_home', '%site_title% | Find Jobs in India' );
			$title    = $this->replace_variables( $template );
		} elseif ( is_singular() ) {
			$post_id   = get_queried_object_id();
			$post_type = get_post_type( $post_id );

			// Check individual override first.
			$custom_title = get_post_meta( $post_id, '_blogspud_seo_title', true );
			if ( ! empty( $custom_title ) ) {
				$title = $this->replace_variables( $custom_title, $post_id );
			} else {
				// Fall back to post type template.
				$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
				if ( in_array( $post_type, $job_types, true ) ) {
					$template = Settings::get( 'title_template_job', '%title% Jobs in %location% | %site_title%' );
				} elseif ( in_array( $post_type, array( 'employer', 'employers', 'job_listing_employer', 'superio_employer', 'job_search_employer' ), true ) ) {
					$template = Settings::get( 'title_template_employer', '%title% Jobs, Company Profile & Vacancies in %location% | %site_title%' );
				} elseif ( in_array( $post_type, array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true ) ) {
					$template = Settings::get( 'title_template_candidate', '%title% - Candidate Profile & Resume in %location% | %site_title%' );
				} elseif ( 'post' === $post_type ) {
					$template = Settings::get( 'title_template_post', '%title% | %site_title%' );
				} elseif ( 'page' === $post_type ) {
					$template = Settings::get( 'title_template_page', '%title% | %site_title%' );
				} else {
					$template = '%title% | %site_title%';
				}
				$title = $this->replace_variables( $template, $post_id );
			}
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				$custom_title = get_term_meta( $term->term_id, '_blogspud_seo_title', true );
				if ( ! empty( $custom_title ) ) {
					$title = $this->replace_variables( $custom_title, 0, $term );
				} else {
					if ( in_array( $term->taxonomy, array( 'job_category', 'job_listing_category' ), true ) ) {
						$template = Settings::get( 'title_template_job_category', '%category% Jobs | %site_title%' );
					} elseif ( in_array( $term->taxonomy, array( 'job_location', 'job_listing_location' ), true ) ) {
						$template = Settings::get( 'title_template_job_location', '%location% Jobs | %site_title%' );
					} else {
						$template = '%category% Archives | %site_title%';
					}
					$title = $this->replace_variables( $template, 0, $term );
				}
			}
		} elseif ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$pt_name   = is_array( $post_type ) ? reset( $post_type ) : $post_type;
			$pt_obj    = get_post_type_object( $pt_name );
			$title     = ( $pt_obj ? $pt_obj->labels->name : 'Jobs' ) . ' | ' . get_bloginfo( 'name' );
		} elseif ( is_search() ) {
			$title = sprintf( 'Search Results for "%s" | %s', esc_html( get_search_query() ), get_bloginfo( 'name' ) );
		} elseif ( is_404() ) {
			$title = 'Page Not Found | ' . get_bloginfo( 'name' );
		}

		self::$is_generating_title = false;

		return apply_filters( 'blogspud_seo_title', $title );
	}

	/**
	 * Compute meta description for current query.
	 *
	 * @return string
	 */
	public function get_meta_description(): string {
		$desc = '';

		if ( is_front_page() || is_home() ) {
			$desc = Settings::get( 'desc_template_home', '' );
			$desc = $this->replace_variables( $desc );
		} elseif ( is_singular() ) {
			$post_id   = get_queried_object_id();
			$post_type = get_post_type( $post_id );

			// 1. Individual post override.
			$custom_desc = self::get_post_meta_description( $post_id );
			if ( ! empty( $custom_desc ) ) {
				$desc = $this->replace_variables( $custom_desc, $post_id );
			} else {
				// 2. Post type template.
				$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
				if ( in_array( $post_type, $job_types, true ) ) {
					$template = Settings::get( 'desc_template_job', '' );
					$desc     = $this->replace_variables( $template, $post_id );
				} elseif ( in_array( $post_type, array( 'employer', 'employers', 'job_listing_employer', 'superio_employer', 'job_search_employer' ), true ) ) {
					$template = Settings::get( 'desc_template_employer', 'Explore career opportunities at %title% in %location%. Browse current vacancies, company background, factory address & contact details on BlogSpud.' );
					$desc     = $this->replace_variables( $template, $post_id );
				} elseif ( in_array( $post_type, array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true ) ) {
					$template = Settings::get( 'desc_template_candidate', 'View verified candidate profile and resume for %title% in %location%. Browse skills, experience, and contact options on BlogSpud.' );
					$desc     = $this->replace_variables( $template, $post_id );
				} else {
					$post = get_post( $post_id );
					if ( $post && ! empty( $post->post_excerpt ) ) {
						$desc = wp_strip_all_tags( $post->post_excerpt );
					} elseif ( $post && ! empty( $post->post_content ) ) {
						$desc = $this->smart_truncate( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), (int) Settings::get( 'max_description_length', 160 ) );
					}
				}
			}
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				$custom_desc = get_term_meta( $term->term_id, '_blogspud_seo_description', true );
				if ( ! empty( $custom_desc ) ) {
					$desc = $this->replace_variables( $custom_desc, 0, $term );
				} else {
					if ( in_array( $term->taxonomy, array( 'job_category', 'job_listing_category' ), true ) ) {
						$template = Settings::get( 'desc_template_job_category', '' );
					} elseif ( in_array( $term->taxonomy, array( 'job_location', 'job_listing_location' ), true ) ) {
						$template = Settings::get( 'desc_template_job_location', '' );
					} else {
						$template = ! empty( $term->description ) ? $term->description : '%category% category on %site_title%';
					}
					$desc = $this->replace_variables( $template, 0, $term );
				}
			}
		}

		return apply_filters( 'blogspud_seo_description', trim( $desc ) );
	}

	/**
	 * Compute robots meta string with automatic protection for Superio private pages.
	 *
	 * @return string
	 */
	public function get_robots_meta(): string {
		// 1. Critical private page checks: search, 404, attachment, and Superio private dashboards.
		if ( is_404() ) {
			return 'noindex, nofollow';
		}

		if ( is_search() ) {
			return 'noindex, follow';
		}

		if ( is_attachment() ) {
			return 'noindex, follow';
		}

		if ( self::is_superio_private_page() ) {
			return 'noindex, nofollow';
		}

		$directives = array(
			Settings::get( 'robots_default_index', 'index' ),
			Settings::get( 'robots_default_follow', 'follow' ),
			'max-image-preview:large',
		);

		// Per post overrides.
		if ( is_singular() ) {
			$post_id     = get_queried_object_id();
			$post_robots = get_post_meta( $post_id, '_blogspud_seo_robots', true );
			if ( 'noindex' === $post_robots ) {
				$directives[0] = 'noindex';
			} elseif ( 'index' === $post_robots ) {
				$directives[0] = 'index';
			}

			// Check expired job setting.
			$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
			if ( in_array( get_post_type( $post_id ), $job_types, true ) ) {
				$is_expired = Job_Schema::is_job_expired( $post_id );
				if ( $is_expired && 'noindex' === Settings::get( 'job_expiry_action', 'noindex' ) ) {
					$directives[0] = 'noindex';
				}
			}
		} elseif ( is_tag() && Settings::get( 'robots_noindex_tags', 1 ) ) {
			$directives[0] = 'noindex';
		} elseif ( ( is_date() || is_author() ) && Settings::get( 'robots_noindex_archives', 1 ) ) {
			$directives[0] = 'noindex';
		}

		return apply_filters( 'blogspud_seo_robots_meta', implode( ', ', array_unique( $directives ) ) );
	}

	/**
	 * Compute clean canonical URL with pagination, parameter stripping, and scheme consistency.
	 *
	 * @return string
	 */
	public function get_canonical_url(): string {
		// Do not output canonical on 404 or internal search pages.
		if ( is_404() || is_search() ) {
			return '';
		}

		$canonical = '';

		if ( is_front_page() ) {
			$canonical = home_url( '/' );
		} elseif ( is_singular() ) {
			$post_id          = get_queried_object_id();
			$custom_canonical = get_post_meta( $post_id, '_blogspud_seo_canonical', true );
			if ( ! empty( $custom_canonical ) ) {
				$canonical = $custom_canonical;
			} elseif ( is_attachment() ) {
				$post = get_post( $post_id );
				if ( $post && $post->post_parent ) {
					$canonical = get_permalink( $post->post_parent );
				} else {
					$canonical = get_permalink( $post_id );
				}
			} else {
				$canonical = get_permalink( $post_id );
			}
		} elseif ( is_category() || is_tax() || is_tag() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				$custom    = get_term_meta( $term->term_id, '_blogspud_seo_canonical', true );
				$canonical = ! empty( $custom ) ? $custom : get_term_link( $term );
			}
		} elseif ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$pt_name   = is_array( $post_type ) ? reset( $post_type ) : $post_type;
			$canonical = get_post_type_archive_link( $pt_name );
		}

		if ( empty( $canonical ) || is_wp_error( $canonical ) ) {
			return '';
		}

		$canonical = (string) $canonical;

		// Handle pagination accurately.
		if ( is_paged() ) {
			$paged = get_query_var( 'paged' );
			if ( $paged > 1 ) {
				$canonical = get_pagenum_link( $paged );
			}
		}

		// Reconstruct clean canonical with proper scheme & host matching home_url().
		$parsed = wp_parse_url( $canonical );
		if ( $parsed ) {
			$scheme = wp_parse_url( home_url(), PHP_URL_SCHEME ) ?: 'https';
			$host   = wp_parse_url( home_url(), PHP_URL_HOST );
			$path   = $parsed['path'] ?? '/';

			// Remove tracking query parameters (utm_*, fbclid, gclid, ref).
			$clean = $scheme . '://' . $host . $path;
			return esc_url_raw( user_trailingslashit( $clean ) );
		}

		return esc_url_raw( $canonical );
	}

	/**
	 * Replace SEO template variables.
	 *
	 * @param string $template Template string.
	 * @param int $post_id Post ID.
	 * @param \WP_Term|null $term Term object.
	 * @return string
	 */
	public function replace_variables( string $template, int $post_id = 0, $term = null ): string {
		if ( empty( $template ) ) {
			return '';
		}

		$site_title = get_bloginfo( 'name' );
		$sep        = Settings::get( 'title_separator', '|' );

		$replacements = array(
			'%site_title%' => $site_title,
			'%sep%'        => $sep,
			'|'            => $sep,
		);

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post ) {
				$replacements['%title%']         = get_the_title( $post_id );
				$replacements['%author%']        = get_the_author_meta( 'display_name', $post->post_author );
				$replacements['%date%']          = get_the_date( '', $post );
				$replacements['%modified%']      = get_the_modified_date( '', $post );
				$replacements['%excerpt%']       = ! empty( $post->post_excerpt ) ? wp_strip_all_tags( $post->post_excerpt ) : '';
				$replacements['%focus_keyword%'] = get_post_meta( $post_id, '_blogspud_seo_focus_keyword', true );

				// Job & Taxonomy specific variables.
				$location = $this->extract_post_location( $post_id );
				$replacements['%location%'] = ! empty( $location ) ? $location : 'Tiruppur';

				$category = $this->extract_post_category( $post_id );
				$replacements['%category%'] = ! empty( $category ) ? $category : 'Careers';

				$company = $this->extract_post_company( $post_id );
				$replacements['%company%']  = ! empty( $company ) ? $company : 'Verified Employer';
				$replacements['%employer%'] = $replacements['%company%'];

				$salary = $this->extract_post_salary( $post_id );
				$replacements['%salary%'] = ! empty( $salary ) ? $salary : 'Best in Industry';

				$experience = $this->extract_post_experience( $post_id );
				$replacements['%experience%'] = ! empty( $experience ) ? $experience : 'Relevant Experience';
			}
		} elseif ( $term && isset( $term->name ) ) {
			$replacements['%title%']    = $term->name;
			$replacements['%category%'] = $term->name;
			$replacements['%location%'] = $term->name;
		}

		$output = str_replace( array_keys( $replacements ), array_values( $replacements ), $template );

		// Clean up duplicate phrasing if title already contains repetitive segments.
		$output = preg_replace( '/\s+Jobs in\s+[^|]+\s+Jobs in\s+/i', ' Jobs in ', $output );
		$output = preg_replace( '/\s{2,}/', ' ', trim( $output ) );

		return $output;
	}

	/**
	 * Extract clean city/locality name from raw address string.
	 * Removes survey numbers (S.F. No.), door numbers, postal codes, and street landmarks.
	 *
	 * @param string $raw_loc Raw location or full street address string.
	 * @return string
	 */
	public static function clean_location_string( string $raw_loc ): string {
		$raw_loc = trim( $raw_loc );
		if ( empty( $raw_loc ) ) {
			return 'Tiruppur';
		}

		// Known Tiruppur & Tamil Nadu localities and industrial zones.
		$known_localities = array(
			'Muthanampalayam', 'Avinashi', 'Palladam', 'Uthukuli', 'Kangeyam',
			'Dharapuram', 'Tirupur', 'Tiruppur', 'Coimbatore', 'Erode',
			'Perumanallur', 'Veerapandi', 'Mangalam', 'Kunnathur', 'Vellakoil'
		);

		foreach ( $known_localities as $locality ) {
			if ( stripos( $raw_loc, $locality ) !== false ) {
				if ( strcasecmp( $locality, 'Tirupur' ) !== 0 && strcasecmp( $locality, 'Tiruppur' ) !== 0 && ( stripos( $raw_loc, 'Tirupur' ) !== false || stripos( $raw_loc, 'Tiruppur' ) !== false ) ) {
					return $locality . ', Tiruppur';
				}
				return $locality;
			}
		}

		// If comma-separated address, strip out survey numbers, postal codes, and get town/city.
		$parts = array_map( 'trim', explode( ',', $raw_loc ) );
		$clean_parts = array();
		foreach ( $parts as $p ) {
			if ( preg_match( '/\b(S\.?F\.?|Plot|No\.|Door|Near|Club|Road|Street|Nagar|\d{6})\b/i', $p ) ) {
				continue;
			}
			$clean = preg_replace( '/[-\d\s]+$/', '', $p );
			if ( mb_strlen( trim( $clean ) ) > 2 ) {
				$clean_parts[] = trim( $clean );
			}
		}

		if ( ! empty( $clean_parts ) ) {
			return end( $clean_parts );
		}

		return 'Tiruppur';
	}

	/**
	 * Extract location string from job post terms or metadata.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public function extract_post_location( int $post_id ): string {
		foreach ( array( 'job_location', 'job_listing_location', 'location' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					return self::clean_location_string( implode( ', ', $terms ) );
				}
			}
		}

		$meta_keys = array( '_job_location', 'job_location', '_location', 'geolocation_city', '_job_address', '_employer_address', 'address', '_address', '_employer_location' );
		foreach ( $meta_keys as $key ) {
			$val = get_post_meta( $post_id, $key, true );
			if ( ! empty( $val ) && is_string( $val ) ) {
				return self::clean_location_string( trim( $val ) );
			}
		}

		return 'Tiruppur';
	}

	/**
	 * Extract employer/company name from job metadata.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function get_post_meta_description( int $post_id ): string {
		$key = class_exists( __NAMESPACE__ . '\Auto_Audit_Fixer' )
			? Auto_Audit_Fixer::META_DESCRIPTION
			: '_blogspud_seo_description';
		return trim( (string) get_post_meta( $post_id, $key, true ) );
	}

	/**
	 * Extract employer/company name from job metadata.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public function extract_post_company( int $post_id ): string {
		$keys = array(
			'_job_company_id',
			'_job_employer_id',
			'_job_employer_name',
			'_job_company_name',
			'_job_company',
			'_job_company_title',
			'job_company',
			'_company_name',
			'_employer_name',
			'_job_employer',
		);
		foreach ( $keys as $k ) {
			$val = get_post_meta( $post_id, $k, true );
			if ( ! empty( $val ) ) {
				if ( is_numeric( $val ) ) {
					$emp_title = get_the_title( (int) $val );
					if ( ! empty( $emp_title ) ) {
						return sanitize_text_field( $emp_title );
					}
				} elseif ( is_string( $val ) ) {
					return sanitize_text_field( trim( $val ) );
				}
			}
		}

		$post = get_post( $post_id );
		if ( $post && ! empty( $post->post_content ) ) {
			if ( preg_match( '/\b(?:Company|Employer)\s*:\s*([^<\r\n]+)/i', $post->post_content, $m ) ) {
				return sanitize_text_field( trim( $m[1] ) );
			}
		}

		return '';
	}

	/**
	 * Extract salary range from job metadata or body.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public function extract_post_salary( int $post_id ): string {
		$keys = array( '_job_salary', '_salary', '_job_salary_range' );
		foreach ( $keys as $k ) {
			$val = get_post_meta( $post_id, $k, true );
			if ( ! empty( $val ) && is_string( $val ) ) {
				return sanitize_text_field( trim( $val ) );
			}
		}

		$post = get_post( $post_id );
		if ( $post && ! empty( $post->post_content ) ) {
			if ( preg_match( '/\bSalary\s*:\s*([^\r\n<]+)/i', $post->post_content, $m ) ) {
				return sanitize_text_field( trim( $m[1] ) );
			}
		}

		return '';
	}

	/**
	 * Extract experience requirement from job metadata or body.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public function extract_post_experience( int $post_id ): string {
		$keys = array( '_job_experience', '_experience' );
		foreach ( $keys as $k ) {
			$val = get_post_meta( $post_id, $k, true );
			if ( ! empty( $val ) && is_string( $val ) ) {
				return sanitize_text_field( trim( $val ) );
			}
		}

		$post = get_post( $post_id );
		if ( $post && ! empty( $post->post_content ) ) {
			if ( preg_match( '/\bExperience\s*:\s*([^\r\n<]+)/i', $post->post_content, $m ) ) {
				return sanitize_text_field( trim( $m[1] ) );
			}
		}

		return '';
	}

	/**
	 * Extract primary category string from post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public function extract_post_category( int $post_id ): string {
		foreach ( array( 'job_category', 'job_listing_category', 'category' ) as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$terms = wp_get_post_terms( $post_id, $tax, array( 'fields' => 'names' ) );
				if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
					return $terms[0];
				}
			}
		}
		return '';
	}

	/**
	 * Smart word-boundary truncation without breaking words.
	 *
	 * @param string $text Text to truncate.
	 * @param int $max_length Max chars.
	 * @return string
	 */
	public function smart_truncate( string $text, int $max_length = 160 ): string {
		$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
		if ( mb_strlen( $text ) <= $max_length ) {
			return $text;
		}

		$sub = mb_substr( $text, 0, $max_length );
		$last_space = mb_strrpos( $sub, ' ' );
		if ( false !== $last_space && $last_space > ( $max_length * 0.7 ) ) {
			$sub = mb_substr( $sub, 0, $last_space );
		}

		return rtrim( $sub, '.,;:!' ) . '...';
	}
}
