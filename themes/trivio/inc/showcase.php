<?php
/**
 * Home "Showcase" section: products on a shelf, hover to bring one forward,
 * click to open a spotlight with angles, price and add to cart.
 *
 * Fully dynamic:
 * - Which products: Trivio settings (featured, ready stock, pre-order or a category).
 * - Images: each product can get optional cut-out PNGs (side, front, back) in the
 *   product editor. When every product in the section has side + front cut-outs,
 *   the section switches to the "cut-out" look automatically. Otherwise it uses
 *   the normal product photos.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cut-out image slots: meta key => label.
 */
function trivio_showcase_slots(): array {
	return array(
		'_trivio_cutout_side'  => 'Side',
		'_trivio_cutout_front' => 'Front',
		'_trivio_cutout_back'  => 'Back',
	);
}

/* --------------------------------------------------------------------------
 * Product editor: three image pickers.
 * ----------------------------------------------------------------------- */

add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		global $post;
		echo '<div class="options_group trivio-cutouts"><p class="form-field"><strong>Showcase cut-outs (optional)</strong><br><span class="description">Transparent PNGs shot the same way for every product. With Side and Front set, the home page Showcase uses them.</span></p>';
		foreach ( trivio_showcase_slots() as $key => $label ) {
			$id  = (int) get_post_meta( $post->ID, $key, true );
			$src = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
			echo '<p class="form-field"><label>' . esc_html( $label ) . ' PNG</label>';
			echo '<input type="hidden" class="trivio-cutout-id" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) ( $id ? $id : '' ) ) . '">';
			echo '<img class="trivio-cutout-preview" src="' . esc_url( (string) $src ) . '" alt="" style="width:56px;height:56px;object-fit:contain;background:#f0f0f1;border-radius:4px;vertical-align:middle;margin-right:8px;' . ( $src ? '' : 'display:none;' ) . '">';
			echo '<button type="button" class="button trivio-cutout-pick">Choose image</button> ';
			echo '<button type="button" class="button-link-delete trivio-cutout-clear"' . ( $id ? '' : ' style="display:none"' ) . '>Remove</button></p>';
		}
		echo '</div>';
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		foreach ( array_keys( trivio_showcase_slots() ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce verifies the product save nonce.
				$id = absint( wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				if ( $id ) {
					$product->update_meta_data( $key, $id );
				} else {
					$product->delete_meta_data( $key );
				}
			}
		}
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_add_inline_script(
			'jquery-core',
			"document.addEventListener('click',function(e){var pick=e.target.closest('.trivio-cutout-pick'),clr=e.target.closest('.trivio-cutout-clear');if(!pick&&!clr){return;}e.preventDefault();var row=(pick||clr).closest('.form-field'),id=row.querySelector('.trivio-cutout-id'),img=row.querySelector('.trivio-cutout-preview'),rm=row.querySelector('.trivio-cutout-clear');if(clr){id.value='';img.style.display='none';rm.style.display='none';return;}var f=wp.media({title:'Choose a transparent PNG',library:{type:'image'},multiple:false});f.on('select',function(){var a=f.state().get('selection').first().toJSON();id.value=a.id;img.src=(a.sizes&&a.sizes.thumbnail?a.sizes.thumbnail.url:a.url);img.style.display='';rm.style.display='';});f.open();});"
		);
	}
);

/* --------------------------------------------------------------------------
 * Data for the front end.
 * ----------------------------------------------------------------------- */

/**
 * Products for the showcase, based on Trivio settings.
 *
 * @return WC_Product[]
 */
function trivio_showcase_products(): array {
	$source = (string) trivio_opt( 'showcase_source' );
	$args   = array(
		'status'     => 'publish',
		'limit'      => max( 3, min( 9, (int) trivio_opt( 'showcase_count' ) ) ),
		'visibility' => 'catalog',
		'orderby'    => 'date',
		'order'      => 'DESC',
	);
	if ( 'picked' === $source ) {
		$ids = array_slice( array_filter( array_map( 'absint', (array) trivio_opt( 'showcase_ids' ) ) ), 0, 9 );
		if ( $ids ) {
			$picked = wc_get_products(
				array(
					'status'  => 'publish',
					'include' => $ids,
					'orderby' => 'include',
					'limit'   => count( $ids ),
				)
			);
			if ( $picked ) {
				return $picked;
			}
		}
		$args['featured'] = true;
	} elseif ( 'ready' === $source ) {
		$args['stock_status'] = 'instock';
	} elseif ( 'pre' === $source ) {
		$args['stock_status'] = 'onbackorder';
	} elseif ( 0 === strpos( $source, 'cat:' ) ) {
		$term = get_term( (int) substr( $source, 4 ), 'product_cat' );
		if ( $term && ! is_wp_error( $term ) ) {
			$args['category'] = array( $term->slug );
		}
	} else {
		$args['featured'] = true;
	}
	$products = wc_get_products( $args );
	// Featured but nothing starred yet: fall back to the newest products.
	if ( ! $products && ! empty( $args['featured'] ) ) {
		unset( $args['featured'] );
		$products = wc_get_products( $args );
	}
	return $products;
}

/**
 * One showcase item: display image, angles and spotlight data.
 *
 * @param WC_Product $product Product.
 * @param bool       $cutout  Use cut-out PNGs.
 */
function trivio_showcase_item( $product, bool $cutout ): array {
	$angles = array();
	if ( $cutout ) {
		foreach ( trivio_showcase_slots() as $key => $label ) {
			$id = (int) $product->get_meta( $key );
			if ( $id && 'Side' !== $label ) {
				$angles[] = array( 'label' => $label, 'id' => $id );
			}
		}
	} else {
		$ids = array_values( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) );
		foreach ( array_slice( $ids, 0, 4 ) as $i => $id ) {
			$angles[] = array( 'label' => 0 === $i ? 'Main' : 'View ' . ( $i + 1 ), 'id' => (int) $id );
		}
	}
	$spot = array();
	foreach ( $angles as $a ) {
		$src = wp_get_attachment_image_src( $a['id'], 'woocommerce_single' );
		if ( $src ) {
			$spot[] = array(
				'label'  => $a['label'],
				'src'    => $src[0],
				'srcset' => (string) wp_get_attachment_image_srcset( $a['id'], 'woocommerce_single' ),
			);
		}
	}
	$pre = trivio_is_preorder( $product );
	return array(
		'id'     => $product->get_id(),
		'name'   => $product->get_name(),
		'url'    => $product->get_permalink(),
		'price'  => wp_kses_post( $product->get_price_html() ),
		'pre'    => $pre,
		'eta'    => ( $pre ? 'Delivered in ' : 'Ships in ' ) . trivio_delivery_text( $product ),
		'simple' => $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock(),
		'side'   => $cutout ? (int) $product->get_meta( '_trivio_cutout_side' ) : 0,
		'front'  => $cutout ? (int) $product->get_meta( '_trivio_cutout_front' ) : (int) $product->get_image_id(),
		'spot'   => $spot,
	);
}

/**
 * Render the showcase section.
 */
function trivio_render_showcase(): void {
	if ( ! (int) trivio_opt( 'showcase_enable' ) ) {
		return;
	}
	$products = trivio_showcase_products();
	if ( count( $products ) < 3 ) {
		return;
	}
	$cutout = true;
	foreach ( $products as $p ) {
		if ( ! $p->get_meta( '_trivio_cutout_side' ) || ! $p->get_meta( '_trivio_cutout_front' ) ) {
			$cutout = false;
			break;
		}
	}
	$items = array();
	foreach ( $products as $p ) {
		$items[] = trivio_showcase_item( $p, $cutout );
	}
	$json = array();
	foreach ( $items as $it ) {
		$json[] = array_diff_key( $it, array_flip( array( 'side', 'front' ) ) );
	}
	?>
	<section class="show<?php echo $cutout ? ' show--cutout' : ' show--photo'; ?>" aria-labelledby="show-title" data-showcase>
		<div class="wrap">
			<div class="show__head">
				<h2 class="show__title" id="show-title"><?php echo esc_html( (string) trivio_opt( 'showcase_title' ) ); ?></h2>
				<p class="show__hint">Hover to look closer, click to open</p>
			</div>
			<div class="show__stage">
				<span class="show__bar" aria-hidden="true"></span>
				<ul class="show__row">
					<?php foreach ( $items as $i => $it ) : ?>
						<li class="show__item" style="--i:<?php echo (int) $i; ?>">
							<button type="button" class="show__btn" data-index="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( 'Open ' . $it['name'] ); ?>">
								<?php if ( $cutout ) : ?>
									<span class="show__hook" aria-hidden="true"></span>
									<?php echo wp_get_attachment_image( $it['side'], 'woocommerce_single', false, array( 'class' => 'show__img show__img--side', 'alt' => '', 'sizes' => '220px' ) ); ?>
									<?php echo wp_get_attachment_image( $it['front'], 'woocommerce_single', false, array( 'class' => 'show__img show__img--front', 'alt' => '', 'sizes' => '360px', 'loading' => 'lazy' ) ); ?>
								<?php else : ?>
									<?php echo wp_get_attachment_image( $it['front'], 'woocommerce_single', false, array( 'class' => 'show__img', 'alt' => '', 'sizes' => '(max-width: 900px) 60vw, 420px' ) ); ?>
								<?php endif; ?>
							</button>
							<span class="show__label"><span class="pill <?php echo $it['pre'] ? 'pill--pre' : 'pill--ready'; ?>"><?php echo $it['pre'] ? 'Pre-order' : 'Ready stock'; ?></span><span class="show__name"><?php echo esc_html( $it['name'] ); ?></span></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<span class="show__shelf" aria-hidden="true"></span>
			</div>
		</div>

		<div class="spot-view" role="dialog" aria-modal="true" aria-label="Product spotlight" hidden>
			<button type="button" class="spot-view__close" data-close>Close <?php echo trivio_icon( 'close', 18 ); // phpcs:ignore ?></button>
			<button type="button" class="spot-view__nav spot-view__nav--prev" data-step="-1" aria-label="Previous product"><?php echo trivio_icon( 'arrow', 22 ); // phpcs:ignore ?></button>
			<button type="button" class="spot-view__nav spot-view__nav--next" data-step="1" aria-label="Next product"><?php echo trivio_icon( 'arrow', 22 ); // phpcs:ignore ?></button>
			<figure class="spot-view__figure"><img class="spot-view__img" src="" alt=""></figure>
			<div class="spot-view__info">
				<div class="spot-view__angles" role="group" aria-label="Angles"></div>
				<p class="spot-view__status"></p>
				<h3 class="spot-view__name"></h3>
				<div class="spot-view__price"></div>
				<div class="spot-view__actions">
					<button type="button" class="btn btn--accent spot-view__add js-add" data-product="">Add to cart</button>
					<a class="btn btn--line spot-view__link" href="#">View product <?php echo trivio_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
				</div>
			</div>
		</div>
		<script type="application/json" class="show__data"><?php echo wp_json_encode( $json, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ); ?></script>
	</section>
	<?php
}
