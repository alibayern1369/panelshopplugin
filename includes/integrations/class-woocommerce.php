<?php
/**
 * WooCommerce integration.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_WooCommerce {

	/**
	 * Initialize WooCommerce hooks.
	 */
	public function init(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateways' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_available_gateways' ), 100 );

		$integrations = PanelShop_Settings::get( 'integrations' );

		if ( ! empty( $integrations['replace_wc_checkout'] ) ) {
			add_action( 'template_redirect', array( $this, 'redirect_checkout' ) );
		} else {
			add_action( 'template_redirect', array( $this, 'redirect_checkout' ), 5 );
		}

		if ( ! empty( $integrations['replace_wc_myaccount'] ) ) {
			add_action( 'template_redirect', array( $this, 'redirect_myaccount' ) );
		}

		if ( ! empty( $integrations['disable_wc_styles'] ) ) {
			add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
		}

		add_filter( 'woocommerce_get_checkout_url', array( $this, 'filter_checkout_url_for_guests' ) );
		add_filter( 'woocommerce_get_cart_url', array( $this, 'filter_cart_url_for_guests' ) );
		add_filter( 'woocommerce_get_return_url', array( $this, 'filter_order_return_url' ), 20, 2 );
		add_filter( 'woocommerce_get_checkout_order_received_url', array( $this, 'filter_order_return_url' ), 20, 2 );

		add_action( 'template_redirect', array( $this, 'redirect_order_received' ), 6 );
		add_action( 'woocommerce_api_panelshop_zarinpal', array( $this, 'handle_zarinpal_wc_api' ) );
		add_action( 'woocommerce_api_panelshop_snapppay', array( $this, 'handle_snapppay_wc_api' ) );
		add_action( 'woocommerce_init', array( $this, 'disable_legacy_zarinpal_handlers' ), 999 );

		PanelShop_Order_SMS::register_hooks();
	}

	/**
	 * Prevent old WC Zarinpal plugins from hijacking callbacks when native gateway is active.
	 */
	public function disable_legacy_zarinpal_handlers(): void {
		if ( ! PanelShop_Zarinpal_API::is_enabled() ) {
			return;
		}

		$legacy_endpoints = array(
			'WC_ZPal',
			'wc_zpal',
			'zarinpal',
			'WC_Gateway_Zarinpal',
			'wc_gateway_zarinpal',
		);

		foreach ( $legacy_endpoints as $endpoint ) {
			remove_all_actions( 'woocommerce_api_' . $endpoint );
		}
	}

	/**
	 * @param array<int, string> $gateways Gateway class names.
	 * @return array<int, string>
	 */
	public function register_gateways( array $gateways ): array {
		if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
			return $gateways;
		}

		require_once PANELSHOP_PLUGIN_DIR . 'includes/payments/class-gateway-zarinpal.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/payments/class-gateway-snapppay.php';
		$gateways[] = 'PanelShop_Gateway_Zarinpal';
		$gateways[] = 'PanelShop_Gateway_SnappPay';
		return $gateways;
	}

	/**
	 * Hide third-party Zarinpal / SnappPay plugins when native gateways are active.
	 *
	 * @param array<string, WC_Payment_Gateway> $available Available gateways.
	 * @return array<string, WC_Payment_Gateway>
	 */
	public function filter_available_gateways( array $available ): array {
		if ( isset( $available[ PanelShop_Zarinpal_API::GATEWAY_ID ] ) ) {
			if ( ! PanelShop_Zarinpal_API::is_enabled() ) {
				unset( $available[ PanelShop_Zarinpal_API::GATEWAY_ID ] );
			} else {
				foreach ( array_keys( $available ) as $id ) {
					if ( PanelShop_Zarinpal_API::GATEWAY_ID === $id ) {
						continue;
					}
					$lower = strtolower( $id );
					if ( str_contains( $lower, 'zarin' ) || str_contains( $lower, 'zpal' ) ) {
						unset( $available[ $id ] );
					}
				}
			}
		}

		if ( isset( $available[ PanelShop_SnappPay_API::GATEWAY_ID ] ) ) {
			if ( ! PanelShop_SnappPay_API::is_enabled() || ! PanelShop_SnappPay_API::has_credentials() ) {
				unset( $available[ PanelShop_SnappPay_API::GATEWAY_ID ] );
			} else {
				// Prefer native gateway; hide official SnappPay plugin to avoid order-pay receipt redirect.
				foreach ( array_keys( $available ) as $id ) {
					if ( PanelShop_SnappPay_API::GATEWAY_ID === $id ) {
						continue;
					}
					$lower = strtolower( $id );
					if ( 'wc_gateway_snapppay' === $lower || 'snapppay' === $lower || str_contains( $lower, 'snapppay' ) ) {
						unset( $available[ $id ] );
					}
				}
			}
		}

		return $available;
	}

	/**
	 * Zarinpal return via WC API (?wc-api=panelshop_zarinpal&order_id=&key=).
	 */
	public function handle_zarinpal_wc_api(): void {
		$this->process_zarinpal_return();
	}

	/**
	 * SnappPay return via WC API (?wc-api=panelshop_snapppay&order_id=&key=).
	 */
	public function handle_snapppay_wc_api(): void {
		$this->process_snapppay_return();
	}

	/**
	 * Legacy Zarinpal return (?panelshop_zarinpal_return=1&order_id=&key=).
	 */
	public function handle_zarinpal_callback(): void {
		if ( empty( $_GET['panelshop_zarinpal_return'] ) ) {
			return;
		}

		$this->process_zarinpal_return();
	}

	/**
	 * Process Zarinpal return, verify payment, redirect to thank-you or checkout.
	 */
	private function process_zarinpal_return(): void {
		static $processed = false;
		if ( $processed ) {
			return;
		}
		$processed = true;

		if ( ! function_exists( 'WC' ) || ! WC() ) {
			return;
		}

		nocache_headers();

		if ( function_exists( 'litespeed_nocache' ) ) {
			litespeed_nocache();
		}

		if ( ! did_action( 'woocommerce_init' ) && method_exists( WC(), 'init' ) ) {
			WC()->init();
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		PanelShop_Checkout_Handler::init_session();

		$order_id = absint( $_GET['order_id'] ?? 0 );
		$key      = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';

		if ( ! $order_id || ! $key ) {
			PanelShop_Checkout_Handler::set_payment_flash_error( 'اطلاعات بازگشت از درگاه ناقص است.' );
			wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_page_url() );
			exit;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_order_key() !== $key ) {
			PanelShop_Checkout_Handler::set_payment_flash_error( 'سفارش نامعتبر است.' );
			wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_page_url() );
			exit;
		}

		$result = PanelShop_Zarinpal_API::handle_return( $order_id );
		if ( is_wp_error( $result ) ) {
			PanelShop_Checkout_Handler::set_payment_flash_error( $result->get_error_message(), $order_id );
			wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_page_url() );
			exit;
		}
	}

	/**
	 * Process SnappPay return, verify+settle, redirect to thank-you or checkout.
	 */
	private function process_snapppay_return(): void {
		static $processed = false;
		if ( $processed ) {
			return;
		}
		$processed = true;

		if ( ! function_exists( 'WC' ) || ! WC() ) {
			return;
		}

		nocache_headers();

		if ( function_exists( 'litespeed_nocache' ) ) {
			litespeed_nocache();
		}

		if ( ! did_action( 'woocommerce_init' ) && method_exists( WC(), 'init' ) ) {
			WC()->init();
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		PanelShop_Checkout_Handler::init_session();

		$order_id = absint( $_REQUEST['order_id'] ?? $_GET['wc_order'] ?? 0 );
		$key      = isset( $_REQUEST['key'] ) ? wc_clean( wp_unslash( $_REQUEST['key'] ) ) : '';

		if ( ! $order_id ) {
			PanelShop_Checkout_Handler::set_payment_flash_error( 'اطلاعات بازگشت از اسنپ‌پی ناقص است.' );
			wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_page_url() );
			exit;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			PanelShop_Checkout_Handler::set_payment_flash_error( 'سفارش نامعتبر است.' );
			wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_page_url() );
			exit;
		}

		if ( $key && $order->get_order_key() !== $key ) {
			PanelShop_Checkout_Handler::set_payment_flash_error( 'کلید سفارش نامعتبر است.' );
			wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_page_url() );
			exit;
		}

		$result = PanelShop_SnappPay_API::handle_return( $order_id );
		if ( is_wp_error( $result ) ) {
			PanelShop_Checkout_Handler::set_payment_flash_error( $result->get_error_message(), $order_id );
			wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_page_url() );
			exit;
		}
	}

	/**
	 * @param string|false $redirect_url  Canonical URL.
	 * @param string       $requested_url Requested URL.
	 * @return string|false
	 */
	public function bypass_canonical_for_zarinpal_return( $redirect_url, $requested_url ) {
		unset( $requested_url );
		if ( ! empty( $_GET['panelshop_zarinpal_return'] ) ) {
			return false;
		}
		if ( isset( $_GET['wc-api'] ) && in_array( (string) $_GET['wc-api'], array( 'panelshop_zarinpal', 'panelshop_snapppay' ), true ) ) {
			return false;
		}
		return $redirect_url;
	}

	/**
	 * Redirect WC checkout to PanelShop checkout page.
	 */
	public function redirect_checkout(): void {
		if ( ! is_checkout() ) {
			return;
		}

		if ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'order-pay' ) ) {
			return;
		}

		$checkout_page_id = get_option( 'panelshop_checkout_page_id' );
		if ( $checkout_page_id && ! is_page( $checkout_page_id ) ) {
			wp_safe_redirect( get_permalink( $checkout_page_id ) );
			exit;
		}
	}

	/**
	 * Point checkout URL to auth for guests when guest checkout is disabled.
	 */
	public function filter_checkout_url_for_guests( string $url ): string {
		if ( is_user_logged_in() || ! PanelShop_Auth_Handler::checkout_requires_login() ) {
			return $url;
		}

		return PanelShop_Auth_Handler::get_checkout_login_url();
	}

	public function filter_cart_url_for_guests( string $url ): string {
		if ( is_user_logged_in() || ! PanelShop_Auth_Handler::checkout_requires_login() ) {
			return $url;
		}

		return PanelShop_Auth_Handler::get_checkout_login_url();
	}

	public function redirect_myaccount(): void {
		if ( ! is_account_page() ) {
			return;
		}

		$dashboard_page_id = (int) get_option( 'panelshop_dashboard_page_id' );
		if ( ! $dashboard_page_id || is_page( $dashboard_page_id ) ) {
			return;
		}

		$dashboard_url = get_permalink( $dashboard_page_id );
		if ( ! $dashboard_url ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( PanelShop_Auth_Handler::get_dashboard_login_url() );
		} else {
			wp_safe_redirect( $dashboard_url );
		}
		exit;
	}

	public function redirect_order_received(): void {
		if ( ! is_checkout() || ! is_wc_endpoint_url( 'order-received' ) ) {
			return;
		}

		$thankyou_page_id = (int) get_option( 'panelshop_thankyou_page_id' );
		if ( ! $thankyou_page_id || is_page( $thankyou_page_id ) ) {
			return;
		}

		$order_id = absint( get_query_var( 'order-received' ) );
		if ( ! $order_id ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$key = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
		$url = PanelShop_Checkout_Handler::get_order_return_url( $order );
		if ( $key && $order->get_order_key() === $key ) {
			wp_safe_redirect( $url );
			exit;
		}
	}

	/**
	 * @param string   $url Return URL.
	 * @param WC_Order $order Order.
	 */
	public function filter_order_return_url( string $url, $order ): string {
		if ( ! $order instanceof WC_Order ) {
			return $url;
		}

		return PanelShop_Checkout_Handler::get_order_return_url( $order );
	}
}
