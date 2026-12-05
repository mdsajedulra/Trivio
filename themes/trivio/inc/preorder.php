<?php
/**
 * Pre-order rules: advance amount, payment choice, order flags, timeline.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Advance needed for the current cart (0 = no advance, COD allowed).
 *
 * @return array{advance: float, pre_subtotal: float, total: float}
 */
function trivio_cart_advance(): array {
	$out = array(
		'advance'      => 0.0,
		'pre_subtotal' => 0.0,
		'total'        => 0.0,
	);
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $out;
	}
	$cart = WC()->cart;
	foreach ( $cart->get_cart() as $item ) {
		$product = $item['data'] ?? null;
		if ( $product && trivio_is_preorder( $product, (int) $item['quantity'] ) ) {
			$out['pre_subtotal'] += (float) $item['line_total'] + (float) $item['line_tax'];
		}
	}
	$out['total'] = (float) $cart->get_total( 'edit' );
	if ( $out['pre_subtotal'] <= 0 ) {
		return $out;
	}
	$pct     = (int) trivio_opt( 'advance_percent' );
	$advance = $pct > 0 ? ceil( $out['pre_subtotal'] * $pct / 100 ) : 0;
	if ( (int) trivio_opt( 'advance_shipping' ) ) {
		$advance += (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
	}
	$out['advance'] = (float) min( $advance, $out['total'] );
	return $out;
}

/**
 * Cart has at least one pre-order line.
 */
function trivio_cart_has_preorder(): bool {
	return trivio_cart_advance()['pre_subtotal'] > 0;
}

/**
 * Pre-order cart with advance: only the advance gateway. Otherwise: no advance gateway.
 */
add_filter(
	'woocommerce_available_payment_gateways',
	function ( $gateways ) {
		if ( is_admin() || ! WC()->cart || ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) ) {
			return $gateways;
		}
		$advance = trivio_cart_advance()['advance'];
		if ( $advance > 0 ) {
			// Keep COD as a fallback until bKash/Nagad numbers are set up.
			if ( isset( $gateways['trivio_advance'] ) ) {
				unset( $gateways['cod'] );
			}
		} else {
			unset( $gateways['trivio_advance'] );
		}
		return $gateways;
	}
);

/**
 * Notice above the checkout form explaining the advance.
 */
add_action(
	'woocommerce_review_order_before_payment',
	function () {
		$a = trivio_cart_advance();
		if ( $a['pre_subtotal'] <= 0 ) {
			return;
		}
		echo '<div class="pay-note">';
		echo '<p><strong>Your cart has pre-order items.</strong> They are reserved just for you and delivered in ' . esc_html( (string) trivio_opt( 'preorder_days' ) ) . '.</p>';
		if ( $a['advance'] > 0 ) {
			echo '<dl class="pay-split"><div><dt>Advance now</dt><dd>' . esc_html( (string) ( trivio_money( $a['advance'] ) ) ) . '</dd></div><div><dt>On delivery</dt><dd>' . esc_html( (string) ( trivio_money( $a['total'] - $a['advance'] ) ) ) . '</dd></div></dl>';
		}
		echo '</div>';
	}
);

/**
 * Remember on the order which lines were pre-order and how much advance was due.
 */
add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$a = trivio_cart_advance();
		$order->update_meta_data( '_trivio_has_preorder', $a['pre_subtotal'] > 0 ? 'yes' : 'no' );
		$order->update_meta_data( '_trivio_advance_due', (string) $a['advance'] );
	}
);

add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $item, $cart_item_key, $values ) {
		$product = $values['data'] ?? null;
		if ( $product && trivio_is_preorder( $product, (int) $values['quantity'] ) ) {
			$item->add_meta_data( '_trivio_preorder', 'yes', true );
		}
	},
	10,
	3
);

/* --------------------------------------------------------------------------
 * Timeline (thank-you page, My account > order, tracking page).
 * ----------------------------------------------------------------------- */

/**
 * Steps for an order. Each: [status-slugs-that-reach-this-step, label].
 *
 * @param WC_Order $order Order.
 */
function trivio_order_steps( $order ): array {
	$pre = 'yes' === $order->get_meta( '_trivio_has_preorder' );
	$steps = array(
		array( 'pending,on-hold', 'Order received' ),
		array( 'processing', 'Order confirmed' ),
	);
	if ( $pre ) {
		$steps[] = array( 'sourcing', 'Being prepared' );
		$steps[] = array( 'in-transit', 'In transit' );
		$steps[] = array( 'at-warehouse', 'Arrived at our warehouse' );
	}
	$steps[] = array( 'out-delivery', 'Out for delivery' );
	$steps[] = array( 'completed', 'Delivered' );
	return $steps;
}

/**
 * Render the order progress timeline.
 *
 * @param WC_Order $order Order.
 */
function trivio_order_timeline( $order ): void {
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	$status = $order->get_status();
	if ( in_array( $status, array( 'cancelled', 'refunded', 'failed' ), true ) ) {
		echo '<div class="timeline-stop"><strong>This order is ' . esc_html( strtolower( wc_get_order_status_name( $status ) ) ) . '.</strong> Contact us if you have any questions.</div>';
		return;
	}
	$steps   = trivio_order_steps( $order );
	$current = 0;
	foreach ( $steps as $i => $step ) {
		if ( in_array( $status, explode( ',', $step[0] ), true ) ) {
			$current = $i;
		}
	}
	echo '<ol class="timeline" aria-label="Order status">';
	foreach ( $steps as $i => $step ) {
		$state = $i < $current ? 'done' : ( $i === $current ? 'now' : 'next' );
		echo '<li class="timeline__step is-' . esc_attr( $state ) . '"' . ( 'now' === $state ? ' aria-current="step"' : '' ) . '><span class="timeline__dot">' . ( 'done' === $state ? trivio_icon( 'check', 14 ) : '' ) . '</span><span class="timeline__label">' . esc_html( $step[1] ) . '</span></li>'; // phpcs:ignore
	}
	echo '</ol>';
}

/**
 * Advance payment summary box for an order.
 *
 * @param WC_Order $order Order.
 */
function trivio_advance_box( $order ): void {
	$advance = (float) $order->get_meta( '_trivio_advance_due' );
	if ( $advance <= 0 ) {
		return;
	}
	$trx    = (string) $order->get_meta( '_trivio_trx' );
	$method = (string) $order->get_meta( '_trivio_pay_method' );
	echo '<div class="advance-box">';
	echo '<dl class="pay-split"><div><dt>Advance</dt><dd>' . esc_html( (string) ( trivio_money( $advance ) ) ) . '</dd></div><div><dt>Pay on delivery</dt><dd>' . esc_html( (string) ( trivio_money( (float) $order->get_total() - $advance ) ) ) . '</dd></div></dl>';
	if ( $trx ) {
		echo '<p class="advance-box__trx">' . esc_html( $method ) . ' transaction ID: <code>' . esc_html( $trx ) . '</code></p>';
	}
	if ( 'on-hold' === $order->get_status() ) {
		echo '<p>We will verify your payment and confirm your order, usually within a few hours.</p>';
	}
	echo '</div>';
}

add_action(
	'woocommerce_thankyou',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		echo '<section class="ty-extra">';
		echo '<h2>Order status</h2>';
		trivio_order_timeline( $order );
		trivio_advance_box( $order );
		$wa = trivio_whatsapp_url( 'Hello, my order number is #' . $order->get_order_number() );
		echo '<div class="ty-actions">';
		if ( $wa ) {
			echo '<a class="btn btn--wa" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">' . trivio_icon( 'whatsapp', 20 ) . ' Contact us on WhatsApp</a>'; // phpcs:ignore
		}
		$track = trivio_page_url( 'track-order' );
		if ( $track ) {
			echo '<a class="btn btn--line" href="' . esc_url( $track ) . '">Track your order</a>';
		}
		echo '<a class="btn btn--line" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Continue shopping</a>';
		echo '</div></section>';
	},
	5
);

add_action(
	'woocommerce_view_order',
	function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			echo '<section class="ty-extra">';
			trivio_order_timeline( $order );
			trivio_advance_box( $order );
			echo '</section>';
		}
	},
	5
);

/**
 * Admin order screen: advance details next to the billing address.
 */
add_action(
	'woocommerce_admin_order_data_after_billing_address',
	function ( $order ) {
		$advance = (float) $order->get_meta( '_trivio_advance_due' );
		$pre     = 'yes' === $order->get_meta( '_trivio_has_preorder' );
		echo '<div class="trivio-admin-advance" style="margin-top:12px;padding:10px 12px;border:1px solid #dcdcde;border-radius:6px;background:#fff">';
		echo '<p style="margin:0 0 6px"><strong>' . ( $pre ? 'Pre-order order' : 'Ready stock order' ) . '</strong></p>';
		if ( $advance > 0 ) {
			echo '<p style="margin:0">Advance: <strong>' . esc_html( trivio_money( $advance ) ) . '</strong>, Remaining (COD): <strong>' . esc_html( trivio_money( (float) $order->get_total() - $advance ) ) . '</strong></p>';
			foreach ( array(
				'_trivio_pay_method' => 'Method',
				'_trivio_sender'     => 'Sent from',
				'_trivio_trx'        => 'Transaction ID',
			) as $key => $label ) {
				$val = (string) $order->get_meta( $key );
				if ( '' !== $val ) {
					echo '<p style="margin:0">' . esc_html( $label ) . ': <code>' . esc_html( $val ) . '</code></p>';
				}
			}
			echo '<p style="margin:6px 0 0;color:#646970">Verify the payment, then set the status to Processing.</p>';
		}
		echo '</div>';
	}
);
