<?php
/**
 * WooCommerce integration: catalogue, product data, checkout, cart counter.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

/* --------------------------------------------------------------------------
 * Availability: In stock = ready stock, On backorder = pre-order.
 * ----------------------------------------------------------------------- */

/**
 * Is this product (or variation) sold as pre-order?
 *
 * @param WC_Product $product Product.
 * @param int        $qty     Quantity wanted (for stock-managed items).
 */
function trivio_is_preorder( $product, int $qty = 1 ): bool {
	if ( ! $product instanceof WC_Product ) {
		return false;
	}
	if ( 'onbackorder' === $product->get_stock_status() ) {
		return true;
	}
	return $product->managing_stock() && $product->backorders_allowed() && $product->is_on_backorder( $qty );
}

/**
 * Delivery time text for a product.
 *
 * @param WC_Product $product Product.
 */
function trivio_delivery_text( $product ): string {
	$custom = $product instanceof WC_Product ? (string) $product->get_meta( '_trivio_delivery_note' ) : '';
	if ( '' !== $custom ) {
		return $custom;
	}
	return trivio_is_preorder( $product ) ? (string) trivio_opt( 'preorder_days' ) : (string) trivio_opt( 'instock_days' );
}

/**
 * Availability line used on cards and the product page.
 *
 * @param WC_Product $product Product.
 */
function trivio_availability_html( $product ): string {
	$pre   = trivio_is_preorder( $product );
	$label = $pre ? 'Pre-order' : 'Ready stock';
	return '<p class="avail ' . ( $pre ? 'avail--pre' : 'avail--ready' ) . '"><span class="avail__dot" aria-hidden="true"></span><strong>' . esc_html( $label ) . '</strong> <span class="avail__days">' . esc_html( trivio_delivery_text( $product ) ) . ' delivery</span></p>';
}

/**
 * Product card.
 *
 * @param WC_Product $product Product.
 * @param bool       $eager   Load image eagerly (first row above the fold).
 */
function trivio_product_card( $product, bool $eager = false ): void {
	if ( ! $product instanceof WC_Product || ! $product->is_visible() ) {
		return;
	}
	$url     = $product->get_permalink();
	$title   = $product->get_name();
	$pre     = trivio_is_preorder( $product );
	$attrs   = array(
		'loading' => $eager ? 'eager' : 'lazy',
		'sizes'   => '(max-width: 640px) 50vw, (max-width: 1100px) 33vw, 300px',
		'alt'     => $title,
	);
	$img     = $product->get_image_id()
		? wp_get_attachment_image( $product->get_image_id(), 'woocommerce_thumbnail', false, array_merge( $attrs, array( 'class' => 'card__img' ) ) )
		: trivio_placeholder();
	$gallery = $product->get_gallery_image_ids();
	$alt_img = $gallery ? wp_get_attachment_image( $gallery[0], 'woocommerce_thumbnail', false, array_merge( $attrs, array( 'class' => 'card__img card__img--alt', 'loading' => 'lazy', 'alt' => '' ) ) ) : '';
	$cats    = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
	$off     = '';
	if ( $product->is_on_sale() && $product->is_type( 'simple' ) && (float) $product->get_regular_price() > 0 ) {
		$pct = (int) round( 100 - ( (float) $product->get_sale_price() / (float) $product->get_regular_price() * 100 ) );
		$off = $pct > 0 ? '-' . $pct . '%' : '';
	}
	$simple = $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
	?>
	<article class="card">
		<div class="card__media">
			<a class="card__link" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true"><?php echo $img . $alt_img; // phpcs:ignore ?></a>
			<span class="pill <?php echo $pre ? 'pill--pre' : 'pill--ready'; ?>"><?php echo $pre ? 'Pre-order' : 'Ready stock'; ?></span>
			<?php if ( $off ) : ?><span class="card__off"><?php echo esc_html( $off ); ?></span><?php endif; ?>
			<?php if ( $simple ) : ?>
				<button type="button" class="card__quick js-add" data-product="<?php echo (int) $product->get_id(); ?>"><?php echo trivio_icon( 'cart', 18 ); // phpcs:ignore ?> Add to cart</button>
			<?php else : ?>
				<a class="card__quick" href="<?php echo esc_url( $url ); ?>">Select options</a>
			<?php endif; ?>
		</div>
		<div class="card__body">
			<?php if ( $cats ) : ?><p class="card__cat"><?php echo esc_html( $cats[0] ); ?></p><?php endif; ?>
			<h3 class="card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $title ); ?></a></h3>
			<div class="card__price"><?php echo $product->get_price_html(); // phpcs:ignore ?></div>
			<p class="card__eta"><?php echo esc_html( ( $pre ? 'Delivered in ' : 'Ships in ' ) . trivio_delivery_text( $product ) ); ?></p>
		</div>
	</article>
	<?php
}

/**
 * Render a grid of products from IDs or WC_Product objects.
 *
 * @param array $products Products.
 * @param int   $eager    Number of eagerly loaded images.
 */
function trivio_product_grid( array $products, int $eager = 0 ): void {
	if ( ! $products ) {
		return;
	}
	echo '<div class="grid">';
	$i = 0;
	foreach ( $products as $p ) {
		$p = $p instanceof WC_Product ? $p : wc_get_product( $p );
		trivio_product_card( $p, $i < $eager );
		++$i;
	}
	echo '</div>';
}

/* --------------------------------------------------------------------------
 * Catalogue query: per page and ready/pre-order filter.
 * ----------------------------------------------------------------------- */

add_filter(
	'loop_shop_per_page',
	function () {
		return 24;
	}
);

add_action(
	'woocommerce_product_query',
	function ( $q ) {
		$stock = isset( $_GET['stock'] ) ? sanitize_key( wp_unslash( $_GET['stock'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! in_array( $stock, array( 'ready', 'pre' ), true ) ) {
			return;
		}
		$meta   = (array) $q->get( 'meta_query' );
		$meta[] = array(
			'key'   => '_stock_status',
			'value' => 'ready' === $stock ? 'instock' : 'onbackorder',
		);
		$q->set( 'meta_query', $meta );
	}
);

/* --------------------------------------------------------------------------
 * Admin: clearer stock labels, pre-order default, extra product fields.
 * ----------------------------------------------------------------------- */

add_filter(
	'woocommerce_product_stock_status_options',
	function ( $options ) {
		$options['instock']     = 'Ready stock (In stock)';
		$options['onbackorder'] = 'Pre-order (On backorder)';
		$options['outofstock']  = 'Not available (Out of stock)';
		return $options;
	}
);

/**
 * New products start as pre-order, the main business model.
 */
add_action(
	'admin_footer-post-new.php',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		echo "<script>document.addEventListener('DOMContentLoaded',function(){var s=document.getElementById('_stock_status');if(s){s.value='onbackorder';s.dispatchEvent(new Event('change',{bubbles:true}));}var b=document.getElementById('_backorders');if(b&&b.value==='no'){b.value='notify';}});</script>";
	}
);

add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_trivio_delivery_note',
				'label'       => 'Delivery time (optional)',
				'placeholder' => 'Leave empty to use the time from Trivio settings',
				'desc_tip'    => true,
				'description' => 'A custom delivery time for this product only, e.g. 20-25 days',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_trivio_size_chart',
				'label'       => 'Size chart image URL',
				'placeholder' => 'https://',
				'desc_tip'    => true,
				'description' => 'Media Library- upload the image and paste its link here. It appears on the product page in the "Size chart" section.',
			)
		);
		echo '</div>';
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification -- WooCommerce verifies the product save nonce.
		if ( isset( $_POST['_trivio_delivery_note'] ) ) {
			$product->update_meta_data( '_trivio_delivery_note', sanitize_text_field( wp_unslash( $_POST['_trivio_delivery_note'] ) ) );
		}
		if ( isset( $_POST['_trivio_size_chart'] ) ) {
			$product->update_meta_data( '_trivio_size_chart', esc_url_raw( wp_unslash( $_POST['_trivio_size_chart'] ) ) );
		}
		// phpcs:enable
	}
);

/* --------------------------------------------------------------------------
 * Single product: Buy now button and redirect.
 * ----------------------------------------------------------------------- */

add_action(
	'woocommerce_after_add_to_cart_button',
	function () {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( $product->is_type( 'simple' ) ) {
			echo '<input type="hidden" name="add-to-cart" value="' . (int) $product->get_id() . '">';
		}
		echo '<button type="submit" name="trivio_buy_now" value="1" class="btn btn--accent btn--lg buy-now">Buy now</button>';
	}
);

add_filter(
	'woocommerce_add_to_cart_redirect',
	function ( $url ) {
		if ( ! empty( $_REQUEST['trivio_buy_now'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return wc_get_checkout_url();
		}
		return $url;
	}
);

add_filter(
	'woocommerce_product_single_add_to_cart_text',
	function () {
		return 'Add to cart';
	}
);

/* --------------------------------------------------------------------------
 * Checkout: short Bangladeshi form.
 * ----------------------------------------------------------------------- */

add_filter(
	'woocommerce_checkout_fields',
	function ( $fields ) {
		$keep = array( 'billing_first_name', 'billing_phone', 'billing_address_1', 'billing_country', 'billing_email' );
		foreach ( array_keys( $fields['billing'] ) as $key ) {
			if ( ! in_array( $key, $keep, true ) ) {
				unset( $fields['billing'][ $key ] );
			}
		}
		$fields['billing']['billing_first_name'] = array_merge(
			$fields['billing']['billing_first_name'] ?? array(),
			array(
				'label'        => 'Your name',
				'placeholder'  => 'Your full name',
				'class'        => array( 'form-row-wide' ),
				'required'     => true,
				'priority'     => 10,
				'autocomplete' => 'name',
			)
		);
		$fields['billing']['billing_phone'] = array_merge(
			$fields['billing']['billing_phone'] ?? array(),
			array(
				'label'       => 'Mobile number',
				'placeholder' => '01XXXXXXXXX',
				'class'       => array( 'form-row-wide' ),
				'required'    => true,
				'priority'    => 20,
				'type'        => 'tel',
			)
		);
		$fields['billing']['billing_address_1'] = array_merge(
			$fields['billing']['billing_address_1'] ?? array(),
			array(
				'label'       => 'Full address',
				'placeholder' => 'House/road, area, thana, district',
				'class'       => array( 'form-row-wide' ),
				'required'    => true,
				'priority'    => 30,
			)
		);
		if ( isset( $fields['billing']['billing_email'] ) ) {
			$fields['billing']['billing_email']['label']    = 'Email (optional)';
			$fields['billing']['billing_email']['required'] = false;
			$fields['billing']['billing_email']['priority'] = 40;
			$fields['billing']['billing_email']['class']    = array( 'form-row-wide' );
		}
		if ( isset( $fields['billing']['billing_country'] ) ) {
			$fields['billing']['billing_country']['priority'] = 90;
			$fields['billing']['billing_country']['class']    = array( 'form-row-wide', 'is-hidden' );
		}
		if ( isset( $fields['order']['order_comments'] ) ) {
			$fields['order']['order_comments']['label']       = 'Order notes (optional)';
			$fields['order']['order_comments']['placeholder'] = 'Anything about size, colour or delivery we should know?';
		}
		return $fields;
	},
	20
);

/**
 * Accept 01XXXXXXXXX, +8801XXXXXXXXX or 8801XXXXXXXXX; store as 01XXXXXXXXX.
 */
add_action(
	'woocommerce_after_checkout_validation',
	function ( $data, $errors ) {
		$phone = preg_replace( '/\D+/', '', (string) ( $data['billing_phone'] ?? '' ) );
		$phone = preg_replace( '/^880/', '0', $phone );
		if ( ! preg_match( '/^01[3-9]\d{8}$/', $phone ) ) {
			$errors->add( 'billing_phone', 'Please enter a valid 11-digit mobile number (e.g. 017XXXXXXXX).' );
		}
	},
	10,
	2
);

add_filter(
	'woocommerce_process_checkout_field_billing_phone',
	function ( $phone ) {
		$digits = preg_replace( '/\D+/', '', (string) $phone );
		return preg_replace( '/^880/', '0', $digits );
	}
);

// Bangladesh needs no postcode or state on this store.
add_filter(
	'woocommerce_get_country_locale',
	function ( $locale ) {
		$locale['BD']['postcode']['required'] = false;
		$locale['BD']['postcode']['hidden']   = true;
		$locale['BD']['state']['required']    = false;
		$locale['BD']['state']['hidden']      = true;
		$locale['BD']['city']['required']     = false;
		return $locale;
	}
);

/* --------------------------------------------------------------------------
 * Delivery charges read from WooCommerce shipping (for display).
 * ----------------------------------------------------------------------- */

/**
 * List of enabled flat-rate methods: [ [label, cost], ... ].
 */
function trivio_shipping_rates(): array {
	$cached = get_transient( 'trivio_ship_rates' );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$rates = array();
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			foreach ( $zone['shipping_methods'] as $method ) {
				if ( 'yes' !== $method->enabled ) {
					continue;
				}
				$cost    = 'free_shipping' === $method->id ? 0 : (float) $method->get_option( 'cost', 0 );
				$rates[] = array( $method->get_title(), $cost );
			}
		}
	}
	set_transient( 'trivio_ship_rates', $rates, DAY_IN_SECONDS );
	return $rates;
}

add_action(
	'updated_option',
	function ( $option ) {
		if ( 0 === strpos( $option, 'woocommerce_flat_rate' ) || 0 === strpos( $option, 'woocommerce_free_shipping' ) ) {
			delete_transient( 'trivio_ship_rates' );
		}
	}
);
add_action(
	'woocommerce_shipping_zone_method_added',
	function () {
		delete_transient( 'trivio_ship_rates' );
	}
);
add_action(
	'woocommerce_shipping_zone_method_deleted',
	function () {
		delete_transient( 'trivio_ship_rates' );
	}
);
add_action(
	'woocommerce_shipping_zone_method_status_toggled',
	function () {
		delete_transient( 'trivio_ship_rates' );
	}
);

/* --------------------------------------------------------------------------
 * Tiny cart counter endpoint (page-cache friendly): /?wc-ajax=trivio_cart
 * ----------------------------------------------------------------------- */

add_action(
	'wc_ajax_trivio_cart',
	function () {
		nocache_headers();
		$count = ( WC()->cart ) ? WC()->cart->get_cart_contents_count() : 0;
		wp_send_json( array( 'count' => (int) $count ) );
	}
);

/**
 * Current cart count for the first render.
 */
function trivio_cart_count(): int {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/* --------------------------------------------------------------------------
 * Small output tweaks.
 * ----------------------------------------------------------------------- */

add_filter(
	'woocommerce_breadcrumb_defaults',
	function ( $d ) {
		$d['delimiter']   = '<span class="crumbs__sep" aria-hidden="true">/</span>';
		$d['wrap_before'] = '<nav class="crumbs" aria-label="Breadcrumb">';
		$d['wrap_after']  = '</nav>';
		$d['home']        = 'Home';
		return $d;
	}
);

add_filter(
	'woocommerce_order_item_display_meta_key',
	function ( $key ) {
		return in_array( $key, array( 'Backordered', __( 'Backordered', 'woocommerce' ) ), true ) ? 'Pre-order' : $key;
	}
);

// Show a clear "pre-order" note under cart lines that will be imported.
add_filter(
	'woocommerce_cart_item_backorder_notification',
	function () {
		return '<p class="backorder_notification">Pre-order: ' . esc_html( (string) trivio_opt( 'preorder_days' ) ) . ' delivery</p>';
	}
);

// Shortcode for the contact page: [trivio_contact].
add_shortcode(
	'trivio_contact',
	function () {
		ob_start();
		echo '<ul class="contact-list">';
		if ( trivio_opt( 'phone' ) ) {
			echo '<li>' . trivio_icon( 'phone' ) . '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', (string) trivio_opt( 'phone' ) ) ) . '">' . esc_html( (string) trivio_opt( 'phone' ) ) . '</a></li>'; // phpcs:ignore
		}
		if ( trivio_whatsapp_url() ) {
			echo '<li>' . trivio_icon( 'whatsapp' ) . '<a href="' . esc_url( trivio_whatsapp_url( 'Hello Trivio' ) ) . '" rel="noopener" target="_blank">Message us on WhatsApp</a></li>'; // phpcs:ignore
		}
		if ( trivio_opt( 'email' ) ) {
			echo '<li>' . trivio_icon( 'mail' ) . '<a href="mailto:' . esc_attr( (string) trivio_opt( 'email' ) ) . '">' . esc_html( (string) trivio_opt( 'email' ) ) . '</a></li>'; // phpcs:ignore
		}
		if ( trivio_opt( 'address' ) ) {
			echo '<li>' . trivio_icon( 'pin' ) . '<span>' . esc_html( (string) trivio_opt( 'address' ) ) . '</span></li>'; // phpcs:ignore
		}
		echo '</ul>';
		return ob_get_clean();
	}
);

// Show prices as "Tk 1,250" (Latin text instead of the Bengali taka sign).
add_filter(
	'woocommerce_currency_symbol',
	function ( $symbol, $currency ) {
		return 'BDT' === $currency ? 'Tk' : $symbol;
	},
	10,
	2
);
