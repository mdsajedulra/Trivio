<?php
/**
 * Payment gateway: advance by bKash / Nagad / Rocket (Send Money), rest cash on delivery.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'WC_Payment_Gateway' ) && ! class_exists( 'Trivio_Advance_Gateway' ) ) {

	/**
	 * Manual mobile-banking advance gateway.
	 */
	class Trivio_Advance_Gateway extends WC_Payment_Gateway {

		/**
		 * Set up the gateway.
		 */
		public function __construct() {
			$this->id                 = 'trivio_advance';
			$this->method_title       = 'Advance payment (bKash/Nagad)';
			$this->method_description = 'For pre-orders the customer sends the advance by bKash/Nagad/Rocket and enters the transaction ID. The rest is cash on delivery. Set the advance amount in Trivio settings.';
			$this->has_fields         = true;
			$this->supports           = array( 'products' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title       = $this->get_option( 'title' );
			$this->description = $this->get_option( 'description' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		}

		/**
		 * Dashboard fields.
		 */
		public function init_form_fields() {
			$this->form_fields = array(
				'enabled'      => array(
					'title'   => 'Enable/Disable',
					'type'    => 'checkbox',
					'label'   => 'Enable advance payment',
					'default' => 'yes',
				),
				'title'        => array(
					'title'   => 'Title (shown at checkout)',
					'type'    => 'text',
					'default' => 'Pay advance (bKash/Nagad), rest cash on delivery',
				),
				'description'  => array(
					'title'   => 'Instructions',
					'type'    => 'textarea',
					'default' => 'Send the advance to any number below, then enter the number you sent it from and the transaction ID.',
				),
				'bkash'        => array(
					'title'       => 'bKash number',
					'type'        => 'text',
					'default'     => '',
					'description' => 'Leave empty to hide the bKash option.',
				),
				'nagad'        => array(
					'title'   => 'Nagad number',
					'type'    => 'text',
					'default' => '',
				),
				'rocket'       => array(
					'title'   => 'Rocket number',
					'type'    => 'text',
					'default' => '',
				),
				'account_type' => array(
					'title'   => 'Account type',
					'type'    => 'select',
					'options' => array(
						'personal' => 'Personal (Send Money)',
						'merchant' => 'Merchant (Payment)',
						'agent'    => 'Agent (Cash Out)',
					),
					'default' => 'personal',
				),
			);
		}

		/**
		 * Configured wallets: key => [label, number].
		 */
		private function wallets(): array {
			$out = array();
			foreach ( array(
				'bkash'  => 'bKash',
				'nagad'  => 'Nagad',
				'rocket' => 'Rocket',
			) as $key => $label ) {
				$num = trim( (string) $this->get_option( $key ) );
				if ( '' !== $num ) {
					$out[ $key ] = array( $label, $num );
				}
			}
			return $out;
		}

		/**
		 * Only offer it when wallets are configured.
		 */
		public function is_available() {
			return parent::is_available() && ! empty( $this->wallets() );
		}

		/**
		 * Checkout fields: amount, numbers, sender, transaction ID.
		 */
		public function payment_fields() {
			$a       = function_exists( 'trivio_cart_advance' ) ? trivio_cart_advance() : array( 'advance' => 0, 'total' => 0 );
			$action  = array(
				'personal' => 'Send Money',
				'merchant' => 'Payment',
				'agent'    => 'Cash Out',
			)[ $this->get_option( 'account_type', 'personal' ) ] ?? 'Send Money';
			$wallets = $this->wallets();
			$first   = array_key_first( $wallets );
			echo '<div class="adv">';
			echo '<p class="adv__amount">Pay advance now: <strong>' . esc_html( (string) ( trivio_money( $a['advance'] ) ) ) . '</strong></p>';
			if ( $this->description ) {
				echo '<p class="adv__desc">' . esc_html( $this->description ) . '</p>';
			}
			echo '<ul class="adv__wallets">';
			foreach ( $wallets as $key => $w ) {
				echo '<li><label class="adv__wallet"><input type="radio" name="trivio_pay_method" value="' . esc_attr( $key ) . '" ' . checked( $key, $first, false ) . '><span class="adv__name">' . esc_html( $w[0] ) . '</span><span class="adv__num">' . esc_html( $w[1] ) . '</span><span class="adv__act">' . esc_html( $action ) . '</span></label></li>';
			}
			echo '</ul>';
			echo '<p class="form-row form-row-wide"><label for="trivio_sender">Number you sent from <abbr class="required" title="required">*</abbr></label><input type="tel" class="input-text" id="trivio_sender" name="trivio_sender" placeholder="01XXXXXXXXX" autocomplete="off"></p>';
			echo '<p class="form-row form-row-wide"><label for="trivio_trx">Transaction ID <abbr class="required" title="required">*</abbr></label><input type="text" class="input-text" id="trivio_trx" name="trivio_trx" placeholder="e.g. 9C7A2B1XYZ" autocomplete="off" spellcheck="false"></p>';
			echo '</div>';
		}

		/**
		 * Validate checkout input.
		 */
		public function validate_fields() {
			// phpcs:disable WordPress.Security.NonceVerification -- WooCommerce checks the checkout nonce.
			$method = sanitize_key( wp_unslash( $_POST['trivio_pay_method'] ?? '' ) );
			$sender = preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['trivio_sender'] ?? '' ) );
			$trx    = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['trivio_trx'] ?? '' ) ) );
			// phpcs:enable
			$ok = true;
			if ( ! isset( $this->wallets()[ $method ] ) ) {
				wc_add_notice( 'Please choose bKash, Nagad or Rocket.', 'error' );
				$ok = false;
			}
			if ( ! preg_match( '/^(?:880)?01[3-9]\d{8}$/', $sender ) ) {
				wc_add_notice( 'Please enter the number you sent the money from correctly.', 'error' );
				$ok = false;
			}
			if ( strlen( $trx ) < 6 || strlen( $trx ) > 20 ) {
				wc_add_notice( 'Please enter a valid transaction ID.', 'error' );
				$ok = false;
			}
			return $ok;
		}

		/**
		 * Place the order on hold until the advance is checked.
		 *
		 * @param int $order_id Order ID.
		 */
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return array( 'result' => 'failure' );
			}
			// phpcs:disable WordPress.Security.NonceVerification
			$method = sanitize_key( wp_unslash( $_POST['trivio_pay_method'] ?? '' ) );
			$sender = preg_replace( '/^880/', '0', preg_replace( '/\D+/', '', (string) wp_unslash( $_POST['trivio_sender'] ?? '' ) ) );
			$trx    = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['trivio_trx'] ?? '' ) ) );
			// phpcs:enable
			$wallets = $this->wallets();
			$label   = $wallets[ $method ][0] ?? $method;

			$order->update_meta_data( '_trivio_pay_method', $label );
			$order->update_meta_data( '_trivio_sender', $sender );
			$order->update_meta_data( '_trivio_trx', $trx );
			$order->set_transaction_id( $trx );
			$order->update_status(
				'on-hold',
				sprintf( 'Advance %s sent from %s, transaction ID %s. Verify it and set the order to Processing.', trivio_money( (float) $order->get_meta( '_trivio_advance_due' ) ), $label . ' ' . $sender, $trx )
			);
			wc_reduce_stock_levels( $order_id );
			WC()->cart->empty_cart();

			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}
	}

	add_filter(
		'woocommerce_payment_gateways',
		function ( $gateways ) {
			$gateways[] = 'Trivio_Advance_Gateway';
			return $gateways;
		}
	);
}
