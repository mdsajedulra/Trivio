<?php
/**
 * Small helpers used across templates.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values for every Trivio setting.
 */
function trivio_defaults(): array {
	return array(
		'notice_text'        => 'Ready stock delivered in 1-3 days. Pre-order delivered in 15-20 days.',
		'preorder_days'      => '15-20 days',
		'instock_days'       => '1-3 days',
		'advance_percent'    => 0,
		'advance_shipping'   => 1,
		'whatsapp'           => '',
		'phone'              => '',
		'email'              => '',
		'address'            => 'Dhaka, Bangladesh',
		'facebook'           => '',
		'instagram'          => '',
		'youtube'            => '',
		'tiktok'             => '',
		'hero_title'         => 'Crafted to be noticed. Delivered to your door.',
		'hero_text'          => 'Premium shoes, bags, watches and accessories. Ready stock in days, or pre-order with a small advance.',
		'hero_image'         => 0,
		'home_cats'          => array(),
		'home_per_section'   => 8,
		'showcase_enable'    => 1,
		'showcase_title'     => 'Take a closer look',
		'showcase_source'    => 'featured',
		'showcase_count'     => 7,
		'showcase_ids'       => array(),
		'footer_about'       => 'Trivio brings premium shoes, bags, watches and accessories to your door, anywhere in Bangladesh.',
		'delivery_info'      => "Ready stock items are usually delivered within 1-3 working days.\nPre-order items are usually delivered within 15-20 days of confirmation.\nPre-order items are reserved just for you, so please check the size, colour and price carefully before ordering.",
		'return_info'        => "Report any problem within 48 hours of receiving your order.\nAn unboxing video is required for damaged or incorrect items.\nAfter verification we will replace the item or refund your money.",
	);
}

/**
 * Read one Trivio setting.
 *
 * @param string $key Setting key.
 * @return mixed
 */
function trivio_opt( string $key ) {
	static $opts = null;
	if ( null === $opts ) {
		$saved = get_option( 'trivio_options', array() );
		$opts  = wp_parse_args( is_array( $saved ) ? $saved : array(), trivio_defaults() );
	}
	return $opts[ $key ] ?? null;
}

/**
 * Plain money string: Tk 1,250
 */
function trivio_money( $amount ): string {
	return 'Tk ' . number_format( (float) $amount, 0, '.', ',' );
}

/**
 * WhatsApp link with an optional prefilled message.
 */
function trivio_whatsapp_url( string $text = '' ): string {
	$num = preg_replace( '/\D+/', '', (string) trivio_opt( 'whatsapp' ) );
	if ( '' === $num ) {
		return '';
	}
	if ( 0 === strpos( $num, '01' ) ) {
		$num = '88' . $num;
	}
	return 'https://wa.me/' . $num . ( $text ? '?text=' . rawurlencode( $text ) : '' );
}

/**
 * URL of a page by slug, or empty string.
 */
function trivio_page_url( string $slug ): string {
	$page = get_page_by_path( $slug );
	return ( $page && 'publish' === $page->post_status ) ? get_permalink( $page ) : '';
}

/**
 * Inline SVG icon.
 *
 * @param string $name Icon name.
 * @param int    $size Pixel size.
 */
function trivio_icon( string $name, int $size = 22 ): string {
	$paths = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
		'cart'     => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"/><circle cx="10" cy="20.5" r="1.3"/><circle cx="17" cy="20.5" r="1.3"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'truck'    => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/>',
		'plane'    => '<path d="M10.5 13.5 3 11l1.5-1.5 8 1L17 6c1-1 2.6-1.3 3.2-.7.6.6.3 2.2-.7 3.2l-4.5 4.5 1 8L14.5 22.5 12 15l-3 3v2.5L7.5 22l-1-3.5L3 17.5 4.5 16H7l3-3"/>',
		'box'      => '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/>',
		'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'shield'   => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
		'chat'     => '<path d="M4 5h16v11H9l-5 4z"/>',
		'pin'      => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'heart'    => '<path d="M12 20s-8-4.9-8-10.6A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8 2.4C20 15.1 12 20 12 20z"/>',
		'tap'      => '<path d="M9 11V5.5a1.5 1.5 0 0 1 3 0V10l4.4 1a2 2 0 0 1 1.6 2.2L17.3 19a2 2 0 0 1-2 1.8H11a2 2 0 0 1-1.6-.8L5.8 15a1.5 1.5 0 0 1 2.2-2L9 14"/>',
		'wallet'   => '<path d="M4 7h15a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"/><path d="M4 7l11-3v3M16 13h2"/>',
		'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'phone'    => '<path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'mail'     => '<path d="M3 6h18v12H3z"/><path d="m3 6 9 7 9-7"/>',
		'star'     => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/>',
		'facebook' => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v7h4v-7h3l1-4h-4V8.5a.5.5 0 0 1 .5-.5"/>',
		'instagram'=> '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="3.8"/><circle cx="17.3" cy="6.7" r=".6"/>',
		'youtube'  => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9 5 3-5 3z"/>',
		'tiktok'   => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.5 2.6 2.3 4.4 5 4.6"/>',
		'whatsapp' => '<path d="M4 20l1.2-4.2A8 8 0 1 1 8.4 19z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.6-2-1-1 1a5 5 0 0 1-2.4-2.4l1-1-1-2z"/>',
	);
	$d = $paths[ $name ] ?? '';
	return '<svg class="icon icon--' . esc_attr( $name ) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $d . '</svg>';
}

/**
 * Brand mark: three roads meeting at one point.
 *
 * @param int  $size Pixel size.
 * @param bool $dark Use the light-on-dark variant.
 */
function trivio_mark( int $size = 34, bool $dark = false ): string {
	$c = $dark ? array( '#2CC4B1', '#F7A24B', '#7D8CF0', '#FFFFFF', '#14213D' ) : array( '#0E9F8E', '#F28C28', '#4356D6', '#14213D', '#FFFFFF' );
	return '<svg class="mark" width="' . $size . '" height="' . $size . '" viewBox="0 0 120 120" aria-hidden="true" focusable="false">'
		. '<path d="M20 20 L60 62" stroke="' . $c[0] . '" stroke-width="16" stroke-linecap="round" fill="none"/>'
		. '<path d="M100 20 L60 62" stroke="' . $c[1] . '" stroke-width="16" stroke-linecap="round" fill="none"/>'
		. '<path d="M60 62 L60 104" stroke="' . $c[2] . '" stroke-width="16" stroke-linecap="round" fill="none"/>'
		. '<circle cx="60" cy="62" r="15" fill="' . $c[3] . '" stroke="' . $c[4] . '" stroke-width="5"/></svg>';
}

/**
 * Site logo: custom logo if set, else the brand mark plus wordmark.
 *
 * @param bool $dark Light-on-dark variant.
 */
function trivio_logo( bool $dark = false ): string {
	if ( ! $dark && has_custom_logo() ) {
		return get_custom_logo();
	}
	return '<a class="logo' . ( $dark ? ' logo--dark' : '' ) . '" href="' . esc_url( home_url( '/' ) ) . '" rel="home" aria-label="Trivio">'
		. trivio_mark( 34, $dark ) . '<span class="logo__word">trivio</span></a>';
}

/**
 * Placeholder artwork when a product has no image.
 */
function trivio_placeholder(): string {
	return '<span class="ph" aria-hidden="true">' . trivio_mark( 64 ) . '</span>';
}

/**
 * Split a textarea setting into lines.
 */
function trivio_lines( string $key ): array {
	return array_values( array_filter( array_map( 'trim', explode( "\n", (string) trivio_opt( $key ) ) ) ) );
}
