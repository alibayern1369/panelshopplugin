<?php
/**
 * Product add-to-cart logic (AJAX qty controls).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Cart_Handler {

	/**
	 * Bootstrap WooCommerce cart session.
	 */
	public static function init_cart(): void {
		PanelShop_Checkout_Handler::init_session();
	}

	/**
	 * Checkout URL respecting login requirement.
	 */
	public static function get_checkout_button_url(): string {
		$url = PanelShop_Auth_Handler::get_checkout_page_url();
		if ( PanelShop_Auth_Handler::checkout_requires_login() && ! is_user_logged_in() ) {
			return PanelShop_Auth_Handler::get_checkout_login_url();
		}
		return $url;
	}

	/**
	 * Total quantity of a product or variation in cart.
	 */
	public static function get_quantity_in_cart( int $product_id ): int {
		self::init_cart();

		if ( ! $product_id || ! WC()->cart ) {
			return 0;
		}

		$quantity = 0;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( (int) $cart_item['product_id'] === $product_id || (int) $cart_item['variation_id'] === $product_id ) {
				$quantity += (int) $cart_item['quantity'];
			}
		}

		return $quantity;
	}

	/**
	 * Find first matching cart line.
	 *
	 * @return array{key: string, quantity: int}|null
	 */
	private static function find_cart_line( int $product_id ): ?array {
		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( (int) $cart_item['product_id'] === $product_id || (int) $cart_item['variation_id'] === $product_id ) {
				return array(
					'key'      => $cart_item_key,
					'quantity' => (int) $cart_item['quantity'],
				);
			}
		}

		return null;
	}

	/**
	 * Add one unit to cart.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function add_one( int $product_id ) {
		self::init_cart();

		if ( ! $product_id ) {
			return new WP_Error( 'invalid_product', 'محصول یافت نشد.' );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product->is_purchasable() ) {
			return new WP_Error( 'invalid_product', 'محصول یافت نشد یا قابل خرید نیست.' );
		}

		if ( ! $product->is_in_stock() ) {
			return new WP_Error( 'out_of_stock', 'این محصول موجود نیست.' );
		}

		$cart = WC()->cart;
		$line = self::find_cart_line( $product_id );

		if ( $line ) {
			$new_quantity = $line['quantity'] + 1;
			$stock        = $product->managing_stock() ? $product->get_stock_quantity() : null;

			if ( null !== $stock && $new_quantity > (int) $stock ) {
				return new WP_Error( 'stock_limit', 'تعداد انتخابی بیش از موجودی محصول است.' );
			}

			$cart->set_quantity( $line['key'], $new_quantity );
		} else {
			if ( $product->is_type( 'variation' ) ) {
				$parent_id = $product->get_parent_id();
				$added     = $cart->add_to_cart( $parent_id, 1, $product_id, $product->get_variation_attributes() );
			} else {
				$added = $cart->add_to_cart( $product_id, 1 );
			}

			if ( ! $added ) {
				return new WP_Error( 'add_failed', 'افزودن به سبد خرید ناموفق بود.' );
			}

			$new_quantity = 1;
		}

		$cart->calculate_totals();

		return array(
			'message'       => 'محصول به سبد خرید شما اضافه شد',
			'quantity'      => $new_quantity,
			'cart_count'    => $cart->get_cart_contents_count(),
			'checkout_url'  => self::get_checkout_button_url(),
		);
	}

	/**
	 * Remove one unit from cart.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function remove_one( int $product_id ) {
		self::init_cart();

		if ( ! $product_id ) {
			return new WP_Error( 'invalid_product', 'محصول یافت نشد.' );
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return new WP_Error( 'invalid_product', 'محصول یافت نشد.' );
		}

		$cart = WC()->cart;
		$line = self::find_cart_line( $product_id );

		if ( ! $line ) {
			return array(
				'message'      => 'محصول در سبد خرید نیست',
				'quantity'     => 0,
				'cart_count'   => $cart->get_cart_contents_count(),
				'checkout_url' => self::get_checkout_button_url(),
			);
		}

		$new_quantity = $line['quantity'] - 1;

		if ( $new_quantity > 0 ) {
			$cart->set_quantity( $line['key'], $new_quantity );
			$message = 'یک عدد از محصول حذف شد';
		} else {
			$cart->remove_cart_item( $line['key'] );
			$new_quantity = 0;
			$message      = 'محصول از سبد خرید حذف شد';
		}

		$cart->calculate_totals();

		return array(
			'message'      => $message,
			'quantity'     => $new_quantity,
			'cart_count'   => $cart->get_cart_contents_count(),
			'checkout_url' => self::get_checkout_button_url(),
		);
	}

	/**
	 * Check product quantity in cart.
	 *
	 * @return array<string, mixed>
	 */
	public static function check( int $product_id ): array {
		$quantity = self::get_quantity_in_cart( $product_id );

		return array(
			'quantity'     => $quantity,
			'checkout_url' => self::get_checkout_button_url(),
			'cart_count'   => WC()->cart ? WC()->cart->get_cart_contents_count() : 0,
		);
	}
}
