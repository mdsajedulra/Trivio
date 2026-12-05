<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
/**
 * Trivio speed: inline the minified theme CSS (no render-blocking request)
 * and save new image sizes as WebP.
 */
if ( ! defined( 'TRIVIO_SPEED_LOADED' ) ) {
	define( 'TRIVIO_SPEED_LOADED', true );

	// Minified theme CSS with absolute url() paths, cached per file version.
	$trivio_min_css = static function () {
		$file = get_template_directory() . '/assets/css/main.css';
		if ( ! is_readable( $file ) ) {
			return '';
		}
		$key = 'trivio_min_css_' . filemtime( $file );
		$css = get_transient( $key );
		if ( false !== $css ) {
			return $css;
		}
		$css  = (string) file_get_contents( $file );
		$base = get_template_directory_uri() . '/assets/css/';
		$css  = preg_replace_callback(
			'/url\(\s*([\'"]?)(?!data:|https?:|\/\/|\/|#)([^\'")]+)\1\s*\)/i',
			static function ( $m ) use ( $base ) {
				return 'url(' . $base . $m[2] . ')';
			},
			$css
		);
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$css = preg_replace( '/\s+/', ' ', $css );
		$css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
		$css = preg_replace( '/:\s+/', ':', $css );
		$css = str_replace( ';}', '}', trim( $css ) );
		set_transient( $key, $css, MONTH_IN_SECONDS );
		return $css;
	};

	add_filter(
		'style_loader_tag',
		static function ( $tag, $handle ) use ( $trivio_min_css ) {
			if ( 'trivio' !== $handle || is_admin() ) {
				return $tag;
			}
			$css = $trivio_min_css();
			return $css ? '<style id="trivio-css">' . $css . '</style>' . "\n" : $tag;
		},
		10,
		2
	);

	// New image sizes as WebP (smaller files, same look).
	add_filter(
		'image_editor_output_format',
		static function ( $formats ) {
			$formats['image/jpeg'] = 'image/webp';
			return $formats;
		}
	);
}
