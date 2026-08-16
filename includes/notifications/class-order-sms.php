<?php
/**
 * Admin SMS notifications for new orders.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Order_SMS {

	const META_SENT = '_panelshop_admin_sms_sent';

	const META_CUSTOMER_SENT = '_panelshop_customer_order_sms_sent';

	/**
	 * Register WooCommerce hooks.
	 */
	public static function register_hooks(): void {
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'on_order_processed' ), 20, 1 );
		add_action( 'woocommerce_payment_complete', array( __CLASS__, 'on_payment_complete' ), 20, 1 );
	}

	/**
	 * Send after standard WC checkout.
	 *
	 * @param int $order_id Order ID.
	 */
	public static function on_order_processed( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			self::maybe_send_new_order( $order );
		}
	}

	/**
	 * Send admin + customer SMS when payment completes (Zarinpal, free order, etc.).
	 *
	 * @param int $order_id Order ID.
	 */
	public static function on_payment_complete( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		self::maybe_send_new_order( $order );
		self::maybe_send_customer_order_paid( $order );
	}

	/**
	 * Parse admin phone numbers from settings (supports multiple lines / commas).
	 *
	 * @return array<int, string>
	 */
	public static function get_admin_phone_numbers(): array {
		$settings = PanelShop_Settings::get( 'sms' );
		$raw      = trim( (string) ( $settings['admin_phones'] ?? '' ) );

		if ( '' === $raw ) {
			$raw = trim( (string) ( $settings['admin_phone'] ?? '' ) );
		}

		if ( '' === $raw ) {
			return array();
		}

		$parts   = preg_split( '/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
		$phones  = array();

		foreach ( $parts as $part ) {
			$phone = PanelShop_OTP_Manager::normalize_phone( (string) $part );
			if ( PanelShop_OTP_Manager::is_valid_phone( $phone ) ) {
				$phones[] = $phone;
			}
		}

		return array_values( array_unique( $phones ) );
	}

	/**
	 * Send new-order SMS to all admin numbers (once per order).
	 *
	 * @param WC_Order $order Order object.
	 */
	public static function maybe_send_new_order( WC_Order $order ): void {
		$sms_settings = PanelShop_Settings::get( 'sms' );

		if ( empty( $sms_settings['notify_new_order'] ) ) {
			return;
		}

		$phones = self::get_admin_phone_numbers();
		if ( empty( $phones ) ) {
			return;
		}

		if ( $order->get_meta( self::META_SENT ) ) {
			return;
		}

		$message  = self::build_message( $order );
		$provider = PanelShop_OTP_Manager::get_provider();
		$sent_any = false;

		foreach ( $phones as $phone ) {
			if ( $provider instanceof PanelShop_Melipayamak && $provider->get_order_body_id() > 0 ) {
				$result = $provider->send_by_base_number(
					$phone,
					self::build_pattern_variables( $order ),
					$provider->get_order_body_id()
				);
			} else {
				$result = $provider->send( $phone, $message );
			}

			if ( ! is_wp_error( $result ) ) {
				$sent_any = true;
			}
		}

		if ( $sent_any ) {
			$order->update_meta_data( self::META_SENT, '1' );
			$order->save();
		}
	}

	/**
	 * Send customer SMS after successful payment (once per order).
	 *
	 * @param WC_Order $order Order object.
	 */
	public static function maybe_send_customer_order_paid( WC_Order $order ): void {
		$sms_settings = PanelShop_Settings::get( 'sms' );

		if ( empty( $sms_settings['notify_customer_order_placed'] ) ) {
			return;
		}

		if ( $order->get_meta( self::META_CUSTOMER_SENT ) ) {
			return;
		}

		$phone = PanelShop_OTP_Manager::normalize_phone( $order->get_billing_phone() );
		if ( ! PanelShop_OTP_Manager::is_valid_phone( $phone ) ) {
			return;
		}

		$message  = self::build_customer_message( $order );
		$provider = PanelShop_OTP_Manager::get_provider();

		if ( $provider instanceof PanelShop_Melipayamak && $provider->get_customer_order_body_id() > 0 ) {
			$result = $provider->send_by_base_number(
				$phone,
				self::build_customer_pattern_variables( $order ),
				$provider->get_customer_order_body_id()
			);
		} else {
			$result = $provider->send( $phone, $message );
		}

		if ( ! is_wp_error( $result ) ) {
			$order->update_meta_data( self::META_CUSTOMER_SENT, '1' );
			$order->save();
		}
	}

	/**
	 * Build customer SMS from template.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function build_customer_message( WC_Order $order ): string {
		$sms_settings = PanelShop_Settings::get( 'sms' );
		$template     = (string) ( $sms_settings['customer_order_template'] ?? '' );

		if ( '' === trim( $template ) ) {
			$template = 'مشتری گرامی {customer_name} 🌟 سفارش شما با موفقیت ثبت شد. 🧾 کد سفارش: {order_id} 💰 مبلغ: {total} 📦 وضعیت: {order_status} از اعتماد شما به «کامفی فیتس» سپاسگزاریم 💙';
		}

		$replacements = array(
			'{customer_name}'  => self::format_customer_display_name( $order ),
			'{order_id}'       => $order->get_order_number(),
			'{order_number}'   => $order->get_order_number(),
			'{total}'          => self::format_total( $order ),
			'{order_status}'   => self::format_order_status( $order ),
			'{payment_method}' => $order->get_payment_method_title() ?: '—',
		);

		$message = $template;
		foreach ( $replacements as $key => $value ) {
			$message = str_replace( $key, $value, $message );
		}

		return trim( $message );
	}

	/**
	 * Pattern variables for customer order SMS ({0} … {3}).
	 *
	 * Order: نام مشتری، کد سفارش، مبلغ، وضعیت.
	 *
	 * @param WC_Order $order Order.
	 * @return array<int, string>
	 */
	public static function build_customer_pattern_variables( WC_Order $order ): array {
		return array(
			self::format_customer_display_name( $order ),
			$order->get_order_number(),
			self::format_total( $order ),
			self::format_order_status( $order ),
		);
	}

	/**
	 * Customer first name or full name for SMS greeting.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function format_customer_display_name( WC_Order $order ): string {
		$first = trim( $order->get_billing_first_name() );
		if ( '' !== $first ) {
			return $first;
		}

		$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		return '' !== $name ? $name : 'مشتری';
	}

	/**
	 * Localized order status label.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function format_order_status( WC_Order $order ): string {
		$status = $order->get_status();
		$labels = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
		$key    = 'wc-' . $status;

		if ( isset( $labels[ $key ] ) ) {
			return wp_strip_all_tags( (string) $labels[ $key ] );
		}

		return $status;
	}

	/**
	 * Build SMS body from template and order data.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function build_message( WC_Order $order ): string {
		$sms_settings = PanelShop_Settings::get( 'sms' );
		$template     = (string) ( $sms_settings['order_notify_template'] ?? '' );

		if ( '' === trim( $template ) ) {
			$template = 'سفارش #{order_id}
{customer_name} - {customer_phone}
{address}
{items}
مبلغ: {total}
ارسال: {shipping_method}
پرداخت: {payment_method}';
		}

		$first_name = $order->get_billing_first_name();
		$last_name  = $order->get_billing_last_name();
		$name       = trim( $first_name . ' ' . $last_name );

		$replacements = array(
			'{order_id}'         => $order->get_order_number(),
			'{order_number}'     => $order->get_order_number(),
			'#{order_id}'        => $order->get_order_number(),
			'{customer_name}'    => $name,
			'{customer_phone}'   => PanelShop_OTP_Manager::normalize_phone( $order->get_billing_phone() ),
			'{address}'          => self::format_address( $order ),
			'{items}'            => self::format_items( $order ),
			'{total}'            => self::format_total( $order ),
			'{shipping_method}'  => self::format_shipping_method( $order ),
			'{payment_method}'   => $order->get_payment_method_title(),
		);

		$message = $template;
		foreach ( $replacements as $key => $value ) {
			$message = str_replace( $key, $value, $message );
		}

		return trim( $message );
	}

	/**
	 * Pattern variables for Melipayamak SendByBaseNumber ({0} … {6}).
	 *
	 * Order: نام مشتری، شماره، اقلام، مبلغ، پرداخت، ارسال، آدرس.
	 *
	 * @param WC_Order $order Order.
	 * @return array<int, string>
	 */
	public static function build_pattern_variables( WC_Order $order ): array {
		$first_name = $order->get_billing_first_name();
		$last_name  = $order->get_billing_last_name();
		$name       = trim( $first_name . ' ' . $last_name );

		return array(
			$name ?: '—',
			PanelShop_OTP_Manager::normalize_phone( $order->get_billing_phone() ),
			self::format_items( $order ),
			self::format_total( $order ),
			$order->get_payment_method_title() ?: '—',
			self::format_shipping_method( $order ),
			self::format_address( $order ),
		);
	}

	/**
	 * Plain-text address: کشور، استان، شهر، آدرس کامل، کد پستی — با جداکننده.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function format_address( WC_Order $order ): string {
		$use_shipping = $order->has_shipping_address()
			&& trim( $order->get_shipping_address_1() ) !== '';

		$country_code = $use_shipping ? $order->get_shipping_country() : $order->get_billing_country();
		$state_code   = $use_shipping ? $order->get_shipping_state() : $order->get_billing_state();
		$city         = $use_shipping ? $order->get_shipping_city() : $order->get_billing_city();
		$address_1    = $use_shipping ? $order->get_shipping_address_1() : $order->get_billing_address_1();
		$address_2    = $use_shipping ? $order->get_shipping_address_2() : $order->get_billing_address_2();
		$postcode     = $use_shipping ? $order->get_shipping_postcode() : $order->get_billing_postcode();

		$country = '';
		if ( $country_code ) {
			$countries = WC()->countries->get_countries();
			$country   = $countries[ $country_code ] ?? $country_code;
		}

		$state = '';
		if ( $state_code ) {
			if ( $country_code && function_exists( 'WC' ) && WC()->countries ) {
				$states = WC()->countries->get_states( $country_code );
				$state  = $states[ $state_code ] ?? $state_code;
			} else {
				$state = $state_code;
			}
		}

		$street_parts = array_filter( array( trim( $address_1 ), trim( $address_2 ) ) );
		$street       = implode( '، ', $street_parts );

		$segments = array();
		foreach ( array( $country, $state, $city, $street, trim( $postcode ) ) as $part ) {
			$part = trim( (string) $part );
			if ( $part !== '' ) {
				$segments[] = $part;
			}
		}

		return implode( '، ', $segments );
	}

	/**
	 * Line items with variations and quantities.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function format_items( WC_Order $order ): string {
		$lines = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$name = $item->get_name();
			$qty  = $item->get_quantity();
			$meta = array();

			foreach ( $item->get_formatted_meta_data( '', true ) as $formatted ) {
				$meta[] = wp_strip_all_tags( $formatted->display_key . ':' . $formatted->display_value );
			}

			$line = $name;
			if ( ! empty( $meta ) ) {
				$line .= ' (' . implode( '، ', $meta ) . ')';
			}
			$line .= ' ×' . $qty;

			$lines[] = $line;
		}

		return implode( ' | ', $lines );
	}

	/**
	 * Formatted order total.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function format_total( WC_Order $order ): string {
		return wp_strip_all_tags( $order->get_formatted_order_total() );
	}

	/**
	 * Shipping method label(s).
	 *
	 * @param WC_Order $order Order.
	 */
	private static function format_shipping_method( WC_Order $order ): string {
		$methods = array();

		foreach ( $order->get_items( 'shipping' ) as $shipping_item ) {
			$methods[] = $shipping_item->get_name();
		}

		if ( empty( $methods ) ) {
			return $order->get_shipping_method() ?: '—';
		}

		return implode( '، ', $methods );
	}
}
