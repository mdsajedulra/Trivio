<?php
/**
 * Theme setup and assets.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 240,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		// WooCommerce support without the heavy gallery scripts (zoom, slider, lightbox).
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 480,
				'single_image_width'    => 820,
			)
		);
		register_nav_menus(
			array(
				'categories' => 'Header category menu',
				'footer'     => 'Footer menu',
			)
		);
	}
);

/**
 * Styles and scripts. One CSS file, one deferred JS file.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$css = TRIVIO_DIR . '/assets/css/main.css';
		$js  = TRIVIO_DIR . '/assets/js/app.js';
		wp_enqueue_style( 'trivio', TRIVIO_URI . '/assets/css/main.css', array(), (string) filemtime( $css ) );
		wp_enqueue_script(
			'trivio',
			TRIVIO_URI . '/assets/js/app.js',
			array(),
			(string) filemtime( $js ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_localize_script(
			'trivio',
			'trivioData',
			array(
				'ajax'    => home_url( '/?wc-ajax=%%endpoint%%' ),
				'cartUrl' => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
				'i18n'    => array(
					'added'  => 'Added to cart',
					'view'   => 'View cart',
					'error'  => 'Something went wrong, please try again',
					'adding' => 'Adding...',
				),
			)
		);
	},
	20
);

/**
 * Preload the two self-hosted fonts that render above the fold.
 */
add_action(
	'wp_head',
	function () {
		foreach ( array( 'space-grotesk-latin-wght-normal.woff2', 'dm-sans-latin-wght-normal.woff2' ) as $font ) {
			if ( file_exists( TRIVIO_DIR . '/assets/fonts/' . $font ) ) {
				echo '<link rel="preload" href="' . esc_url( TRIVIO_URI . '/assets/fonts/' . $font ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
			}
		}
		echo '<meta name="theme-color" content="#0B1426">' . "\n";
	},
	1
);

/**
 * Self-hosted @font-face, printed inline so paths stay correct for any install path.
 */
add_action(
	'wp_head',
	function () {
		$base = esc_url( TRIVIO_URI . '/assets/fonts/' );
		echo "<style id=\"trivio-fonts\">@font-face{font-family:'Space Grotesk';font-style:normal;font-display:swap;font-weight:300 700;src:url({$base}space-grotesk-latin-wght-normal.woff2) format('woff2')}"
			. "@font-face{font-family:'DM Sans';font-style:normal;font-display:swap;font-weight:100 1000;src:url({$base}dm-sans-latin-wght-normal.woff2) format('woff2')}</style>\n";
	},
	2
);

/**
 * Body classes used by CSS.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( trivio_opt( 'notice_text' ) ) {
			$classes[] = 'has-notice';
		}
		return $classes;
	}
);

/**
 * Excerpt length for any blog/page listing.
 */
add_filter(
	'excerpt_length',
	function () {
		return 24;
	}
);
