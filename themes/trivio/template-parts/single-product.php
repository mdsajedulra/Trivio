<?php
/**
 * Single product layout.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

global $product;
$product = wc_get_product( get_the_ID() );
if ( ! $product ) {
	return;
}

$trivio_pre     = trivio_is_preorder( $product );
$trivio_images  = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
$trivio_chart   = (string) $product->get_meta( '_trivio_size_chart' );
$trivio_pct     = (int) trivio_opt( 'advance_percent' );
$trivio_rates   = trivio_shipping_rates();
$trivio_wa      = trivio_whatsapp_url( 'Hello, I would like to order this product: ' . $product->get_name() . ' ' . get_permalink() );
$trivio_reviews = comments_open() || get_comments_number();

if ( isset( WC()->structured_data ) ) {
	WC()->structured_data->generate_product_data( $product );
}

do_action( 'woocommerce_before_single_product' );
if ( post_password_required() ) {
	echo get_the_password_form(); // phpcs:ignore
	return;
}
?>
<div class="wrap product" id="product-<?php the_ID(); ?>">
	<?php woocommerce_breadcrumb(); ?>
	<?php woocommerce_output_all_notices(); ?>

	<div class="product__grid">
		<div class="gallery" data-gallery>
			<div class="gallery__main">
				<?php
				if ( $trivio_images ) {
					$trivio_first = reset( $trivio_images );
					echo wp_get_attachment_image(
						$trivio_first,
						'woocommerce_single',
						false,
						array(
							'class'         => 'gallery__img js-gallery-main',
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'sizes'         => '(max-width: 900px) 100vw, 600px',
							'alt'           => $product->get_name(),
						)
					);
				} else {
					echo trivio_placeholder(); // phpcs:ignore
				}
				?>
			</div>
			<?php if ( count( $trivio_images ) > 1 ) : ?>
				<ul class="gallery__thumbs" aria-label="More images">
					<?php foreach ( $trivio_images as $trivio_n => $trivio_img ) : ?>
						<?php
						$trivio_full = wp_get_attachment_image_src( $trivio_img, 'woocommerce_single' );
						if ( ! $trivio_full ) {
							continue;
						}
						?>
						<li>
							<button type="button" class="gallery__thumb<?php echo 0 === $trivio_n ? ' is-on' : ''; ?>" data-src="<?php echo esc_url( $trivio_full[0] ); ?>" data-srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $trivio_img, 'woocommerce_single' ) ); ?>" aria-label="<?php echo esc_attr( 'Image ' . (string) ( $trivio_n + 1 ) ); ?>">
								<?php echo wp_get_attachment_image( $trivio_img, 'thumbnail', false, array( 'alt' => '' ) ); ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="summary">
			<?php echo trivio_availability_html( $product ); // phpcs:ignore ?>
			<h1 class="summary__title"><?php the_title(); ?></h1>

			<?php if ( wc_review_ratings_enabled() && $product->get_review_count() ) : ?>
				<a class="summary__rating" href="#reviews"><?php echo str_repeat( trivio_icon( 'star', 16 ), (int) round( $product->get_average_rating() ) ); // phpcs:ignore ?> <span><?php echo esc_html( (string) ( $product->get_review_count() ) ); ?> reviews</span></a>
			<?php endif; ?>

			<div class="summary__price"><?php echo $product->get_price_html(); // phpcs:ignore ?></div>

			<?php if ( $product->get_short_description() ) : ?>
				<div class="summary__short"><?php echo wp_kses_post( apply_filters( 'woocommerce_short_description', $product->get_short_description() ) ); ?></div>
			<?php endif; ?>

			<div class="summary__form">
				<?php woocommerce_template_single_add_to_cart(); ?>
			</div>

			<?php if ( $trivio_wa ) : ?>
				<a class="btn btn--wa btn--block" href="<?php echo esc_url( $trivio_wa ); ?>" target="_blank" rel="noopener"><?php echo trivio_icon( 'whatsapp', 20 ); // phpcs:ignore ?> Order on WhatsApp</a>
			<?php endif; ?>

			<ul class="infobox">
				<li>
					<?php echo trivio_icon( $trivio_pre ? 'box' : 'truck', 22 ); // phpcs:ignore ?>
					<div>
						<strong><?php echo $trivio_pre ? 'Pre-order' : 'Ready stock, fast delivery'; ?></strong>
						<span><?php echo esc_html( trivio_delivery_text( $product ) ); ?> to your address</span>
					</div>
				</li>
				<?php if ( $trivio_rates ) : ?>
					<li>
						<?php echo trivio_icon( 'box', 22 ); // phpcs:ignore ?>
						<div>
							<strong>Delivery charge</strong>
							<span>
							<?php
							$trivio_parts = array();
							foreach ( $trivio_rates as $trivio_rate ) {
								$trivio_parts[] = $trivio_rate[0] . ' ' . ( $trivio_rate[1] > 0 ? (string) ( trivio_money( $trivio_rate[1] ) ) : 'Free' );
							}
							echo esc_html( implode( ', ', $trivio_parts ) );
							?>
							</span>
						</div>
					</li>
				<?php endif; ?>
				<?php if ( $trivio_pre ) : ?>
					<li>
						<?php echo trivio_icon( 'wallet', 22 ); // phpcs:ignore ?>
						<div>
							<strong>Confirm with an advance</strong>
							<span>
							<?php
							$trivio_adv = array();
							if ( $trivio_pct > 0 ) {
								$trivio_adv[] = $trivio_pct . '% of the price';
							}
							if ( (int) trivio_opt( 'advance_shipping' ) ) {
								$trivio_adv[] = 'the delivery charge';
							}
							echo esc_html( ( $trivio_adv ? 'Pay ' . implode( ' + ', $trivio_adv ) . ' in advance by bKash/Nagad, ' : '' ) . 'the rest on delivery' );
							?>
							</span>
						</div>
					</li>
				<?php endif; ?>
			</ul>

			<?php
			$trivio_cats = wc_get_product_category_list( $product->get_id(), ', ' );
			if ( $product->get_sku() || $trivio_cats ) :
				?>
				<p class="summary__meta">
					<?php if ( $product->get_sku() ) : ?>
						SKU: <span><?php echo esc_html( $product->get_sku() ); ?></span>
					<?php endif; ?>
					<?php if ( $trivio_cats ) : ?>
						Category: <?php echo wp_kses_post( $trivio_cats ); ?>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	</div>

	<div class="details">
		<?php if ( get_the_content() ) : ?>
			<details class="acc" open>
				<summary>Description</summary>
				<div class="acc__body prose"><?php the_content(); ?></div>
			</details>
		<?php endif; ?>

		<?php if ( $trivio_chart ) : ?>
			<details class="acc">
				<summary>Size chart</summary>
				<div class="acc__body"><img src="<?php echo esc_url( $trivio_chart ); ?>" alt="<?php echo esc_attr( $product->get_name() . ' Size chart' ); ?>" loading="lazy" decoding="async"></div>
			</details>
		<?php endif; ?>

		<?php
		$trivio_attr = array_filter(
			$product->get_attributes(),
			function ( $a ) {
				return $a->get_visible();
			}
		);
		if ( $trivio_attr ) :
			?>
			<details class="acc">
				<summary>Specifications</summary>
				<div class="acc__body"><?php wc_display_product_attributes( $product ); ?></div>
			</details>
		<?php endif; ?>

		<details class="acc">
			<summary>Delivery and pre-order</summary>
			<div class="acc__body"><ul class="ticks"><?php foreach ( trivio_lines( 'delivery_info' ) as $trivio_line ) : ?><li><?php echo esc_html( $trivio_line ); ?></li><?php endforeach; ?></ul></div>
		</details>

		<details class="acc">
			<summary>Returns and exchange</summary>
			<div class="acc__body"><ul class="ticks"><?php foreach ( trivio_lines( 'return_info' ) as $trivio_line ) : ?><li><?php echo esc_html( $trivio_line ); ?></li><?php endforeach; ?></ul></div>
		</details>

		<?php if ( $trivio_reviews ) : ?>
			<details class="acc" id="reviews-acc">
				<summary>Reviews (<?php echo esc_html( (string) ( $product->get_review_count() ) ); ?>)</summary>
				<div class="acc__body"><?php comments_template(); ?></div>
			</details>
		<?php endif; ?>
	</div>

	<?php
	$trivio_related = wc_get_related_products( $product->get_id(), 8 );
	if ( $trivio_related ) :
		?>
		<section class="section related">
			<div class="section__head"><h2 class="section__title">You may also like</h2></div>
			<?php trivio_product_grid( $trivio_related ); ?>
		</section>
	<?php endif; ?>
</div>

<div class="buybar" data-buybar hidden>
	<div class="buybar__price"><?php echo $product->get_price_html(); // phpcs:ignore ?></div>
	<button type="button" class="btn btn--accent js-buybar-go">Buy now</button>
</div>
<?php
do_action( 'woocommerce_after_single_product' );
