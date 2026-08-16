<?php
/**
 * Checkout handler — shortcodes.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Checkout {

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_checkout', array( $this, 'render_checkout' ) );
		add_shortcode( 'panelshop_thank_you', array( $this, 'render_thank_you' ) );
	}

	/**
	 * Redirect guests to auth before checkout/cart pages render.
	 */
	public function maybe_require_login(): void {
		if ( is_user_logged_in() || ! PanelShop_Auth_Handler::checkout_requires_login() ) {
			return;
		}

		$checkout_page_id = (int) get_option( 'panelshop_checkout_page_id' );
		$cart_page_id     = (int) get_option( 'panelshop_cart_page_id' );

		$on_checkout = $checkout_page_id && is_page( $checkout_page_id );
		$on_cart     = $cart_page_id && is_page( $cart_page_id );

		if ( ! $on_checkout && ! $on_cart ) {
			return;
		}

		$redirect_to = PanelShop_Auth_Handler::get_checkout_page_url();
		wp_safe_redirect( PanelShop_Auth_Handler::get_checkout_login_url() );
		exit;
	}

	/**
	 * Render checkout shortcode.
	 */
	public function render_checkout( array $atts = array() ): string {
		PanelShop_Checkout_Handler::ensure_cart();

		if ( PanelShop_Auth_Handler::checkout_requires_login() && ! is_user_logged_in() ) {
			$login_url = PanelShop_Auth_Handler::get_checkout_login_url();
			return '<div class="panelshop-checkout ps-page-shell" dir="rtl" style="text-align:center;padding:48px">'
				. '<p style="margin:0 0 16px;color:#64748b">برای تکمیل خرید لطفاً وارد حساب کاربری شوید.</p>'
				. '<a href="' . esc_url( $login_url ) . '" class="ps-btn ps-btn-primary">ورود / ثبت‌نام</a>'
				. '</div>';
		}

		if ( WC()->cart->is_empty() ) {
			$shop = wc_get_page_permalink( 'shop' ) ?: home_url( '/' );
			return '<div id="panelshop-checkout" class="panelshop-checkout panelshop-checkout-empty ps-page-shell" dir="rtl">'
				. '<div class="ps-card" style="text-align:center;padding:48px;max-width:420px;margin:0 auto">'
				. '<div class="ps-empty-state-icon"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg></div>'
				. '<h2 style="font-size:20px;font-weight:800;margin:0 0 8px">سبد خرید خالی است</h2>'
				. '<p style="color:#94a3b8;margin:0 0 24px;font-size:14px">محصولی برای خرید انتخاب نشده است</p>'
				. '<a href="' . esc_url( $shop ) . '" class="ps-btn ps-btn-primary">بازگشت به فروشگاه</a>'
				. '</div></div>';
		}

		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-checkout',
			PANELSHOP_PLUGIN_URL . 'assets/css/checkout.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		$checkout_settings = PanelShop_Settings::get( 'checkout' );
		$icon_size         = max( 32, min( 96, (int) ( $checkout_settings['method_icon_size'] ?? 52 ) ) );
		$icon_radius       = max( 0, min( 50, (int) ( $checkout_settings['method_icon_radius'] ?? 10 ) ) );
		wp_add_inline_style(
			'panelshop-checkout',
			':root{--ps-method-icon-size:' . $icon_size . 'px;--ps-method-icon-radius:' . $icon_radius . 'px;}'
		);

		wp_enqueue_script(
			'panelshop-checkout',
			PANELSHOP_PLUGIN_URL . 'assets/js/checkout.js',
			array( 'panelshop-frontend', 'panelshop-addresses' ),
			PANELSHOP_VERSION,
			true
		);

		$provinces = PanelShop_Checkout_Handler::get_iran_provinces();

		wp_localize_script(
			'panelshop-checkout',
			'panelshopCheckout',
			array(
				'initialCart'  => PanelShop_Checkout_Handler::get_cart_data(),
				'isLoggedIn'   => is_user_logged_in(),
				'provinces'    => $provinces,
				'paymentError' => PanelShop_Checkout_Handler::consume_payment_flash_error(),
			)
		);

		ob_start();
		echo '<div id="panelshop-checkout" class="panelshop-checkout ps-page-shell" dir="rtl">';
		echo '<div class="ps-checkout-container">';
		PanelShop_Frontend::load_template( 'checkout/partials/checkout-header' );
		PanelShop_Frontend::load_template( 'checkout/partials/stepper' );
		PanelShop_Frontend::load_template( 'checkout/step-1-info', array( 'provinces' => $provinces ) );
		PanelShop_Frontend::load_template( 'checkout/step-2-shipping' );
		PanelShop_Frontend::load_template( 'checkout/step-3-payment' );
		PanelShop_Frontend::load_template( 'checkout/partials/address-modal', array( 'provinces' => $provinces ) );
		echo '</div></div>';
		return ob_get_clean();
	}

	/**
	 * Render thank you page.
	 */
	public function render_thank_you( array $atts = array() ): string {
		$order_id = 0;
		$key      = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';

		if ( isset( $_GET['order_id'] ) ) {
			$order_id = absint( $_GET['order_id'] );
		} elseif ( WC()->session ) {
			$order_id = absint( WC()->session->get( 'panelshop_last_order_id' ) );
		}

		$order = $order_id ? wc_get_order( $order_id ) : null;

		if ( $order && $key && $order->get_order_key() !== $key ) {
			$order = null;
		}

		if ( $order && is_user_logged_in() && (int) $order->get_customer_id() > 0 && (int) $order->get_customer_id() !== get_current_user_id() && ! current_user_can( 'manage_woocommerce' ) ) {
			$order = null;
		}

		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-thank-you',
			PANELSHOP_PLUGIN_URL . 'assets/css/thank-you.css',
			array( 'panelshop-frontend', 'panelshop-prototype-ui' ),
			PANELSHOP_VERSION
		);

		ob_start();
		PanelShop_Frontend::load_template( 'checkout/thank-you', array( 'order' => $order ) );
		return ob_get_clean();
	}
}
