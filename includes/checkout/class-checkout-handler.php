<?php
/**
 * Checkout handler — WooCommerce cart, shipping, payment, order.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Checkout_Handler {

	/**
	 * Iranian provinces for address form.
	 *
	 * @return array<string, string>
	 */
	public static function get_iran_provinces(): array {
		return array(
			'THR' => 'تهران',
			'GIL' => 'گیلان',
			'EAZ' => 'آذربایجان شرقی',
			'KHZ' => 'خوزستان',
			'FRS' => 'فارس',
			'ESF' => 'اصفهان',
			'RKH' => 'خراسان رضوی',
			'QAZ' => 'قزوین',
			'SMN' => 'سمنان',
			'QOM' => 'قم',
			'MKZ' => 'مرکزی',
			'ZJN' => 'زنجان',
			'MZN' => 'مازندران',
			'GLS' => 'گلستان',
			'ADL' => 'اردبیل',
			'AZS' => 'آذربایجان غربی',
			'HDN' => 'همدان',
			'KRD' => 'کردستان',
			'KRH' => 'کرمانشاه',
			'LRS' => 'لرستان',
			'BHR' => 'بوشهر',
			'KRN' => 'کرمان',
			'HRZ' => 'هرمزگان',
			'CHB' => 'چهارمحال و بختیاری',
			'YZD' => 'یزد',
			'SKH' => 'خراسان جنوبی',
			'NKH' => 'خراسان شمالی',
			'KBD' => 'کهگیلویه و بویراحمد',
			'SKM' => 'سیستان و بلوچستان',
			'ALB' => 'البرز',
			'ILM' => 'ایلام',
		);
	}

	/**
	 * Load cart session.
	 */
	public static function ensure_cart(): void {
		self::init_session();
		if ( ! WC()->cart ) {
			wc_load_cart();
		}
	}

	/**
	 * Initialize WooCommerce session for REST/frontend requests.
	 */
	public static function init_session(): void {
		if ( ! function_exists( 'WC' ) || ! WC() || ! function_exists( 'wc_load_cart' ) ) {
			return;
		}

		if ( ! did_action( 'woocommerce_init' ) && method_exists( WC(), 'init' ) ) {
			WC()->init();
		}

		wc_load_cart();

		if ( null === WC()->session && class_exists( 'WC_Session_Handler' ) ) {
			$handler      = apply_filters( 'woocommerce_session_handler', 'WC_Session_Handler' );
			WC()->session = new $handler();
			WC()->session->init();
		}

		if ( WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
			WC()->session->set_customer_session_cookie( true );
		}

		if ( ! WC()->customer ) {
			WC()->customer = new WC_Customer( get_current_user_id(), true );
		}
	}

	/**
	 * Normalize Iranian province to WC state code.
	 */
	public static function normalize_state_code( string $state ): string {
		$state = trim( $state );
		if ( '' === $state ) {
			return '';
		}

		$provinces = self::get_iran_provinces();
		if ( isset( $provinces[ $state ] ) ) {
			return $state;
		}

		$flipped = array_flip( $provinces );
		return $flipped[ $state ] ?? $state;
	}

	/**
	 * Normalize postcode to 10 digits.
	 */
	public static function normalize_postcode( string $postcode ): string {
		return substr( preg_replace( '/\D/', '', $postcode ), 0, 10 );
	}

	/**
	 * Validate Iranian postcode (10 numeric digits).
	 *
	 * @return true|string Error message.
	 */
	public static function validate_postcode( string $postcode ): bool|string {
		$normalized = self::normalize_postcode( $postcode );
		if ( strlen( $normalized ) !== 10 ) {
			return 'کد پستی الزامی است و باید ۱۰ رقم عددی باشد.';
		}
		return true;
	}

	/**
	 *
	 * @return true|WP_Error
	 */
	public static function validate_access() {
		self::ensure_cart();

		if ( WC()->cart->is_empty() ) {
			return new WP_Error( 'empty_cart', 'سبد خرید خالی است.', array( 'status' => 400 ) );
		}

		$settings = PanelShop_Settings::get( 'checkout' );
		if ( empty( $settings['guest_checkout'] ) && ! is_user_logged_in() ) {
			return new WP_Error(
				'login_required',
				'برای تکمیل خرید لطفاً وارد شوید.',
				array(
					'status'   => 403,
					'auth_url' => PanelShop_Auth_Handler::get_checkout_login_url(),
				)
			);
		}

		return true;
	}

	/**
	 * Resolve WordPress user for checkout (REST cookie auth can miss current user).
	 */
	public static function resolve_checkout_user_id( array $step1 = array() ): int {
		$user_id = get_current_user_id();
		if ( $user_id > 0 ) {
			return $user_id;
		}

		if ( WC()->session ) {
			$session_user = absint( WC()->session->get( 'panelshop_user_id' ) );
			if ( $session_user > 0 && get_user_by( 'id', $session_user ) ) {
				// Only elevate current user when session matches an authenticated cookie user,
				// or when no WP user is set yet after OTP login (cookie may lag on REST).
				$cookie_user = wp_validate_auth_cookie( '', 'logged_in' );
				if ( ! $cookie_user || (int) $cookie_user === $session_user ) {
					wp_set_current_user( $session_user );
					return $session_user;
				}
			}
		}

		$phone = trim( (string) ( $step1['phone'] ?? '' ) );
		if ( '' !== $phone ) {
			$user = PanelShop_OTP_Manager::find_user_by_phone( $phone );
			if ( $user ) {
				// Link order to account by phone without elevating request privileges.
				return (int) $user->ID;
			}
		}

		return 0;
	}

	/**
	 * Link order to customer account and set PanelShop order source.
	 */
	public static function attach_order_customer( WC_Order $order, array $step1, int $user_id = 0 ): void {
		if ( $user_id <= 0 ) {
			$user_id = self::resolve_checkout_user_id( $step1 );
		}

		if ( $user_id > 0 ) {
			$order->set_customer_id( $user_id );

			$user = get_user_by( 'id', $user_id );
			if ( $user && is_email( $user->user_email ) && ! is_email( $order->get_billing_email() ) ) {
				$order->set_billing_email( $user->user_email );
			}
		}

		$phone = trim( (string) ( $step1['phone'] ?? $order->get_billing_phone() ) );
		if ( '' !== $phone ) {
			$order->update_meta_data( '_panelshop_phone', PanelShop_OTP_Manager::normalize_phone( $phone ) );
		}

		$order->set_created_via( 'panelshop' );
		$order->update_meta_data( '_wc_order_attribution_source_type', 'referral' );
		$order->update_meta_data( '_wc_order_attribution_utm_source', 'panelshop' );
		$order->update_meta_data( '_wc_order_attribution_utm_medium', 'checkout' );
	}

	/**
	 * Re-link guest order to registered customer by billing phone.
	 */
	public static function maybe_link_order_customer( WC_Order $order ): void {
		if ( (int) $order->get_customer_id() > 0 ) {
			return;
		}

		$user = PanelShop_OTP_Manager::find_user_by_phone( (string) $order->get_billing_phone() );
		if ( ! $user ) {
			return;
		}

		$order->set_customer_id( $user->ID );
		$order->save();
	}

	/**
	 * Persist logged-in user id in WooCommerce session for REST checkout.
	 */
	public static function remember_user_in_session( int $user_id ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		self::init_session();
		if ( WC()->session ) {
			WC()->session->set( 'panelshop_user_id', $user_id );
		}
	}

	/**
	 * Get saved addresses for logged-in customer (panelshop_addresses only).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_customer_addresses(): array {
		if ( ! is_user_logged_in() ) {
			return array();
		}

		$user_id = get_current_user_id();
		self::maybe_migrate_legacy_addresses( $user_id );

		$custom = self::normalize_stored_addresses( $user_id );
		$addresses = array();

		foreach ( $custom as $addr ) {
			if ( empty( $addr['address_1'] ) ) {
				continue;
			}

			$addr['state'] = self::normalize_state_code( (string) ( $addr['state'] ?? '' ) );
			$addr['label'] = ! empty( $addr['label'] ) ? $addr['label'] : 'آدرس';
			unset( $addr['is_default'] );
			$addresses[] = $addr;
		}

		return $addresses;
	}

	/**
	 * Generate a unique address ID.
	 */
	private static function generate_address_id(): string {
		return uniqid( 'addr_', true );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private static function get_stored_addresses_raw( int $user_id ): array {
		$custom = get_user_meta( $user_id, 'panelshop_addresses', true );
		return is_array( $custom ) ? $custom : array();
	}

	/**
	 * Ensure stored addresses have unique IDs and drop legacy default flags.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function normalize_stored_addresses( int $user_id ): array {
		$custom  = self::get_stored_addresses_raw( $user_id );
		$changed = false;
		$seen    = array();

		foreach ( $custom as &$addr ) {
			if ( ! is_array( $addr ) ) {
				continue;
			}

			unset( $addr['is_default'] );

			$id = (string) ( $addr['id'] ?? '' );
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$addr['id'] = self::generate_address_id();
				$changed    = true;
				$id         = $addr['id'];
			}

			$seen[ $id ] = true;
		}
		unset( $addr );

		if ( $changed ) {
			update_user_meta( $user_id, 'panelshop_addresses', $custom );
		}

		return $custom;
	}

	/**
	 * One-time migration from WC billing/shipping when custom list is empty.
	 */
	private static function maybe_migrate_legacy_addresses( int $user_id ): void {
		if ( self::is_addresses_legacy_handled( $user_id ) ) {
			return;
		}

		$custom = self::get_stored_addresses_raw( $user_id );
		if ( ! empty( $custom ) ) {
			self::mark_addresses_legacy_handled( $user_id );
			return;
		}

		$customer  = new WC_Customer( $user_id );
		$source    = 'billing';
		$address_1 = trim( (string) $customer->get_shipping_address_1() );

		if ( '' !== $address_1 ) {
			$source = 'shipping';
		} else {
			$address_1 = trim( (string) $customer->get_billing_address_1() );
		}

		if ( '' === $address_1 ) {
			return;
		}

		$get_field = static function ( string $field ) use ( $customer, $source ): string {
			if ( 'phone' === $field ) {
				return (string) $customer->get_billing_phone();
			}

			$method = "get_{$source}_{$field}";
			return method_exists( $customer, $method ) ? (string) $customer->$method() : '';
		};

		$migrated = array(
			'id'         => self::generate_address_id(),
			'label'      => 'خانه',
			'first_name' => $get_field( 'first_name' ) ?: $customer->get_billing_first_name(),
			'last_name'  => $get_field( 'last_name' ) ?: $customer->get_billing_last_name(),
			'phone'      => $customer->get_billing_phone(),
			'state'      => self::normalize_state_code( $get_field( 'state' ) ?: $customer->get_billing_state() ),
			'city'       => $get_field( 'city' ) ?: $customer->get_billing_city(),
			'address_1'  => $address_1,
			'postcode'   => self::normalize_postcode( $get_field( 'postcode' ) ?: $customer->get_billing_postcode() ),
		);

		update_user_meta( $user_id, 'panelshop_addresses', array( $migrated ) );
		self::mark_addresses_legacy_handled( $user_id );
	}

	/**
	 * Whether legacy WC address migration (or explicit empty state) was handled.
	 */
	private static function is_addresses_legacy_handled( int $user_id ): bool {
		return (bool) get_user_meta( $user_id, 'panelshop_addresses_legacy_handled', true );
	}

	/**
	 * Prevent re-importing WC addresses after user clears their list.
	 */
	private static function mark_addresses_legacy_handled( int $user_id ): void {
		update_user_meta( $user_id, 'panelshop_addresses_legacy_handled', '1' );
	}

	/**
	 * Clear WooCommerce billing/shipping address fields (keep name/phone/email).
	 */
	public static function clear_wc_customer_address_fields( int $user_id ): void {
		$customer = new WC_Customer( $user_id );

		foreach ( array( 'billing', 'shipping' ) as $type ) {
			$customer->{"set_{$type}_address_1"}( '' );
			$customer->{"set_{$type}_address_2"}( '' );
			$customer->{"set_{$type}_city"}( '' );
			$customer->{"set_{$type}_state"}( '' );
			$customer->{"set_{$type}_postcode"}( '' );
			$customer->{"set_{$type}_country"}( 'IR' );
		}

		$customer->save();
	}

	/**
	 * Normalize address payload from form/API.
	 *
	 * @param array<string, mixed> $params Raw params.
	 * @return array<string, string>
	 */
	public static function normalize_address_payload( array $params ): array {
		return array(
			'first_name' => sanitize_text_field( $params['first_name'] ?? '' ),
			'last_name'  => sanitize_text_field( $params['last_name'] ?? '' ),
			'phone'      => sanitize_text_field( $params['phone'] ?? '' ),
			'state'      => self::normalize_state_code( sanitize_text_field( $params['state'] ?? '' ) ),
			'city'       => sanitize_text_field( $params['city'] ?? '' ),
			'address_1'  => sanitize_text_field( $params['address_1'] ?? '' ),
			'postcode'   => self::normalize_postcode( sanitize_text_field( $params['postcode'] ?? '' ) ),
			'label'      => sanitize_text_field( $params['label'] ?? '' ),
		);
	}

	/**
	 * Create a saved customer address.
	 *
	 * @param int                  $user_id User ID.
	 * @param array<string, mixed> $params  Address fields.
	 * @return array<string, string>|WP_Error
	 */
	public static function create_customer_address( int $user_id, array $params ): array|WP_Error {
		$address = self::normalize_address_payload( $params );
		if ( empty( $address['label'] ) ) {
			$address['label'] = 'خانه';
		}

		$postcode_check = self::validate_postcode( $address['postcode'] );
		if ( is_string( $postcode_check ) ) {
			return new WP_Error( 'invalid_postcode', $postcode_check );
		}

		$custom        = self::get_stored_addresses_raw( $user_id );
		$address['id'] = self::generate_address_id();
		$custom[]      = $address;

		update_user_meta( $user_id, 'panelshop_addresses', $custom );
		self::mark_addresses_legacy_handled( $user_id );
		self::apply_address_to_wc_customer( $address, $user_id );

		return $address;
	}

	/**
	 * Update a saved customer address.
	 *
	 * @param int                  $user_id User ID.
	 * @param string               $id      Address ID.
	 * @param array<string, mixed> $params  Address fields.
	 */
	public static function update_customer_address( int $user_id, string $id, array $params ): bool|WP_Error {
		if ( '' === $id ) {
			return new WP_Error( 'invalid_id', 'شناسه آدرس نامعتبر است.' );
		}

		$address = self::normalize_address_payload( $params );

		$postcode_check = self::validate_postcode( $address['postcode'] );
		if ( is_string( $postcode_check ) ) {
			return new WP_Error( 'invalid_postcode', $postcode_check );
		}

		$custom = self::normalize_stored_addresses( $user_id );
		$found  = false;

		foreach ( $custom as &$addr ) {
			if ( (string) ( $addr['id'] ?? '' ) === (string) $id ) {
				$addr = array_merge( $addr, $address );
				$addr['id'] = $id;
				unset( $addr['is_default'] );
				$found      = true;
				break;
			}
		}
		unset( $addr );

		if ( ! $found ) {
			return new WP_Error( 'not_found', 'آدرس یافت نشد.' );
		}

		update_user_meta( $user_id, 'panelshop_addresses', $custom );
		self::apply_address_to_wc_customer( $address, $user_id );

		return true;
	}

	/**
	 * Delete a saved customer address.
	 *
	 * @param int    $user_id User ID.
	 * @param string $id      Address ID.
	 */
	public static function delete_customer_address( int $user_id, string $id ): bool|WP_Error {
		if ( '' === $id ) {
			return new WP_Error( 'invalid_id', 'شناسه آدرس نامعتبر است.' );
		}

		$custom = self::get_stored_addresses_raw( $user_id );
		$custom = is_array( $custom ) ? $custom : array();

		$custom = array_values(
			array_filter(
				$custom,
				static function ( $addr ) use ( $id ) {
					return (string) ( $addr['id'] ?? '' ) !== (string) $id;
				}
			)
		);

		update_user_meta( $user_id, 'panelshop_addresses', $custom );

		if ( empty( $custom ) ) {
			self::clear_wc_customer_address_fields( $user_id );
			self::mark_addresses_legacy_handled( $user_id );
		}

		return true;
	}

	/**
	 * Persist checkout address to user profile (WC billing + custom addresses).
	 *
	 * @param array<string, mixed> $data Checkout step 1 data.
	 */
	public static function sync_saved_address( array $data ): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$address_id = sanitize_text_field( $data['address_id'] ?? '' );
		if ( '' === $address_id ) {
			return;
		}

		$user_id = get_current_user_id();
		$custom  = self::get_stored_addresses_raw( $user_id );
		if ( ! is_array( $custom ) || empty( $custom ) ) {
			return;
		}

		$sync_fields = array(
			'first_name' => sanitize_text_field( $data['first_name'] ?? '' ),
			'last_name'  => sanitize_text_field( $data['last_name'] ?? '' ),
			'phone'      => sanitize_text_field( $data['phone'] ?? '' ),
		);

		$found = false;
		foreach ( $custom as &$addr ) {
			if ( (string) ( $addr['id'] ?? '' ) !== $address_id ) {
				continue;
			}

			foreach ( $sync_fields as $key => $value ) {
				if ( '' !== $value ) {
					$addr[ $key ] = $value;
				}
			}

			$found = true;
			break;
		}
		unset( $addr );

		if ( $found ) {
			update_user_meta( $user_id, 'panelshop_addresses', $custom );
		}
	}

	/**
	 * Apply billing/shipping address to WC customer for rate calculation.
	 *
	 * @param array<string, mixed> $data Address data.
	 */
	public static function apply_customer_address( array $data ): void {
		self::ensure_cart();

		$fields = array(
			'first_name'   => sanitize_text_field( $data['first_name'] ?? '' ),
			'last_name'    => sanitize_text_field( $data['last_name'] ?? '' ),
			'phone'        => sanitize_text_field( $data['phone'] ?? '' ),
			'email'        => sanitize_email( $data['email'] ?? '' ),
			'state'        => self::normalize_state_code( sanitize_text_field( $data['state'] ?? '' ) ),
			'city'         => sanitize_text_field( $data['city'] ?? '' ),
			'address_1'    => sanitize_text_field( $data['address_1'] ?? '' ),
			'postcode'   => self::normalize_postcode( sanitize_text_field( $data['postcode'] ?? '' ) ),
			'order_notes'  => sanitize_textarea_field( $data['order_notes'] ?? '' ),
		);

		$customer = WC()->customer;
		if ( ! $customer ) {
			WC()->customer = new WC_Customer( get_current_user_id(), true );
			$customer       = WC()->customer;
		}

		foreach ( array( 'billing', 'shipping' ) as $type ) {
			$customer->{"set_{$type}_first_name"}( $fields['first_name'] );
			$customer->{"set_{$type}_last_name"}( $fields['last_name'] );
			$customer->{"set_{$type}_address_1"}( $fields['address_1'] );
			$customer->{"set_{$type}_city"}( $fields['city'] );
			$customer->{"set_{$type}_state"}( $fields['state'] );
			$customer->{"set_{$type}_postcode"}( $fields['postcode'] );
			$customer->{"set_{$type}_country"}( 'IR' );
		}

		$customer->set_billing_phone( $fields['phone'] );

		if ( ! empty( $fields['email'] ) ) {
			$customer->set_billing_email( $fields['email'] );
		}

		if ( is_user_logged_in() && $customer ) {
			$customer->save();
		}

		if ( WC()->session ) {
			WC()->session->set( 'panelshop_checkout_step_1', $fields );
		}
	}

	/**
	 * Sync address array to WooCommerce customer billing/shipping.
	 *
	 * @param array<string, string> $address Address fields.
	 * @param int                     $user_id User ID.
	 */
	public static function apply_address_to_wc_customer( array $address, int $user_id = 0 ): void {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return;
		}

		$customer = new WC_Customer( $user_id );
		$state    = self::normalize_state_code( $address['state'] ?? '' );

		foreach ( array( 'billing', 'shipping' ) as $type ) {
			if ( ! empty( $address['first_name'] ) ) {
				$customer->{"set_{$type}_first_name"}( $address['first_name'] );
			}
			if ( ! empty( $address['last_name'] ) ) {
				$customer->{"set_{$type}_last_name"}( $address['last_name'] );
			}
			$customer->{"set_{$type}_address_1"}( $address['address_1'] ?? '' );
			$customer->{"set_{$type}_city"}( $address['city'] ?? '' );
			$customer->{"set_{$type}_state"}( $state );
			$customer->{"set_{$type}_postcode"}( $address['postcode'] ?? '' );
			$customer->{"set_{$type}_country"}( 'IR' );
		}

		if ( ! empty( $address['phone'] ) ) {
			$customer->set_billing_phone( $address['phone'] );
		}

		$customer->save();
	}

	/**
	 * Get cart payload for API.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_cart_data(): array {
		self::ensure_cart();

		$cart  = WC()->cart;
		$items = array();

		foreach ( $cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'];
			$variant_parts = array();

			if ( ! empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) {
				foreach ( $cart_item['variation'] as $attr => $value ) {
					if ( $value ) {
						$label = wc_attribute_label( str_replace( 'attribute_', '', $attr ), $product );
						$variant_parts[] = $label . ': ' . $value;
					}
				}
			}

			$items[] = array(
				'key'           => $cart_item['key'],
				'product_id'    => $cart_item['product_id'],
				'name'          => $product->get_name(),
				'price'         => (float) $product->get_price(),
				'quantity'      => $cart_item['quantity'],
				'subtotal'      => (float) $cart_item['line_subtotal'],
				'image'         => wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ),
				'variant_text'  => implode( ' | ', $variant_parts ),
			);
		}

		$settings = PanelShop_Settings::get( 'checkout' );

		return array(
			'empty'            => false,
			'items'            => $items,
			'subtotal'         => (float) $cart->get_subtotal(),
			'shipping_total'   => self::get_effective_shipping_total(),
			'discount_total'   => (float) $cart->get_discount_total(),
			'tax_total'        => (float) $cart->get_total_tax(),
			'total'            => self::get_effective_total(),
			'shipping_methods' => self::get_shipping_methods(),
			'payment_methods'  => self::get_payment_methods(),
			'addresses'        => self::get_customer_addresses(),
			'provinces'        => self::get_iran_provinces(),
			'requires_login'   => empty( $settings['guest_checkout'] ) && ! is_user_logged_in(),
			'auth_url'         => PanelShop_Auth_Handler::get_checkout_login_url(),
			'coupons'          => $cart->get_applied_coupons(),
		);
	}

	/**
	 * Shipping total including custom PanelShop methods.
	 */
	public static function get_effective_shipping_total(): float {
		self::ensure_cart();

		$method = WC()->session ? WC()->session->get( 'panelshop_shipping_method', '' ) : '';
		if ( is_string( $method ) && str_starts_with( $method, 'panelshop:' ) ) {
			return (float) WC()->session->get( 'panelshop_shipping_cost', 0 );
		}

		return (float) WC()->cart->get_shipping_total();
	}

	/**
	 * Cart total including custom PanelShop shipping when applicable.
	 */
	public static function get_effective_total(): float {
		self::ensure_cart();

		$method = WC()->session ? WC()->session->get( 'panelshop_shipping_method', '' ) : '';
		if ( is_string( $method ) && str_starts_with( $method, 'panelshop:' ) ) {
			$cart = WC()->cart;
			return (float) $cart->get_subtotal()
				- (float) $cart->get_discount_total()
				+ self::get_effective_shipping_total()
				+ (float) $cart->get_total_tax();
		}

		return (float) WC()->cart->get_total( 'edit' );
	}

	/**
	 * Get available shipping methods (WC first, custom fallback).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_shipping_methods(): array {
		$settings = PanelShop_Settings::get( 'checkout' );
		$methods  = array();

		if ( ! isset( $settings['use_wc_shipping'] ) || ! empty( $settings['use_wc_shipping'] ) ) {
			$methods = self::get_wc_shipping_rates();
		}

		if ( empty( $methods ) && ( ! isset( $settings['fallback_custom_shipping'] ) || ! empty( $settings['fallback_custom_shipping'] ) ) ) {
			$methods = self::get_custom_shipping_methods();
		}

		return $methods;
	}

	/**
	 * Get WooCommerce calculated shipping rates.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_wc_shipping_rates(): array {
		self::ensure_cart();

		if ( ! WC()->cart || ! WC()->shipping() ) {
			return array();
		}

		WC()->cart->calculate_shipping();
		$packages = WC()->shipping()->get_packages();
		$rates    = array();

		foreach ( $packages as $package ) {
			if ( empty( $package['rates'] ) ) {
				continue;
			}
			foreach ( $package['rates'] as $rate ) {
				/** @var WC_Shipping_Rate $rate */
				$rates[] = array(
					'id'      => $rate->get_id(),
					'name'    => $rate->get_label(),
					'desc'    => '',
					'price'   => (float) $rate->get_cost(),
					'time'    => '',
					'icon'    => 'truck',
					'source'  => 'woocommerce',
					'enabled' => true,
				);
			}
		}

		return $rates;
	}

	/**
	 * Custom shipping from plugin settings.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_custom_shipping_methods(): array {
		$methods = PanelShop_Settings::get( 'shipping_methods' );
		$result  = array();

		foreach ( $methods as $method ) {
			if ( empty( $method['enabled'] ) ) {
				continue;
			}
			$result[] = array(
				'id'      => 'panelshop:' . $method['id'],
				'name'    => $method['name'],
				'desc'    => $method['desc'] ?? '',
				'price'   => (float) ( $method['price'] ?? 0 ),
				'time'    => $method['time'] ?? '',
				'icon'    => $method['icon'] ?? 'truck',
				'logo'    => $method['logo'] ?? '',
				'source'  => 'panelshop',
				'enabled' => true,
			);
		}

		return $result;
	}

	/**
	 * Get payment methods (WC gateways first, custom fallback).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_payment_methods(): array {
		$settings = PanelShop_Settings::get( 'checkout' );
		$methods  = array();

		if ( ! isset( $settings['use_wc_payment'] ) || ! empty( $settings['use_wc_payment'] ) ) {
			$methods = array_merge( $methods, self::get_wc_payment_gateways() );
		}

		if ( ! isset( $settings['fallback_custom_payment'] ) || ! empty( $settings['fallback_custom_payment'] ) ) {
			$methods = array_merge( $methods, self::get_custom_payment_methods() );
		}

		return $methods;
	}

	/**
	 * Available WooCommerce payment gateways.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_wc_payment_gateways(): array {
		if ( ! WC()->payment_gateways() ) {
			return array();
		}

		$gateways = WC()->payment_gateways()->get_available_payment_gateways();
		$methods  = array();

		foreach ( $gateways as $id => $gateway ) {
			/** @var WC_Payment_Gateway $gateway */
			$name = $gateway->get_title();
			$desc = wp_strip_all_tags( $gateway->get_description() );
			$logo = '';

			if ( PanelShop_Zarinpal_API::GATEWAY_ID === $id ) {
				$name = PanelShop_Zarinpal_API::get_gateway_title();
				$desc = PanelShop_Zarinpal_API::get_gateway_subtitle();
				$logo = PanelShop_Zarinpal_API::get_gateway_logo();
			} elseif ( PanelShop_SnappPay_API::GATEWAY_ID === $id ) {
				$name = PanelShop_SnappPay_API::get_gateway_title();
				$desc = PanelShop_SnappPay_API::get_gateway_subtitle();
				$logo = PanelShop_SnappPay_API::get_gateway_logo();
			}

			$methods[] = array(
				'id'      => $id,
				'name'    => $name,
				'desc'    => $desc,
				'icon'    => $gateway->get_icon(),
				'logo'    => $logo,
				'source'  => 'woocommerce',
				'enabled' => true,
			);
		}

		return $methods;
	}

	/**
	 * Custom payment methods from settings.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_custom_payment_methods(): array {
		$methods = PanelShop_Settings::get( 'payment_methods' );
		$result  = array();

		foreach ( $methods as $method ) {
			if ( empty( $method['enabled'] ) ) {
				continue;
			}
			$result[] = array(
				'id'      => 'panelshop:' . $method['id'],
				'name'    => $method['name'],
				'desc'    => $method['desc'] ?? '',
				'icon'    => $method['icon'] ?? 'card',
				'logo'    => $method['logo'] ?? '',
				'type'    => $method['type'] ?? 'cod',
				'source'  => 'panelshop',
				'enabled' => true,
			);
		}

		return $result;
	}

	/**
	 * Set chosen shipping method and recalculate totals.
	 *
	 * @param string $method_id Rate or custom ID.
	 */
	public static function set_shipping_method( string $method_id ): void {
		self::ensure_cart();

		if ( ! WC()->session ) {
			return;
		}

		if ( str_starts_with( $method_id, 'panelshop:' ) ) {
			$custom_id = str_replace( 'panelshop:', '', $method_id );
			$methods   = PanelShop_Settings::get( 'shipping_methods' );
			$cost      = 0;
			$label     = __( 'Shipping', 'panelshop' );

			foreach ( $methods as $method ) {
				if ( (string) $method['id'] === $custom_id ) {
					$cost  = (float) $method['price'];
					$label = $method['name'];
					break;
				}
			}

			WC()->session->set( 'panelshop_shipping_method', $method_id );
			WC()->session->set( 'panelshop_shipping_cost', $cost );
			WC()->session->set( 'panelshop_shipping_label', $label );
			WC()->session->set( 'chosen_shipping_methods', array() );
		} else {
			WC()->session->set( 'chosen_shipping_methods', array( $method_id ) );
			WC()->session->set( 'panelshop_shipping_method', $method_id );
			WC()->session->set( 'panelshop_shipping_cost', null );
			WC()->session->set( 'panelshop_shipping_label', null );
		}

		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();
	}

	/**
	 * Set payment method in session.
	 */
	public static function set_payment_method( string $method_id ): void {
		self::init_session();
		if ( ! WC()->session ) {
			return;
		}
		WC()->session->set( 'chosen_payment_method', $method_id );
		WC()->session->set( 'panelshop_payment_method', $method_id );
	}

	/**
	 * Process checkout step save (shared by REST & AJAX).
	 *
	 * @param int                  $step Step number 1-3.
	 * @param array<string, mixed> $data Step data.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function save_checkout_step( int $step, array $data ) {
		self::init_session();

		if ( 1 === $step ) {
			$access = self::validate_access();
			if ( is_wp_error( $access ) ) {
				return $access;
			}

			$postcode_check = self::validate_postcode( (string) ( $data['postcode'] ?? '' ) );
			if ( is_string( $postcode_check ) ) {
				return new WP_Error( 'invalid_postcode', $postcode_check, array( 'status' => 400 ) );
			}
			$data['postcode'] = self::normalize_postcode( (string) $data['postcode'] );

			try {
				self::apply_customer_address( $data );
				self::sync_saved_address( $data );

				if ( is_user_logged_in() ) {
					PanelShop_Auth_Handler::sync_customer_meta(
						get_current_user_id(),
						$data['phone'] ?? '',
						$data['first_name'] ?? '',
						$data['last_name'] ?? ''
					);
				}

				self::ensure_cart();
				if ( WC()->cart ) {
					WC()->cart->calculate_shipping();
					WC()->cart->calculate_totals();
				}
			} catch ( \Throwable $e ) {
				return new WP_Error(
					'checkout_step_failed',
					'خطا در ذخیره اطلاعات: ' . $e->getMessage(),
					array( 'status' => 500 )
				);
			}

			try {
				return array(
					'success'          => true,
					'step'             => $step,
					'shipping_methods' => self::get_shipping_methods(),
					'total'            => self::get_effective_total(),
					'addresses'        => self::get_customer_addresses(),
				);
			} catch ( \Throwable $e ) {
				return array(
					'success'          => true,
					'step'             => $step,
					'shipping_methods' => array(),
					'total'            => self::get_effective_total(),
					'addresses'        => is_user_logged_in() ? self::get_customer_addresses() : array(),
				);
			}
		}

		if ( 2 === $step && ! empty( $data['shipping_method'] ) ) {
			self::set_shipping_method( sanitize_text_field( $data['shipping_method'] ) );
			if ( WC()->session ) {
				WC()->session->set( 'panelshop_checkout_step_2', $data );
			}

			return array(
				'success'         => true,
				'step'            => $step,
				'payment_methods' => self::get_payment_methods(),
				'shipping_total'  => self::get_effective_shipping_total(),
				'total'           => self::get_effective_total(),
			);
		}

		if ( 3 === $step && ! empty( $data['payment_method'] ) ) {
			self::set_payment_method( sanitize_text_field( $data['payment_method'] ) );
			if ( WC()->session ) {
				WC()->session->set( 'panelshop_checkout_step_3', $data );
			}
		}

		return array( 'success' => true, 'step' => $step );
	}

	/**
	 * Place order via WooCommerce.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function place_order() {
		$access = self::validate_access();
		if ( is_wp_error( $access ) ) {
			return $access;
		}

		$step1           = WC()->session->get( 'panelshop_checkout_step_1', array() );
		$payment_method  = WC()->session->get( 'panelshop_payment_method', '' );
		$shipping_method = WC()->session->get( 'panelshop_shipping_method', '' );

		if ( empty( $step1['first_name'] ) || empty( $step1['phone'] ) || empty( $step1['address_1'] ) ) {
			return new WP_Error( 'missing_address', 'لطفاً اطلاعات آدرس را تکمیل کنید.', array( 'status' => 400 ) );
		}

		if ( empty( $shipping_method ) ) {
			return new WP_Error( 'missing_shipping', 'لطفاً روش ارسال را انتخاب کنید.', array( 'status' => 400 ) );
		}

		if ( empty( $payment_method ) ) {
			return new WP_Error( 'missing_payment', 'لطفاً روش پرداخت را انتخاب کنید.', array( 'status' => 400 ) );
		}

		self::apply_customer_address( $step1 );
		self::set_shipping_method( $shipping_method );
		self::set_payment_method( $payment_method );

		WC()->cart->calculate_totals();

		$order_data = array(
			'payment_method'       => self::resolve_wc_payment_id( $payment_method ),
			'payment_method_title' => self::get_payment_title( $payment_method ),
			'billing_first_name'   => $step1['first_name'],
			'billing_last_name'    => $step1['last_name'],
			'billing_phone'        => $step1['phone'],
			'billing_address_1'    => $step1['address_1'],
			'billing_city'         => $step1['city'],
			'billing_state'        => $step1['state'],
			'billing_postcode'     => $step1['postcode'],
			'billing_country'      => 'IR',
			'billing_email'        => ! empty( $step1['email'] )
				? sanitize_email( $step1['email'] )
				: ( is_user_logged_in() ? wp_get_current_user()->user_email : self::guest_email( $step1['phone'] ) ),
			'shipping_first_name'  => $step1['first_name'],
			'shipping_last_name'   => $step1['last_name'],
			'shipping_address_1'   => $step1['address_1'],
			'shipping_city'        => $step1['city'],
			'shipping_state'       => $step1['state'],
			'shipping_postcode'    => $step1['postcode'],
			'shipping_country'     => 'IR',
		);

		try {
			$checkout = WC()->checkout();
			$order_id = $checkout->create_order( $order_data );

			if ( is_wp_error( $order_id ) ) {
				return $order_id;
			}

			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return new WP_Error( 'order_failed', 'ثبت سفارش با خطا مواجه شد.', array( 'status' => 500 ) );
			}

			self::attach_order_customer( $order, $step1 );

			if ( ! empty( $step1['order_notes'] ) ) {
				$order->set_customer_note( $step1['order_notes'] );
			}

			// Add custom shipping line if using panelshop method.
			if ( str_starts_with( $shipping_method, 'panelshop:' ) ) {
				$cost  = (float) WC()->session->get( 'panelshop_shipping_cost', 0 );
				$label = WC()->session->get( 'panelshop_shipping_label', __( 'Shipping', 'panelshop' ) );

				foreach ( $order->get_items( 'shipping' ) as $item_id => $item ) {
					$order->remove_item( $item_id );
				}

				$shipping_item = new WC_Order_Item_Shipping();
				$shipping_item->set_method_title( $label );
				$shipping_item->set_total( $cost );
				$order->add_item( $shipping_item );
			}

			$order->calculate_totals();
			$order->save();

			WC()->session->set( 'panelshop_last_order_id', $order->get_id() );

			$payment_result = self::process_payment( $order, $payment_method );

			if ( is_wp_error( $payment_result ) ) {
				return $payment_result;
			}

			if ( empty( $payment_result['requires_payment_redirect'] ) ) {
				WC()->cart->empty_cart();
			}

			return array_merge(
				array(
					'success'      => true,
					'order_id'     => $order->get_id(),
					'order_number' => $order->get_order_number(),
					'total'        => (float) $order->get_total(),
					'thank_you'    => self::get_thank_you_url( $order->get_id() ),
				),
				$payment_result
			);

		} catch ( Exception $e ) {
			return new WP_Error( 'order_failed', $e->getMessage(), array( 'status' => 500 ) );
		}
	}

	/**
	 * Resolve WC gateway ID from selection.
	 */
	private static function resolve_wc_payment_id( string $method_id ): string {
		if ( str_starts_with( $method_id, 'panelshop:' ) ) {
			return 'cod';
		}
		return $method_id;
	}

	/**
	 * Get custom payment method config by selection ID.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function get_custom_payment_config( string $method_id ): ?array {
		if ( ! str_starts_with( $method_id, 'panelshop:' ) ) {
			return null;
		}

		$custom_id = str_replace( 'panelshop:', '', $method_id );
		foreach ( PanelShop_Settings::get( 'payment_methods' ) as $method ) {
			if ( (string) $method['id'] === $custom_id ) {
				return $method;
			}
		}

		return null;
	}

	/**
	 * Replace placeholders in a custom payment URL.
	 */
	private static function resolve_payment_url( string $template, WC_Order $order ): string {
		$return_url = self::get_order_return_url( $order );
		$replacements = array(
			'{order_id}'     => (string) $order->get_id(),
			'{order_number}' => $order->get_order_number(),
			'{order_key}'    => $order->get_order_key(),
			'{order_total}'  => (string) $order->get_total(),
			'{amount}'       => (string) $order->get_total(),
			'{return_url}'   => rawurlencode( $return_url ),
		);

		return strtr( $template, $replacements );
	}

	/**
	 * Process custom PanelShop payment methods.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private static function process_custom_payment( WC_Order $order, string $method_id ) {
		$config = self::get_custom_payment_config( $method_id );
		if ( ! $config ) {
			return new WP_Error( 'invalid_payment', 'روش پرداخت انتخاب‌شده معتبر نیست.', array( 'status' => 400 ) );
		}

		if ( ! $order->needs_payment() ) {
			if ( ! $order->is_paid() ) {
				$order->payment_complete();
			}

			return array(
				'redirect'                  => self::get_order_return_url( $order ),
				'payment'                   => 'panelshop',
				'requires_payment_redirect' => false,
			);
		}

		$type        = $config['type'] ?? 'cod';
		$payment_url = trim( (string) ( $config['payment_url'] ?? '' ) );

		$order->set_payment_method( 'cod' );
		$order->set_payment_method_title( $config['name'] ?? __( 'Custom payment', 'panelshop' ) );

		if ( 'redirect' === $type && '' !== $payment_url ) {
			$order->set_status( 'pending', __( 'Awaiting payment.', 'panelshop' ) );
			$order->save();

			return array(
				'redirect'                  => self::resolve_payment_url( $payment_url, $order ),
				'payment'                   => 'panelshop',
				'requires_payment_redirect' => true,
			);
		}

		$order->set_status( 'processing', __( 'PanelShop order placed.', 'panelshop' ) );
		$order->save();
		PanelShop_Order_SMS::maybe_send_new_order( $order );
		PanelShop_Order_SMS::maybe_send_customer_order_paid( $order );

		return array(
			'redirect'                  => self::get_order_return_url( $order ),
			'payment'                   => 'cod',
			'requires_payment_redirect' => false,
		);
	}

	/**
	 * Get payment method display title.
	 */
	private static function get_payment_title( string $method_id ): string {
		if ( str_starts_with( $method_id, 'panelshop:' ) ) {
			$custom_id = str_replace( 'panelshop:', '', $method_id );
			foreach ( PanelShop_Settings::get( 'payment_methods' ) as $method ) {
				if ( (string) $method['id'] === $custom_id ) {
					return $method['name'];
				}
			}
			return __( 'Cash on delivery', 'panelshop' );
		}

		$gateways = WC()->payment_gateways()->payment_gateways();
		return isset( $gateways[ $method_id ] ) ? $gateways[ $method_id ]->get_title() : $method_id;
	}

	/**
	 * Process payment through gateway or mark COD complete.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private static function process_payment( WC_Order $order, string $method_id ) {
		if ( str_starts_with( $method_id, 'panelshop:' ) ) {
			return self::process_custom_payment( $order, $method_id );
		}

		$wc_method = $method_id;

		if ( ! $order->needs_payment() ) {
			if ( ! $order->is_paid() ) {
				$order->payment_complete();
			}

			return array(
				'redirect'                  => self::get_order_return_url( $order ),
				'payment'                   => $wc_method,
				'requires_payment_redirect' => false,
			);
		}

		if ( 'cod' === $wc_method ) {
			$order->set_status( 'processing', __( 'PanelShop order placed.', 'panelshop' ) );
			$order->save();
			PanelShop_Order_SMS::maybe_send_new_order( $order );
			PanelShop_Order_SMS::maybe_send_customer_order_paid( $order );
			return array(
				'redirect'                  => self::get_order_return_url( $order ),
				'payment'                   => 'cod',
				'requires_payment_redirect' => false,
			);
		}

		if ( WC()->payment_gateways() ) {
			WC()->payment_gateways()->init();
		}

		$gateways = WC()->payment_gateways()->get_available_payment_gateways();
		if ( ! isset( $gateways[ $wc_method ] ) ) {
			return new WP_Error( 'invalid_gateway', 'درگاه پرداخت در دسترس نیست.', array( 'status' => 400 ) );
		}

		$order->set_payment_method( $wc_method );
		if ( ! in_array( $order->get_status(), array( 'pending', 'failed' ), true ) ) {
			$order->set_status( 'pending', __( 'Awaiting payment.', 'panelshop' ) );
		}
		$order->save();

		$result = $gateways[ $wc_method ]->process_payment( $order->get_id() );

		if ( ! is_array( $result ) ) {
			return new WP_Error( 'payment_failed', 'خطا در اتصال به درگاه پرداخت.', array( 'status' => 500 ) );
		}

		if ( 'success' !== ( $result['result'] ?? '' ) ) {
			$message = ! empty( $result['message'] ) ? wp_strip_all_tags( (string) $result['message'] ) : 'پرداخت انجام نشد.';
			return new WP_Error( 'payment_failed', $message, array( 'status' => 400 ) );
		}

		$redirect = $result['redirect'] ?? self::get_order_return_url( $order );

		// Official SnappPay plugin redirects to WC receipt/order-pay (often 500 with custom checkout).
		// Jump straight to SnappPay payment page via native API when possible.
		if ( self::is_snapppay_receipt_redirect( $wc_method, $redirect ) ) {
			$native = PanelShop_SnappPay_API::start_payment( $order );
			if ( is_wp_error( $native ) ) {
				return $native;
			}
			$redirect  = $native['redirect'];
			$wc_method = PanelShop_SnappPay_API::GATEWAY_ID;
		}

		return array(
			'redirect'                  => $redirect,
			'payment'                   => $wc_method,
			'requires_payment_redirect' => true,
		);
	}

	/**
	 * Whether gateway result points at WooCommerce pay/receipt instead of SnappPay.
	 */
	private static function is_snapppay_receipt_redirect( string $method_id, string $redirect ): bool {
		$lower = strtolower( $method_id );
		if ( ! str_contains( $lower, 'snapp' ) ) {
			return false;
		}
		if ( PanelShop_SnappPay_API::GATEWAY_ID === $method_id ) {
			return false;
		}
		return (bool) preg_match( '#/(order-pay|checkout/order-pay)/#i', $redirect )
			|| str_contains( $redirect, 'pay_for_order' )
			|| str_contains( $redirect, 'order-pay' );
	}

	/**
	 * Guest placeholder email from phone.
	 */
	private static function guest_email( string $phone ): string {
		$digits = preg_replace( '/\D/', '', PanelShop_OTP_Manager::normalize_phone( $phone ) );
		$host   = wp_parse_url( home_url(), PHP_URL_HOST );
		return sanitize_email( $digits . '@guest.' . $host );
	}

	/**
	 * Thank you page base URL (without order args).
	 */
	public static function get_thank_you_base_url(): string {
		$page_id = get_option( 'panelshop_thankyou_page_id' );
		if ( $page_id ) {
			return (string) get_permalink( $page_id );
		}

		return wc_get_endpoint_url( 'order-received', '', wc_get_checkout_url() );
	}

	/**
	 * Order return URL after payment (thank you page with key).
	 */
	public static function get_order_return_url( WC_Order $order ): string {
		return add_query_arg(
			array(
				'order_id' => $order->get_id(),
				'key'      => $order->get_order_key(),
			),
			self::get_thank_you_base_url()
		);
	}

	/**
	 * Thank you page URL.
	 */
	public static function get_thank_you_url( int $order_id ): string {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			return self::get_order_return_url( $order );
		}

		return add_query_arg( 'order_id', $order_id, self::get_thank_you_base_url() );
	}

	/**
	 * Store payment error for next checkout page load.
	 */
	public static function set_payment_flash_error( string $message, int $order_id = 0 ): void {
		self::init_session();
		if ( ! WC()->session ) {
			return;
		}

		WC()->session->set( 'panelshop_payment_error', $message );
		WC()->session->set( 'panelshop_payment_error_order', $order_id );
	}

	/**
	 * Read and clear payment flash error.
	 */
	public static function consume_payment_flash_error(): string {
		self::init_session();
		if ( ! WC()->session ) {
			return '';
		}

		$message = WC()->session->get( 'panelshop_payment_error', '' );
		WC()->session->set( 'panelshop_payment_error', '' );
		WC()->session->set( 'panelshop_payment_error_order', '' );

		return is_string( $message ) ? $message : '';
	}

	/**
	 * Active WooCommerce gateway callback URLs for admin.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function get_gateway_callback_urls(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
			return array();
		}

		WC()->payment_gateways()->init();
		$gateways = WC()->payment_gateways()->payment_gateways();
		$urls     = array();

		foreach ( $gateways as $id => $gateway ) {
			if ( 'yes' !== $gateway->enabled ) {
				continue;
			}

			$callback = ( PanelShop_Zarinpal_API::GATEWAY_ID === $id )
				? home_url( '/?panelshop_zarinpal_return=1&order_id=…&key=…' )
				: ( function_exists( 'WC' ) && WC() ? WC()->api_request_url( $id ) : home_url( '/?wc-api=' . $id ) );

			$urls[] = array(
				'id'       => $id,
				'name'     => $gateway->get_title(),
				'callback' => $callback,
			);
		}

		return $urls;
	}

}
