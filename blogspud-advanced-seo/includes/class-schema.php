<?php
/**
 * Schema.org JSON-LD output engine (WebSite, Organization, BreadcrumbList, JobPosting, Employer).
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Schema {

	/**
	 * Register output in wp_head.
	 */
	public function init(): void {
		if ( ! Conflict_Detector::should_output_schema() ) {
			return;
		}

		add_action( 'wp_head', array( $this, 'output_json_ld' ), 20 );
	}

	/**
	 * Output aggregated JSON-LD graph.
	 */
	public function output_json_ld(): void {
		// Do not output structured data on 404, search, or private dashboard pages.
		if ( is_404() || is_search() || SEO_Meta::is_superio_private_page() ) {
			return;
		}

		$post_id   = get_queried_object_id();
		$post_type = get_post_type( $post_id );
		$is_home   = is_front_page() || is_home();

		do_action( 'blogspud_seo_before_schema_output', $post_id );

		$graph              = array();
		$suppress_core_dup  = Conflict_Detector::has_conflicts() && 'schema_superio_only' === Conflict_Detector::get_compatibility_mode();

		// 1. WebSite & Organization Schema (Suppressed when another SEO plugin handles core schema).
		if ( $is_home && ! $suppress_core_dup ) {
			$graph[] = $this->get_website_schema();

			// LocalBusiness / Organization Schema.
			if ( Settings::get( 'local_seo_enabled', 1 ) ) {
				$graph[] = Local_SEO::get_local_business_schema();
			} else {
				$graph[] = $this->get_organization_schema();
			}
		}

		// 2. BreadcrumbList Schema (On non-home content pages when not suppressed).
		if ( ! $is_home && ! $suppress_core_dup && Settings::get( 'schema_breadcrumbs', 1 ) ) {
			$breadcrumbs = $this->get_breadcrumbs_schema();
			if ( ! empty( $breadcrumbs ) ) {
				$graph[] = $breadcrumbs;
			}
		}

		// 3. JobPosting Schema (Strictly on genuine individual job posts, avoiding duplicate Rank Math JobPosting).
		$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		if ( is_singular() && in_array( $post_type, $job_types, true ) ) {
			if ( Conflict_Detector::should_output_job_posting_schema( $post_id ) ) {
				$job_schema = Job_Schema::generate_job_posting_schema( $post_id );
				if ( ! empty( $job_schema ) ) {
					$graph[] = $job_schema;
				}
			}
		} elseif ( is_singular() && in_array( $post_type, array( 'employer', 'employers', 'job_listing_employer', 'superio_employer', 'job_search_employer' ), true ) ) {
			$employer_schema = Employer_Schema::generate_employer_schema( $post_id );
			if ( ! empty( $employer_schema ) ) {
				$graph[] = $employer_schema;
			}
		} elseif ( is_singular() && in_array( $post_type, array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true ) ) {
			if ( class_exists( 'BlogSpud\AdvancedSEO\Candidate_Schema' ) ) {
				$candidate_schema = Candidate_Schema::generate_candidate_schema( $post_id );
				if ( ! empty( $candidate_schema ) ) {
					$graph[] = $candidate_schema;
				}
			}
		} elseif ( is_singular( 'post' ) && ! $suppress_core_dup ) {
			$graph[] = $this->get_article_schema( $post_id );
		}

		// 4. Generative Engine Optimization (GEO) Knowledge Entity Graph on key landing pages.
		if ( $is_home || ( is_singular() && in_array( $post_type, $job_types, true ) ) ) {
			$geo_schema = $this->get_geo_entity_schema( $post_id );
			if ( ! empty( $geo_schema ) ) {
				$graph[] = $geo_schema;
			}
		}

		// Filter graph for extensions or performance plugins.
		$graph = apply_filters( 'blogspud_seo_schema_graph', array_filter( $graph ), $post_id );

		if ( empty( $graph ) ) {
			return;
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => array_values( $graph ),
		);

		$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );

		echo "\n<script type=\"application/ld+json\" class=\"blogspud-schema-graph\">\n";
		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo "\n</script>\n";
	}

	/**
	 * Build WebSite schema with SearchAction.
	 *
	 * @return array<string, mixed>
	 */
	public function get_website_schema(): array {
		$home = home_url( '/' );
		return array(
			'@type'           => 'WebSite',
			'@id'             => $home . '#website',
			'url'             => $home,
			'name'            => Settings::get( 'site_brand_name', 'BlogSpud' ),
			'description'     => get_bloginfo( 'description' ),
			'potentialAction' => array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => $home . '?s={search_term_string}',
					),
					'query-input' => 'required name=search_term_string',
				),
			),
		);
	}

	/**
	 * Build Organization schema without exposing private credentials.
	 *
	 * @return array<string, mixed>
	 */
	public function get_organization_schema(): array {
		$name     = Settings::get( 'schema_org_name', 'BlogSpud' );
		$url      = Settings::get( 'schema_org_url', home_url( '/' ) );
		$logo     = Settings::get( 'schema_org_logo', '' );
		$profiles = (array) Settings::get( 'local_seo_social_profiles', array() );

		$org = array(
			'@type' => 'Organization',
			'@id'   => rtrim( $url, '/' ) . '#organization',
			'name'  => sanitize_text_field( $name ),
			'url'   => esc_url_raw( $url ),
		);

		if ( ! empty( $logo ) && filter_var( $logo, FILTER_VALIDATE_URL ) ) {
			$org['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => esc_url_raw( $logo ),
			);
		}

		$valid_profiles = array_filter( array_map( 'esc_url_raw', $profiles ) );
		if ( ! empty( $valid_profiles ) ) {
			$org['sameAs'] = array_values( array_unique( $valid_profiles ) );
		}

		return $org;
	}

	/**
	 * Build BreadcrumbList schema using Breadcrumbs engine items.
	 *
	 * @return array<string, mixed>|null
	 */
	public function get_breadcrumbs_schema(): ?array {
		$items = Breadcrumbs::get_trail_items();
		if ( empty( $items ) || count( $items ) < 2 ) {
			return null;
		}

		$elements = array();
		foreach ( $items as $pos => $item ) {
			$element = array(
				'@type'    => 'ListItem',
				'position' => $pos + 1,
				'name'     => sanitize_text_field( $item['name'] ),
			);
			if ( ! empty( $item['url'] ) && is_string( $item['url'] ) ) {
				$element['item'] = esc_url_raw( $item['url'] );
			}
			$elements[] = $element;
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $elements,
		);
	}

	/**
	 * Build Article schema for blog posts.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public function get_article_schema( int $post_id ): array {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return array();
		}

		$permalink = get_permalink( $post_id );
		$thumb_id  = get_post_thumbnail_id( $post_id );
		$img_url   = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'full' ) : '';

		$article = array(
			'@type'            => 'Article',
			'@id'              => rtrim( $permalink, '/' ) . '#article',
			'headline'         => wp_strip_all_tags( get_the_title( $post_id ) ),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'mainEntityOfPage' => esc_url_raw( $permalink ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $post->post_author ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => Settings::get( 'site_brand_name', 'BlogSpud' ),
				'url'   => home_url( '/' ),
			),
		);

		if ( ! empty( $img_url ) ) {
			$article['image'] = esc_url_raw( $img_url );
		}

		return $article;
	}

	/**
	 * Generative Engine Optimization (GEO) Knowledge Entity Graph.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>|null
	 */
	public function get_geo_entity_schema( int $post_id ): ?array {
		$geo_enabled = Settings::get( 'local_seo_enabled', 1 );
		if ( ! $geo_enabled ) {
			return null;
		}

		$city = Settings::get( 'local_seo_city', 'Tiruppur' );
		return array(
			'@type'       => 'Place',
			'@id'         => home_url( '/#geo-hub' ),
			'name'        => sprintf( '%s Careers & Recruitment Hub', $city ),
			'description' => sprintf( 'Premier employment marketplace and recruitment hub connecting textile, garment, and manufacturing professionals with verified employers in %s, Tamil Nadu, India.', $city ),
			'address'     => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => sanitize_text_field( $city ),
				'addressRegion'   => 'Tamil Nadu',
				'addressCountry'  => 'IN',
			),
		);
	}
}
