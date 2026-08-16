<?php
/**
 * Product search for header widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Search_Handler {

	/**
	 * Search published products.
	 *
	 * @param string $query Search term.
	 * @param int    $limit Max results.
	 * @return array<string, mixed>
	 */
	public static function search_products( string $query, int $limit = 6 ): array {
		$query = trim( sanitize_text_field( $query ) );
		$limit = max( 1, min( 20, $limit ) );

		if ( mb_strlen( $query ) < 2 ) {
			return array(
				'query'  => $query,
				'total'  => 0,
				'items'  => array(),
				'all_url'=> '',
			);
		}

		$found_ids = array();

		$sku_query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => $limit,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array(
						'key'     => '_sku',
						'value'   => $query,
						'compare' => 'LIKE',
					),
				),
			)
		);
		if ( ! empty( $sku_query->posts ) ) {
			$found_ids = array_merge( $found_ids, array_map( 'intval', $sku_query->posts ) );
		}

		$wp_query = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				's'                      => $query,
				'posts_per_page'         => $limit,
				'orderby'                => 'relevance',
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		foreach ( $wp_query->posts as $post ) {
			$found_ids[] = (int) $post->ID;
		}

		$found_ids = array_values( array_unique( array_filter( $found_ids ) ) );
		$found_ids = array_slice( $found_ids, 0, $limit );

		$items = array();
		foreach ( $found_ids as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product || ! $product->is_visible() ) {
				continue;
			}

			$price     = (float) $product->get_price();
			$regular   = (float) $product->get_regular_price();
			$on_sale   = $product->is_on_sale();
			$image_id  = $product->get_image_id();
			$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';

			$items[] = array(
				'id'        => $product_id,
				'name'      => $product->get_name(),
				'url'       => get_permalink( $product_id ),
				'image'     => is_string( $image_url ) ? $image_url : '',
				'price'     => $price,
				'regular'   => $regular,
				'on_sale'   => $on_sale,
				'in_stock'  => $product->is_in_stock(),
				'stock_text'=> $product->is_in_stock() ? '' : 'ناموجود',
			);
		}

		$all_url = add_query_arg(
			array(
				's'         => $query,
				'post_type' => 'product',
			),
			home_url( '/' )
		);

		return array(
			'query'   => $query,
			'total'   => (int) $wp_query->found_posts,
			'items'   => $items,
			'all_url' => $all_url,
		);
	}
}
