<?php
/**
 * Checkout AJAX handlers (fallback when REST API fails).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Checkout_Ajax {

	/**
	 * Verify nonce for checkout AJAX.
	 */
	private function verify_nonce(): void {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			wp_send_json_error( array( 'message' => 'نشست منقضی شده است. لطفاً صفحه را رفرش کنید.' ), 403 );
		}
	}

	/**
	 * Ensure WooCommerce is ready for checkout operations.
	 */
	private function bootstrap_wc(): void {
		if ( ! function_exists( 'WC' ) || ! WC() ) {
			wp_send_json_error( array( 'message' => 'ووکامرس فعال نیست.' ), 500 );
		}
		PanelShop_Checkout_Handler::init_session();
	}

	/**
	 * Decode JSON payload from POST.
	 *
	 * @return array<string, mixed>
	 */
	private function get_payload(): array {
		$raw = isset( $_POST['payload'] ) ? wp_unslash( $_POST['payload'] ) : '';
		if ( is_array( $raw ) ) {
			return $raw;
		}
		$decoded = json_decode( (string) $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * @param array<string, mixed> $params Params.
	 * @return array<string, string>
	 */
	private function sanitize_address( array $params ): array {
		return array(
			'first_name' => sanitize_text_field( $params['first_name'] ?? '' ),
			'last_name'  => sanitize_text_field( $params['last_name'] ?? '' ),
			'phone'      => sanitize_text_field( $params['phone'] ?? '' ),
			'state'      => sanitize_text_field( $params['state'] ?? '' ),
			'city'       => sanitize_text_field( $params['city'] ?? '' ),
			'address_1'  => sanitize_text_field( $params['address_1'] ?? '' ),
			'postcode'   => PanelShop_Checkout_Handler::normalize_postcode( sanitize_text_field( $params['postcode'] ?? '' ) ),
			'label'      => sanitize_text_field( $params['label'] ?? '' ),
		);
	}

	/**
	 * Save checkout step.
	 */
	public function checkout_save_step(): void {
		try {
			$this->verify_nonce();
			$this->bootstrap_wc();

			$payload = $this->get_payload();
			$step    = absint( $payload['step'] ?? 1 );
			$data    = $payload['data'] ?? array();

			if ( ! is_array( $data ) ) {
				wp_send_json_success( array( 'success' => true, 'step' => $step ) );
			}

			$result = PanelShop_Checkout_Handler::save_checkout_step( $step, $data );

			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ) );
			}

			wp_send_json_success( $result );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در ذخیره: ' . $e->getMessage() ) );
		}
	}

	/**
	 * Get cart data.
	 */
	public function checkout_cart(): void {
		try {
			$this->verify_nonce();
			$this->bootstrap_wc();

			$access = PanelShop_Checkout_Handler::validate_access();
			if ( is_wp_error( $access ) && 'login_required' !== $access->get_error_code() ) {
				wp_send_json_error( array( 'message' => $access->get_error_message() ) );
			}

			PanelShop_Checkout_Handler::ensure_cart();

			if ( WC()->cart->is_empty() ) {
				$checkout_settings = PanelShop_Settings::get( 'checkout' );
				wp_send_json_success(
					array(
						'empty'          => true,
						'items'          => array(),
						'requires_login' => empty( $checkout_settings['guest_checkout'] ) && ! is_user_logged_in(),
						'auth_url'       => PanelShop_Auth_Handler::get_checkout_login_url(),
						'shop_url'       => wc_get_page_permalink( 'shop' ) ?: home_url( '/' ),
					)
				);
			}

			wp_send_json_success( PanelShop_Checkout_Handler::get_cart_data() );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در بارگذاری سبد: ' . $e->getMessage() ) );
		}
	}

	/**
	 * Update cart item quantity.
	 */
	public function checkout_update_cart(): void {
		try {
			$this->verify_nonce();
			$this->bootstrap_wc();

			$payload  = $this->get_payload();
			$key      = sanitize_text_field( $payload['cart_item_key'] ?? '' );
			$quantity = absint( $payload['quantity'] ?? 1 );

			if ( ! $key ) {
				wp_send_json_error( array( 'message' => 'محصول سبد خرید نامعتبر است.' ) );
			}

			PanelShop_Checkout_Handler::ensure_cart();

			if ( $quantity < 1 ) {
				WC()->cart->remove_cart_item( $key );
			} else {
				WC()->cart->set_quantity( $key, $quantity );
			}

			WC()->cart->calculate_totals();

			wp_send_json_success( PanelShop_Checkout_Handler::get_cart_data() );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در بروزرسانی سبد: ' . $e->getMessage() ) );
		}
	}

	/**
	 * Apply coupon code.
	 */
	public function checkout_apply_coupon(): void {
		try {
			$this->verify_nonce();
			$this->bootstrap_wc();

			$payload = $this->get_payload();
			$code    = sanitize_text_field( $payload['code'] ?? '' );

			if ( ! $code ) {
				wp_send_json_error( array( 'message' => 'کد تخفیف را وارد کنید.' ) );
			}

			PanelShop_Checkout_Handler::ensure_cart();

			$result = WC()->cart->apply_coupon( $code );

			if ( ! $result ) {
				$notices = wc_get_notices( 'error' );
				wc_clear_notices();
				$message = ! empty( $notices ) ? $notices[0]['notice'] : 'کد تخفیف نامعتبر است.';
				wp_send_json_error( array( 'message' => wp_strip_all_tags( $message ) ) );
			}

			WC()->cart->calculate_totals();

			$data                   = PanelShop_Checkout_Handler::get_cart_data();
			$data['coupon_applied'] = true;

			wp_send_json_success( $data );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در اعمال کد تخفیف: ' . $e->getMessage() ) );
		}
	}

	/**
	 * Get user addresses.
	 */
	public function get_addresses(): void {
		try {
			$this->verify_nonce();

			if ( ! is_user_logged_in() ) {
				wp_send_json_error( array( 'message' => 'لطفاً وارد حساب کاربری شوید.' ), 401 );
			}

			wp_send_json_success( array( 'addresses' => PanelShop_Checkout_Handler::get_customer_addresses() ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در بارگذاری آدرس‌ها: ' . $e->getMessage() ) );
		}
	}

	/**
	 * Create or update address.
	 */
	public function save_address(): void {
		try {
			$this->verify_nonce();

			if ( ! is_user_logged_in() ) {
				wp_send_json_error( array( 'message' => 'لطفاً وارد حساب کاربری شوید.' ), 401 );
			}

			$payload = $this->get_payload();
			$id      = sanitize_text_field( $payload['id'] ?? '' );
			$user_id = get_current_user_id();

			if ( $id ) {
				$result = PanelShop_Checkout_Handler::update_customer_address( $user_id, $id, $payload );
			} else {
				$result = PanelShop_Checkout_Handler::create_customer_address( $user_id, $payload );
			}

			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ) );
			}

			if ( is_array( $result ) ) {
				wp_send_json_success( array( 'success' => true, 'address' => $result ) );
			}

			wp_send_json_success( array( 'success' => true ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در ذخیره آدرس: ' . $e->getMessage() ) );
		}
	}

	/**
	 * @param int                  $user_id User ID.
	 * @param array<string, string> $address Address data.
	 * @return array<string, mixed>
	 */
	private function create_address( int $user_id, array $address ): array {
		if ( empty( $address['label'] ) ) {
			$address['label'] = 'خانه';
		}

		$custom = get_user_meta( $user_id, 'panelshop_addresses', true );
		$custom = is_array( $custom ) ? $custom : array();

		$address['id'] = (string) time();
		$custom[]      = $address;

		update_user_meta( $user_id, 'panelshop_addresses', $custom );
		PanelShop_Checkout_Handler::apply_address_to_wc_customer( $address, $user_id );

		return array( 'success' => true, 'address' => $address );
	}

	/**
	 * @param int                   $user_id User ID.
	 * @param string                $id Address ID.
	 * @param array<string, string> $address Address data.
	 * @return array<string, mixed>|WP_Error
	 */
	private function update_address( int $user_id, string $id, array $address ) {
		if ( 'billing' === $id ) {
			$customer = new WC_Customer( $user_id );
			$customer->set_billing_first_name( $address['first_name'] );
			$customer->set_billing_last_name( $address['last_name'] );
			$customer->set_billing_phone( $address['phone'] );
			$customer->set_billing_state( $address['state'] );
			$customer->set_billing_city( $address['city'] );
			$customer->set_billing_address_1( $address['address_1'] );
			$customer->set_billing_postcode( $address['postcode'] );
			$customer->set_shipping_first_name( $address['first_name'] );
			$customer->set_shipping_last_name( $address['last_name'] );
			$customer->set_shipping_state( $address['state'] );
			$customer->set_shipping_city( $address['city'] );
			$customer->set_shipping_address_1( $address['address_1'] );
			$customer->set_shipping_postcode( $address['postcode'] );
			$customer->save();
			return array( 'success' => true );
		}

		if ( 'shipping' === $id ) {
			$customer = new WC_Customer( $user_id );
			$customer->set_shipping_first_name( $address['first_name'] );
			$customer->set_shipping_last_name( $address['last_name'] );
			$customer->set_shipping_state( $address['state'] );
			$customer->set_shipping_city( $address['city'] );
			$customer->set_shipping_address_1( $address['address_1'] );
			$customer->set_shipping_postcode( $address['postcode'] );
			$customer->save();
			return array( 'success' => true );
		}

		$custom = get_user_meta( $user_id, 'panelshop_addresses', true );
		$custom = is_array( $custom ) ? $custom : array();
		$found  = false;

		foreach ( $custom as &$addr ) {
			if ( (string) $addr['id'] === (string) $id ) {
				$addr         = array_merge( $addr, $address );
				$addr['id']   = $id;
				$found        = true;
				break;
			}
		}

		if ( ! $found ) {
			return new WP_Error( 'not_found', 'آدرس یافت نشد.' );
		}

		update_user_meta( $user_id, 'panelshop_addresses', $custom );
		PanelShop_Checkout_Handler::apply_address_to_wc_customer( $address, $user_id );

		return array( 'success' => true );
	}

	/**
	 * Delete address.
	 */
	public function delete_address(): void {
		try {
			$this->verify_nonce();

			if ( ! is_user_logged_in() ) {
				wp_send_json_error( array( 'message' => 'لطفاً وارد حساب کاربری شوید.' ), 401 );
			}

			$payload = $this->get_payload();
			$id      = sanitize_text_field( $payload['id'] ?? '' );

			if ( ! $id ) {
				wp_send_json_error( array( 'message' => 'شناسه آدرس نامعتبر است.' ) );
			}

			$user_id = get_current_user_id();
			$result  = PanelShop_Checkout_Handler::delete_customer_address( $user_id, $id );

			if ( is_wp_error( $result ) ) {
				wp_send_json_error( array( 'message' => $result->get_error_message() ) );
			}

			wp_send_json_success(
				array(
					'success'   => true,
					'addresses' => PanelShop_Checkout_Handler::get_customer_addresses(),
				)
			);
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در حذف آدرس: ' . $e->getMessage() ) );
		}
	}
}
