<?php
/**
 * Orphan content detector: identifies published jobs, pages, and posts with zero or low inbound links.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Orphan_Pages {

	/**
	 * Find candidate orphan items in the database.
	 *
	 * @param int $limit Number of items to return. Default 25.
	 * @param string $post_type Post type filter.
	 * @return array<int, array<string, mixed>>
	 */
	public static function find_orphans( int $limit = 25, string $post_type = 'job_listing' ): array {
		global $wpdb;

		// 1. Fetch published posts of target type.
		$posts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_title, post_name FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type = %s ORDER BY ID DESC LIMIT %d",
				$post_type,
				$limit
			)
		);

		if ( empty( $posts ) ) {
			return array();
		}

		$orphans = array();

		foreach ( $posts as $p ) {
			$slug = $p->post_name;
			if ( empty( $slug ) ) {
				continue;
			}

			// Count occurrences of this slug in other posts' content.
			$inbound_count = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND ID != %d AND post_content LIKE %s",
					$p->ID,
					'%' . $wpdb->esc_like( '/' . $slug ) . '%'
				)
			);

			if ( $inbound_count === 0 ) {
				$orphans[] = array(
					'id'            => $p->ID,
					'title'         => $p->post_title,
					'url'           => get_permalink( $p->ID ),
					'inbound_count' => 0,
					'type'          => $post_type,
				);
			}
		}

		return $orphans;
	}
}
