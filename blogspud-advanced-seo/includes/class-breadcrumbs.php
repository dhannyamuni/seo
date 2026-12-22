<?php
/**
 * SEO Breadcrumbs engine with BreadcrumbList Schema and shortcode integration.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Breadcrumbs {

	/**
	 * Register shortcode.
	 */
	public function init(): void {
		add_shortcode( 'blogspud_breadcrumbs', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render HTML breadcrumbs navigation trail.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_shortcode( $atts = array() ): string {
		$items = self::get_trail_items();
		if ( empty( $items ) ) {
			return '';
		}

		$sep = esc_html( Settings::get( 'title_separator', '→' ) );
		if ( '→' === $sep || '|' === $sep ) {
			$sep = '<span class="blogspud-breadcrumb-sep" aria-hidden="true">→</span>';
		}

		$html  = '<nav class="blogspud-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'blogspud-advanced-seo' ) . '">';
		$html .= '<ol class="blogspud-breadcrumb-list">';

		$total = count( $items );
		foreach ( $items as $idx => $item ) {
			$is_last = ( $idx === $total - 1 );
			$html   .= '<li class="blogspud-breadcrumb-item' . ( $is_last ? ' current-item' : '' ) . '">';

			if ( ! $is_last && ! empty( $item['url'] ) && is_string( $item['url'] ) ) {
				$html .= '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
				$html .= ' ' . $sep . ' ';
			} else {
				$html .= '<span aria-current="page">' . esc_html( $item['name'] ) . '</span>';
			}

			$html .= '</li>';
		}

		$html .= '</ol>';
		$html .= '</nav>';

		return $html;
	}

	/**
	 * Get structured breadcrumbs trail items for current view.
	 *
	 * @return array<int, array{name: string, url: string}>
	 */
	public static function get_trail_items(): array {
		$trail = array();
		$home  = home_url( '/' );

		// 1. Home
		$trail[] = array(
			'name' => esc_html__( 'Home', 'blogspud-advanced-seo' ),
			'url'  => $home,
		);

		if ( is_front_page() ) {
			return $trail;
		}

		// 2. Singular Job Listing (Superio / WP Job Board Pro)
		$job_types = (array) Settings::get( 'job_post_types', array( 'job_listing', 'job', 'superio_job' ) );
		if ( is_singular() && in_array( get_post_type(), $job_types, true ) ) {
			$post_id = get_the_ID();

			// Jobs Hub Page
			$jobs_page_url = home_url( '/jobs/' );
			$trail[] = array(
				'name' => esc_html__( 'Jobs', 'blogspud-advanced-seo' ),
				'url'  => $jobs_page_url,
			);

			// Category (Supports both job_listing_category and job_category)
			foreach ( array( 'job_listing_category', 'job_category' ) as $tax ) {
				if ( taxonomy_exists( $tax ) ) {
					$cats = wp_get_post_terms( $post_id, $tax );
					if ( ! empty( $cats ) && ! is_wp_error( $cats ) && isset( $cats[0] ) ) {
						$cat_link = get_term_link( $cats[0] );
						if ( is_string( $cat_link ) ) {
							$trail[] = array(
								'name' => $cats[0]->name,
								'url'  => $cat_link,
							);
							break;
						}
					}
				}
			}

			// Location (Supports both job_listing_location and job_location)
			foreach ( array( 'job_listing_location', 'job_location' ) as $tax ) {
				if ( taxonomy_exists( $tax ) ) {
					$locs = wp_get_post_terms( $post_id, $tax );
					if ( ! empty( $locs ) && ! is_wp_error( $locs ) && isset( $locs[0] ) ) {
						$loc_link = get_term_link( $locs[0] );
						if ( is_string( $loc_link ) ) {
							$trail[] = array(
								'name' => $locs[0]->name,
								'url'  => $loc_link,
							);
							break;
						}
					}
				}
			}

			// Single Job Title
			$trail[] = array(
				'name' => get_the_title( $post_id ),
				'url'  => get_permalink( $post_id ),
			);
		} elseif ( is_singular() && in_array( get_post_type(), array( 'employer', 'employers', 'superio_employer', 'job_listing_employer', 'job_search_employer' ), true ) ) {
			$post_id = get_the_ID();
			$trail[] = array(
				'name' => esc_html__( 'Employers', 'blogspud-advanced-seo' ),
				'url'  => home_url( '/employers/' ),
			);
			$trail[] = array(
				'name' => get_the_title( $post_id ),
				'url'  => get_permalink( $post_id ),
			);
		} elseif ( is_singular() && in_array( get_post_type(), array( 'candidate', 'candidates', 'superio_candidate', 'employee', 'resume' ), true ) ) {
			$post_id = get_the_ID();
			$trail[] = array(
				'name' => esc_html__( 'Candidates', 'blogspud-advanced-seo' ),
				'url'  => home_url( '/candidates/' ),
			);
			$trail[] = array(
				'name' => get_the_title( $post_id ),
				'url'  => get_permalink( $post_id ),
			);
		} elseif ( is_singular( 'post' ) ) {
			$post_id = get_the_ID();
			$cats    = get_the_category( $post_id );
			if ( ! empty( $cats ) ) {
				$trail[] = array(
					'name' => $cats[0]->name,
					'url'  => get_category_link( $cats[0]->term_id ),
				);
			}
			$trail[] = array(
				'name' => get_the_title( $post_id ),
				'url'  => get_permalink( $post_id ),
			);
		} elseif ( is_page() ) {
			$post = get_post();
			if ( $post && $post->post_parent ) {
				$ancestors = array_reverse( get_post_ancestors( $post->ID ) );
				foreach ( $ancestors as $ancestor_id ) {
					$trail[] = array(
						'name' => get_the_title( $ancestor_id ),
						'url'  => get_permalink( $ancestor_id ),
					);
				}
			}
			if ( $post ) {
				$trail[] = array(
					'name' => get_the_title( $post->ID ),
					'url'  => get_permalink( $post->ID ),
				);
			}
		} elseif ( is_tax() || is_category() ) {
			$term = get_queried_object();
			if ( $term && isset( $term->name ) ) {
				// If taxonomy belongs to job board, add Jobs hub ancestor
				if ( in_array( $term->taxonomy, array( 'job_listing_category', 'job_category', 'job_listing_location', 'job_location', 'job_listing_type', 'job_type' ), true ) ) {
					$trail[] = array(
						'name' => esc_html__( 'Jobs', 'blogspud-advanced-seo' ),
						'url'  => home_url( '/jobs/' ),
					);
				}

				$tlink = get_term_link( $term );
				$trail[] = array(
					'name' => $term->name,
					'url'  => is_string( $tlink ) ? $tlink : '',
				);
			}
		}

		return apply_filters( 'blogspud_seo_breadcrumbs_trail', $trail );
	}
}
