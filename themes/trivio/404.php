<?php
/**
 * Not found.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="wrap empty empty--page">
	<?php echo trivio_mark( 72 ); // phpcs:ignore ?>
	<h1>This page could not be found</h1>
	<p>The link may have changed. Search below or head back to the shop.</p>
	<form class="qsearch qsearch--page" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="nf-search">Search products</label>
		<input id="nf-search" type="search" name="s" placeholder="What are you looking for?">
		<?php if ( class_exists( 'WooCommerce' ) ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
		<button type="submit" aria-label="Search"><?php echo trivio_icon( 'search', 20 ); // phpcs:ignore ?></button>
	</form>
	<div class="empty__actions"><a class="btn btn--dark" href="<?php echo esc_url( home_url( '/' ) ); ?>">Go to home page</a></div>
</div>
<?php
get_footer();
