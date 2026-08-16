<?php
/**
 * Authentication handler — shortcodes & WooCommerce login integration.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Auth {

	/**
	 * Register hooks and shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_auth', array( $this, 'render_auth' ) );
		add_action( 'template_redirect', array( $this, 'maybe_redirect_logged_in' ), 3 );

		$auth_settings = PanelShop_Settings::get( 'auth' );
		if ( ! empty( $auth_settings['otp_login_only'] ) ) {
			add_action( 'template_redirect', array( $this, 'redirect_wc_login' ), 5 );
			add_filter( 'woocommerce_enable_myaccount_registration', '__return_false' );
			add_filter( 'pre_option_woocommerce_enable_signup_and_login_from_checkout', array( $this, 'disable_checkout_login' ) );
		}

		$security = PanelShop_Settings::get( 'security' );
		if ( ! empty( $security['hide_wp_login'] ) ) {
			add_action( 'login_init', array( $this, 'maybe_redirect_wp_login' ), 1 );
		}
	}

	/**
	 * Redirect public wp-login.php to PanelShop auth (admins can use ?panelshop_admin=1).
	 */
	public function maybe_redirect_wp_login(): void {
		if ( is_user_logged_in() ) {
			return;
		}

		// Allow admin bookmark / recovery / password reset.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['panelshop_admin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( in_array( $action, array( 'logout', 'lostpassword', 'rp', 'resetpass', 'confirmaction' ), true ) ) {
			return;
		}

		// Allow credential POST (admin login after opening with ?panelshop_admin=1).
		if ( 'POST' === strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			return;
		}

		wp_safe_redirect( PanelShop_Auth_Handler::get_auth_page_url() );
		exit;
	}

	/**
	 * Disable checkout login when OTP-only.
	 *
	 * @param mixed $value Option value.
	 */
	public function disable_checkout_login( $value ) {
		return 'no';
	}

	/**
	 * Redirect WooCommerce login/register to PanelShop auth page.
	 */
	public function redirect_wc_login(): void {
		if ( is_user_logged_in() || ! function_exists( 'is_account_page' ) ) {
			return;
		}

		if ( ! is_account_page() ) {
			return;
		}

		if ( is_wc_endpoint_url( 'lost-password' ) || is_wc_endpoint_url( 'reset-password' ) ) {
			return;
		}

		$auth_page_id = get_option( 'panelshop_auth_page_id' );
		if ( ! $auth_page_id || is_page( $auth_page_id ) ) {
			return;
		}

		$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$url = get_permalink( $auth_page_id );
		if ( $redirect_to ) {
			$url = add_query_arg( 'redirect_to', rawurlencode( $redirect_to ), $url );
		}

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Redirect logged-in users away from auth page (e.g. after login).
	 */
	public function maybe_redirect_logged_in(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$auth_page_id = (int) get_option( 'panelshop_auth_page_id' );
		if ( ! $auth_page_id || ! is_page( $auth_page_id ) ) {
			return;
		}

		$redirect = PanelShop_Auth_Handler::get_redirect_url();

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Render auth form shortcode.
	 *
	 * @param array<string, string> $atts Attributes.
	 */
	public function render_auth( array $atts = array() ): string {
		$atts = shortcode_atts(
			array( 'redirect_to' => '' ),
			$atts,
			'panelshop_auth'
		);

		if ( ! empty( $atts['redirect_to'] ) ) {
			add_filter(
				'panelshop_js_data',
				static function ( array $data ) use ( $atts ) {
					$data['redirectTo'] = esc_url_raw( $atts['redirect_to'] );
					return $data;
				}
			);
		}

		if ( is_user_logged_in() ) {
			return '';
		}

		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-auth',
			PANELSHOP_PLUGIN_URL . 'assets/css/auth.css',
			array( 'panelshop-frontend', 'panelshop-prototype-ui' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_script(
			'panelshop-auth',
			PANELSHOP_PLUGIN_URL . 'assets/js/auth.js',
			array( 'panelshop-frontend', 'panelshop-otp' ),
			PANELSHOP_VERSION,
			true
		);

		wp_enqueue_script(
			'panelshop-otp',
			PANELSHOP_PLUGIN_URL . 'assets/js/otp.js',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION,
			true
		);

		if ( PanelShop_Recaptcha::is_enabled() ) {
			$site_key = PanelShop_Recaptcha::get_site_key();
			wp_enqueue_script(
				'google-recaptcha-v3',
				'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $site_key ),
				array(),
				null,
				true
			);
		}

		ob_start();
		PanelShop_Frontend::load_template( 'auth/auth-form' );
		return ob_get_clean();
	}
}
