<?php
/**
 * RSS Feed Enhancer & Content Scraper Protection Engine.
 *
 * Appends automated copyright notices, canonical backlinks, and job apply links
 * to WordPress RSS feeds, protecting your content when aggregators scrape feeds.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RSS_Protector {

	/**
	 * Register RSS content filters.
	 */
	public function init(): void {
		if ( ! Settings::get( 'rss_protection_enabled', 1 ) ) {
			return;
		}

		add_filter( 'the_excerpt_rss', array( $this, 'filter_feed_content' ), 20 );
		add_filter( 'the_content_feed', array( $this, 'filter_feed_content' ), 20 );
	}

	/**
	 * Append attribution and canonical backlinks to feed content.
	 *
	 * @param string $content Current post content/excerpt in feed.
	 * @return string Modified feed content.
	 */
	public function filter_feed_content( string $content ): string {
		if ( ! is_feed() ) {
			return $content;
		}

		$post_id    = get_the_ID();
		$post_title = get_the_title( $post_id );
		$post_url   = get_permalink( $post_id );
		$site_title = get_bloginfo( 'name' );
		$site_url   = home_url( '/' );

		$custom_footer = (string) Settings::get( 'rss_feed_footer', '' );

		if ( empty( trim( $custom_footer ) ) ) {
			// Default high-authority attribution notice.
			$footer  = '<div style="margin-top: 15px; padding-top: 10px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #64748b;">';
			$footer .= sprintf(
				'<p>The post <a href="%s">%s</a> appeared first on <a href="%s">%s</a> — Premier Job &amp; Career Hub in Tiruppur, India.</p>',
				esc_url( $post_url ),
				esc_html( $post_title ),
				esc_url( $site_url ),
				esc_html( $site_title )
			);
			$footer .= '</div>';
		} else {
			$footer = wp_kses_post(
				str_replace(
					array( '%post_title%', '%post_url%', '%site_title%', '%site_url%' ),
					array( esc_html( $post_title ), esc_url( $post_url ), esc_html( $site_title ), esc_url( $site_url ) ),
					$custom_footer
				)
			);
		}

		return $content . "\n" . $footer;
	}
}
