<?php
/**
 * Extra order statuses for the pre-order journey.
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Status slug (without wc-) => label.
 */
function trivio_custom_statuses(): array {
	return array(
		'sourcing'      => 'Being prepared',
		'in-transit'    => 'In transit',
		'at-warehouse'  => 'Arrived at warehouse',
		'out-delivery'  => 'Out for delivery',
	);
}

add_action(
	'init',
	function () {
		foreach ( trivio_custom_statuses() as $slug => $label ) {
			register_post_status(
				'wc-' . $slug,
				array(
					'label'                     => $label,
					'public'                    => true,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => true,
					'show_in_admin_status_list' => true,
					/* translators: %s: number of orders */
					'label_count'               => _n_noop( $label . ' <span class="count">(%s)</span>', $label . ' <span class="count">(%s)</span>', 'trivio' ), // phpcs:ignore WordPress.WP.I18n
				)
			);
		}
	}
);

add_filter(
	'wc_order_statuses',
	function ( $statuses ) {
		$out = array();
		foreach ( $statuses as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'wc-processing' === $key ) {
				foreach ( trivio_custom_statuses() as $slug => $name ) {
					$out[ 'wc-' . $slug ] = $name;
				}
			}
		}
		return $out;
	}
);

// Count these as paid orders in reports and analytics.
add_filter(
	'woocommerce_order_is_paid_statuses',
	function ( $statuses ) {
		return array_merge( $statuses, array_keys( trivio_custom_statuses() ) );
	}
);
add_filter(
	'woocommerce_reports_order_statuses',
	function ( $statuses ) {
		return is_array( $statuses ) ? array_merge( $statuses, array_keys( trivio_custom_statuses() ) ) : $statuses;
	}
);

// Bulk actions on the orders list.
foreach ( array( 'bulk_actions-edit-shop_order', 'bulk_actions-woocommerce_page_wc-orders' ) as $trivio_hook ) {
	add_filter(
		$trivio_hook,
		function ( $actions ) {
			foreach ( trivio_custom_statuses() as $slug => $label ) {
				$actions[ 'mark_' . $slug ] = 'Status: ' . $label;
			}
			return $actions;
		}
	);
}

// Admin list colours.
add_action(
	'admin_head',
	function () {
		echo '<style>.order-status.status-sourcing{background:#fdebd8;color:#8a4a0b}.order-status.status-in-transit{background:#e3e7fb;color:#2d3a99}.order-status.status-at-warehouse{background:#d9f2ee;color:#0b6b60}.order-status.status-out-delivery{background:#e8eaf0;color:#14213D}</style>';
	}
);
