<?php
/**
 * SnappPay installment API — native PanelShop gateway.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_SnappPay_API {

	public const GATEWAY_ID = 'panelshop_snapppay';

	private const TRANSIENT_TOKEN = 'panelshop_snapppay_bearer_token';

	/**
	 * Register redirect host whitelist.
	 */
	public static function init(): void {
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_snapppay_hosts' ) );
	}

	/**
	 * @param array<int, string> $hosts Allowed hosts.
	 * @return array<int, string>
	 */
	public static function allow_snapppay_hosts( array $hosts ): array {
		$extra = array(
			'api.snapppay.ir',
			'snapppay.ir',
			'www.snapppay.ir',
			'fms-gateway.snapppay.ir',
			'payment.snapppay.ir',
		);

		$base = self::get_base_url();
		$host = wp_parse_url( $base, PHP_URL_HOST );
		if ( is_string( $host ) && '' !== $host ) {
			$extra[] = $host;
		}

		return array_values( array_unique( array_merge( $hosts, $extra ) ) );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_checkout_settings(): array {
		return PanelShop_Settings::get( 'checkout' );
	}

	public static function is_enabled(): bool {
		$stored = get_option( 'panelshop_checkout', array() );
		if ( is_array( $stored ) && array_key_exists( 'snapppay_enabled', $stored ) ) {
			return ! empty( $stored['snapppay_enabled'] );
		}

		// First run: inherit enable flag from official SnappPay plugin if credentials exist there.
		$legacy = get_option( 'woocommerce_WC_Gateway_SnappPay_settings', array() );
		if ( is_array( $legacy ) && ( $legacy['enabled'] ?? '' ) === 'yes' ) {
			return true;
		}

		$s = self::get_checkout_settings();
		return ! empty( $s['snapppay_enabled'] );
	}

	/**
	 * @return array{client_id:string,client_secret:string,username:string,password:string,base_url:string}
	 */
	public static function get_credentials(): array {
		$s = self::get_checkout_settings();

		$creds = array(
			'client_id'     => trim( (string) ( $s['snapppay_client_id'] ?? '' ) ),
			'client_secret' => trim( (string) ( $s['snapppay_client_secret'] ?? '' ) ),
			'username'      => trim( (string) ( $s['snapppay_username'] ?? '' ) ),
			'password'      => trim( (string) ( $s['snapppay_password'] ?? '' ) ),
			'base_url'      => trim( (string) ( $s['snapppay_base_url'] ?? '' ) ),
		);

		if ( '' === $creds['client_id'] || '' === $creds['client_secret'] || '' === $creds['username'] || '' === $creds['password'] ) {
			$legacy = get_option( 'woocommerce_WC_Gateway_SnappPay_settings', array() );
			if ( is_array( $legacy ) ) {
				$map = array(
					'client_id'     => array( 'legacy' => 'client_id', 'key' => 'snapppay_client_id' ),
					'client_secret' => array( 'legacy' => 'client_secret', 'key' => 'snapppay_client_secret' ),
					'username'      => array( 'legacy' => 'client_username', 'key' => 'snapppay_username' ),
					'password'      => array( 'legacy' => 'client_password', 'key' => 'snapppay_password' ),
					'base_url'      => array( 'legacy' => 'base_url', 'key' => 'snapppay_base_url' ),
				);
				foreach ( $map as $ours => $meta ) {
					if ( '' === $creds[ $ours ] && ! empty( $legacy[ $meta['legacy'] ] ) ) {
						$creds[ $ours ] = trim( str_replace( 'amp;', '', (string) $legacy[ $meta['legacy'] ] ) );
						self::persist_checkout_field( $meta['key'], $creds[ $ours ] );
					}
				}
			}
		}

		$creds['client_secret'] = str_replace( 'amp;', '', $creds['client_secret'] );
		$creds['password']      = str_replace( 'amp;', '', $creds['password'] );

		if ( '' === $creds['base_url'] ) {
			$creds['base_url'] = 'https://api.snapppay.ir';
		}

		return $creds;
	}

	public static function has_credentials(): bool {
		$c = self::get_credentials();
		return '' !== $c['client_id'] && '' !== $c['client_secret'] && '' !== $c['username'] && '' !== $c['password'];
	}

	/**
	 * Optional reverse-proxy base (Iran VPS / tunnel) for outbound API calls.
	 * Paths must mirror official API: /api/online/...
	 */
	public static function get_proxy_api_base(): string {
		$s    = self::get_checkout_settings();
		$base = trim( (string) ( $s['snapppay_api_base'] ?? '' ) );
		if ( '' === $base ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#i', $base ) ) {
			$base = 'https://' . $base;
		}

		$base = untrailingslashit( esc_url_raw( $base ) );
		return '' !== $base ? $base . '/' : '';
	}

	/**
	 * Official SnappPay API host (never the proxy).
	 */
	public static function get_official_base_url(): string {
		$base = rtrim( self::get_credentials()['base_url'], '/' );
		if ( '' === $base ) {
			$base = 'https://api.snapppay.ir';
		}
		return $base . '/';
	}

	/**
	 * Effective API base: proxy when set, otherwise official.
	 */
	public static function get_base_url(): string {
		$proxy = self::get_proxy_api_base();
		return '' !== $proxy ? $proxy : self::get_official_base_url();
	}

	/**
	 * @param mixed $value Option value.
	 */
	private static function persist_checkout_field( string $key, $value ): void {
		$checkout = get_option( 'panelshop_checkout', array() );
		if ( ! is_array( $checkout ) ) {
			$checkout = array();
		}
		if ( ( $checkout[ $key ] ?? '' ) === $value ) {
			return;
		}
		$checkout[ $key ] = $value;
		update_option( 'panelshop_checkout', $checkout );
	}

	public static function get_gateway_title(): string {
		$s = self::get_checkout_settings();
		$t = trim( (string) ( $s['snapppay_title'] ?? '' ) );
		return '' !== $t ? $t : __( 'پرداخت اقساطی اسنپ‌پی', 'panelshop' );
	}

	public static function get_gateway_subtitle(): string {
		$s = self::get_checkout_settings();
		return trim( (string) ( $s['snapppay_subtitle'] ?? '' ) );
	}

	public static function get_gateway_logo(): string {
		$s    = self::get_checkout_settings();
		$logo = trim( (string) ( $s['snapppay_logo'] ?? '' ) );
		return '' !== $logo ? esc_url_raw( $logo ) : '';
	}

	/**
	 * Callback URL for SnappPay return.
	 */
	public static function get_callback_url( WC_Order $order ): string {
		if ( function_exists( 'WC' ) && WC() ) {
			$base = WC()->api_request_url( 'panelshop_snapppay' );
		} else {
			$base = home_url( '/?wc-api=panelshop_snapppay' );
		}

		return add_query_arg(
			array(
				'order_id' => $order->get_id(),
				'key'      => $order->get_order_key(),
			),
			$base
		);
	}

	/**
	 * Convert order total to Iranian Rial (integer).
	 */
	public static function get_amount_in_rial( WC_Order $order ): int {
		$amount   = (float) $order->get_total();
		$currency = strtoupper( (string) $order->get_currency() );

		$toman_codes = array( 'IRT', 'TOMAN', 'IRAN TOMAN', 'IRANIAN TOMAN', 'IRHT' );
		if ( in_array( $currency, $toman_codes, true ) || false !== stripos( $currency, 'TOMAN' ) || 'تومان' === $currency ) {
			if ( 'IRHT' === $currency ) {
				return (int) round( $amount * 1000 * 10 );
			}
			return (int) round( $amount * 10 );
		}

		if ( 'IRHR' === $currency ) {
			return (int) round( $amount * 1000 );
		}

		// IRR / Rial — leave as-is.
		return (int) round( $amount );
	}

	/**
	 * Convert a cart/order amount (in store currency) to Rial.
	 */
	public static function amount_to_rial( $amount, ?string $currency = null ): int {
		$amount   = (float) $amount;
		$currency = strtoupper( (string) ( $currency ?: get_woocommerce_currency() ) );

		if ( in_array( $currency, array( 'IRT', 'TOMAN', 'IRHT' ), true ) || false !== stripos( $currency, 'TOMAN' ) ) {
			if ( 'IRHT' === $currency ) {
				return (int) round( $amount * 1000 * 10 );
			}
			return (int) round( $amount * 10 );
		}
		if ( 'IRHR' === $currency ) {
			return (int) round( $amount * 1000 );
		}
		return (int) round( $amount );
	}

	/**
	 * Normalize Iranian mobile to +98… format for SnappPay.
	 */
	public static function normalize_mobile( string $phone ): string {
		$phone  = str_replace(
			array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
			$phone
		);
		$digits = preg_replace( '/\D+/', '', $phone );
		if ( ! is_string( $digits ) || '' === $digits ) {
			return '';
		}

		if ( str_starts_with( $digits, '98' ) && strlen( $digits ) >= 12 ) {
			$digits = substr( $digits, 2 );
		}
		if ( str_starts_with( $digits, '0' ) ) {
			$digits = substr( $digits, 1 );
		}
		if ( preg_match( '/^9\d{9}$/', $digits ) ) {
			return '+98' . $digits;
		}

		return '';
	}

	/**
	 * Check merchant eligibility for an amount (Rial).
	 *
	 * @return array{eligible:bool,title?:string,description?:string}|WP_Error
	 */
	public static function check_eligible( int $amount_rial ) {
		if ( ! self::has_credentials() ) {
			return new WP_Error( 'no_credentials', 'اطلاعات درگاه اسنپ‌پی کامل نیست.' );
		}

		$response = self::request( 'api/online/offer/v1/eligible', 'GET', array( 'amount' => $amount_rial ) );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$ok = ! empty( $response['successful'] ) && ! empty( $response['response']['eligible'] );
		return array(
			'eligible'    => $ok,
			'title'       => (string) ( $response['response']['title_message'] ?? '' ),
			'description' => (string) ( $response['response']['description'] ?? '' ),
		);
	}

	/**
	 * Whether cart/order amount is currently eligible (best-effort; never blocks hard on API errors in listing).
	 */
	public static function is_amount_eligible( int $amount_rial ): bool {
		if ( $amount_rial <= 0 ) {
			return false;
		}
		$result = self::check_eligible( $amount_rial );
		if ( is_wp_error( $result ) ) {
			// Keep gateway visible if eligibility API fails (credentials/IP issues show on pay).
			return true;
		}
		return ! empty( $result['eligible'] );
	}

	/**
	 * Start payment and return SnappPay payment page URL (for REST checkout).
	 *
	 * @return array{redirect: string}|WP_Error
	 */
	public static function start_payment( WC_Order $order ) {
		if ( ! self::has_credentials() ) {
			return new WP_Error( 'no_credentials', 'اطلاعات درگاه اسنپ‌پی در تنظیمات پنل‌شاپ وارد نشده است.' );
		}

		$amount = self::get_amount_in_rial( $order );
		if ( $amount < 10000 ) {
			return new WP_Error( 'invalid_amount', 'مبلغ سفارش برای اسنپ‌پی نامعتبر است.' );
		}

		$eligible = self::check_eligible( $amount );
		if ( is_wp_error( $eligible ) ) {
			return $eligible;
		}
		if ( empty( $eligible['eligible'] ) ) {
			return new WP_Error( 'not_eligible', 'این سفارش برای پرداخت اقساطی اسنپ‌پی واجد شرایط نیست.' );
		}

		$transaction_id = time() . '-' . $order->get_id();
		$payload        = array(
			'amount'               => $amount,
			'paymentMethodTypeDto' => 'INSTALLMENT',
			'returnURL'            => self::get_callback_url( $order ),
			'transactionId'        => $transaction_id,
			'cartList'             => array( self::build_cart_list( $order, $amount ) ),
			'discountAmount'       => self::amount_to_rial( (float) $order->get_discount_total(), $order->get_currency() ),
		);

		$mobile = self::normalize_mobile( (string) $order->get_billing_phone() );
		if ( '' !== $mobile ) {
			$payload['mobile'] = $mobile;
		}

		$response = self::request( 'api/online/payment/v1/token', 'POST', $payload );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( empty( $response['successful'] ) ) {
			$message = (string) ( $response['errorData']['message'] ?? 'خطا در اتصال به درگاه اسنپ‌پی.' );
			$order->add_order_note( 'اسنپ‌پی: ' . $message );
			$order->save();
			return new WP_Error( 'snapppay_failed', $message );
		}

		$payment_token = (string) ( $response['response']['paymentToken'] ?? '' );
		$payment_url   = (string) ( $response['response']['paymentPageUrl'] ?? '' );

		if ( '' === $payment_token || '' === $payment_url ) {
			return new WP_Error( 'snapppay_failed', 'پاسخ نامعتبر از اسنپ‌پی دریافت شد.' );
		}

		$order->update_meta_data( '_panelshop_snapppay_token', $payment_token );
		$order->update_meta_data( '_order_spp_token', $payment_token );
		$order->update_meta_data( '_paymentToken', $payment_token );
		$order->update_meta_data( '_transactionId', $transaction_id );
		$order->update_meta_data( '_panelshop_snapppay_amount_rial', $amount );
		$order->set_payment_method( self::GATEWAY_ID );
		$order->set_payment_method_title( self::get_gateway_title() );
		$order->add_order_note(
			sprintf(
				'انتقال به اسنپ‌پی — توکن: %s — تراکنش: %s',
				$payment_token,
				$transaction_id
			)
		);
		$order->save();

		if ( WC()->session ) {
			WC()->session->set( 'order_id_snapppay', $order->get_id() );
		}

		return array(
			'redirect' => $payment_url,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function build_cart_list( WC_Order $order, int $total_rial ): array {
		$currency = $order->get_currency();
		$items    = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$product = $item->get_product();
			$price   = $product ? (float) $product->get_price( 'edit' ) : (float) $item->get_total();
			$items[] = array(
				'name'     => $item->get_name(),
				'count'    => (int) $item->get_quantity(),
				'amount'   => self::amount_to_rial( $price, $currency ),
				'id'       => $product ? $product->get_id() : $item->get_id(),
				'category' => self::get_primary_category_name( $product ? $product->get_id() : 0 ),
			);
		}

		return array(
			'cartId'             => $order->get_id(),
			'totalAmount'        => $total_rial,
			'cartItems'          => $items,
			'taxAmount'          => self::amount_to_rial( (float) $order->get_total_tax(), $currency ),
			'shippingAmount'     => self::amount_to_rial( (float) $order->get_shipping_total(), $currency ),
			'isShipmentIncluded' => (float) $order->get_shipping_total() > 0,
			'isTaxIncluded'      => (float) $order->get_total_tax() > 0,
		);
	}

	private static function get_primary_category_name( int $product_id ): string {
		if ( $product_id <= 0 ) {
			return '';
		}
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			$product = wc_get_product( $product_id );
			if ( $product && $product->get_parent_id() ) {
				$terms = get_the_terms( $product->get_parent_id(), 'product_cat' );
			}
		}
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return '';
		}
		foreach ( $terms as $term ) {
			if ( 0 === (int) $term->parent ) {
				return (string) $term->name;
			}
		}
		return (string) $terms[0]->name;
	}

	/**
	 * Handle return from SnappPay (verify + settle).
	 *
	 * @return true|WP_Error
	 */
	public static function handle_return( int $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return new WP_Error( 'invalid_order', 'سفارش پیدا نشد.' );
		}

		if ( ! self::is_snapppay_order( $order ) ) {
			return new WP_Error( 'not_snapppay', 'این سفارش از درگاه اسنپ‌پی پنل‌شاپ نیست.' );
		}

		if ( $order->is_paid() ) {
			self::complete_order_and_redirect( $order );
			return true;
		}

		$state = isset( $_REQUEST['state'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['state'] ) ) : '';
		if ( '' !== $state && 'OK' !== strtoupper( $state ) ) {
			$order->add_order_note( 'پرداخت اسنپ‌پی توسط کاربر لغو شد یا ناموفق بود. state=' . $state );
			$order->save();
			return new WP_Error( 'payment_cancelled', 'پرداخت لغو شد یا ناموفق بود.' );
		}

		$token = (string) $order->get_meta( '_panelshop_snapppay_token' );
		if ( '' === $token ) {
			$token = (string) $order->get_meta( '_order_spp_token' );
		}
		if ( '' === $token ) {
			$token = (string) $order->get_meta( '_paymentToken' );
		}
		if ( '' === $token ) {
			return new WP_Error( 'no_token', 'توکن پرداخت اسنپ‌پی یافت نشد.' );
		}

		$verify = self::request( 'api/online/payment/v1/verify', 'POST', array( 'paymentToken' => $token ) );
		if ( is_wp_error( $verify ) ) {
			$order->add_order_note( 'خطای verify اسنپ‌پی: ' . $verify->get_error_message() );
			$order->save();
			return $verify;
		}

		if ( empty( $verify['successful'] ) ) {
			$message = (string) ( $verify['errorData']['message'] ?? 'تأیید پرداخت اسنپ‌پی ناموفق بود.' );
			$order->add_order_note( 'اسنپ‌پی verify ناموفق: ' . $message );
			$order->save();
			return new WP_Error( 'verify_failed', $message );
		}

		$settle = self::request( 'api/online/payment/v1/settle', 'POST', array( 'paymentToken' => $token ) );
		if ( is_wp_error( $settle ) || empty( $settle['successful'] ) ) {
			$order->update_meta_data( 'order_spp_status', 'VERIFY' );
			$order->add_order_note( 'اسنپ‌پی: verify موفق بود ولی settle کامل نشد — وضعیت دستی بررسی شود.' );
		} else {
			$order->update_meta_data( 'order_spp_status', 'SETTLE' );
		}

		$order->save();
		self::complete_order_and_redirect( $order, $token );
		return true;
	}

	private static function is_snapppay_order( WC_Order $order ): bool {
		if ( self::GATEWAY_ID === $order->get_payment_method() ) {
			return true;
		}
		$method = strtolower( (string) $order->get_payment_method() );
		if ( str_contains( $method, 'snapp' ) ) {
			return true;
		}
		return (bool) $order->get_meta( '_panelshop_snapppay_token' )
			|| (bool) $order->get_meta( '_order_spp_token' );
	}

	private static function complete_order_and_redirect( WC_Order $order, string $transaction = '' ): void {
		PanelShop_Checkout_Handler::maybe_link_order_customer( $order );

		if ( ! $order->is_paid() ) {
			$txn = '' !== $transaction ? $transaction : (string) $order->get_meta( '_panelshop_snapppay_token' );
			$order->set_payment_method( self::GATEWAY_ID );
			$order->set_payment_method_title( self::get_gateway_title() );
			$order->payment_complete( $txn );
			$order->add_order_note( 'پرداخت اقساطی اسنپ‌پی با موفقیت انجام شد.' );
			$order->save();
		}

		if ( WC()->cart ) {
			WC()->cart->empty_cart();
		}

		if ( WC()->session ) {
			WC()->session->set( 'panelshop_last_order_id', $order->get_id() );
			$user_id = (int) $order->get_customer_id();
			if ( $user_id > 0 ) {
				WC()->session->set( 'panelshop_user_id', $user_id );
			}
		}

		wp_safe_redirect( PanelShop_Checkout_Handler::get_order_return_url( $order ) );
		exit;
	}

	/**
	 * Human-readable transport error for admins.
	 */
	private static function format_transport_error( WP_Error $error ): string {
		$msg = $error->get_error_message();
		$lower = strtolower( $msg );
		$via   = self::get_proxy_api_base();
		$host  = (string) ( wp_parse_url( self::get_base_url(), PHP_URL_HOST ) ?: 'api.snapppay.ir' );

		if ( str_contains( $lower, 'curl error 7' ) || str_contains( $lower, 'connection refused' ) || str_contains( $lower, 'failed to connect' ) ) {
			if ( $via ) {
				return 'سرور به پروکسی اسنپ‌پی (' . $host . ') وصل نمی‌شود (Connection refused). '
					. 'آدرس پروکسی، SSL و فوروارد /api/online/... را بررسی کنید. جزئیات: ' . $msg;
			}
			return 'سرور شما به api.snapppay.ir (پورت 443) وصل نمی‌شود (Connection refused). '
				. 'روی هاست خارج این معمولاً محدودیت شبکه است — نه Client Secret. '
				. 'در تنظیمات اسنپ‌پی «آدرس پروکسی API» را روی reverse-proxy ایران بگذارید و IP همان پروکسی را در تیکت اسنپ‌پی ثبت کنید. جزئیات: ' . $msg;
		}

		if ( str_contains( $lower, 'curl error 28' ) || str_contains( $lower, 'timed out' ) ) {
			$hint = $via
				? ''
				: ' اگر هاست خارج است، پروکسی API ایران را در تنظیمات وارد کنید.';
			return 'اتصال به اسنپ‌پی Timeout شد.' . $hint . ' جزئیات: ' . $msg;
		}

		if ( str_contains( $lower, 'ssl' ) || str_contains( $lower, 'certificate' ) ) {
			return 'خطای SSL هنگام اتصال به اسنپ‌پی: ' . $msg;
		}

		return 'خطای ارتباط با اسنپ‌پی: ' . $msg;
	}

	/**
	 * OAuth password grant → bearer token.
	 *
	 * @return string|WP_Error
	 */
	private static function get_bearer_token() {
		$cached = get_transient( self::TRANSIENT_TOKEN );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$creds = self::get_credentials();
		$url   = self::get_base_url() . 'api/online/v1/oauth/token';

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 45,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $creds['client_id'] . ':' . $creds['client_secret'] ),
					'Content-Type'  => 'application/x-www-form-urlencoded',
					'User-Agent'    => 'PanelShop-SnappPay/' . PANELSHOP_VERSION . ', ' . $creds['client_id'],
				),
				'body'    => http_build_query(
					array(
						'grant_type' => 'password',
						'scope'      => 'online-merchant',
						'username'   => $creds['username'],
						'password'   => $creds['password'],
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'snapppay_http', self::format_transport_error( $response ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || empty( $body['access_token'] ) ) {
			$msg = is_array( $body ) ? (string) ( $body['error_description'] ?? $body['error'] ?? $body['message'] ?? '' ) : '';
			if ( '' === $msg ) {
				$msg = 'احراز هویت اسنپ‌پی ناموفق بود (کد ' . $code . '). IP سرور و اطلاعات دسترسی را بررسی کنید.';
			}
			return new WP_Error( 'snapppay_auth', $msg );
		}

		$ttl = max( 60, (int) ( $body['expires_in'] ?? 300 ) - 30 );
		set_transient( self::TRANSIENT_TOKEN, (string) $body['access_token'], $ttl );

		return (string) $body['access_token'];
	}

	/**
	 * @param array<string, mixed> $args Query or JSON body.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function request( string $endpoint, string $method = 'GET', array $args = array() ) {
		$token = self::get_bearer_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$url = self::get_base_url() . ltrim( $endpoint, '/' );
		$creds = self::get_credentials();

		$headers = array(
			'Authorization' => 'Bearer ' . $token,
			'Content-Type'  => 'application/json',
			'User-Agent'    => 'PanelShop-SnappPay/' . PANELSHOP_VERSION . ', ' . $creds['client_id'],
		);

		$request = array(
			'method'  => strtoupper( $method ),
			'timeout' => 45,
			'headers' => $headers,
		);

		if ( 'GET' === strtoupper( $method ) ) {
			$url = add_query_arg( $args, $url );
		} else {
			$request['body'] = wp_json_encode( $args );
		}

		$response = wp_remote_request( $url, $request );

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'snapppay_http', self::format_transport_error( $response ) );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 401 === $code ) {
			delete_transient( self::TRANSIENT_TOKEN );
			$token = self::get_bearer_token();
			if ( is_wp_error( $token ) ) {
				return $token;
			}
			$request['headers']['Authorization'] = 'Bearer ' . $token;
			$response = wp_remote_request( $url, $request );
			if ( is_wp_error( $response ) ) {
				return new WP_Error( 'snapppay_http', self::format_transport_error( $response ) );
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
		}

		$raw  = (string) wp_remote_retrieve_body( $response );
		$body = json_decode( $raw, true );
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'snapppay_bad_response', 'پاسخ نامعتبر از اسنپ‌پی (کد ' . $code . ').' );
		}

		return $body;
	}

	/**
	 * Admin connectivity test.
	 *
	 * @return array{ok:bool,message:string,ip?:string}
	 */
	public static function test_connection(): array {
		$ip = '';
		$ip_res = wp_remote_get( 'https://api.ipify.org', array( 'timeout' => 10 ) );
		if ( ! is_wp_error( $ip_res ) ) {
			$ip = trim( (string) wp_remote_retrieve_body( $ip_res ) );
		}

		$server_addr = ! empty( $_SERVER['SERVER_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) )
			: '';

		$proxy    = self::get_proxy_api_base();
		$eff_base = self::get_base_url();
		$host     = (string) ( wp_parse_url( $eff_base, PHP_URL_HOST ) ?: 'api.snapppay.ir' );
		$resolved = gethostbyname( $host );
		$dns_note = ( $resolved && $resolved !== $host )
			? $host . ' → ' . $resolved
			: $host . ' (DNS resolve نشد)';

		$route_note = $proxy
			? 'مسیر: پروکسی ' . untrailingslashit( $proxy )
			: 'مسیر: مستقیم ' . untrailingslashit( self::get_official_base_url() );

		$ip_note = 'IP خروجی: ' . ( $ip ?: 'نامشخص' )
			. ( $server_addr ? ' | SERVER_ADDR: ' . $server_addr : '' );

		if ( ! self::has_credentials() ) {
			return array(
				'ok'      => false,
				'message' => 'اطلاعات Client ID / Secret / Username / Password را کامل کنید. | ' . $route_note . ' | DNS: ' . $dns_note . ' | ' . $ip_note,
				'ip'      => $ip,
			);
		}

		// Clear cached token so test reflects current route/credentials.
		delete_transient( self::TRANSIENT_TOKEN );

		$token = self::get_bearer_token();
		if ( is_wp_error( $token ) ) {
			return array(
				'ok'      => false,
				'message' => $token->get_error_message() . ' | ' . $route_note . ' | DNS: ' . $dns_note . ' | ' . $ip_note,
				'ip'      => $ip,
			);
		}

		$eligible = self::check_eligible( 1000000 );
		if ( is_wp_error( $eligible ) ) {
			return array(
				'ok'      => false,
				'message' => 'توکن گرفته شد ولی eligible خطا داد: ' . $eligible->get_error_message() . ' | ' . $route_note . ' | DNS: ' . $dns_note . ' | ' . $ip_note,
				'ip'      => $ip,
			);
		}

		$eligible_note = ! empty( $eligible['eligible'] ) ? 'eligible=yes' : 'eligible=no (مبلغ تست)';

		return array(
			'ok'      => true,
			'message' => 'اتصال به اسنپ‌پی موفق بود. ' . $eligible_note . ' | ' . $route_note . ' | DNS: ' . $dns_note . ' | ' . $ip_note,
			'ip'      => $ip,
		);
	}
}
