<?php
/**
 * Trivio theme bootstrap.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

define( 'TRIVIO_VERSION', '1.0.0' );
define( 'TRIVIO_DIR', get_template_directory() );
define( 'TRIVIO_URI', get_template_directory_uri() );

require TRIVIO_DIR . '/inc/helpers.php';
require TRIVIO_DIR . '/inc/setup.php';
require TRIVIO_DIR . '/inc/performance.php';
require TRIVIO_DIR . '/inc/settings.php';

if ( class_exists( 'WooCommerce' ) ) {
	require TRIVIO_DIR . '/inc/woocommerce.php';
	require TRIVIO_DIR . '/inc/strings.php';
	require TRIVIO_DIR . '/inc/preorder.php';
	require TRIVIO_DIR . '/inc/order-status.php';
	require TRIVIO_DIR . '/inc/gateway.php';
	require TRIVIO_DIR . '/inc/showcase.php';
	require TRIVIO_DIR . '/inc/search.php';
}
