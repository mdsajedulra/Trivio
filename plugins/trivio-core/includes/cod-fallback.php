<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( defined( 'TRIVIO_COD_LOADED' ) ) { return; }
define( 'TRIVIO_COD_LOADED', true );
/**
 * Trivio: keep cash on delivery available for pre-order carts
 * until bKash/Nagad numbers are set in the advance payment gateway.
 */
add_filter(
	'woocommerce_available_payment_gateways',
	function ( $gateways ) {
		if ( is_admin() || isset( $gateways['trivio_advance'] ) || isset( $gateways['cod'] ) || ! function_exists( 'WC' ) ) {
			return $gateways;
		}
		$all = WC()->payment_gateways() ? WC()->payment_gateways()->payment_gateways() : array();
		if ( isset( $all['cod'] ) && 'yes' === $all['cod']->enabled ) {
			$gateways['cod'] = $all['cod'];
		}
		return $gateways;
	},
	20
);
