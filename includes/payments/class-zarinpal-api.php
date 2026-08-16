<?php
/**
 * Zarinpal REST v4 API — native PanelShop gateway (no third-party WC plugin).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Zarinpal_API {

	public const GATEWAY_ID = 'panelshop_zarinpal';

	/**
	 * Register redirect host whitelist.
	 */
	public static function init(): void {
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_zarinpal_hosts' ) );
	}

	/**
	 * @param array<int, string> $hosts Allowed hosts.
	 * @return array<int, string>
	 */
	public static function allow_zarinpal_hosts( array $hosts ): array {
		$extra = array(
			'www.zarinpal.com',
			'payment.zarinpal.com',
			'sandbox.zarinpal.com',
			'zarinpal.com',
		);

		$domain = trim( (string) ( self::get_checkout_settings()['zarinpal_payment_domain'] ?? '' ) );
		$host   = self::normalize_host( $domain );
		if ( '' !== $host ) {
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
		$s = self::get_checkout_settings();
		return ! isset( $s['zarinpal_enabled'] ) || ! empty( $s['zarinpal_enabled'] );
	}

	public static function is_sandbox(): bool {
		$s = self::get_checkout_settings();
		return ! empty( $s['zarinpal_sandbox'] );
	}

	/**
	 * Merchant UUID from PanelShop settings (migrates from legacy WC plugin once).
	 */
	public static function get_merchant_id(): string {
		$s        = self::get_checkout_settings();
		$merchant = trim( (string) ( $s['zarinpal_merchant_id'] ?? '' ) );

		if ( '' !== $merchant ) {
			return sanitize_text_field( $merchant );
		}

		$legacy = get_option( 'woocommerce_WC_ZPal_settings', array() );
		if ( is_array( $legacy ) && ! empty( $legacy['merchantcode'] ) ) {
			$code = sanitize_text_field( (string) $legacy['merchantcode'] );
			self::persist_checkout_field( 'zarinpal_merchant_id', $code );
			return $code;
		}

		return '';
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
		$t = trim( (string) ( $s['zarinpal_title'] ?? '' ) );
		return '' !== $t ? $t : __( 'Online payment (Zarinpal)', 'panelshop' );
	}

	public static function get_gateway_subtitle(): string {
		$s = self::get_checkout_settings();
		return trim( (string) ( $s['zarinpal_subtitle'] ?? '' ) );
	}

	public static function get_gateway_logo(): string {
		$s = self::get_checkout_settings();
		$logo = trim( (string) ( $s['zarinpal_logo'] ?? '' ) );
		return '' !== $logo ? esc_url_raw( $logo ) : '';
	}

	/**
	 * Callback URL on main site (Zarinpal appends Authority & Status).
	 */
	public static function get_callback_url( WC_Order $order ): string {
		if ( function_exists( 'WC' ) && WC() ) {
			$base = WC()->api_request_url( 'panelshop_zarinpal' );
		} else {
			$base = home_url( '/?wc-api=panelshop_zarinpal' );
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
	 * Request payment and return redirect URL (no HTTP redirect — for REST checkout).
	 *
	 * @return array{redirect: string}|WP_Error
	 */
	public static function start_payment( WC_Order $order ) {
		$merchant = self::get_merchant_id();
		if ( '' === $merchant ) {
			return new WP_Error( 'no_merchant', 'مرچنت‌کد زرین‌پال در تنظیمات پنل‌شاپ وارد نشده است.' );
		}

		$sandbox = self::is_sandbox();
		$amount  = self::get_amount_in_rial( $order );

		if ( $amount < 10000 ) {
			return new WP_Error( 'invalid_amount', 'مبلغ سفارش برای پرداخت زرین‌پال نامعتبر است (حداقل ۱۰۰۰ تومان).' );
		}

		$mobile = preg_replace( '/\D/', '', $order->get_billing_phone() );
		if ( ! preg_match( '/^09\d{9}$/', $mobile ) ) {
			$mobile = '';
		}

		$email = $order->get_billing_email();
		if ( ! is_email( $email ) ) {
			$email = '';
		}

		$payload = array_filter(
			array(
				'merchant_id'  => $merchant,
				'amount'       => $amount,
				'callback_url' => self::get_callback_url( $order ),
				'description'  => sprintf(
					'خرید به شماره سفارش: %s | خریدار: %s %s',
					$order->get_order_number(),
					$order->get_billing_first_name(),
					$order->get_billing_last_name()
				),
				'metadata'     => array_filter(
					array(
						'order_id' => (string) $order->get_id(),
						'email'    => $email,
						'mobile'   => $mobile,
					)
				),
			)
		);

		$response = self::request_payment( $payload, $sandbox );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$authority = $response['authority'] ?? '';
		if ( '' === $authority ) {
			return new WP_Error( 'zarinpal_failed', 'پاسخ نامعتبر از زرین‌پال دریافت شد.' );
		}

		$order->update_meta_data( '_zarinpal_authority', $authority );
		$order->update_meta_data( '_panelshop_zarinpal_amount_rial', $amount );
		$history = $order->get_meta( '_zarinpal_authority_history' );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		$history[] = $authority;
		$order->update_meta_data( '_zarinpal_authority_history', $history );
		$order->update_meta_data( '_transaction_id', $authority );
		$order->set_payment_method( self::GATEWAY_ID );
		$order->set_payment_method_title( self::get_gateway_title() );
		$order->add_order_note( sprintf( 'کاربر به درگاه پرداخت هدایت شد. شناسه تراکنش: %s', $authority ) );
		$order->save();

		if ( WC()->session ) {
			WC()->session->set( 'order_id_zarinpal', $order->get_id() );
		}

		return array(
			'redirect' => self::get_start_pay_url( $authority, $sandbox ),
		);
	}

	/**
	 * Whether this order belongs to PanelShop Zarinpal flow.
	 */
	private static function is_zarinpal_order( WC_Order $order ): bool {
		if ( self::GATEWAY_ID === $order->get_payment_method() ) {
			return true;
		}

		$method = strtolower( (string) $order->get_payment_method() );
		if ( str_contains( $method, 'zarin' ) || str_contains( $method, 'zpal' ) ) {
			return true;
		}

		return (bool) $order->get_meta( '_zarinpal_authority' )
			|| (bool) $order->get_meta( '_panelshop_zarinpal_amount_rial' );
	}

	/**
	 * Mark order paid and redirect to thank-you page.
	 */
	private static function complete_order_and_redirect( WC_Order $order, string $authority, $ref_id ): void {
		PanelShop_Checkout_Handler::maybe_link_order_customer( $order );

		if ( ! $order->is_paid() ) {
			$transaction = is_scalar( $ref_id ) && '' !== (string) $ref_id ? (string) $ref_id : $authority;
			$order->set_payment_method( self::GATEWAY_ID );
			$order->set_payment_method_title( self::get_gateway_title() );
			$order->payment_complete( $transaction );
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

		$thank_you = PanelShop_Checkout_Handler::get_order_return_url( $order );
		wp_safe_redirect( $thank_you );
		exit;
	}

	/**
	 * Verify callback from Zarinpal.
	 *
	 * @return true|WP_Error
	 */
	public static function handle_return( int $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return new WP_Error( 'invalid_order', 'سفارش پیدا نشد.' );
		}

		if ( ! self::is_zarinpal_order( $order ) ) {
			return new WP_Error( 'not_zarinpal', 'این سفارش از درگاه زرین‌پال پنل‌شاپ نیست.' );
		}

		if ( $order->is_paid() ) {
			self::complete_order_and_redirect( $order, (string) $order->get_meta( '_zarinpal_authority' ), $order->get_transaction_id() );
		}

		$status = isset( $_GET['Status'] ) ? sanitize_text_field( wp_unslash( $_GET['Status'] ) ) : '';
		if ( 'OK' !== $status ) {
			$order->add_order_note( 'پرداخت زرین‌پال توسط کاربر لغو شد یا ناموفق بود.' );
			return new WP_Error( 'payment_cancelled', 'پرداخت لغو شد یا ناموفق بود.' );
		}

		$authority = isset( $_GET['Authority'] ) ? sanitize_text_field( wp_unslash( $_GET['Authority'] ) ) : '';
		if ( '' === $authority ) {
			return new WP_Error( 'no_authority', 'شناسه Authority از زرین‌پال دریافت نشد.' );
		}

		if ( ! self::is_valid_authority( $order, $authority ) ) {
			$order->add_order_note(
				sprintf(
					'Authority نامعتبر. دریافتی: %s | ذخیره‌شده: %s',
					$authority,
					(string) $order->get_meta( '_zarinpal_authority' )
				)
			);
			return new WP_Error( 'invalid_authority', 'شناسه پرداخت نامعتبر است. لطفاً دوباره پرداخت کنید.' );
		}

		$merchant = self::get_merchant_id();
		if ( '' === $merchant ) {
			return new WP_Error( 'no_merchant', 'مرچنت‌کد زرین‌پال یافت نشد.' );
		}

		$amount = (int) $order->get_meta( '_panelshop_zarinpal_amount_rial' );
		if ( $amount <= 0 ) {
			$amount = self::get_amount_in_rial( $order );
			$order->update_meta_data( '_panelshop_zarinpal_amount_rial', $amount );
			$order->save();
		}

		$verify = self::verify_payment(
			array(
				'merchant_id' => $merchant,
				'amount'      => $amount,
				'authority'   => $authority,
			),
			self::is_sandbox()
		);

		if ( is_wp_error( $verify ) ) {
			$order->add_order_note( 'خطای verify زرین‌پال: ' . $verify->get_error_message() );
			return $verify;
		}

		$code   = (int) ( $verify['code'] ?? 0 );
		$ref_id = $verify['ref_id'] ?? '';

		if ( 100 !== $code && 101 !== $code ) {
			$order->add_order_note( 'verify زرین‌پال ناموفق — کد: ' . $code );
			return new WP_Error( 'verify_failed', 'تأیید پرداخت زرین‌پال ناموفق بود (کد ' . $code . ').' );
		}

		if ( 100 === $code ) {
			$order->add_order_note(
				sprintf(
					'پرداخت با موفقیت انجام شد. کد رهگیری: %s',
					is_scalar( $ref_id ) ? $ref_id : $authority
				)
			);
		} else {
			$order->add_order_note(
				sprintf(
					'پرداخت قبلاً تأیید شده بود (۱۰۱). ref: %s',
					is_scalar( $ref_id ) ? $ref_id : $authority
				)
			);
		}

		self::complete_order_and_redirect( $order, $authority, $ref_id );

		return true;
	}

	/**
	 * @param WC_Order $order Order.
	 * @param string   $authority Authority.
	 */
	private static function is_valid_authority( WC_Order $order, string $authority ): bool {
		$authority = trim( $authority );
		if ( '' === $authority ) {
			return false;
		}

		$stored = trim( (string) $order->get_meta( '_zarinpal_authority' ) );
		if ( '' !== $stored && 0 === strcasecmp( $stored, $authority ) ) {
			return true;
		}

		$history = $order->get_meta( '_zarinpal_authority_history' );
		if ( is_array( $history ) ) {
			foreach ( $history as $item ) {
				if ( is_string( $item ) && 0 === strcasecmp( $item, $authority ) ) {
					return true;
				}
			}
		}

		if ( $order->has_status( array( 'pending', 'failed' ) ) && '' === $stored ) {
			$history   = is_array( $history ) ? $history : array();
			$history[] = $authority;
			$order->update_meta_data( '_zarinpal_authority', $authority );
			$order->update_meta_data( '_zarinpal_authority_history', $history );
			$order->save();
			return true;
		}

		return false;
	}

	/**
	 * @param array<string, mixed> $payload Verify body.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function verify_payment( array $payload, bool $sandbox ) {
		return self::api_post( 'verify.json', $payload, $sandbox, true );
	}

	public static function get_amount_in_rial( WC_Order $order ): int {
		$amount   = (float) $order->get_total();
		$currency = strtolower( (string) $order->get_currency() );

		if ( 'irht' === $currency ) {
			return (int) round( $amount * 10000 );
		}
		if ( 'irhr' === $currency ) {
			return (int) round( $amount * 1000 );
		}
		if ( 'irt' === $currency ) {
			return (int) round( $amount * 10 );
		}

		return (int) round( $amount );
	}

	/**
	 * @param array<string, mixed> $payload Request body.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function request_payment( array $payload, bool $sandbox ) {
		$result = self::api_post( 'request.json', $payload, $sandbox, false );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( ! empty( $result['authority'] ) ) {
			return $result;
		}

		return new WP_Error( 'zarinpal_failed', 'پاسخ نامعتبر از زرین‌پال دریافت شد.' );
	}

	public static function get_custom_api_base(): string {
		$settings = self::get_checkout_settings();
		$base     = trim( (string) ( $settings['zarinpal_api_base'] ?? '' ) );
		if ( '' === $base ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#i', $base ) ) {
			$base = 'https://' . $base;
		}

		return untrailingslashit( esc_url_raw( $base ) );
	}

	public static function normalize_host( string $url_or_host ): string {
		$url_or_host = trim( $url_or_host );
		if ( '' === $url_or_host ) {
			return '';
		}

		if ( ! str_contains( $url_or_host, '://' ) ) {
			$url_or_host = 'https://' . $url_or_host;
		}

		$host = wp_parse_url( $url_or_host, PHP_URL_HOST );
		return is_string( $host ) ? strtolower( $host ) : '';
	}

	public static function is_zarinpal_cname_proxy( string $url_or_host ): bool {
		$host = self::normalize_host( $url_or_host );
		if ( '' === $host ) {
			return false;
		}

		$official = array(
			'payment.zarinpal.com',
			'api.zarinpal.com',
			'www.zarinpal.com',
			'sandbox.zarinpal.com',
		);
		if ( in_array( $host, $official, true ) ) {
			return false;
		}

		if ( ! function_exists( 'dns_get_record' ) ) {
			return false;
		}

		$records = dns_get_record( $host, DNS_CNAME );
		if ( ! is_array( $records ) ) {
			return false;
		}

		foreach ( $records as $rec ) {
			$target = strtolower( (string) ( $rec['target'] ?? '' ) );
			if ( str_contains( $target, 'zpc.zarinpal.com' ) ) {
				return true;
			}
		}

		return false;
	}

	public static function get_proxy_api_base(): string {
		$custom = self::get_custom_api_base();
		if ( '' !== $custom ) {
			return $custom;
		}

		$settings = self::get_checkout_settings();
		$domain   = trim( (string) ( $settings['zarinpal_payment_domain'] ?? '' ) );
		if ( '' === $domain ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#i', $domain ) ) {
			$domain = 'https://' . $domain;
		}

		$base = untrailingslashit( esc_url_raw( $domain ) );

		if ( self::is_zarinpal_cname_proxy( $domain ) ) {
			return $base;
		}

		$home_host  = wp_parse_url( home_url(), PHP_URL_HOST );
		$proxy_host = wp_parse_url( $base, PHP_URL_HOST );
		if ( is_string( $proxy_host ) && is_string( $home_host ) && $proxy_host !== $home_host ) {
			return $base;
		}

		return '';
	}

	/**
	 * @return array<int, string>
	 */
	public static function get_api_bases( bool $sandbox ): array {
		if ( $sandbox ) {
			return array( 'https://sandbox.zarinpal.com' );
		}

		$proxy = self::get_proxy_api_base();
		if ( '' !== $proxy ) {
			return array( $proxy );
		}

		return array(
			'https://payment.zarinpal.com',
			'https://api.zarinpal.com',
		);
	}

	/**
	 * @param array<string, mixed>|null $body Decoded body.
	 */
	private static function is_zarinpal_api_response( ?array $body ): bool {
		if ( ! is_array( $body ) ) {
			return false;
		}

		return isset( $body['data'] ) || isset( $body['errors'] );
	}

	private static function format_zarinpal_error_hint( string $message ): string {
		$lower = strtolower( $message );
		if ( str_contains( $lower, 'terminal is not valid' ) || str_contains( $lower, 'ip address' ) ) {
			$ip = ! empty( $_SERVER['SERVER_ADDR'] )
				? sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) )
				: 'IP سرور';
			return $message . ' — «' . $ip . '» را در پنل زرین‌پال → درگاه → Main Server IP ثبت کنید.';
		}

		return $message;
	}

	/**
	 * @param array<string, mixed> $payload JSON body.
	 * @return array<string, mixed>|WP_Error
	 */
	private static function api_post( string $endpoint, array $payload, bool $sandbox, bool $is_verify ) {
		$bases      = self::get_api_bases( $sandbox );
		$last_error = '';

		foreach ( $bases as $base ) {
			$url      = $base . '/pg/v4/payment/' . $endpoint;
			$timeout  = count( $bases ) > 1 ? 45 : 30;
			$response = self::http_post_json( $url, $payload, $timeout );

			if ( is_wp_error( $response ) ) {
				$last_error = $response->get_error_message();
				continue;
			}

			$body = $response['body'] ?? null;
			if ( ! self::is_zarinpal_api_response( is_array( $body ) ? $body : null ) ) {
				$last_error = 'پاسخ نامعتبر از زرین‌پال';
				continue;
			}

			/** @var array<string, mixed> $body */
			$data_code = (int) ( $body['data']['code'] ?? 0 );

			if ( $is_verify ) {
				if ( 100 === $data_code || 101 === $data_code ) {
					return array(
						'code'   => $data_code,
						'ref_id' => $body['data']['ref_id'] ?? '',
					);
				}
			} elseif ( 100 === $data_code && ! empty( $body['data']['authority'] ) ) {
				return array(
					'authority' => sanitize_text_field( (string) $body['data']['authority'] ),
				);
			}

			$err_code   = $body['errors']['code'] ?? $body['errors'][0]['code'] ?? '';
			$err_msg    = $body['errors']['message'] ?? $body['errors'][0]['message'] ?? '';
			$last_error = $err_msg
				? sprintf( 'زرین‌پال: %s (کد %s)', self::format_zarinpal_error_hint( (string) $err_msg ), $err_code )
				: 'زرین‌پال خطا داد.';
			break;
		}

		$hint = self::get_proxy_api_base()
			? ''
			: ' دامنه CNAME (مثل payment.example.ir) را در تنظیمات پنل‌شاپ وارد کنید.';

		return new WP_Error(
			'zarinpal_connection',
			'خطا در اتصال به درگاه پرداخت: ' . ( $last_error ?: 'ارتباط با سرور زرین‌پال برقرار نشد.' ) . $hint
		);
	}

	/**
	 * @param array<string, mixed> $payload JSON body.
	 * @return array{http_code: int, body: array<string, mixed>|null}|WP_Error
	 */
	public static function http_post_json( string $url, array $payload, int $timeout = 30 ) {
		$json    = wp_json_encode( $payload );
		$headers = array(
			'Content-Type: application/json',
			'Accept: application/json',
			'User-Agent: PanelShop-Zarinpal/' . PANELSHOP_VERSION,
		);

		if ( function_exists( 'curl_init' ) ) {
			$ch = curl_init( $url );
			if ( false === $ch ) {
				return new WP_Error( 'curl_init', 'cURL در دسترس نیست.' );
			}

			$opts = array(
				CURLOPT_POST           => true,
				CURLOPT_POSTFIELDS     => $json,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_TIMEOUT        => $timeout,
				CURLOPT_CONNECTTIMEOUT => min( 20, $timeout ),
				CURLOPT_HTTPHEADER     => $headers,
				CURLOPT_SSL_VERIFYPEER => true,
				CURLOPT_SSL_VERIFYHOST => 2,
			);

			if ( defined( 'CURL_IPRESOLVE_V4' ) ) {
				$opts[ CURLOPT_IPRESOLVE ] = CURL_IPRESOLVE_V4;
			}

			curl_setopt_array( $ch, $opts );
			$raw       = curl_exec( $ch );
			$errno     = curl_errno( $ch );
			$errstr    = curl_error( $ch );
			$http_code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
			curl_close( $ch );

			if ( false === $raw || $errno ) {
				return new WP_Error(
					'curl_error',
					sprintf( 'cURL error %d: %s', $errno, $errstr ?: 'Connection failed' )
				);
			}

			$body = json_decode( (string) $raw, true );
			return array(
				'http_code' => $http_code,
				'body'      => is_array( $body ) ? $body : null,
			);
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => $timeout,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
					'User-Agent'   => 'PanelShop-Zarinpal/' . PANELSHOP_VERSION,
				),
				'body'    => $json,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		return array(
			'http_code' => (int) wp_remote_retrieve_response_code( $response ),
			'body'      => is_array( $body ) ? $body : null,
		);
	}

	public static function get_start_pay_url( string $authority, bool $sandbox ): string {
		$base = $sandbox
			? 'https://sandbox.zarinpal.com/pg/StartPay/'
			: 'https://www.zarinpal.com/pg/StartPay/';
		return $base . rawurlencode( $authority );
	}

	private static function resolve_dns( string $host ): string {
		if ( function_exists( 'dns_get_record' ) ) {
			$records = dns_get_record( $host, DNS_A );
			if ( is_array( $records ) && ! empty( $records[0]['ip'] ) ) {
				return (string) $records[0]['ip'];
			}
		}

		$ip = gethostbyname( $host );
		if ( $ip && $ip !== $host ) {
			return $ip;
		}

		return 'DNS resolve failed';
	}

	/**
	 * @return array<string, array<string, string>>
	 */
	public static function test_connectivity(): array {
		$probe = array(
			'merchant_id'  => '00000000-0000-0000-0000-000000000000',
			'amount'       => 10000,
			'callback_url' => home_url( '/' ),
			'description'  => 'PanelShop connectivity test',
		);

		$results = array();

		$results['dns:payment.zarinpal.com'] = array(
			'ok'      => 'info',
			'message' => self::resolve_dns( 'payment.zarinpal.com' ),
		);
		$results['dns:api.zarinpal.com'] = array(
			'ok'      => 'info',
			'message' => self::resolve_dns( 'api.zarinpal.com' ),
		);

		$server_ip = ! empty( $_SERVER['SERVER_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) )
			: '';
		$results['server'] = array(
			'ok'      => 'info',
			'message' => $server_ip
				? 'IP سرور: ' . $server_ip . ' — در پنل زرین‌پال ثبت کنید.'
				: 'IP سرور از SERVER_ADDR در دسترس نبود.',
		);

		$custom = self::get_proxy_api_base();
		if ( '' !== $custom ) {
			$results['proxy_api_base'] = array(
				'ok'      => 'info',
				'message' => 'پروکسی API: ' . $custom,
			);
		}

		$results['callback_url'] = array(
			'ok'      => 'info',
			'message' => 'Callback: ' . home_url( '/?wc-api=panelshop_zarinpal&order_id=…&key=…' ),
		);

		$configured = trim( (string) ( self::get_checkout_settings()['zarinpal_payment_domain'] ?? '' ) );
		if ( '' !== $configured && self::is_zarinpal_cname_proxy( $configured ) ) {
			$results['cname_notice'] = array(
				'ok'      => 'yes',
				'message' => $configured . ' → zpc.zarinpal.com (فقط API)',
			);
		}

		$hosts = array(
			'payment.zarinpal.com' => 'https://payment.zarinpal.com/pg/v4/payment/request.json',
			'api.zarinpal.com'     => 'https://api.zarinpal.com/pg/v4/payment/request.json',
		);

		if ( '' !== $custom ) {
			$host = wp_parse_url( $custom, PHP_URL_HOST );
			if ( is_string( $host ) && '' !== $host ) {
				$hosts[ $host . ' (proxy)' ] = $custom . '/pg/v4/payment/request.json';
			}
		}

		foreach ( $hosts as $label => $url ) {
			$is_direct = str_contains( $label, 'zarinpal.com' ) && ! str_contains( $label, 'comfyfits' );
			$timeout   = ( '' !== $custom && $is_direct ) ? 8 : 25;
			$response  = self::http_post_json( $url, $probe, $timeout );

			if ( is_wp_error( $response ) ) {
				$msg = $response->get_error_message();
				if ( '' !== $custom && $is_direct ) {
					$msg .= ' (طبیعی — از CNAME استفاده می‌شود)';
				}
				$results[ $label ] = array(
					'ok'      => '' !== $custom && $is_direct ? 'info' : 'no',
					'message' => $msg,
				);
				continue;
			}

			$code = (int) ( $response['http_code'] ?? 0 );
			$body = $response['body'] ?? null;
			$zerr = is_array( $body )
				? (string) ( $body['errors']['message'] ?? $body['errors'][0]['message'] ?? '' )
				: '';

			$results[ $label ] = array(
				'ok'      => $code > 0 ? 'yes' : 'no',
				'message' => $zerr
					? sprintf( 'HTTP %d — %s (اتصال OK)', $code, $zerr )
					: sprintf( 'HTTP %d', $code ),
			);
		}

		$merchant = self::get_merchant_id();
		$results['merchant'] = array(
			'ok'      => '' !== $merchant ? 'yes' : 'no',
			'message' => '' !== $merchant
				? 'مرچنت‌کد در تنظیمات پنل‌شاپ تنظیم شده.'
				: 'مرچنت‌کد را در پنل‌شاپ → تسویه حساب وارد کنید.',
		);

		if ( '' !== $merchant && '' !== $custom ) {
			$live_probe = array(
				'merchant_id'  => $merchant,
				'amount'       => 10000,
				'callback_url' => home_url( '/?wc-api=panelshop_zarinpal' ),
				'description'  => 'PanelShop live test',
			);
			$live_response = self::http_post_json( $custom . '/pg/v4/payment/request.json', $live_probe, 25 );

			if ( is_wp_error( $live_response ) ) {
				$results['live_merchant'] = array(
					'ok'      => 'no',
					'message' => $live_response->get_error_message(),
				);
			} else {
				$body      = $live_response['body'] ?? null;
				$data_code = is_array( $body ) ? (int) ( $body['data']['code'] ?? 0 ) : 0;
				$authority = is_array( $body ) ? (string) ( $body['data']['authority'] ?? '' ) : '';
				$err_msg   = is_array( $body )
					? (string) ( $body['errors']['message'] ?? $body['errors'][0]['message'] ?? '' )
					: '';

				if ( 100 === $data_code && '' !== $authority ) {
					$results['live_merchant'] = array(
						'ok'      => 'yes',
						'message' => 'درگاه آماده — Authority دریافت شد.',
					);
				} elseif ( $err_msg ) {
					$is_ip = str_contains( strtolower( $err_msg ), 'terminal' ) || str_contains( strtolower( $err_msg ), 'ip address' );
					$results['live_merchant'] = array(
						'ok'      => $is_ip ? 'no' : 'info',
						'message' => self::format_zarinpal_error_hint( $err_msg ),
					);
				} else {
					$results['live_merchant'] = array(
						'ok'      => 'info',
						'message' => 'HTTP ' . (int) ( $live_response['http_code'] ?? 0 ),
					);
				}
			}
		}

		return $results;
	}
}
