<?php
/**
 * 404 error monitor, logging, and redirect creation helper (compatibility alias).
 *
 * @package BlogSpud\AdvancedSEO
 */

namespace BlogSpud\AdvancedSEO;

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-monitor-404.php';
