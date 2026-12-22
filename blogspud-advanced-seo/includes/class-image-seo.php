<?php
/**
 * Image SEO optimization: automatic alt text generation, title injection, and safe preservation.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Image_SEO {

	/**
	 * Register image filtering hooks.
	 */
	public function init(): void {
		if ( ! Settings::get( 'image_seo_auto_alt', 1 ) ) {
			return;
		}

		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'filter_image_attributes' ), 10, 3 );
		add_filter( 'the_content', array( $this, 'filter_content_images' ), 20 );
		add_action( 'add_attachment', array( $this, 'auto_set_attachment_alt_on_upload' ) );
	}

	/**
	 * Automatically set alt text and title when an image is uploaded to a post or job.
	 *
	 * @param int|string $attachment_id Attachment post ID.
	 */
	public function auto_set_attachment_alt_on_upload( $attachment_id ): void {
		$id = absint( $attachment_id );
		if ( ! $id ) {
			return;
		}

		$parent_id = wp_get_post_parent_id( $id );
		if ( ! $parent_id ) {
			return;
		}

		$current_alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
		if ( empty( trim( (string) $current_alt ) ) ) {
			$alt_text = $this->generate_smart_alt_text( $parent_id );
			if ( ! empty( $alt_text ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt_text ) );
			}
		}
	}

	/**
	 * Generate clean, keyword-rich Alt Text for a post/job without street addresses.
	 *
	 * @param int|null $post_id Post ID.
	 * @return string
	 */
	public function generate_smart_alt_text( $post_id = 0 ): string {
		try {
			$pid = absint( $post_id );
			if ( ! $pid ) {
				$pid = get_the_ID();
			}
			if ( ! $pid ) {
				return 'BlogSpud Job Listing in Tiruppur';
			}

			$post = get_post( $pid );
			if ( ! $post ) {
				return 'BlogSpud Job Listing in Tiruppur';
			}

			$title = sanitize_text_field( $post->post_title );
			// Strip raw street address if present in title.
			$title = preg_replace( '/\s+(?:in\s+)?S\.?F\.?.*$/i', '', $title );

			$seo_meta = new SEO_Meta();
			$company  = $seo_meta->extract_post_company( $pid );
			$location = $seo_meta->extract_post_location( $pid );

			$parts = array();
			$parts[] = $title;

			if ( ! empty( $company ) && stripos( $title, $company ) === false ) {
				$parts[] = 'at ' . $company;
			}

			if ( ! empty( $location ) && stripos( $title, $location ) === false ) {
				$parts[] = 'in ' . $location;
			}

			$alt = implode( ' ', $parts );
			return trim( preg_replace( '/\s{2,}/', ' ', $alt ) );
		} catch ( \Throwable $e ) {
			return 'BlogSpud Job Listing';
		}
	}

	/**
	 * Filter image attributes on post thumbnails and standard attachment output.
	 *
	 * @param mixed $attr Image HTML attributes.
	 * @param mixed $attachment Attachment post object or ID.
	 * @param mixed $size Requested size.
	 * @return array<string, mixed>
	 */
	public function filter_image_attributes( $attr, $attachment = null, $size = null ): array {
		if ( ! is_array( $attr ) ) {
			$attr = array();
		}

		try {
			$preserve = (bool) Settings::get( 'image_seo_preserve_existing', 1 );

			// If alt is already present and preserve is active, check if it's junk/empty.
			if ( $preserve && ! empty( trim( (string) ( $attr['alt'] ?? '' ) ) ) ) {
				// If someone accidentally pasted a raw street address into alt, clean it.
				if ( preg_match( '/\b(S\.?F\.?|Plot|No\.|Door|Near East Rotary)\b/i', $attr['alt'] ) ) {
					$parent_id = 0;
					if ( is_object( $attachment ) && isset( $attachment->post_parent ) && $attachment->post_parent > 0 ) {
						$parent_id = $attachment->post_parent;
					} elseif ( is_numeric( $attachment ) ) {
						$parent_id = wp_get_post_parent_id( (int) $attachment );
					}
					if ( ! $parent_id ) {
						$parent_id = get_the_ID();
					}
					if ( $parent_id ) {
						$attr['alt'] = esc_attr( $this->generate_smart_alt_text( $parent_id ) );
					}
				}
				return $attr;
			}

			// Resolve parent post or current queried object.
			$post_id = 0;
			if ( is_object( $attachment ) && isset( $attachment->post_parent ) && $attachment->post_parent > 0 ) {
				$post_id = $attachment->post_parent;
			} elseif ( is_numeric( $attachment ) ) {
				$post_id = wp_get_post_parent_id( (int) $attachment );
			}
			if ( ! $post_id ) {
				$post_id = get_the_ID();
			}
			if ( ! $post_id ) {
				return $attr;
			}

			$alt_text = $this->generate_smart_alt_text( $post_id );
			if ( ! empty( $alt_text ) ) {
				$attr['alt'] = esc_attr( $alt_text );
			}

			return $attr;
		} catch ( \Throwable $e ) {
			return $attr;
		}
	}

	/**
	 * Filter <img> tags within content to ensure alt attributes are never missing.
	 *
	 * @param mixed $content Post HTML content.
	 * @return string
	 */
	public function filter_content_images( $content ): string {
		if ( ! is_string( $content ) || empty( $content ) || ! is_singular() ) {
			return is_string( $content ) ? $content : '';
		}

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return $content;
		}

		$fallback = esc_attr( $this->generate_smart_alt_text( $post_id ) );

		try {
			// Match <img> tags that lack alt or have empty alt="".
			$result = preg_replace_callback( '/<img\b([^>]*?)>/i', function ( $matches ) use ( $fallback ) {
				$img_attrs = $matches[1];
				// If has non-empty alt, keep it.
				if ( preg_match( '/\balt=["\']([^"\']+)["\']/i', $img_attrs, $m ) ) {
					if ( ! empty( trim( $m[1] ) ) ) {
						return $matches[0];
					}
				}
				// If empty alt="" or alt='', replace.
				if ( preg_match( '/\balt=["\'][\s]*["\']/i', $img_attrs ) ) {
					return '<img ' . preg_replace( '/\balt=["\'][\s]*["\']/i', 'alt="' . $fallback . '"', $img_attrs ) . '>';
				}
				// Missing alt completely.
				return '<img alt="' . $fallback . '" ' . $img_attrs . '>';
			}, $content );

			return is_string( $result ) ? $result : $content;
		} catch ( \Throwable $e ) {
			return $content;
		}
	}
}
