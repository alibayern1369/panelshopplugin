<?php
/**
 * Product cart AJAX handlers.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Ajax {

	/**
	 * Verify nonce.
	 */
	private function verify_nonce(): void {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			wp_send_json_error( array( 'message' => 'نشست منقضی شده است. لطفاً صفحه را رفرش کنید.' ), 403 );
		}
	}

	/**
	 * Read product ID from payload or POST.
	 */
	private function get_product_id(): int {
		$raw = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		if ( is_array( $raw ) && isset( $raw['product_id'] ) ) {
			return absint( $raw['product_id'] );
		}
		if ( is_string( $raw ) && $raw !== '' ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) && isset( $decoded['product_id'] ) ) {
				return absint( $decoded['product_id'] );
			}
		}
		return absint( $_POST['product_id'] ?? 0 );
	}

	/**
	 * Get variation data for product.
	 */
	public function get_variations(): void {
		try {
			$this->verify_nonce();
			$product_id = $this->get_product_id();

			if ( ! $product_id ) {
				wp_send_json_error( array( 'message' => 'محصول یافت نشد.' ) );
			}

			$data = PanelShop_Product_Variations_Handler::get_product_data( $product_id );
			if ( ! $data ) {
				wp_send_json_error( array( 'message' => 'این محصول متغیر نیست.' ) );
			}

			wp_send_json_success( $data );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
	}

	/**
	 * Check cart quantity for product.
	 */
	public function check_product(): void {
		try {
			$this->verify_nonce();
			$product_id = $this->get_product_id();

			if ( ! $product_id ) {
				wp_send_json_error( array( 'message' => 'محصول یافت نشد.' ) );
			}

			wp_send_json_success( PanelShop_Product_Cart_Handler::check( $product_id ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
	}

	/**
	 * Add product to cart.
	 */
	public function add_product(): void {
		try {
			$this->verify_nonce();
			$product_id = $this->get_product_id();

			if ( ! $product_id ) {
				wp_send_json_error( array( 'message' => 'محصول یافت نشد.' ) );
			}

			$result = PanelShop_Product_Cart_Handler::add_one( $product_id );

			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ) );
			}

			wp_send_json_success( $result );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
	}

	/**
	 * Remove one unit from cart.
	 */
	public function remove_product(): void {
		try {
			$this->verify_nonce();
			$product_id = $this->get_product_id();

			if ( ! $product_id ) {
				wp_send_json_error( array( 'message' => 'محصول یافت نشد.' ) );
			}

			$result = PanelShop_Product_Cart_Handler::remove_one( $product_id );

			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ) );
			}

			wp_send_json_success( $result );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ) );
		}
	}
}
