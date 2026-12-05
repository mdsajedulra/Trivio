<?php
/**
 * Home page.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
get_header();

$trivio_wc   = class_exists( 'WooCommerce' );
$trivio_shop = $trivio_wc ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$trivio_pct  = (int) trivio_opt( 'advance_percent' );

/**
 * Small helper: first product image of a category (for category tiles).
 */
$trivio_cat_image = function ( $term_id ) {
	$thumb = (int) get_term_meta( $term_id, 'thumbnail_id', true );
	if ( $thumb ) {
		return $thumb;
	}
	$ids = wc_get_products(
		array(
			'status'     => 'publish',
			'limit'      => 1,
			'return'     => 'ids',
			'visibility' => 'catalog',
			'tax_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $term_id,
				),
			),
		)
	);
	return $ids ? (int) get_post_thumbnail_id( $ids[0] ) : 0;
};

$trivio_featured = $trivio_wc ? wc_get_products(
	array(
		'status'     => 'publish',
		'limit'      => 3,
		'featured'   => true,
		'visibility' => 'catalog',
		'orderby'    => 'date',
		'order'      => 'DESC',
	)
) : array();
?>

<section class="hero">
	<svg class="hero__roads" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
		<path class="road road--1" d="M-40 80 C 260 120 470 260 700 420" />
		<path class="road road--2" d="M1240 60 C 1000 150 850 270 700 420" />
		<path class="road road--3" d="M700 420 C 700 520 700 620 700 760" />
		<circle class="road-hub" cx="700" cy="420" r="22" />
	</svg>
	<div class="wrap hero__grid">
		<div class="hero__copy">
			<h1 class="hero__title"><?php echo esc_html( (string) trivio_opt( 'hero_title' ) ); ?></h1>
			<p class="hero__text"><?php echo esc_html( (string) trivio_opt( 'hero_text' ) ); ?></p>
			<div class="hero__cta">
				<a class="btn btn--accent btn--lg" href="<?php echo esc_url( $trivio_shop ); ?>">Shop the collection <?php echo trivio_icon( 'arrow', 20 ); // phpcs:ignore ?></a>
				<a class="btn btn--glass btn--lg" href="<?php echo esc_url( add_query_arg( 'stock', 'ready', $trivio_shop ) ); ?>">Ready to ship</a>
			</div>
		</div>

		<?php if ( $trivio_featured ) : ?>
			<div class="spot" aria-label="Featured products">
				<?php
				foreach ( $trivio_featured as $trivio_n => $trivio_fp ) :
					$trivio_pre = trivio_is_preorder( $trivio_fp );
					?>
					<a class="spot__card spot__card--<?php echo (int) $trivio_n; ?>" href="<?php echo esc_url( $trivio_fp->get_permalink() ); ?>">
						<span class="spot__img">
							<?php
							echo $trivio_fp->get_image_id()
								? wp_get_attachment_image(
									$trivio_fp->get_image_id(),
									0 === $trivio_n ? 'woocommerce_single' : 'woocommerce_thumbnail',
									false,
									array(
										'loading'       => 'eager',
										'fetchpriority' => 0 === $trivio_n ? 'high' : 'auto',
										'sizes'         => 0 === $trivio_n ? '(max-width: 900px) 80vw, 420px' : '200px',
										'alt'           => $trivio_fp->get_name(),
									)
								)
								: trivio_placeholder(); // phpcs:ignore
							?>
						</span>
						<span class="spot__meta">
							<span class="pill <?php echo $trivio_pre ? 'pill--pre' : 'pill--ready'; ?>"><?php echo $trivio_pre ? 'Pre-order' : 'Ready stock'; ?></span>
							<span class="spot__name"><?php echo esc_html( $trivio_fp->get_name() ); ?></span>
							<span class="spot__price"><?php echo wp_kses_post( $trivio_fp->get_price_html() ); ?></span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<div class="ticker" aria-hidden="true">
	<div class="ticker__track">
		<?php
		$trivio_tick = array( 'Ready stock in ' . trivio_opt( 'instock_days' ), 'Pre-order in ' . trivio_opt( 'preorder_days' ), 'Cash on delivery', 'All 64 districts', 'Easy returns' );
		for ( $trivio_r = 0; $trivio_r < 2; $trivio_r++ ) {
			foreach ( $trivio_tick as $trivio_t ) {
				echo '<span class="ticker__item">' . trivio_mark( 18, true ) . esc_html( $trivio_t ) . '</span>'; // phpcs:ignore
			}
		}
		?>
	</div>
</div>

<?php
if ( $trivio_wc && function_exists( 'trivio_render_showcase' ) ) {
	trivio_render_showcase();
}

if ( $trivio_wc ) :
	$trivio_cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'number'     => 5,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( ! is_wp_error( $trivio_cats ) && $trivio_cats ) :
		?>
		<section class="section">
			<div class="wrap">
				<div class="section__head">
					<h2 class="section__title">Shop by category</h2>
					<a class="section__more" href="<?php echo esc_url( $trivio_shop ); ?>">All products <?php echo trivio_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
				</div>
				<ul class="bento bento--<?php echo (int) count( $trivio_cats ); ?>">
					<?php
					foreach ( $trivio_cats as $trivio_i => $trivio_cat ) :
						$trivio_img = $trivio_cat_image( $trivio_cat->term_id );
						?>
						<li class="bento__cell">
							<a class="tile" href="<?php echo esc_url( get_term_link( $trivio_cat ) ); ?>">
								<?php
								if ( $trivio_img ) {
									echo wp_get_attachment_image(
										$trivio_img,
										0 === $trivio_i ? 'large' : 'woocommerce_thumbnail',
										false,
										array(
											'class' => 'tile__img',
											'alt'   => '',
											'sizes' => 0 === $trivio_i ? '(max-width: 900px) 100vw, 600px' : '(max-width: 900px) 50vw, 300px',
										)
									);
								}
								?>
								<span class="tile__label">
									<span class="tile__name"><?php echo esc_html( $trivio_cat->name ); ?></span>
									<span class="tile__count"><?php echo esc_html( $trivio_cat->count . ' ' . _n( 'product', 'products', $trivio_cat->count, 'trivio' ) ); ?></span>
								</span>
								<span class="tile__go" aria-hidden="true"><?php echo trivio_icon( 'arrow', 20 ); // phpcs:ignore ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
		<?php
	endif;

	$trivio_ready = wc_get_products(
		array(
			'status'       => 'publish',
			'limit'        => 8,
			'stock_status' => 'instock',
			'visibility'   => 'catalog',
			'orderby'      => 'date',
			'order'        => 'DESC',
		)
	);
	if ( $trivio_ready ) :
		?>
		<section class="section">
			<div class="wrap">
				<div class="section__head">
					<div>
						<h2 class="section__title">Ready to ship</h2>
						<p class="section__sub">In our warehouse now. Delivered in <?php echo esc_html( (string) trivio_opt( 'instock_days' ) ); ?>.</p>
					</div>
					<a class="section__more" href="<?php echo esc_url( add_query_arg( 'stock', 'ready', $trivio_shop ) ); ?>" aria-label="View all ready stock products">View all <?php echo trivio_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
				</div>
				<?php trivio_product_grid( $trivio_ready ); ?>
			</div>
		</section>
		<?php
	endif;

	$trivio_pre_items = wc_get_products(
		array(
			'status'       => 'publish',
			'limit'        => 6,
			'stock_status' => 'onbackorder',
			'visibility'   => 'catalog',
			'orderby'      => 'date',
			'order'        => 'DESC',
		)
	);
	if ( $trivio_pre_items ) :
		?>
		<section class="preband">
			<div class="wrap preband__grid">
				<div class="preband__copy">
					<h2>Pre-order. Reserve it before it sells out.</h2>
					<p>Secure the pieces you want with a small advance and pay the rest on delivery. Pre-orders arrive in <?php echo esc_html( (string) trivio_opt( 'preorder_days' ) ); ?>.</p>
					<ul class="preband__points">
						<li><?php echo trivio_icon( 'wallet', 20 ); // phpcs:ignore ?> <?php echo $trivio_pct > 0 ? esc_html( $trivio_pct . '% advance' ) : 'Only the delivery charge in advance'; ?></li>
						<li><?php echo trivio_icon( 'truck', 20 ); // phpcs:ignore ?> Track every step online</li>
						<li><?php echo trivio_icon( 'shield', 20 ); // phpcs:ignore ?> Quality checked before dispatch</li>
					</ul>
					<a class="btn btn--accent btn--lg" href="<?php echo esc_url( add_query_arg( 'stock', 'pre', $trivio_shop ) ); ?>">Browse pre-orders <?php echo trivio_icon( 'arrow', 20 ); // phpcs:ignore ?></a>
				</div>
				<div class="preband__rail">
					<?php trivio_product_grid( $trivio_pre_items ); ?>
				</div>
			</div>
		</section>
		<?php
	endif;

	foreach ( (array) trivio_opt( 'home_cats' ) as $trivio_cat_id ) :
		$trivio_term = get_term( (int) $trivio_cat_id, 'product_cat' );
		if ( ! $trivio_term || is_wp_error( $trivio_term ) ) {
			continue;
		}
		$trivio_items = wc_get_products(
			array(
				'status'     => 'publish',
				'limit'      => (int) trivio_opt( 'home_per_section' ),
				'category'   => array( $trivio_term->slug ),
				'visibility' => 'catalog',
				'orderby'    => 'date',
				'order'      => 'DESC',
			)
		);
		if ( ! $trivio_items ) {
			continue;
		}
		?>
		<section class="section section--rail">
			<div class="wrap">
				<div class="section__head">
					<h2 class="section__title"><?php echo esc_html( $trivio_term->name ); ?></h2>
					<a class="section__more" href="<?php echo esc_url( get_term_link( $trivio_term ) ); ?>" aria-label="<?php echo esc_attr( 'View all ' . strtolower( $trivio_term->name ) ); ?>">View all <?php echo trivio_icon( 'arrow', 18 ); // phpcs:ignore ?></a>
				</div>
				<div class="rail"><?php trivio_product_grid( $trivio_items ); ?></div>
			</div>
		</section>
	<?php endforeach; ?>
<?php endif; ?>

<section class="route" id="how">
	<div class="wrap">
		<h2 class="route__title">From your cart to your door</h2>
		<ol class="route__stops">
			<li class="route__stop">
				<span class="route__icon"><?php echo trivio_icon( 'tap', 24 ); // phpcs:ignore ?></span>
				<h3>Pick your piece</h3>
				<p>Choose size and colour, then add it to your cart. Need advice? Ask us on WhatsApp.</p>
			</li>
			<li class="route__stop">
				<span class="route__icon"><?php echo trivio_icon( 'wallet', 24 ); // phpcs:ignore ?></span>
				<h3>Confirm your order</h3>
				<p>Ready stock is cash on delivery. Pre-orders need a small advance by bKash or Nagad.</p>
			</li>
			<li class="route__stop">
				<span class="route__icon"><?php echo trivio_icon( 'box', 24 ); // phpcs:ignore ?></span>
				<h3>We prepare it</h3>
				<p>Every item is quality checked and packed with care. Follow each step on the tracking page.</p>
			</li>
			<li class="route__stop">
				<span class="route__icon"><?php echo trivio_icon( 'truck', 24 ); // phpcs:ignore ?></span>
				<h3>At your door</h3>
				<p>Home delivery to all 64 districts. Pay the rest when it arrives.</p>
			</li>
		</ol>
	</div>
</section>

<section class="stats" aria-label="Delivery promises">
	<div class="wrap stats__row">
		<div class="stat"><span class="stat__num"><?php echo esc_html( (string) trivio_opt( 'instock_days' ) ); ?></span><span class="stat__label">Ready stock delivery</span></div>
		<div class="stat"><span class="stat__num"><?php echo esc_html( (string) trivio_opt( 'preorder_days' ) ); ?></span><span class="stat__label">Pre-order delivery</span></div>
		<div class="stat"><span class="stat__num">64</span><span class="stat__label">Districts covered</span></div>
		<div class="stat"><span class="stat__num">48h</span><span class="stat__label">To report a problem</span></div>
	</div>
</section>

<?php
if ( $trivio_wc ) :
	$trivio_reviews = get_comments(
		array(
			'post_type' => 'product',
			'status'    => 'approve',
			'number'    => 6,
			'type'      => 'review',
		)
	);
	if ( $trivio_reviews ) :
		?>
		<section class="section">
			<div class="wrap">
				<div class="section__head"><h2 class="section__title">What customers say</h2></div>
				<ul class="reviews">
					<?php
					foreach ( $trivio_reviews as $trivio_rev ) :
						$trivio_rating = (int) get_comment_meta( $trivio_rev->comment_ID, 'rating', true );
						?>
						<li class="review">
							<?php if ( $trivio_rating ) : ?>
								<p class="review__stars" aria-label="<?php echo esc_attr( $trivio_rating . ' out of 5' ); ?>"><?php echo str_repeat( trivio_icon( 'star', 16 ), $trivio_rating ); // phpcs:ignore ?></p>
							<?php endif; ?>
							<blockquote><?php echo esc_html( wp_trim_words( $trivio_rev->comment_content, 40 ) ); ?></blockquote>
							<p class="review__who"><strong><?php echo esc_html( $trivio_rev->comment_author ); ?></strong> <a href="<?php echo esc_url( get_permalink( (int) $trivio_rev->comment_post_ID ) ); ?>"><?php echo esc_html( get_the_title( (int) $trivio_rev->comment_post_ID ) ); ?></a></p>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
		<?php
	endif;
endif;
?>

<section class="cta">
	<div class="wrap">
		<div class="cta__panel">
			<svg class="cta__roads" viewBox="0 0 600 300" aria-hidden="true" focusable="false">
				<path d="M0 40 C 150 60 250 130 330 190" stroke="#0E9F8E" />
				<path d="M600 20 C 470 70 400 130 330 190" stroke="#F28C28" />
				<path d="M330 190 L 330 320" stroke="#4356D6" />
			</svg>
			<div class="cta__copy">
				<h2>Looking for something specific?</h2>
				<p>Tell us what you need. Our team will help you find the right piece and size.</p>
			</div>
			<?php if ( trivio_whatsapp_url() ) : ?>
				<a class="btn btn--wa btn--lg" href="<?php echo esc_url( trivio_whatsapp_url( 'Hello Trivio, I am looking for a product' ) ); ?>" target="_blank" rel="noopener"><?php echo trivio_icon( 'whatsapp', 22 ); // phpcs:ignore ?> Ask on WhatsApp</a>
			<?php else : ?>
				<a class="btn btn--accent btn--lg" href="<?php echo esc_url( trivio_page_url( 'contact' ) ? trivio_page_url( 'contact' ) : $trivio_shop ); ?>">Contact us</a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
get_footer();
