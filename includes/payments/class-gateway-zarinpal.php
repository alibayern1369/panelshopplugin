<?php
/**
 * Native Zarinpal WooCommerce gateway (PanelShop).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

/**
 * @extends WC_Payment_Gateway
 */
class PanelShop_Gateway_Zarinpal extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = PanelShop_Zarinpal_API::GATEWAY_ID;
		$this->method_title       = __( 'Zarinpal (PanelShop)', 'panelshop' );
		$this->method_description = __( 'Native Zarinpal REST v4 gateway — configure in PanelShop → Checkout.', 'panelshop' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->title       = PanelShop_Zarinpal_API::get_gateway_title();
		$this->description = PanelShop_Zarinpal_API::get_gateway_subtitle();
		$this->enabled     = PanelShop_Zarinpal_API::is_enabled() ? 'yes' : 'no';

		add_action(
			'woocommerce_update_options_payment_gateways_' . $this->id,
			array( $this, 'process_admin_options' )
		);
	}

	/**
	 * Settings are managed in PanelShop admin — hide WC gateway screen fields.
	 */
	public function admin_options(): void {
		$url = admin_url( 'admin.php?page=panelshop#checkout' );
		echo '<h2>' . esc_html( $this->get_method_title() ) . '</h2>';
		echo '<p>' . esc_html__( 'Merchant ID, sandbox, and API proxy are configured in PanelShop settings.', 'panelshop' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Open PanelShop checkout settings', 'panelshop' ) . '</a></p>';
	}

	public function is_available(): bool {
		if ( 'yes' !== $this->enabled ) {
			return false;
		}

		if ( '' === PanelShop_Zarinpal_API::get_merchant_id() ) {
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

		$result = PanelShop_Zarinpal_API::start_payment( $order );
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
