<?php
/**
 * Front-end weight loss: remove what Trivio never uses.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

// Emoji scripts and styles.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
remove_action( 'admin_print_styles', 'print_emoji_styles' );
remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
add_filter( 'emoji_svg_url', '__return_false' );

// Head clutter.
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'wp_shortlink_wp_head' );
remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
remove_action( 'wp_head', 'wp_oembed_add_host_js' );
remove_action( 'wp_head', 'feed_links_extra', 3 );
add_filter( 'xmlrpc_enabled', '__return_false' );

// Global styles / SVG filters from block themes.
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );

// WooCommerce default CSS: the theme styles everything itself.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

/**
 * Pages where WooCommerce JavaScript (and so jQuery) is really needed.
 */
function trivio_needs_wc_js(): bool {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return false;
	}
	return is_cart() || is_checkout() || is_account_page() || is_product();
}

add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles', 'wc-blocks-style', 'wc-blocks-vendors-style', 'brands-styles', 'woocommerce-inline' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
		if ( ! is_user_logged_in() ) {
			wp_dequeue_style( 'dashicons' );
		}
		if ( ! is_admin() ) {
			wp_deregister_script( 'heartbeat' );
		}
		// Trivio has its own tiny cart counter, so never load cart fragments.
		wp_dequeue_script( 'wc-cart-fragments' );

		if ( ! trivio_needs_wc_js() ) {
			foreach ( array( 'woocommerce', 'wc-add-to-cart', 'jquery-blockui', 'js-cookie', 'wc-jquery-blockui', 'wc-js-cookie' ) as $handle ) {
				wp_dequeue_script( $handle );
			}
		}
		if ( ! is_singular() || ! comments_open() ) {
			wp_dequeue_script( 'comment-reply' );
		}
	},
	100
);

/**
 * No block CSS for core blocks we never render on the front.
 */
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

/**
 * Lighter image markup: lazy everywhere except the explicitly eager LCP image.
 */
add_filter(
	'wp_img_tag_add_decoding_attr',
	function () {
		return 'async';
	}
);
