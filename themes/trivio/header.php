<?php
/**
 * Site header.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
$trivio_wc    = class_exists( 'WooCommerce' );
$trivio_count = $trivio_wc ? trivio_cart_count() : 0;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>

<?php if ( trivio_opt( 'notice_text' ) ) : ?>
	<div class="notice-bar"><div class="wrap"><?php echo trivio_icon( 'truck', 16 ); // phpcs:ignore ?> <span><?php echo esc_html( (string) trivio_opt( 'notice_text' ) ); ?></span></div></div>
<?php endif; ?>

<header class="site-head">
	<div class="wrap site-head__bar">
		<button class="icon-btn site-head__menu js-drawer-open" type="button" aria-controls="drawer" aria-expanded="false" aria-label="Open menu"><?php echo trivio_icon( 'menu' ); // phpcs:ignore ?></button>
		<?php echo trivio_logo( true ); // phpcs:ignore ?>

		<form class="qsearch js-qsearch" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="site-search">Search products</label>
			<span class="qsearch__icon" aria-hidden="true"><?php echo trivio_icon( 'search', 18 ); // phpcs:ignore ?></span>
			<input id="site-search" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Search shoes, bags, watches..." autocomplete="off" enterkeyhint="search" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="qsearch-panel">
			<?php if ( $trivio_wc ) : ?><input type="hidden" name="post_type" value="product"><?php endif; ?>
			<kbd class="qsearch__kbd" aria-hidden="true">/</kbd>
			<button class="qsearch__go" type="submit" aria-label="Search"><?php echo trivio_icon( 'search', 18 ); // phpcs:ignore ?></button>
			<div class="qsearch__panel" id="qsearch-panel" role="listbox" hidden></div>
		</form>

		<nav class="site-head__icons" aria-label="Account and cart">
			<?php if ( trivio_page_url( 'track-order' ) ) : ?>
				<a class="icon-btn icon-btn--label hide-sm" href="<?php echo esc_url( trivio_page_url( 'track-order' ) ); ?>"><?php echo trivio_icon( 'truck' ); // phpcs:ignore ?><span>Track order</span></a>
			<?php endif; ?>
			<?php if ( $trivio_wc ) : ?>
				<a class="icon-btn icon-btn--label hide-sm" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo trivio_icon( 'user' ); // phpcs:ignore ?><span><?php echo is_user_logged_in() ? 'Account' : 'Log in'; ?></span></a>
				<a class="icon-btn icon-btn--label cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Cart">
					<?php echo trivio_icon( 'cart' ); // phpcs:ignore ?><span class="hide-sm">Cart</span>
					<b class="cart-count js-cart-count<?php echo $trivio_count ? '' : ' is-empty'; ?>"><?php echo esc_html( (string) ( $trivio_count ) ); ?></b>
				</a>
			<?php endif; ?>
		</nav>
	</div>

	<nav class="cats" aria-label="Categories">
		<div class="wrap cats__inner">
			<?php
			if ( has_nav_menu( 'categories' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'categories',
						'container'      => false,
						'menu_class'     => 'cats__list',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			} elseif ( $trivio_wc ) {
				$trivio_terms = get_terms(
					array(
						'taxonomy'   => 'product_cat',
						'parent'     => 0,
						'hide_empty' => true,
						'number'     => 12,
						'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
					)
				);
				echo '<ul class="cats__list"><li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">All products</a></li>';
				if ( ! is_wp_error( $trivio_terms ) ) {
					foreach ( $trivio_terms as $trivio_term ) {
						echo '<li><a href="' . esc_url( get_term_link( $trivio_term ) ) . '">' . esc_html( $trivio_term->name ) . '</a></li>';
					}
				}
				echo '<li><a href="' . esc_url( add_query_arg( 'stock', 'ready', wc_get_page_permalink( 'shop' ) ) ) . '">Ready stock</a></li></ul>';
			}
			?>
		</div>
	</nav>
</header>

<div class="drawer" id="drawer" hidden>
	<div class="drawer__panel" role="dialog" aria-modal="true" aria-label="Menu">
		<div class="drawer__head"><?php echo trivio_logo(); // phpcs:ignore ?><button class="icon-btn js-drawer-close" type="button" aria-label="Close menu"><?php echo trivio_icon( 'close' ); // phpcs:ignore ?></button></div>
		<div class="drawer__body">
			<p class="drawer__label">Categories</p>
			<div class="drawer__cats"></div>
			<p class="drawer__label">Help</p>
			<ul class="drawer__links">
				<?php if ( $trivio_wc ) : ?>
					<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo trivio_icon( 'user', 20 ); // phpcs:ignore ?> My account</a></li>
				<?php endif; ?>
				<?php if ( trivio_page_url( 'track-order' ) ) : ?>
					<li><a href="<?php echo esc_url( trivio_page_url( 'track-order' ) ); ?>"><?php echo trivio_icon( 'truck', 20 ); // phpcs:ignore ?> Track your order</a></li>
				<?php endif; ?>
				<li><a href="<?php echo esc_url( home_url( '/#how' ) ); ?>"><?php echo trivio_icon( 'tap', 20 ); // phpcs:ignore ?> How to order</a></li>
				<?php if ( trivio_whatsapp_url() ) : ?>
					<li><a href="<?php echo esc_url( trivio_whatsapp_url( 'Hello Trivio' ) ); ?>" target="_blank" rel="noopener"><?php echo trivio_icon( 'whatsapp', 20 ); // phpcs:ignore ?> Chat on WhatsApp</a></li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
	<button class="drawer__scrim js-drawer-close" type="button" tabindex="-1" aria-label="Close menu"></button>
</div>

<main id="main" class="site-main">
