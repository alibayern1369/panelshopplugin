<?php
/**
 * User wishlist helpers.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Wishlist {

	/**
	 * @return array<int, int>
	 */
	public static function get_user_ids( ?int $user_id = null ): array {
		$user_id = $user_id ?? get_current_user_id();
		if ( $user_id <= 0 ) {
			return array();
		}

		$wishlist = get_user_meta( $user_id, 'panelshop_wishlist', true );
		if ( ! is_array( $wishlist ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'absint', $wishlist ) ) );
	}

	public static function is_in_wishlist( int $product_id, ?int $user_id = null ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}

		return in_array( $product_id, self::get_user_ids( $user_id ), true );
	}
}
