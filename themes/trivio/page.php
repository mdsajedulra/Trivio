<?php
/**
 * Pages: policies, about, contact, and the WooCommerce cart / checkout / account shortcodes.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
get_header();

$trivio_shop_page = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
while ( have_posts() ) :
	the_post();
	?>
	<div class="wrap page<?php echo $trivio_shop_page ? ' page--shop' : ' page--text'; ?>">
		<?php if ( ! ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) ) : ?>
			<h1 class="page__title"><?php the_title(); ?></h1>
		<?php endif; ?>
		<div class="<?php echo $trivio_shop_page ? 'shopflow' : 'prose'; ?>">
			<?php the_content(); ?>
		</div>
	</div>
	<?php
endwhile;

get_footer();
