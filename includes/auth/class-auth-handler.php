<?php
/**
 * Authentication handler — login, register, WC sync.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Auth_Handler {

	const SESSION_TTL = 600;

	/**
	 * Create verified OTP session token.
	 */
	public static function create_session( string $phone, string $type = 'login' ): string {
		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );
		$token = wp_generate_password( 32, false );

		set_transient(
			self::session_key( $phone ),
			array(
				'token_hash' => wp_hash_password( $token ),
				'phone'      => $phone,
				'type'       => $type,
				'created'    => time(),
			),
			self::SESSION_TTL
		);

		return $token;
	}

	/**
	 * Validate session token for phone.
	 */
	public static function validate_session( string $phone, string $token ): bool {
		$phone   = PanelShop_OTP_Manager::normalize_phone( $phone );
		$session = get_transient( self::session_key( $phone ) );

		if ( ! is_array( $session ) || empty( $session['token_hash'] ) ) {
			return false;
		}

		return wp_check_password( $token, $session['token_hash'] );
	}

	/**
	 * Destroy session after use.
	 */
	public static function destroy_session( string $phone ): void {
		delete_transient( self::session_key( PanelShop_OTP_Manager::normalize_phone( $phone ) ) );
	}

	/**
	 * Session transient key.
	 */
	private static function session_key( string $phone ): string {
		return 'panelshop_auth_' . md5( PanelShop_OTP_Manager::normalize_phone( $phone ) );
	}

	/**
	 * Ensure OTP was verified via code or session token.
	 *
	 * @return true|WP_Error
	 */
	public static function ensure_verified( string $phone, ?string $code = null, ?string $session_token = null ) {
		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );

		if ( $session_token && self::validate_session( $phone, $session_token ) ) {
			return true;
		}

		if ( $code ) {
			$verify = PanelShop_OTP_Manager::verify( $phone, $code );
			if ( is_wp_error( $verify ) ) {
				return $verify;
			}
			return true;
		}

		return new WP_Error( 'not_verified', __( 'OTP verification required.', 'panelshop' ), array( 'status' => 403 ) );
	}

	/**
	 * Log in user and return response data.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function login_user( WP_User $user, bool $remember = true ): array|WP_Error {
		wp_clear_auth_cookie();
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember );
		do_action( 'wp_login', $user->user_login, $user );

		update_user_meta( $user->ID, 'panelshop_last_login', current_time( 'mysql' ) );

		PanelShop_Checkout_Handler::remember_user_in_session( $user->ID );

		return array(
			'success'  => true,
			'user_id'  => $user->ID,
			'redirect' => self::get_redirect_url(),
			'user'     => self::format_user( $user ),
		);
	}

	/**
	 * Register new customer.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function register_user( string $phone, string $first_name, string $last_name ): array|WP_Error {
		$phone      = PanelShop_OTP_Manager::normalize_phone( $phone );
		$first_name = sanitize_text_field( $first_name );
		$last_name  = sanitize_text_field( $last_name );

		if ( empty( $first_name ) || empty( $last_name ) ) {
			return new WP_Error( 'missing_name', __( 'First and last name are required.', 'panelshop' ), array( 'status' => 400 ) );
		}

		$existing = PanelShop_OTP_Manager::find_user_by_phone( $phone );
		if ( $existing ) {
			return self::login_user( $existing );
		}

		$auth_settings = PanelShop_Settings::get( 'auth' );
		if ( empty( $auth_settings['auto_register'] ) ) {
			return new WP_Error( 'register_disabled', __( 'Registration is disabled.', 'panelshop' ), array( 'status' => 403 ) );
		}

		$username = self::generate_username( $phone );
		$email    = self::generate_email( $phone, $username );

		$user_id = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => wp_generate_password( 20, true, true ),
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => trim( $first_name . ' ' . $last_name ),
				'role'         => 'customer',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		self::sync_customer_meta( (int) $user_id, $phone, $first_name, $last_name );

		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return new WP_Error( 'register_failed', __( 'Registration failed.', 'panelshop' ), array( 'status' => 500 ) );
		}

		do_action( 'panelshop_user_registered', $user_id, $phone );

		return self::login_user( $user );
	}

	/**
	 * Sync WooCommerce customer billing data.
	 */
	public static function sync_customer_meta( int $user_id, string $phone, string $first_name = '', string $last_name = '' ): void {
		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );

		update_user_meta( $user_id, 'panelshop_phone', $phone );
		update_user_meta( $user_id, 'billing_phone', $phone );

		if ( $first_name ) {
			update_user_meta( $user_id, 'billing_first_name', $first_name );
		}
		if ( $last_name ) {
			update_user_meta( $user_id, 'billing_last_name', $last_name );
		}

		if ( class_exists( 'WC_Customer' ) ) {
			$customer = new WC_Customer( $user_id );
			$customer->set_billing_phone( $phone );
			if ( $first_name ) {
				$customer->set_billing_first_name( $first_name );
				$customer->set_shipping_first_name( $first_name );
			}
			if ( $last_name ) {
				$customer->set_billing_last_name( $last_name );
				$customer->set_shipping_last_name( $last_name );
			}
			$customer->save();
		}
	}

	/**
	 * Generate unique username from phone.
	 */
	public static function generate_username( string $phone ): string {
		$base     = 'ps_' . substr( PanelShop_OTP_Manager::normalize_phone( $phone ), -8 );
		$username = $base;
		$suffix   = 1;

		while ( username_exists( $username ) ) {
			$username = $base . '_' . $suffix;
			++$suffix;
		}

		return $username;
	}

	/**
	 * Generate placeholder email for phone-only accounts.
	 */
	public static function generate_email( string $phone, string $username ): string {
		$phone_digits = preg_replace( '/\D/', '', PanelShop_OTP_Manager::normalize_phone( $phone ) );
		$email        = $phone_digits . '@no-reply.' . wp_parse_url( home_url(), PHP_URL_HOST );

		if ( email_exists( $email ) ) {
			$email = $username . '@no-reply.' . wp_parse_url( home_url(), PHP_URL_HOST );
		}

		return sanitize_email( $email );
	}

	/**
	 * Redirect URL after login/register.
	 *
	 * @param string|null $explicit Explicit redirect from API/client.
	 */
	public static function get_redirect_url( ?string $explicit = null ): string {
		if ( $explicit ) {
			$sanitized = self::sanitize_redirect_url( $explicit );
			if ( '' !== $sanitized ) {
				return $sanitized;
			}
		}

		if ( ! empty( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$sanitized = self::sanitize_redirect_url( wp_unslash( $_GET['redirect_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $sanitized ) {
				return $sanitized;
			}
		}

		if ( ! empty( $_GET['panelshop_auth_intent'] ) && 'checkout' === sanitize_key( wp_unslash( $_GET['panelshop_auth_intent'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return self::get_checkout_page_url();
		}

		$filtered = apply_filters( 'panelshop_auth_redirect_url', null );
		if ( $filtered ) {
			return self::sanitize_redirect_url( (string) $filtered ) ?: esc_url_raw( (string) $filtered );
		}

		$auth_settings = PanelShop_Settings::get( 'auth' );

		if ( ! empty( $auth_settings['redirect_url'] ) ) {
			return esc_url_raw( $auth_settings['redirect_url'] );
		}

		$dashboard_id = get_option( 'panelshop_dashboard_page_id' );
		if ( $dashboard_id ) {
			return get_permalink( $dashboard_id );
		}

		return wc_get_page_permalink( 'myaccount' );
	}

	/**
	 * Allow redirects only to this site.
	 */
	public static function sanitize_redirect_url( string $url ): string {
		$url = esc_url_raw( trim( $url ) );
		if ( '' === $url ) {
			return '';
		}

		$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$target    = wp_parse_url( $url, PHP_URL_HOST );

		if ( is_string( $home_host ) && is_string( $target ) && $home_host !== $target ) {
			return '';
		}

		return $url;
	}

	/**
	 * Whether URL belongs to PanelShop checkout page.
	 */
	public static function is_checkout_redirect_url( string $url ): bool {
		$url = self::sanitize_redirect_url( $url );
		if ( '' === $url ) {
			return false;
		}

		$checkout_id = (int) get_option( 'panelshop_checkout_page_id' );
		if ( $checkout_id && (int) url_to_postid( $url ) === $checkout_id ) {
			return true;
		}

		$checkout_url = self::get_checkout_page_url();
		return '' !== $checkout_url && untrailingslashit( $url ) === untrailingslashit( $checkout_url );
	}

	/**
	 * Auth page URL.
	 */
	public static function get_auth_page_url(): string {
		$page_id = get_option( 'panelshop_auth_page_id' );
		return $page_id ? get_permalink( $page_id ) : home_url( '/login/' );
	}

	/**
	 * Whether checkout requires a logged-in user.
	 */
	public static function checkout_requires_login(): bool {
		$settings = PanelShop_Settings::get( 'checkout' );
		return empty( $settings['guest_checkout'] );
	}

	/**
	 * Checkout page URL (PanelShop page or WC fallback).
	 */
	public static function get_checkout_page_url(): string {
		$page_id = get_option( 'panelshop_checkout_page_id' );
		if ( $page_id ) {
			return get_permalink( $page_id );
		}
		return function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' );
	}

	/**
	 * Auth URL with post-login redirect.
	 *
	 * @param string $redirect_to Target URL after login.
	 * @param string $intent      Optional intent: checkout | dashboard.
	 */
	public static function get_login_url( string $redirect_to = '', string $intent = '' ): string {
		$url = self::get_auth_page_url();
		if ( $redirect_to ) {
			$url = add_query_arg( 'redirect_to', $redirect_to, $url );
		}
		if ( $intent ) {
			$url = add_query_arg( 'panelshop_auth_intent', sanitize_key( $intent ), $url );
		}
		return $url;
	}

	/**
	 * Login URL that returns guest shoppers to checkout after auth.
	 */
	public static function get_checkout_login_url(): string {
		return self::get_login_url( self::get_checkout_page_url(), 'checkout' );
	}

	/**
	 * Login URL that returns users to the dashboard after auth.
	 */
	public static function get_dashboard_login_url(): string {
		$dashboard_id = get_option( 'panelshop_dashboard_page_id' );
		$dashboard    = $dashboard_id ? get_permalink( $dashboard_id ) : wc_get_page_permalink( 'myaccount' );

		return self::get_login_url( is_string( $dashboard ) ? $dashboard : home_url( '/' ), 'dashboard' );
	}

	/**
	 * Format user for API response.
	 *
	 * @return array<string, mixed>
	 */
	public static function format_user( WP_User $user ): array {
		return array(
			'id'         => $user->ID,
			'first_name' => $user->first_name,
			'last_name'  => $user->last_name,
			'phone'      => get_user_meta( $user->ID, 'billing_phone', true ),
			'email'      => $user->user_email,
		);
	}
}
