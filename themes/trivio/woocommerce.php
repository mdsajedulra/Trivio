<?php
/**
 * All WooCommerce catalogue screens: shop, category, tag, search, single product.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
get_header();

if ( is_product() ) {
	while ( have_posts() ) {
		the_post();
		get_template_part( 'template-parts/single-product' );
	}
	get_footer();
	return;
}

$trivio_stock = isset( $_GET['stock'] ) ? sanitize_key( wp_unslash( $_GET['stock'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$trivio_base  = remove_query_arg( array( 'stock', 'paged' ) );
$trivio_base  = preg_replace( '#/page/\d+/?#', '/', $trivio_base );
$trivio_term  = is_product_taxonomy() ? get_queried_object() : null;
if ( function_exists( 'wc_setup_loop' ) ) {
	wc_setup_loop();
}
?>
<div class="wrap archive">
	<header class="archive__head">
		<?php woocommerce_breadcrumb(); ?>
		<h1 class="archive__title"><?php woocommerce_page_title(); ?></h1>
		<?php if ( $trivio_term && ! empty( $trivio_term->description ) ) : ?>
			<div class="archive__desc"><?php echo wp_kses_post( wpautop( $trivio_term->description ) ); ?></div>
		<?php endif; ?>
	</header>

	<?php
	if ( $trivio_term instanceof WP_Term && 'product_cat' === $trivio_term->taxonomy ) {
		$trivio_children = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => $trivio_term->term_id,
				'hide_empty' => true,
			)
		);
		if ( ! is_wp_error( $trivio_children ) && $trivio_children ) {
			echo '<ul class="chips chips--sub">';
			foreach ( $trivio_children as $trivio_child ) {
				echo '<li><a class="chip" href="' . esc_url( get_term_link( $trivio_child ) ) . '">' . esc_html( $trivio_child->name ) . '</a></li>';
			}
			echo '</ul>';
		}
	}
	?>

	<div class="toolbar">
		<ul class="chips" aria-label="Delivery type">
			<li><a class="chip<?php echo '' === $trivio_stock ? ' is-on' : ''; ?>" href="<?php echo esc_url( $trivio_base ); ?>">All</a></li>
			<li><a class="chip<?php echo 'ready' === $trivio_stock ? ' is-on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'stock', 'ready', $trivio_base ) ); ?>">Ready stock</a></li>
			<li><a class="chip<?php echo 'pre' === $trivio_stock ? ' is-on' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'stock', 'pre', $trivio_base ) ); ?>">Pre-order</a></li>
		</ul>
		<div class="toolbar__right">
			<?php
			if ( wc_get_loop_prop( 'total' ) ) {
				echo '<p class="toolbar__count">' . esc_html( (string) ( (int) wc_get_loop_prop( 'total' ) ) ) . ' products</p>';
			}
			woocommerce_catalog_ordering();
			?>
		</div>
	</div>

	<?php woocommerce_output_all_notices(); ?>

	<?php if ( woocommerce_product_loop() && have_posts() ) : ?>
		<div class="grid">
			<?php
			$trivio_i = 0;
			while ( have_posts() ) {
				the_post();
				trivio_product_card( wc_get_product( get_the_ID() ), $trivio_i < 4 );
				++$trivio_i;
			}
			?>
		</div>
		<?php woocommerce_pagination(); ?>
	<?php else : ?>
		<div class="empty">
			<?php echo trivio_mark( 56 ); // phpcs:ignore ?>
			<h2>No products here yet</h2>
			<p><?php echo is_search() ? 'Try a different search, or send us a photo of the product on WhatsApp and we will help you find it.' : 'New products are coming soon. Browse another category meanwhile.'; ?></p>
			<div class="empty__actions">
				<a class="btn btn--dark" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">View all products</a>
				<?php if ( trivio_whatsapp_url() ) : ?>
					<a class="btn btn--wa" href="<?php echo esc_url( trivio_whatsapp_url( 'Hello, I am looking for a product' ) ); ?>" target="_blank" rel="noopener"><?php echo trivio_icon( 'whatsapp', 20 ); // phpcs:ignore ?> WhatsApp</a>
				<?php endif; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
<?php
get_footer();
