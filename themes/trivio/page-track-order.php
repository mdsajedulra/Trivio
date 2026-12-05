<?php
/**
 * Order tracking page (used automatically for the page with slug "track-order").
 * Lookup by order number + phone number, no account needed.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;
get_header();

$trivio_order = null;
$trivio_error = '';
$trivio_num   = '';
$trivio_phone = '';

// phpcs:disable WordPress.Security.NonceVerification -- read-only lookup, POST used only to bypass page cache.
if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['trivio_track'] ) && function_exists( 'wc_get_order' ) ) {
	$trivio_num   = preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['order_no'] ?? '' ) );
	$trivio_phone = preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['phone'] ?? '' ) );
	$trivio_ip    = preg_replace( '/[^0-9a-f:.]/i', '', (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$trivio_key   = 'trivio_trk_' . md5( $trivio_ip );
	$trivio_tries = (int) get_transient( $trivio_key );
	if ( $trivio_tries > 30 ) {
		$trivio_error = 'Too many attempts. Please try again in a while.';
	} else {
		set_transient( $trivio_key, $trivio_tries + 1, HOUR_IN_SECONDS );
		$trivio_found = $trivio_num ? wc_get_order( (int) $trivio_num ) : false;
		$trivio_last  = substr( $trivio_phone, -10 );
		if ( $trivio_found instanceof WC_Order && strlen( $trivio_last ) === 10 && substr( preg_replace( '/\D+/', '', $trivio_found->get_billing_phone() ), -10 ) === $trivio_last ) {
			$trivio_order = $trivio_found;
		} else {
			$trivio_error = 'No order matches this order number and mobile number. Please check and try again.';
		}
	}
}
// phpcs:enable
?>
<div class="wrap page page--narrow">
	<h1 class="page__title">Track your order</h1>
	<p class="page__lead">Enter your order number and the mobile number used at checkout. You will find the order number on the confirmation page or in our message.</p>

	<form class="track" method="post" action="">
		<p class="field"><label for="trk-order">Order number</label><input id="trk-order" name="order_no" inputmode="numeric" required placeholder="e.g. 1024" value="<?php echo esc_attr( $trivio_num ); ?>"></p>
		<p class="field"><label for="trk-phone">Mobile number</label><input id="trk-phone" name="phone" type="tel" required placeholder="01XXXXXXXXX" value="<?php echo esc_attr( $trivio_phone ); ?>"></p>
		<button class="btn btn--dark btn--lg" type="submit" name="trivio_track" value="1">Check status</button>
	</form>

	<?php if ( $trivio_error ) : ?>
		<p class="alert alert--error" role="alert"><?php echo esc_html( $trivio_error ); ?></p>
	<?php endif; ?>

	<?php if ( $trivio_order ) : ?>
		<section class="track-result" aria-live="polite">
			<div class="track-result__head">
				<h2>Order #<?php echo esc_html( $trivio_order->get_order_number() ); ?></h2>
				<p><?php echo esc_html( wc_format_datetime( $trivio_order->get_date_created(), 'j M Y' ) ); ?>, Total <?php echo esc_html( (string) ( trivio_money( $trivio_order->get_total() ) ) ); ?></p>
			</div>
			<?php trivio_order_timeline( $trivio_order ); ?>
			<?php trivio_advance_box( $trivio_order ); ?>
			<ul class="track-items">
				<?php foreach ( $trivio_order->get_items() as $trivio_item ) : ?>
					<li><span><?php echo esc_html( $trivio_item->get_name() ); ?></span> <b>&times; <?php echo esc_html( (string) ( $trivio_item->get_quantity() ) ); ?></b></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<?php
	while ( have_posts() ) {
		the_post();
		if ( get_the_content() ) {
			echo '<div class="prose">';
			the_content();
			echo '</div>';
		}
	}
	?>
</div>
<?php
get_footer();
