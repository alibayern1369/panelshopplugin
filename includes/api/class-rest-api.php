<?php
/**
 * REST API endpoints.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_REST_API {

	const NAMESPACE = 'panelshop/v1';

	/**
	 * Safe product image URL for JSON (no broken srcset tokens).
	 */
	private function product_image_url( $product, string $size = 'thumbnail' ): string {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return '';
		}

		$url = wp_get_attachment_image_url( $product->get_image_id(), $size );
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}

		$url = trim( strtok( $url, ' ' ) );
		if ( '' === $url || '1x' === $url || '2x' === $url ) {
			return '';
		}

		return esc_url( $url );
	}

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		// OTP routes.
		register_rest_route( self::NAMESPACE, '/otp/send', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'otp_send' ),
			'permission_callback' => array( $this, 'check_public_auth' ),
		) );

		register_rest_route( self::NAMESPACE, '/otp/verify', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'otp_verify' ),
			'permission_callback' => array( $this, 'check_public_auth' ),
		) );

		register_rest_route( self::NAMESPACE, '/otp/resend', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'otp_resend' ),
			'permission_callback' => array( $this, 'check_public_auth' ),
		) );

		// Auth routes.
		register_rest_route( self::NAMESPACE, '/auth/check-phone', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'auth_check_phone' ),
			'permission_callback' => array( $this, 'check_public_auth' ),
		) );

		register_rest_route( self::NAMESPACE, '/auth/login', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'auth_login' ),
			'permission_callback' => array( $this, 'check_public_auth' ),
		) );

		register_rest_route( self::NAMESPACE, '/auth/register', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'auth_register' ),
			'permission_callback' => array( $this, 'check_public_auth' ),
		) );

		register_rest_route( self::NAMESPACE, '/auth/verify-otp', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'auth_verify_otp' ),
			'permission_callback' => array( $this, 'check_public_auth' ),
		) );

		register_rest_route( self::NAMESPACE, '/auth/logout-url', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'auth_logout_url' ),
			'permission_callback' => array( $this, 'check_logged_in' ),
		) );

		// User routes.
		register_rest_route( self::NAMESPACE, '/user/overview', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'user_overview' ),
			'permission_callback' => array( $this, 'check_logged_in' ),
		) );

		register_rest_route( self::NAMESPACE, '/user/orders', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'user_orders' ),
			'permission_callback' => array( $this, 'check_logged_in' ),
		) );

		register_rest_route( self::NAMESPACE, '/user/addresses', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'user_addresses_get' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'user_addresses_create' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
			),
		) );

		register_rest_route( self::NAMESPACE, '/user/addresses/(?P<id>[a-zA-Z0-9_-]+)', array(
			array(
				'methods'             => 'PUT',
				'callback'            => array( $this, 'user_addresses_update' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'user_addresses_update' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'user_addresses_delete' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
			),
		) );

		register_rest_route( self::NAMESPACE, '/user/notifications', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'user_notifications' ),
			'permission_callback' => array( $this, 'check_logged_in' ),
		) );

		register_rest_route( self::NAMESPACE, '/user/account', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'user_update_account' ),
			'permission_callback' => array( $this, 'check_logged_in' ),
		) );

		register_rest_route( self::NAMESPACE, '/user/wishlist', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'user_wishlist_get' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'user_wishlist_toggle' ),
				'permission_callback' => array( $this, 'check_logged_in' ),
			),
		) );

		register_rest_route( self::NAMESPACE, '/user/downloads', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'user_downloads' ),
			'permission_callback' => array( $this, 'check_logged_in' ),
		) );

		// Checkout routes.
		register_rest_route( self::NAMESPACE, '/checkout/save-step', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'checkout_save_step' ),
			'permission_callback' => array( $this, 'check_public_checkout' ),
		) );

		register_rest_route( self::NAMESPACE, '/checkout/apply-coupon', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'checkout_apply_coupon' ),
			'permission_callback' => array( $this, 'check_public_checkout' ),
		) );

		register_rest_route( self::NAMESPACE, '/checkout/place-order', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'checkout_place_order' ),
			'permission_callback' => array( $this, 'check_public_checkout' ),
		) );

		register_rest_route( self::NAMESPACE, '/checkout/cart', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'checkout_get_cart' ),
			'permission_callback' => array( $this, 'check_public_checkout' ),
		) );

		register_rest_route( self::NAMESPACE, '/checkout/update-cart', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'checkout_update_cart' ),
			'permission_callback' => array( $this, 'check_public_checkout' ),
		) );

		// Admin routes.
		register_rest_route( self::NAMESPACE, '/admin/settings', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'admin_get_settings' ),
				'permission_callback' => array( $this, 'check_admin' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'admin_save_settings' ),
				'permission_callback' => array( $this, 'check_admin' ),
			),
		) );

		register_rest_route( self::NAMESPACE, '/admin/notifications', array(
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'admin_get_notifications' ),
				'permission_callback' => array( $this, 'check_admin' ),
			),
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'admin_save_notification' ),
				'permission_callback' => array( $this, 'check_admin' ),
			),
		) );

		register_rest_route( self::NAMESPACE, '/admin/notifications/(?P<id>\d+)', array(
			'methods'             => 'DELETE',
			'callback'            => array( $this, 'admin_delete_notification' ),
			'permission_callback' => array( $this, 'check_admin' ),
		) );

		register_rest_route( self::NAMESPACE, '/admin/test-sms', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_test_sms' ),
			'permission_callback' => array( $this, 'check_admin' ),
		) );

		register_rest_route( self::NAMESPACE, '/admin/test-zarinpal', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_test_zarinpal' ),
			'permission_callback' => array( $this, 'check_admin' ),
		) );

		register_rest_route( self::NAMESPACE, '/admin/test-snapppay', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'admin_test_snapppay' ),
			'permission_callback' => array( $this, 'check_admin' ),
		) );

		register_rest_route( self::NAMESPACE, '/search', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'search_products' ),
			'permission_callback' => '__return_true',
			'args'                => array(
				'q'     => array(
					'required'          => true,
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'limit' => array(
					'type'              => 'integer',
					'default'           => 6,
					'sanitize_callback' => 'absint',
				),
			),
		) );
	}

	/**
	 * Product search for header widget.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function search_products( WP_REST_Request $request ) {
		$query = sanitize_text_field( $request->get_param( 'q' ) ?? '' );
		$limit = absint( $request->get_param( 'limit' ) ?? 6 );
		$settings = PanelShop_Settings::get( 'header' );
		if ( ! empty( $settings['header_search_results_limit'] ) ) {
			$limit = absint( $settings['header_search_results_limit'] );
		}

		return rest_ensure_response( PanelShop_Search_Handler::search_products( $query, $limit ) );
	}

	/**
	 * Check logged in user.
	 *
	 * @return true|WP_Error
	 */
	public function check_logged_in() {
		if ( is_user_logged_in() ) {
			return true;
		}
		return new WP_Error( 'rest_not_logged_in', 'لطفاً وارد حساب کاربری شوید.', array( 'status' => 401 ) );
	}

	/**
	 * Public auth/OTP permission (optional nonce + API rate limit).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function check_public_auth( $request = null ) {
		$api = PanelShop_Settings::get( 'api' );
		if ( isset( $api['enable_rest'] ) && empty( $api['enable_rest'] ) ) {
			return new WP_Error( 'rest_disabled', 'REST API غیرفعال است.', array( 'status' => 503 ) );
		}

		$rate = PanelShop_OTP_Manager::check_api_rate_limit( PanelShop_OTP_Manager::get_client_ip() );
		if ( is_wp_error( $rate ) ) {
			return $rate;
		}

		$security = PanelShop_Settings::get( 'security' );
		if ( ! empty( $security['protect_rest_api'] ) && ! $this->verify_nonce_from_request( $request instanceof WP_REST_Request ? $request : null ) ) {
			return new WP_Error(
				'rest_forbidden',
				'نشست منقضی شده است. لطفاً صفحه را رفرش کنید.',
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Checkout public permission (nonce only — no auth API rate limit).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function check_public_checkout( $request = null ) {
		$api = PanelShop_Settings::get( 'api' );
		if ( isset( $api['enable_rest'] ) && empty( $api['enable_rest'] ) ) {
			return new WP_Error( 'rest_disabled', 'REST API غیرفعال است.', array( 'status' => 503 ) );
		}

		$security = PanelShop_Settings::get( 'security' );
		if ( ! empty( $security['protect_rest_api'] ) && ! $this->verify_nonce_from_request( $request instanceof WP_REST_Request ? $request : null ) ) {
			return new WP_Error(
				'rest_forbidden',
				'نشست منقضی شده است. لطفاً صفحه را رفرش کنید.',
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Parse JSON request body (fallback when get_param misses nested keys).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	private function parse_json_body( WP_REST_Request $request ): array {
		$json = $request->get_json_params();
		if ( is_array( $json ) && ! empty( $json ) ) {
			return $json;
		}

		$body = $request->get_body();
		if ( $body ) {
			$decoded = json_decode( $body, true );
			if ( is_array( $decoded ) ) {
				return $decoded;
			}
		}

		return array();
	}

	/**
	 * Merge JSON body with request params.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array<string, mixed>
	 */
	private function merged_params( WP_REST_Request $request ): array {
		return array_merge( $request->get_params(), $this->parse_json_body( $request ) );
	}

	/**
	 * Check admin permission.
	 */
	public function check_admin(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Verify nonce from request (header or body).
	 */
	private function verify_nonce_from_request( ?WP_REST_Request $request = null ): bool {
		$nonce = '';
		if ( $request instanceof WP_REST_Request ) {
			$nonce = $request->get_header( 'X-WP-Nonce' );
			if ( ! $nonce ) {
				$nonce = $request->get_param( 'nonce' );
			}
		} else {
			$nonce = isset( $_SERVER['HTTP_X_WP_NONCE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ) ) : '';
		}
		return (bool) wp_verify_nonce( (string) $nonce, 'wp_rest' );
	}

	/**
	 * @deprecated Use verify_nonce_from_request.
	 */
	private function verify_nonce( WP_REST_Request $request ): bool {
		return $this->verify_nonce_from_request( $request );
	}

	/**
	 * Require captcha when enabled.
	 *
	 * @return true|WP_Error
	 */
	private function require_recaptcha( WP_REST_Request $request, string $action ) {
		return PanelShop_Recaptcha::verify( PanelShop_Recaptcha::token_from_request( $request ), $action );
	}

	// ---- OTP ----

	public function otp_send( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$captcha = $this->require_recaptcha( $request, 'otp_send' );
		if ( is_wp_error( $captcha ) ) {
			return $captcha;
		}

		$phone  = sanitize_text_field( $request->get_param( 'phone' ) ?? '' );
		$type   = sanitize_text_field( $request->get_param( 'type' ) ?? 'login' );
		$result = PanelShop_OTP_Manager::send( $phone, $type );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( $result, 200 );
	}

	public function otp_verify( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$login_rate = PanelShop_OTP_Manager::check_login_rate_limit( PanelShop_OTP_Manager::get_client_ip() );
		if ( is_wp_error( $login_rate ) ) {
			return $login_rate;
		}

		$phone  = sanitize_text_field( $request->get_param( 'phone' ) ?? '' );
		$code   = sanitize_text_field( $request->get_param( 'code' ) ?? '' );
		$result = PanelShop_OTP_Manager::verify( $phone, $code );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( $result, 200 );
	}

	public function otp_resend( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$captcha = $this->require_recaptcha( $request, 'otp_resend' );
		if ( is_wp_error( $captcha ) ) {
			return $captcha;
		}

		$phone  = sanitize_text_field( $request->get_param( 'phone' ) ?? '' );
		$type   = sanitize_text_field( $request->get_param( 'type' ) ?? 'login' );
		$result = PanelShop_OTP_Manager::resend( $phone, $type );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return new WP_REST_Response( $result, 200 );
	}

	// ---- Auth ----

	public function auth_check_phone( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$captcha = $this->require_recaptcha( $request, 'otp_send' );
		if ( is_wp_error( $captcha ) ) {
			return $captcha;
		}

		$phone = sanitize_text_field( $request->get_param( 'phone' ) ?? '' );
		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );

		if ( ! PanelShop_OTP_Manager::is_valid_phone( $phone ) ) {
			return new WP_Error( 'invalid_phone', __( 'Invalid phone number.', 'panelshop' ), array( 'status' => 400 ) );
		}

		$user = PanelShop_OTP_Manager::find_user_by_phone( $phone );
		$type = $user ? 'login' : 'register';

		$otp_result = PanelShop_OTP_Manager::send( $phone, $type );
		if ( is_wp_error( $otp_result ) ) {
			return $otp_result;
		}

		$otp_settings = PanelShop_Settings::get( 'otp' );
		$otp_length   = absint( $otp_settings['code_length'] ?? 5 );

		// Do not reveal whether the phone is registered (anti-enumeration).
		$response = array(
			'phone'      => $phone,
			'otp_length' => max( 4, min( 8, $otp_length ) ),
			'expires_in' => $otp_result['expires_in'] ?? 120,
			'provider'   => $otp_result['provider'] ?? 'sms',
		);

		if ( ! empty( $otp_result['dev_code'] ) && PanelShop_OTP_Manager::can_expose_dev_code() ) {
			$response['dev_code'] = $otp_result['dev_code'];
		}

		return new WP_REST_Response( $response, 200 );
	}

	/**
	 * Verify OTP and issue session token for login/register.
	 */
	public function auth_verify_otp( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$login_rate = PanelShop_OTP_Manager::check_login_rate_limit( PanelShop_OTP_Manager::get_client_ip() );
		if ( is_wp_error( $login_rate ) ) {
			return $login_rate;
		}

		$phone = PanelShop_OTP_Manager::normalize_phone( sanitize_text_field( $request->get_param( 'phone' ) ?? '' ) );
		$code  = preg_replace( '/\D/', '', PanelShop_OTP_Manager::normalize_digits( sanitize_text_field( $request->get_param( 'code' ) ?? '' ) ) );

		$verify = PanelShop_OTP_Manager::verify( $phone, $code );
		if ( is_wp_error( $verify ) ) {
			return $verify;
		}

		$phone  = PanelShop_OTP_Manager::normalize_phone( $phone );
		$user   = PanelShop_OTP_Manager::find_user_by_phone( $phone );
		$is_new = ! $user;

		$redirect = $request->get_param( 'redirect_to' );
		if ( $redirect ) {
			add_filter(
				'panelshop_auth_redirect_url',
				static function () use ( $redirect ) {
					return esc_url_raw( $redirect );
				}
			);
		}

		$response = array(
			'verified' => true,
			'is_new'   => $is_new,
			'phone'    => $phone,
		);

		if ( $is_new ) {
			$response['session_token'] = PanelShop_Auth_Handler::create_session( $phone, 'register' );
			return new WP_REST_Response( $response, 200 );
		}

		$login = PanelShop_Auth_Handler::login_user( $user );
		if ( is_wp_error( $login ) ) {
			return $login;
		}

		$response = array_merge(
			$response,
			$login,
			array(
				'logged_in' => true,
			)
		);

		return new WP_REST_Response( $response, 200 );
	}

	public function auth_login( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$login_rate = PanelShop_OTP_Manager::check_login_rate_limit( PanelShop_OTP_Manager::get_client_ip() );
		if ( is_wp_error( $login_rate ) ) {
			return $login_rate;
		}

		$phone         = PanelShop_OTP_Manager::normalize_phone( sanitize_text_field( $request->get_param( 'phone' ) ?? '' ) );
		$code          = preg_replace( '/\D/', '', PanelShop_OTP_Manager::normalize_digits( sanitize_text_field( $request->get_param( 'code' ) ?? '' ) ) );
		$session_token = sanitize_text_field( $request->get_param( 'session_token' ) ?? '' );

		$verified = PanelShop_Auth_Handler::ensure_verified( $phone, $code ?: null, $session_token ?: null );
		if ( is_wp_error( $verified ) ) {
			return $verified;
		}

		$user = PanelShop_OTP_Manager::find_user_by_phone( $phone );
		if ( ! $user ) {
			return new WP_Error( 'user_not_found', __( 'کاربری با این شماره پیدا نشد. لطفاً ثبت‌نام کنید.', 'panelshop' ), array( 'status' => 404 ) );
		}

		PanelShop_Auth_Handler::destroy_session( $phone );

		$redirect = $request->get_param( 'redirect_to' );
		if ( $redirect ) {
			add_filter(
				'panelshop_auth_redirect_url',
				static function () use ( $redirect ) {
					return esc_url_raw( $redirect );
				}
			);
		}

		return new WP_REST_Response( PanelShop_Auth_Handler::login_user( $user ), 200 );
	}

	public function auth_register( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$phone         = PanelShop_OTP_Manager::normalize_phone( sanitize_text_field( $request->get_param( 'phone' ) ?? '' ) );
		$code          = preg_replace( '/\D/', '', PanelShop_OTP_Manager::normalize_digits( sanitize_text_field( $request->get_param( 'code' ) ?? '' ) ) );
		$session_token = sanitize_text_field( $request->get_param( 'session_token' ) ?? '' );
		$first_name    = sanitize_text_field( $request->get_param( 'first_name' ) ?? '' );
		$last_name     = sanitize_text_field( $request->get_param( 'last_name' ) ?? '' );

		$verified = PanelShop_Auth_Handler::ensure_verified( $phone, $code ?: null, $session_token ?: null );
		if ( is_wp_error( $verified ) ) {
			return $verified;
		}

		PanelShop_Auth_Handler::destroy_session( $phone );

		$redirect = $request->get_param( 'redirect_to' );
		if ( $redirect ) {
			add_filter(
				'panelshop_auth_redirect_url',
				static function () use ( $redirect ) {
					return esc_url_raw( (string) $redirect );
				}
			);
		}

		$result = PanelShop_Auth_Handler::register_user( $phone, $first_name, $last_name );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( $result, 200 );
	}

	/**
	 * Logout URL for logged-in users.
	 */
	public function auth_logout_url( WP_REST_Request $request ): WP_REST_Response {
		$redirect = PanelShop_Auth_Handler::sanitize_redirect_url( (string) ( $request->get_param( 'redirect_to' ) ?? home_url( '/' ) ) );
		if ( '' === $redirect ) {
			$redirect = home_url( '/' );
		}

		return new WP_REST_Response(
			array(
				'url' => wp_logout_url( $redirect ),
			),
			200
		);
	}

	// ---- User ----

	public function user_overview( WP_REST_Request $request ): WP_REST_Response {
		$user_id = get_current_user_id();
		$orders  = wc_get_orders( array( 'customer_id' => $user_id, 'limit' => -1 ) );

		$total_spent      = 0;
		$active_count     = 0;
		$completed_count  = 0;
		$recent_purchases = array();

		foreach ( $orders as $order ) {
			$total_spent += (float) $order->get_total();
			$status = $order->get_status();

			if ( in_array( $status, array( 'pending', 'processing', 'on-hold' ), true ) ) {
				++$active_count;
			}
			if ( 'completed' === $status ) {
				++$completed_count;
			}
		}

		$completed_orders = wc_get_orders(
			array(
				'customer_id' => $user_id,
				'status'      => array( 'completed', 'processing' ),
				'limit'       => 8,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);

		foreach ( $completed_orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				if ( count( $recent_purchases ) >= 8 ) {
					break 2;
				}
				$product = $item->get_product();
				$recent_purchases[] = array(
					'order_id'     => $order->get_id(),
					'order_number' => $order->get_order_number(),
					'name'         => $item->get_name(),
					'image'        => $this->product_image_url( $product, 'medium' ),
					'url'          => $product ? get_permalink( $product->get_id() ) : '',
					'date'         => $order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y/m/d' ) : '',
					'price'        => (float) $item->get_total(),
				);
			}
		}

		$wishlist = get_user_meta( $user_id, 'panelshop_wishlist', true );
		$wishlist = is_array( $wishlist ) ? $wishlist : array();

		global $wpdb;
		$unread = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(n.id) FROM {$wpdb->prefix}panelshop_notifications n
				LEFT JOIN {$wpdb->prefix}panelshop_notification_reads r ON n.id = r.notification_id AND r.user_id = %d
				WHERE n.is_active = 1 AND r.id IS NULL",
				$user_id
			)
		);

		return new WP_REST_Response(
			array(
				'active_orders'    => $active_count,
				'completed_orders' => $completed_count,
				'total_spent'        => $total_spent,
				'wishlist_count'     => count( $wishlist ),
				'unread_notifications' => $unread,
				'recent_purchases'   => $recent_purchases,
				'user'               => array(
					'first_name' => get_user_meta( $user_id, 'first_name', true ),
					'last_name'  => get_user_meta( $user_id, 'last_name', true ),
					'phone'      => get_user_meta( $user_id, 'billing_phone', true ),
					'email'      => wp_get_current_user()->user_email,
				),
			),
			200
		);
	}

	public function user_orders( WP_REST_Request $request ): WP_REST_Response {
		$user_id = get_current_user_id();
		$status  = sanitize_text_field( $request->get_param( 'status' ) ?? '' );

		$args = array(
			'customer_id' => $user_id,
			'limit'       => 20,
			'orderby'     => 'date',
			'order'       => 'DESC',
		);

		if ( $status && 'all' !== $status ) {
			$args['status'] = $status;
		}

		$orders = wc_get_orders( $args );
		$data   = array();

		foreach ( $orders as $order ) {
			$items = array();
			foreach ( $order->get_items() as $item ) {
				$product = $item->get_product();
				$items[] = array(
					'name'  => $item->get_name(),
					'qty'   => $item->get_quantity(),
					'image' => $this->product_image_url( $product, 'thumbnail' ),
				);
			}

			$data[] = array(
				'id'          => $order->get_id(),
				'number'      => $order->get_order_number(),
				'status'      => $order->get_status(),
				'date'        => $order->get_date_created() ? $order->get_date_created()->format( 'Y/m/d' ) : '',
				'total'       => (float) $order->get_total(),
				'items'       => $items,
				'item_count'  => $order->get_item_count(),
				'invoice_url' => class_exists( 'PanelShop_Invoice' ) ? PanelShop_Invoice::get_url( $order ) : '',
			);
		}

		return new WP_REST_Response( array( 'orders' => $data ), 200 );
	}

	public function user_addresses_get(): WP_REST_Response {
		return new WP_REST_Response(
			array( 'addresses' => PanelShop_Checkout_Handler::get_customer_addresses() ),
			200
		);
	}

	public function user_addresses_create( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$result = PanelShop_Checkout_Handler::create_customer_address(
			get_current_user_id(),
			$this->merged_params( $request )
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true, 'address' => $result ), 201 );
	}

	public function user_addresses_update( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id     = sanitize_text_field( $request->get_param( 'id' ) ?? '' );
		$result = PanelShop_Checkout_Handler::update_customer_address(
			get_current_user_id(),
			$id,
			$this->merged_params( $request )
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public function user_addresses_delete( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id     = sanitize_text_field( $request->get_param( 'id' ) ?? '' );
		$result = PanelShop_Checkout_Handler::delete_customer_address( get_current_user_id(), $id );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response(
			array(
				'success'   => true,
				'addresses' => PanelShop_Checkout_Handler::get_customer_addresses(),
			),
			200
		);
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

	public function user_notifications( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$user_id = get_current_user_id();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT n.*, r.read_at IS NOT NULL as is_read
				FROM {$wpdb->prefix}panelshop_notifications n
				LEFT JOIN {$wpdb->prefix}panelshop_notification_reads r ON n.id = r.notification_id AND r.user_id = %d
				WHERE n.is_active = 1
				ORDER BY n.created_at DESC",
				$user_id
			)
		);

		$notifications = array();
		foreach ( $rows as $row ) {
			$notifications[] = array(
				'id'         => (int) $row->id,
				'title'      => $row->title,
				'message'    => $row->message,
				'type'       => $row->type,
				'icon'       => $row->icon ?? '',
				'icon_image' => $row->icon_image ?? '',
				'date'       => $row->created_at,
				'is_read'    => (bool) $row->is_read,
			);

			if ( ! $row->is_read ) {
				$wpdb->replace(
					$wpdb->prefix . 'panelshop_notification_reads',
					array(
						'notification_id' => $row->id,
						'user_id'         => $user_id,
						'read_at'         => current_time( 'mysql', true ),
					),
					array( '%d', '%d', '%s' )
				);
			}
		}

		return new WP_REST_Response( array( 'notifications' => $notifications ), 200 );
	}

	public function user_update_account( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$user_id = get_current_user_id();
		$user    = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return new WP_Error( 'user_not_found', 'کاربر یافت نشد.', array( 'status' => 404 ) );
		}

		$first_name = sanitize_text_field( $request->get_param( 'first_name' ) ?? '' );
		$last_name  = sanitize_text_field( $request->get_param( 'last_name' ) ?? '' );
		$email      = sanitize_email( $request->get_param( 'email' ) ?? '' );

		if ( $email && $email !== $user->user_email && email_exists( $email ) ) {
			return new WP_Error( 'email_exists', 'این ایمیل قبلاً ثبت شده است.', array( 'status' => 400 ) );
		}

		$update = array(
			'ID'           => $user_id,
			'first_name'   => $first_name,
			'last_name'    => $last_name,
			'display_name' => trim( $first_name . ' ' . $last_name ),
		);
		if ( $email ) {
			$update['user_email'] = $email;
		}

		$result = wp_update_user( $update );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$password         = (string) ( $request->get_param( 'password' ) ?? '' );
		$current_password = (string) ( $request->get_param( 'current_password' ) ?? '' );

		if ( '' !== $password ) {
			if ( strlen( $password ) < 8 ) {
				return new WP_Error( 'weak_password', 'رمز عبور جدید باید حداقل ۸ کاراکتر باشد.', array( 'status' => 400 ) );
			}

			$password_was_set = (bool) get_user_meta( $user_id, 'panelshop_password_set', true );
			if ( $password_was_set ) {
				if ( '' === $current_password || ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) {
					return new WP_Error( 'bad_current_password', 'رمز عبور فعلی اشتباه است.', array( 'status' => 403 ) );
				}
			}

			wp_set_password( $password, $user_id );
			update_user_meta( $user_id, 'panelshop_password_set', 1 );
			// Keep user logged in after password change.
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true );
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public function user_wishlist_get(): WP_REST_Response {
		$user_id  = get_current_user_id();
		$wishlist = get_user_meta( $user_id, 'panelshop_wishlist', true );
		$wishlist = is_array( $wishlist ) ? $wishlist : array();
		$products = array();

		foreach ( $wishlist as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( $product ) {
				$products[] = array(
					'id'    => $product->get_id(),
					'name'  => $product->get_name(),
					'price' => (float) $product->get_price(),
					'image' => $this->product_image_url( $product, 'thumbnail' ),
					'url'   => $product->get_permalink(),
				);
			}
		}

		return new WP_REST_Response(
			array(
				'products' => $products,
				'ids'      => array_values( array_map( 'absint', $wishlist ) ),
			),
			200
		);
	}

	public function user_wishlist_toggle( WP_REST_Request $request ): WP_REST_Response {
		$user_id    = get_current_user_id();
		$product_id = absint( $request->get_param( 'product_id' ) ?? 0 );

		$wishlist = get_user_meta( $user_id, 'panelshop_wishlist', true );
		$wishlist = is_array( $wishlist ) ? $wishlist : array();

		if ( in_array( $product_id, $wishlist, true ) ) {
			$wishlist = array_values( array_diff( $wishlist, array( $product_id ) ) );
			$added = false;
		} else {
			$wishlist[] = $product_id;
			$added = true;
		}

		update_user_meta( $user_id, 'panelshop_wishlist', $wishlist );

		return new WP_REST_Response( array( 'success' => true, 'added' => $added ), 200 );
	}

	public function user_downloads(): WP_REST_Response {
		$user_id   = get_current_user_id();
		$downloads = array();

		if ( function_exists( 'wc_get_customer_available_downloads' ) ) {
			$wc_downloads = wc_get_customer_available_downloads( $user_id );
			foreach ( $wc_downloads as $dl ) {
				$downloads[] = array(
					'name'        => $dl['download_name'] ?? '',
					'product'     => $dl['product_name'] ?? '',
					'download_url'=> $dl['download_url'] ?? '',
					'expires'     => $dl['access_expires'] ?? '',
					'downloads'   => $dl['downloads_remaining'] ?? '',
				);
			}
		}

		return new WP_REST_Response( array( 'downloads' => $downloads ), 200 );
	}

	// ---- Checkout ----

	public function checkout_get_cart(): WP_REST_Response|WP_Error {
		PanelShop_Checkout_Handler::init_session();
		$access = PanelShop_Checkout_Handler::validate_access();
		if ( is_wp_error( $access ) && 'empty_cart' !== $access->get_error_code() ) {
			// Allow loading cart UI for login prompt even when guest not allowed.
			if ( 'login_required' !== $access->get_error_code() ) {
				return $access;
			}
		}

		PanelShop_Checkout_Handler::ensure_cart();

		if ( WC()->cart->is_empty() ) {
			$checkout_settings = PanelShop_Settings::get( 'checkout' );
			return new WP_REST_Response(
				array(
					'empty'          => true,
					'items'          => array(),
					'requires_login' => empty( $checkout_settings['guest_checkout'] ) && ! is_user_logged_in(),
					'auth_url'       => PanelShop_Auth_Handler::get_checkout_login_url(),
					'shop_url'       => wc_get_page_permalink( 'shop' ) ?: home_url( '/' ),
				),
				200
			);
		}

		return new WP_REST_Response( PanelShop_Checkout_Handler::get_cart_data(), 200 );
	}

	public function checkout_update_cart( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		PanelShop_Checkout_Handler::init_session();
		PanelShop_Checkout_Handler::ensure_cart();

		$key      = sanitize_text_field( $request->get_param( 'cart_item_key' ) ?? '' );
		$quantity = absint( $request->get_param( 'quantity' ) ?? 1 );

		if ( $quantity < 1 ) {
			WC()->cart->remove_cart_item( $key );
		} else {
			WC()->cart->set_quantity( $key, $quantity );
		}

		WC()->cart->calculate_totals();

		return $this->checkout_get_cart();
	}

	public function checkout_save_step( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$payload = $this->parse_json_body( $request );
		$step    = absint( $payload['step'] ?? $request->get_param( 'step' ) ?? 1 );
		$data    = $payload['data'] ?? $request->get_param( 'data' );

		if ( ! is_array( $data ) ) {
			return new WP_REST_Response( array( 'success' => true, 'step' => $step ), 200 );
		}

		$result = PanelShop_Checkout_Handler::save_checkout_step( $step, $data );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( $result, 200 );
	}

	public function checkout_apply_coupon( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		PanelShop_Checkout_Handler::init_session();
		if ( ! WC()->cart ) {
			wc_load_cart();
		}

		$code = sanitize_text_field( $request->get_param( 'code' ) ?? '' );
		$result = WC()->cart->apply_coupon( $code );

		if ( ! $result ) {
			$notices = wc_get_notices( 'error' );
			wc_clear_notices();
			$message = ! empty( $notices ) ? $notices[0]['notice'] : 'کد تخفیف نامعتبر است.';
			return new WP_Error( 'invalid_coupon', wp_strip_all_tags( $message ), array( 'status' => 400 ) );
		}

		WC()->cart->calculate_totals();
		$cart_response = $this->checkout_get_cart();
		$data = $cart_response->get_data();
		$data['coupon_applied'] = true;
		return new WP_REST_Response( $data, 200 );
	}

	public function checkout_place_order( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		PanelShop_Checkout_Handler::init_session();
		$result = PanelShop_Checkout_Handler::place_order();

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( $result, 200 );
	}

	// ---- Admin ----

	public function admin_get_settings(): WP_REST_Response {
		return new WP_REST_Response( PanelShop_Settings::get_all(), 200 );
	}

	public function admin_save_settings( WP_REST_Request $request ): WP_REST_Response {
		$settings = $request->get_json_params();
		if ( is_array( $settings ) ) {
			PanelShop_Settings::update_all( $settings );
		}
		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public function admin_get_notifications(): WP_REST_Response {
		global $wpdb;
		$rows = $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}panelshop_notifications ORDER BY created_at DESC"
		);
		return new WP_REST_Response( array( 'notifications' => $rows ), 200 );
	}

	public function admin_save_notification( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id      = absint( $request->get_param( 'id' ) ?? 0 );
		$title      = sanitize_text_field( $request->get_param( 'title' ) ?? '' );
		$message    = sanitize_textarea_field( $request->get_param( 'message' ) ?? '' );
		$type       = sanitize_text_field( $request->get_param( 'type' ) ?? 'info' );
		$icon       = sanitize_text_field( $request->get_param( 'icon' ) ?? '' );
		$icon_image = esc_url_raw( $request->get_param( 'icon_image' ) ?? '' );
		$target     = sanitize_text_field( $request->get_param( 'target' ) ?? 'all' );
		$active     = (bool) $request->get_param( 'is_active' );

		$table = $wpdb->prefix . 'panelshop_notifications';

		if ( $id ) {
			$wpdb->update(
				$table,
				array(
					'title'      => $title,
					'message'    => $message,
					'type'       => $type,
					'icon'       => $icon,
					'icon_image' => $icon_image,
					'target'     => $target,
					'is_active'  => $active ? 1 : 0,
					'updated_at' => current_time( 'mysql', true ),
				),
				array( 'id' => $id ),
				array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$table,
				array(
					'title'      => $title,
					'message'    => $message,
					'type'       => $type,
					'icon'       => $icon,
					'icon_image' => $icon_image,
					'target'     => $target,
					'is_active'  => $active ? 1 : 0,
				),
				array( '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
			);
			$id = $wpdb->insert_id;
		}

		return new WP_REST_Response( array( 'success' => true, 'id' => $id ), 200 );
	}

	public function admin_delete_notification( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;
		$id = absint( $request->get_param( 'id' ) );
		$wpdb->delete( $wpdb->prefix . 'panelshop_notifications', array( 'id' => $id ), array( '%d' ) );
		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	public function admin_test_sms( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$phone = sanitize_text_field( $request->get_param( 'phone' ) ?? '' );
		$provider = PanelShop_OTP_Manager::get_provider();

		if ( $provider instanceof PanelShop_Melipayamak ) {
			$otp_body_id   = $provider->get_otp_body_id();
			$order_body_id = $provider->get_order_body_id();

			if ( $otp_body_id > 0 ) {
				$result = $provider->send_by_base_number( $phone, array( '12345' ), $otp_body_id );
			} elseif ( $order_body_id > 0 ) {
				$result = $provider->send_by_base_number(
					$phone,
					array( 'تست', '09120000000', 'محصول آزمایشی', '۱۰۰٬۰۰۰ تومان', 'آنلاین', 'پست', 'تهران' ),
					$order_body_id
				);
			} else {
				$result = $provider->send( $phone, 'تست پنل‌شاپ — PanelShop' );
			}
		} else {
			$result = $provider->send( $phone, __( 'PanelShop test message.', 'panelshop' ) );
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * Test Zarinpal REST connectivity from server.
	 */
	public function admin_test_zarinpal( WP_REST_Request $request ): WP_REST_Response {
		if ( ! class_exists( 'PanelShop_Zarinpal_API' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'ماژول زرین‌پال پنل‌شاپ بارگذاری نشده.',
				),
				500
			);
		}

		$results = PanelShop_Zarinpal_API::test_connectivity();

		return new WP_REST_Response(
			array(
				'success' => true,
				'results' => $results,
			),
			200
		);
	}

	/**
	 * Test SnappPay OAuth / eligible connectivity from server.
	 */
	public function admin_test_snapppay( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );
		if ( ! class_exists( 'PanelShop_SnappPay_API' ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'ماژول اسنپ‌پی پنل‌شاپ بارگذاری نشده.',
				),
				500
			);
		}

		$result = PanelShop_SnappPay_API::test_connection();

		return new WP_REST_Response(
			array(
				'success' => ! empty( $result['ok'] ),
				'message' => (string) ( $result['message'] ?? '' ),
				'ip'      => (string) ( $result['ip'] ?? '' ),
			),
			! empty( $result['ok'] ) ? 200 : 400
		);
	}
}
