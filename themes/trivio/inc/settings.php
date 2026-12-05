<?php
/**
 * Dashboard page: Trivio > Settings.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Trivio Settings', 'Trivio', 'manage_options', 'trivio-settings', 'trivio_render_settings', 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120"><path d="M20 20 L60 62" stroke="#a7aaad" stroke-width="16" stroke-linecap="round" fill="none"/><path d="M100 20 L60 62" stroke="#a7aaad" stroke-width="16" stroke-linecap="round" fill="none"/><path d="M60 62 L60 104" stroke="#a7aaad" stroke-width="16" stroke-linecap="round" fill="none"/><circle cx="60" cy="62" r="14" fill="#a7aaad"/></svg>' ), 56 );
	}
);

add_action(
	'admin_init',
	function () {
		register_setting(
			'trivio_settings',
			'trivio_options',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'trivio_sanitize_options',
				'default'           => array(),
			)
		);
	}
);

/**
 * Assets for the settings screen only.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'toplevel_page_trivio-settings' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		$css = TRIVIO_DIR . '/assets/css/admin.css';
		wp_enqueue_style( 'trivio-admin', TRIVIO_URI . '/assets/css/admin.css', array(), file_exists( $css ) ? (string) filemtime( $css ) : TRIVIO_VERSION );
		if ( class_exists( 'WooCommerce' ) ) {
			wp_enqueue_style( 'woocommerce_admin_styles' );
			wp_enqueue_script( 'wc-enhanced-select' );
			wp_enqueue_script( 'jquery-ui-sortable' );
		}
	}
);

/**
 * Sanitize the whole options array.
 *
 * @param mixed $input Raw input.
 */
function trivio_sanitize_options( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	$text  = array( 'notice_text', 'preorder_days', 'instock_days', 'whatsapp', 'phone', 'address', 'hero_title', 'showcase_title' );
	foreach ( $text as $key ) {
		$out[ $key ] = sanitize_text_field( wp_unslash( $input[ $key ] ?? '' ) );
	}
	foreach ( array( 'hero_text', 'footer_about', 'delivery_info', 'return_info' ) as $key ) {
		$out[ $key ] = sanitize_textarea_field( wp_unslash( $input[ $key ] ?? '' ) );
	}
	foreach ( array( 'facebook', 'instagram', 'youtube', 'tiktok' ) as $key ) {
		$out[ $key ] = esc_url_raw( wp_unslash( $input[ $key ] ?? '' ) );
	}
	$out['email']            = sanitize_email( wp_unslash( $input['email'] ?? '' ) );
	$out['advance_percent']  = max( 0, min( 100, absint( $input['advance_percent'] ?? 0 ) ) );
	$out['advance_shipping'] = empty( $input['advance_shipping'] ) ? 0 : 1;
	$out['hero_image']       = absint( $input['hero_image'] ?? 0 );
	$out['home_per_section'] = max( 4, min( 24, absint( $input['home_per_section'] ?? 8 ) ) );
	$out['showcase_enable']  = empty( $input['showcase_enable'] ) ? 0 : 1;
	$src                     = sanitize_text_field( wp_unslash( $input['showcase_source'] ?? 'featured' ) );
	$out['showcase_source']  = preg_match( '/^(featured|picked|ready|pre|cat:\d+)$/', $src ) ? $src : 'featured';
	$out['showcase_count']   = max( 3, min( 9, absint( $input['showcase_count'] ?? 7 ) ) );
	$out['showcase_ids']     = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $input['showcase_ids'] ?? array() ) ) ) ) );
	$out['home_cats']        = array_values( array_filter( array_map( 'absint', (array) ( $input['home_cats'] ?? array() ) ) ) );
	return $out;
}

/**
 * Store numbers for the header cards.
 */
function trivio_dashboard_stats(): array {
	$stats = array(
		'ready'   => 0,
		'pre'     => 0,
		'verify'  => 0,
		'today'   => 0,
		'revenue' => 0.0,
	);
	if ( ! class_exists( 'WooCommerce' ) ) {
		return $stats;
	}
	$base           = array(
		'status' => 'publish',
		'limit'  => -1,
		'return' => 'ids',
	);
	$stats['ready'] = count( wc_get_products( array_merge( $base, array( 'stock_status' => 'instock' ) ) ) );
	$stats['pre']   = count( wc_get_products( array_merge( $base, array( 'stock_status' => 'onbackorder' ) ) ) );
	$stats['verify'] = count(
		wc_get_orders(
			array(
				'status' => array( 'on-hold' ),
				'limit'  => -1,
				'return' => 'ids',
			)
		)
	);
	$today = wc_get_orders(
		array(
			'date_created' => '>=' . strtotime( 'today', current_time( 'timestamp' ) ), // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
			'status'       => array_keys( wc_get_order_statuses() ),
			'limit'        => -1,
		)
	);
	$stats['today'] = count( $today );
	foreach ( $today as $order ) {
		if ( ! in_array( $order->get_status(), array( 'cancelled', 'failed', 'refunded' ), true ) ) {
			$stats['revenue'] += (float) $order->get_total();
		}
	}
	return $stats;
}

/**
 * Render the settings screen.
 */
function trivio_render_settings(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o     = wp_parse_args( (array) get_option( 'trivio_options', array() ), trivio_defaults() );
	$stats = trivio_dashboard_stats();
	$cats  = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'parent'     => 0,
		)
	);
	$name   = function ( $k ) {
		return 'trivio_options[' . $k . ']';
	};
	$field  = function ( $label, $html, $help = '' ) {
		echo '<div class="tv-field"><div class="tv-field__label">' . esc_html( $label ) . '</div><div class="tv-field__control">' . $html . ( $help ? '<p class="tv-help">' . esc_html( $help ) . '</p>' : '' ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	};
	$input  = function ( $k, $type = 'text', $placeholder = '' ) use ( $o, $name ) {
		return '<input class="tv-input" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name( $k ) ) . '" value="' . esc_attr( (string) $o[ $k ] ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
	};
	$area   = function ( $k, $rows = 4 ) use ( $o, $name ) {
		return '<textarea class="tv-input" rows="' . (int) $rows . '" name="' . esc_attr( $name( $k ) ) . '">' . esc_textarea( (string) $o[ $k ] ) . '</textarea>';
	};
	$toggle = function ( $k, $label ) use ( $o, $name ) {
		return '<label class="tv-switch"><input type="checkbox" name="' . esc_attr( $name( $k ) ) . '" value="1" ' . checked( 1, (int) $o[ $k ], false ) . '><span class="tv-switch__track" aria-hidden="true"></span><span>' . esc_html( $label ) . '</span></label>';
	};
	$mark   = '<svg viewBox="0 0 120 120" width="44" height="44" aria-hidden="true"><path d="M20 20 L60 62" stroke="#2CC4B1" stroke-width="16" stroke-linecap="round" fill="none"/><path d="M100 20 L60 62" stroke="#F7A24B" stroke-width="16" stroke-linecap="round" fill="none"/><path d="M60 62 L60 104" stroke="#7D8CF0" stroke-width="16" stroke-linecap="round" fill="none"/><circle cx="60" cy="62" r="15" fill="#FFFFFF" stroke="#0B1426" stroke-width="5"/></svg>';
	$tabs   = array(
		'store'    => 'Pre-order & payment',
		'home'     => 'Home page',
		'showcase' => 'Showcase',
		'contact'  => 'Contact & social',
		'product'  => 'Product page',
	);
	$orders = admin_url( class_exists( 'Automattic\WooCommerce\Utilities\OrderUtil' ) && Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? 'admin.php?page=wc-orders&status=wc-on-hold' : 'edit.php?post_status=wc-on-hold&post_type=shop_order' );
	?>
	<div class="wrap tv">
		<h1 class="screen-reader-text">Trivio Settings</h1>

		<header class="tv-hero">
			<div class="tv-hero__brand">
				<?php echo $mark; // phpcs:ignore ?>
				<div>
					<p class="tv-hero__eyebrow">Store control room</p>
					<h2 class="tv-hero__title">Trivio</h2>
				</div>
			</div>
			<div class="tv-hero__links">
				<a class="tv-btn tv-btn--glass" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener">View store</a>
				<a class="tv-btn tv-btn--glass" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>">Add product</a>
				<a class="tv-btn tv-btn--accent" href="<?php echo esc_url( $orders ); ?>">Verify payments<?php echo $stats['verify'] ? ' <b class="tv-badge">' . (int) $stats['verify'] . '</b>' : ''; ?></a>
			</div>
			<svg class="tv-hero__roads" viewBox="0 0 600 220" aria-hidden="true"><path d="M0 30 C 160 50 260 110 340 170" stroke="#0E9F8E"/><path d="M600 10 C 470 60 400 120 340 170" stroke="#F28C28"/><path d="M340 170 L 340 260" stroke="#4356D6"/></svg>
		</header>

		<section class="tv-stats" aria-label="Store at a glance">
			<div class="tv-stat"><span class="tv-stat__label">Orders today</span><span class="tv-stat__num"><?php echo (int) $stats['today']; ?></span><span class="tv-stat__sub"><?php echo esc_html( 'Tk ' . number_format( $stats['revenue'] ) ); ?></span></div>
			<div class="tv-stat tv-stat--warn"><span class="tv-stat__label">Awaiting payment check</span><span class="tv-stat__num"><?php echo (int) $stats['verify']; ?></span><span class="tv-stat__sub">On hold orders</span></div>
			<div class="tv-stat tv-stat--ready"><span class="tv-stat__label">Ready stock</span><span class="tv-stat__num"><?php echo (int) $stats['ready']; ?></span><span class="tv-stat__sub">Products in stock</span></div>
			<div class="tv-stat tv-stat--pre"><span class="tv-stat__label">Pre-order</span><span class="tv-stat__num"><?php echo (int) $stats['pre']; ?></span><span class="tv-stat__sub">Products on pre-order</span></div>
		</section>

		<?php if ( isset( $_GET['settings-updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="tv-saved" role="status">Saved. Your changes are live.</div>
		<?php endif; ?>

		<form method="post" action="options.php" class="tv-form">
			<?php settings_fields( 'trivio_settings' ); ?>

			<nav class="tv-tabs" role="tablist">
				<?php foreach ( $tabs as $id => $label ) : ?>
					<button type="button" class="tv-tab" role="tab" data-tab="<?php echo esc_attr( $id ); ?>" aria-controls="tv-panel-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php endforeach; ?>
			</nav>

			<section class="tv-panel" id="tv-panel-store" role="tabpanel" data-panel="store">
				<div class="tv-card">
					<h3 class="tv-card__title">Delivery times</h3>
					<p class="tv-card__intro">In each product's Inventory tab: <b>In stock</b> means ready stock, <b>On backorder</b> means pre-order. If you manage stock, a product moves to pre-order by itself when it sells out (keep Allow backorders on).</p>
					<?php
					$field( 'Pre-order delivery', $input( 'preorder_days', 'text', '15-20 days' ) );
					$field( 'Ready stock delivery', $input( 'instock_days', 'text', '1-3 days' ) );
					?>
				</div>
				<div class="tv-card">
					<h3 class="tv-card__title">Advance payment for pre-orders</h3>
					<?php
					$field( 'Advance on item price', '<div class="tv-suffix">' . $input( 'advance_percent', 'number' ) . '<span>%</span></div>', '0 means no advance on the price. Only the delivery charge is taken if the switch below is on.' );
					$field( 'Delivery charge', $toggle( 'advance_shipping', 'Take the delivery charge in advance' ) );
					?>
					<div class="tv-links">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout&section=trivio_advance' ) ); ?>">bKash / Nagad numbers</a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>">Delivery charges</a>
					</div>
				</div>
			</section>

			<section class="tv-panel" id="tv-panel-home" role="tabpanel" data-panel="home">
				<div class="tv-card">
					<h3 class="tv-card__title">Hero and notice bar</h3>
					<?php
					$field( 'Notice bar', $input( 'notice_text' ), 'Leave empty to hide the orange bar at the top.' );
					$field( 'Hero title', $input( 'hero_title' ) );
					$field( 'Hero text', $area( 'hero_text', 3 ) );
					?>
					<p class="tv-help tv-help--note">The hero shows your featured products. Star a product in Products to feature it.</p>
				</div>
				<div class="tv-card">
					<h3 class="tv-card__title">Category sections</h3>
					<?php
					$list = '';
					if ( ! is_wp_error( $cats ) && $cats ) {
						foreach ( $cats as $cat ) {
							if ( 'uncategorized' === $cat->slug ) {
								continue;
							}
							$list .= '<label class="tv-chip"><input type="checkbox" name="' . esc_attr( $name( 'home_cats' ) ) . '[]" value="' . (int) $cat->term_id . '" ' . checked( in_array( (int) $cat->term_id, (array) $o['home_cats'], true ), true, false ) . '><span>' . esc_html( $cat->name ) . '</span></label>';
						}
					} else {
						$list = '<p class="tv-help">No product categories yet.</p>';
					}
					$field( 'Show on home page', '<div class="tv-chips">' . $list . '</div>', 'Each ticked category gets its own product row.' );
					$field( 'Products per row', $input( 'home_per_section', 'number' ) );
					?>
				</div>
			</section>

			<section class="tv-panel" id="tv-panel-showcase" role="tabpanel" data-panel="showcase">
				<div class="tv-card">
					<h3 class="tv-card__title">Showcase section</h3>
					<p class="tv-card__intro">The interactive gallery under the hero: hover to bring a product forward, click to open the spotlight.</p>
					<?php
					$field( 'Status', $toggle( 'showcase_enable', 'Show the Showcase on the home page' ) );
					$field( 'Title', $input( 'showcase_title' ) );
					$sources = array(
						'picked'   => 'Hand-picked products',
						'featured' => 'Featured products (starred)',
						'ready'    => 'Newest ready stock',
						'pre'      => 'Newest pre-order',
					);
					if ( ! is_wp_error( $cats ) ) {
						foreach ( $cats as $cat ) {
							$sources[ 'cat:' . $cat->term_id ] = 'Category: ' . $cat->name;
						}
					}
					$sel = '<select class="tv-input tv-source" name="' . esc_attr( $name( 'showcase_source' ) ) . '">';
					foreach ( $sources as $v => $l ) {
						$sel .= '<option value="' . esc_attr( $v ) . '" ' . selected( (string) $o['showcase_source'], $v, false ) . '>' . esc_html( $l ) . '</option>';
					}
					$sel .= '</select>';
					$field( 'Products come from', $sel );
					?>
					<div class="tv-picker" data-picker>
						<?php
						$picked_opts = '';
						$preview     = '';
						foreach ( (array) $o['showcase_ids'] as $pid ) {
							$p = function_exists( 'wc_get_product' ) ? wc_get_product( $pid ) : null;
							if ( ! $p ) {
								continue;
							}
							$picked_opts .= '<option value="' . (int) $pid . '" selected>' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</option>';
							$preview     .= '<li class="tv-pick"><span class="tv-pick__img">' . $p->get_image( 'thumbnail' ) . '</span><span class="tv-pick__name">' . esc_html( $p->get_name() ) . '</span><span class="tv-pick__tag ' . ( 'onbackorder' === $p->get_stock_status() ? 'is-pre">Pre-order' : 'is-ready">Ready stock' ) . '</span></li>';
						}
						$field(
							'Pick products',
							'<select class="wc-product-search tv-input" multiple="multiple" style="width:100%" name="' . esc_attr( $name( 'showcase_ids' ) ) . '[]" data-placeholder="Search a product by name or SKU" data-action="woocommerce_json_search_products">' . $picked_opts . '</select>',
							'Choose 3 to 9 products. Drag the chips to change the order.'
						);
						if ( $preview ) {
							echo '<ul class="tv-picks">' . $preview . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?>
					</div>
					<?php $field( 'How many', $input( 'showcase_count', 'number' ), 'Between 3 and 9. For hand-picked, all picked products are shown (up to 9).' ); ?>
				</div>
				<div class="tv-card tv-card--tip">
					<h3 class="tv-card__title">Get the full shelf look</h3>
					<p>Open a product, go to the General tab and add transparent PNG cut-outs under <b>Showcase cut-outs</b> (Side, Front, Back). When every product in the Showcase has Side and Front, the section switches to the hanging cut-out style automatically.</p>
				</div>
			</section>

			<section class="tv-panel" id="tv-panel-contact" role="tabpanel" data-panel="contact">
				<div class="tv-card">
					<h3 class="tv-card__title">Contact</h3>
					<?php
					$field( 'WhatsApp', $input( 'whatsapp', 'text', '01XXXXXXXXX' ), 'Adds WhatsApp buttons across the store.' );
					$field( 'Phone', $input( 'phone' ) );
					$field( 'Email', $input( 'email', 'email' ) );
					$field( 'Address', $input( 'address' ) );
					?>
				</div>
				<div class="tv-card">
					<h3 class="tv-card__title">Social links</h3>
					<?php
					$field( 'Facebook', $input( 'facebook', 'url', 'https://facebook.com/...' ) );
					$field( 'Instagram', $input( 'instagram', 'url', 'https://instagram.com/...' ) );
					$field( 'YouTube', $input( 'youtube', 'url', 'https://youtube.com/...' ) );
					$field( 'TikTok', $input( 'tiktok', 'url', 'https://tiktok.com/...' ) );
					?>
				</div>
			</section>

			<section class="tv-panel" id="tv-panel-product" role="tabpanel" data-panel="product">
				<div class="tv-card">
					<h3 class="tv-card__title">Product page and footer</h3>
					<?php
					$field( 'Delivery info', $area( 'delivery_info', 5 ), 'One point per line.' );
					$field( 'Returns info', $area( 'return_info', 5 ), 'One point per line.' );
					$field( 'Footer about text', $area( 'footer_about', 3 ) );
					?>
				</div>
			</section>

			<input type="hidden" name="trivio_options[hero_image]" value="<?php echo esc_attr( (string) $o['hero_image'] ); ?>">

			<div class="tv-savebar">
				<span class="tv-savebar__note">Changes go live as soon as you save.</span>
				<?php submit_button( 'Save changes', 'primary tv-btn tv-btn--accent', 'submit', false ); ?>
			</div>
		</form>
	</div>
	<script>
	(function () {
		var tabs = document.querySelectorAll('.tv-tab');
		var panels = document.querySelectorAll('.tv-panel');
		function show(id) {
			var found = false;
			tabs.forEach(function (t) { var on = t.getAttribute('data-tab') === id; t.classList.toggle('is-on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); if (on) { found = true; } });
			if (!found) { id = 'store'; tabs[0].classList.add('is-on'); }
			panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== id; });
			try { localStorage.setItem('trivioTab', id); } catch (e) {}
			var ref = document.querySelector('input[name="_wp_http_referer"]');
			if (ref) { ref.value = ref.value.split('#')[0] + '#' + id; }
		}
		tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.getAttribute('data-tab')); history.replaceState(null, '', '#' + t.getAttribute('data-tab')); }); });
		var start = location.hash.replace('#', '');
		if (!start) { try { start = localStorage.getItem('trivioTab') || ''; } catch (e) {} }
		show(start || 'store');

		var source = document.querySelector('.tv-source');
		var picker = document.querySelector('[data-picker]');
		function syncPicker() { if (source && picker) { picker.hidden = source.value !== 'picked'; } }
		if (source) { source.addEventListener('change', syncPicker); }
		syncPicker();

		if (window.jQuery) {
			jQuery(function ($) {
				var $sel = $('.tv .wc-product-search');
				if (!$sel.length) { return; }
				// A newly picked product goes to the end of the list.
				$sel.on('select2:select', function (e) {
					var el = e.params.data.element || $sel.find('option[value="' + e.params.data.id + '"]')[0];
					if (el) { $(el).detach(); $sel.append(el); $sel.trigger('change'); }
				});
				// Drag chips to reorder.
				function makeSortable() {
					var $list = $sel.next('.select2-container').find('.select2-selection__rendered');
					if (!$list.length || !$.fn.sortable) { return; }
					$list.sortable({
						items: 'li.select2-selection__choice',
						tolerance: 'pointer',
						stop: function () {
							$list.find('li.select2-selection__choice').get().reverse().forEach(function (li) {
								var title = $.trim($(li).attr('title') || $(li).text().replace(/^\u00d7/, ''));
								var opt = $sel.find('option:selected').filter(function () { return $.trim($(this).text()) === title; })[0];
								if (opt) { $(opt).detach(); $sel.prepend(opt); }
							});
							$sel.trigger('change');
						}
					});
				}
				setTimeout(makeSortable, 300);
				$sel.on('change', function () { setTimeout(makeSortable, 50); });
			});
		}
	})();
	</script>
	<?php
}
