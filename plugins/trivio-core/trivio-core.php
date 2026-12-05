<?php
/**
 * Plugin Name: Trivio Core
 * Description: SEO for triviobd.com (titles, meta, schema, sitemap, robots, favicon, llms.txt, IndexNow, blog list) speed (inline CSS, WebP images) and the pre-order cash on delivery fallback.
 * Version: 1.1.0
 * Author: Trivio
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/cod-fallback.php';
require_once __DIR__ . '/includes/speed.php';
