<?php
/**
 * Product search: smarter matching (title, content, SKU, category, tag)
 * and a light live-suggestion endpoint: /?wc-ajax=trivio_search&q=...
 *
 * @package Trivio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product IDs whose SKU, category or tag matches the term.
 *
 * @param string $term Search term.
 */
function trivio_search_extra_ids( string $term ): array {
	global $wpdb;
	$term = trim( $term );
	if ( mb_strlen( $term ) < 2 ) {
		return array();
	}
	$like = '%' . $wpdb->esc_like( $term ) . '%';
	$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_sku' AND meta_value LIKE %s LIMIT 200", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$terms = get_terms(
		array(
			'taxonomy'   => array( 'product_cat', 'product_tag' ),
			'name__like' => $term,
			'hide_empty' => true,
			'fields'     => 'ids',
		)
	);
	if ( ! is_wp_error( $terms ) && $terms ) {
		$in_terms = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					'relation' => 'OR',
					array(
						'taxonomy' => 'product_cat',
						'terms'    => $terms,
					),
					array(
						'taxonomy' => 'product_tag',
						'terms'    => $terms,
					),
				),
			)
		);
		$ids = array_merge( $ids, $in_terms );
	}
	// Variation SKUs point to their parent product.
	$ids = array_map(
		function ( $id ) {
			$parent = wp_get_post_parent_id( (int) $id );
			return $parent ? $parent : (int) $id;
		},
		$ids
	);
	return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
}

/**
 * Widen product searches: a product also matches through SKU, category or tag.
 */
add_filter(
	'posts_search',
	function ( $search, $query ) {
		global $wpdb;
		if ( '' === $search || ! $query->is_search() ) {
			return $search;
		}
		$type = $query->get( 'post_type' );
		if ( 'product' !== $type && ! ( is_array( $type ) && in_array( 'product', $type, true ) ) ) {
			return $search;
		}
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $search;
		}
		$ids = trivio_search_extra_ids( (string) $query->get( 's' ) );
		if ( ! $ids ) {
			return $search;
		}
		// $search looks like " AND ((...)) ". Wrap it with an OR on the extra IDs.
		$inner = preg_replace( '/^\s*AND\s*/', '', $search );
		return ' AND ( ' . $inner . " OR {$wpdb->posts}.ID IN (" . implode( ',', array_map( 'intval', $ids ) ) . ') ) ';
	},
	10,
	2
);

/**
 * The header search always looks at products.
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_search() && ! $q->get( 'post_type' ) ) {
			$q->set( 'post_type', 'product' );
		}
	}
);

/**
 * Live suggestions.
 */
add_action(
	'wc_ajax_trivio_search',
	function () {
		$term = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$term = mb_substr( trim( $term ), 0, 80 );
		$out  = array(
			'products' => array(),
			'cats'     => array(),
			'total'    => 0,
			'all'      => add_query_arg(
				array(
					's'         => $term,
					'post_type' => 'product',
				),
				home_url( '/' )
			),
		);
		if ( mb_strlen( $term ) < 2 ) {
			wp_send_json( $out );
		}
		header( 'Cache-Control: public, max-age=300' );

		$q = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				's'              => $term,
				'posts_per_page' => 6,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => array( 'exclude-from-search' ),
						'operator' => 'NOT IN',
					),
				),
			)
		);
		$out['total'] = (int) $q->found_posts;
		foreach ( $q->posts as $post ) {
			$p = wc_get_product( $post );
			if ( ! $p ) {
				continue;
			}
			$img = wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' );
			$cat = '';
			$ts  = get_the_terms( $p->get_id(), 'product_cat' );
			if ( $ts && ! is_wp_error( $ts ) ) {
				$cat = $ts[0]->name;
			}
			$out['products'][] = array(
				'name'  => html_entity_decode( $p->get_name(), ENT_QUOTES ),
				'url'   => get_permalink( $p->get_id() ),
				'img'   => $img ? $img : '',
				'price' => '' !== $p->get_price() ? html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $p ) ) ), ENT_QUOTES ) : '',
				'was'   => $p->is_on_sale() && $p->get_regular_price() ? html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $p, array( 'price' => $p->get_regular_price() ) ) ) ), ENT_QUOTES ) : '',
				'cat'   => html_entity_decode( $cat, ENT_QUOTES ),
				'pre'   => function_exists( 'trivio_is_preorder' ) ? (bool) trivio_is_preorder( $p ) : ( 'onbackorder' === $p->get_stock_status() ),
			);
		}
		$cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'name__like' => $term,
				'hide_empty' => true,
				'number'     => 4,
			)
		);
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $c ) {
				$out['cats'][] = array(
					'name'  => html_entity_decode( $c->name, ENT_QUOTES ),
					'url'   => get_term_link( $c ),
					'count' => (int) $c->count,
				);
			}
		}
		wp_send_json( $out );
	}
);
