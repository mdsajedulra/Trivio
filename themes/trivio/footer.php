<?php
/**
 * Site footer.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
$trivio_wc = class_exists( 'WooCommerce' );
?>
</main>

<footer class="site-foot">
	<div class="wrap site-foot__grid">
		<div class="site-foot__brand">
			<?php echo trivio_logo( true ); // phpcs:ignore ?>
			<p><?php echo esc_html( (string) trivio_opt( 'footer_about' ) ); ?></p>
			<ul class="social">
				<?php
				foreach ( array( 'facebook', 'instagram', 'youtube', 'tiktok' ) as $trivio_net ) {
					if ( trivio_opt( $trivio_net ) ) {
						echo '<li><a href="' . esc_url( (string) trivio_opt( $trivio_net ) ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( ucfirst( $trivio_net ) ) . '">' . trivio_icon( $trivio_net, 20 ) . '</a></li>'; // phpcs:ignore
					}
				}
				?>
			</ul>
		</div>

		<?php if ( $trivio_wc ) : ?>
		<div>
			<h2 class="site-foot__h">Shop</h2>
			<ul class="site-foot__links">
				<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">All products</a></li>
				<li><a href="<?php echo esc_url( add_query_arg( 'stock', 'ready', wc_get_page_permalink( 'shop' ) ) ); ?>">Ready stock</a></li>
				<li><a href="<?php echo esc_url( add_query_arg( 'stock', 'pre', wc_get_page_permalink( 'shop' ) ) ); ?>">Pre-order</a></li>
				<?php
				$trivio_fcats = get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'parent'     => 0,
						'hide_empty' => true,
						'number'     => 4,
						'orderby'    => 'count',
						'order'      => 'DESC',
						'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
					)
				);
				if ( ! is_wp_error( $trivio_fcats ) ) {
					foreach ( $trivio_fcats as $trivio_fcat ) {
						echo '<li><a href="' . esc_url( get_term_link( $trivio_fcat ) ) . '">' . esc_html( $trivio_fcat->name ) . '</a></li>';
					}
				}
				?>
			</ul>
		</div>
		<?php endif; ?>

		<div>
			<h2 class="site-foot__h">Help</h2>
			<ul class="site-foot__links">
				<?php
				$trivio_help = array(
					'track-order' => 'Track your order',
					'about-us'    => 'About us',
					'contact'     => 'Contact',
				);
				foreach ( $trivio_help as $trivio_slug => $trivio_label ) {
					$trivio_u = trivio_page_url( $trivio_slug );
					if ( $trivio_u ) {
						echo '<li><a href="' . esc_url( $trivio_u ) . '">' . esc_html( $trivio_label ) . '</a></li>';
					}
				}
				if ( $trivio_wc ) {
					echo '<li><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">My account</a></li>';
				}
				?>
				<li><a href="<?php echo esc_url( home_url( '/#how' ) ); ?>">How to order</a></li>
			</ul>
		</div>

		<div>
			<h2 class="site-foot__h">Policies</h2>
			<ul class="site-foot__links">
				<?php
				$trivio_pol = array(
					'delivery-policy'    => 'Delivery and pre-order',
					'refund-policy'      => 'Returns and refunds',
					'privacy-policy'     => 'Privacy policy',
					'terms-conditions'   => 'Terms and conditions',
				);
				foreach ( $trivio_pol as $trivio_slug => $trivio_label ) {
					$trivio_u = trivio_page_url( $trivio_slug );
					if ( $trivio_u ) {
						echo '<li><a href="' . esc_url( $trivio_u ) . '">' . esc_html( $trivio_label ) . '</a></li>';
					}
				}
				?>
			</ul>
			<?php echo do_shortcode( '[trivio_contact]' ); // phpcs:ignore ?>
		</div>
	</div>
	<div class="site-foot__word" aria-hidden="true">trivio</div>
	<div class="wrap site-foot__bottom">
		<p>&copy; <?php echo esc_html( (string) ( gmdate( 'Y' ) ) ); ?> Trivio. All rights reserved.</p>
		<p class="pay-logos">Payment: bKash, Nagad, cash on delivery</p>
	</div>
</footer>

<?php if ( trivio_whatsapp_url() && ! ( function_exists( 'is_checkout' ) && is_checkout() ) ) : ?>
	<a class="wa-float" href="<?php echo esc_url( trivio_whatsapp_url( 'Hello Trivio, I have a question' ) ); ?>" target="_blank" rel="noopener" aria-label="Message us on WhatsApp"><?php echo trivio_icon( 'whatsapp', 26 ); // phpcs:ignore ?></a>
<?php endif; ?>

<div class="toast" role="status" aria-live="polite" hidden></div>
<?php wp_footer(); ?>
</body>
</html>
