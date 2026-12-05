<?php
/**
 * Clearer English wording for a few customer-facing WooCommerce strings.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lookup table: default WooCommerce string => Trivio wording.
 */
function trivio_wc_strings(): array {
	return array(
		'Billing details'          => 'Delivery details',
		'Billing &amp; Shipping'   => 'Delivery details',
		'Billing address'          => 'Delivery address',
		'Place order'              => 'Confirm order',
		'Proceed to checkout'      => 'Proceed to checkout',
		'Available on backorder'   => 'Pre-order',
		'In stock'                 => 'Ready stock',
		'Out of stock'             => 'Not available',
		'Related products'         => 'You may also like',
		'Create an account?'       => 'Create an account? (optional)',
		'Flat rate'                => 'Delivery charge',
		'Shipping'                 => 'Delivery charge',
		'Shipping:'                => 'Delivery charge:',
		'Thank you. Your order has been received.' => 'Thank you! We have received your order.',
		'Pay with cash upon delivery.' => 'Pay in cash when you receive your order.',
	);
}

add_filter(
	'gettext_woocommerce',
	function ( $translation, $text ) {
		static $map = null;
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $translation;
		}
		if ( null === $map ) {
			$map = trivio_wc_strings();
		}
		return $map[ $text ] ?? $translation;
	},
	10,
	2
);
