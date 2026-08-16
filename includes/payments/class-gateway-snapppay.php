<?php
/**
 * Native SnappPay WooCommerce gateway (PanelShop).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

/**
 * @extends WC_Payment_Gateway
 */
class PanelShop_Gateway_SnappPay extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = PanelShop_SnappPay_API::GATEWAY_ID;
		$this->method_title       = __( 'SnappPay (PanelShop)', 'panelshop' );
		$this->method_description = __( 'Native SnappPay installment gateway — configure in PanelShop → Checkout.', 'panelshop' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->title       = PanelShop_SnappPay_API::get_gateway_title();
		$this->description = PanelShop_SnappPay_API::get_gateway_subtitle();
		$this->enabled     = PanelShop_SnappPay_API::is_enabled() ? 'yes' : 'no';

		$logo = PanelShop_SnappPay_API::get_gateway_logo();
		if ( '' !== $logo ) {
			$this->icon = $logo;
		}

		add_action(
			'woocommerce_update_options_payment_gateways_' . $this->id,
			array( $this, 'process_admin_options' )
		);
	}

	public function admin_options(): void {
		$url = admin_url( 'admin.php?page=panelshop#checkout' );
		echo '<h2>' . esc_html( $this->get_method_title() ) . '</h2>';
		echo '<p>' . esc_html__( 'تنظیمات اسنپ‌پی در پنل‌شاپ مدیریت می‌شود.', 'panelshop' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'باز کردن تنظیمات چک‌اوت پنل‌شاپ', 'panelshop' ) . '</a></p>';
	}

	public function is_available(): bool {
		if ( 'yes' !== $this->enabled ) {
			return false;
		}

		if ( ! PanelShop_SnappPay_API::has_credentials() ) {
			return false;
		}

		$amount_rial = 0;
		if ( WC()->cart && ! WC()->cart->is_empty() ) {
			$amount_rial = PanelShop_SnappPay_API::amount_to_rial( WC()->cart->get_total( 'edit' ) );
		} elseif ( ! empty( $_GET['key'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id = wc_get_order_id_by_order_key( wc_clean( wp_unslash( $_GET['key'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order    = $order_id ? wc_get_order( $order_id ) : false;
			if ( $order ) {
				$amount_rial = PanelShop_SnappPay_API::get_amount_in_rial( $order );
			}
		}

		if ( $amount_rial > 0 && ! PanelShop_SnappPay_API::is_amount_eligible( $amount_rial ) ) {
			return false;
		}

		return parent::is_available();
	}

	/**
	 * @param int $order_id Order ID.
	 * @return array<string, string>
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array(
				'result'  => 'fail',
				'message' => __( 'Invalid order.', 'panelshop' ),
			);
		}

		$result = PanelShop_SnappPay_API::start_payment( $order );
		if ( is_wp_error( $result ) ) {
			return array(
				'result'  => 'fail',
				'message' => $result->get_error_message(),
			);
		}

		return array(
			'result'   => 'success',
			'redirect' => $result['redirect'],
		);
	}
}
