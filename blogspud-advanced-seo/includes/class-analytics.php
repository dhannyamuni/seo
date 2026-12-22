<?php
/**
 * Google Analytics 4 (GA4) integration with admin exclusion and consent awareness.
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Analytics {

	/**
	 * Register frontend tracking script hook.
	 */
	public function init(): void {
		add_action( 'wp_head', array( $this, 'output_ga4_tag' ), 2 );
	}

	/**
	 * Output GA4 gtag.js script if conditions pass.
	 */
	public function output_ga4_tag(): void {
		$measurement_id = trim( Settings::get( 'ga4_measurement_id', '' ) );
		if ( empty( $measurement_id ) ) {
			return;
		}

		// Check admin exclusion.
		if ( Settings::get( 'ga4_exclude_admin', 1 ) && current_user_can( 'manage_options' ) ) {
			echo "\n<!-- BlogSpud SEO: GA4 tracking omitted for administrator -->\n";
			return;
		}

		// Check logged in user exclusion.
		if ( Settings::get( 'ga4_exclude_logged_in', 0 ) && is_user_logged_in() ) {
			return;
		}

		$clean_id = esc_attr( $measurement_id );
		?>
<!-- Google Analytics 4 (BlogSpud SEO Pro) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $clean_id; ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '<?php echo $clean_id; ?>', {
    'anonymize_ip': true,
    'send_page_view': true
  });
</script>
<!-- /Google Analytics 4 -->
		<?php
	}
}
