<?php
/**
 * Order invoice (print / save as PDF).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Invoice {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'template_redirect', array( __CLASS__, 'maybe_render' ), 5 );
	}

	/**
	 * Render invoice when requested.
	 */
	public static function maybe_render(): void {
		if ( empty( $_GET['ps_invoice'] ) ) {
			return;
		}

		$order_id = absint( $_GET['order_id'] ?? 0 );
		$key      = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';

		if ( ! $order_id || ! $key ) {
			wp_die( esc_html__( 'اطلاعات فاکتور ناقص است.', 'panelshop' ), 400 );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_order_key() !== $key ) {
			wp_die( esc_html__( 'سفارش نامعتبر است.', 'panelshop' ), 403 );
		}

		if ( ! self::user_can_view( $order ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'panelshop' ), 403 );
		}

		self::render_html( $order );
		exit;
	}

	/**
	 * Invoice URL for an order.
	 */
	public static function get_url( WC_Order $order ): string {
		return add_query_arg(
			array(
				'ps_invoice' => '1',
				'order_id'   => $order->get_id(),
				'key'        => $order->get_order_key(),
			),
			home_url( '/' )
		);
	}

	/**
	 * @param WC_Order $order Order.
	 */
	private static function user_can_view( WC_Order $order ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id = get_current_user_id();
		return (int) $order->get_customer_id() === $user_id || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * @param WC_Order $order Order.
	 */
	private static function render_html( WC_Order $order ): void {
		$general = PanelShop_Settings::get( 'general' );
		$store   = $general['plugin_name'] ?? '';
		if ( '' === trim( $store ) ) {
			$store = get_bloginfo( 'name' ) ?: 'فروشگاه کامفی فیتس';
		}
		if ( stripos( $store, 'comfy' ) === false && stripos( get_bloginfo( 'name' ), 'comfy' ) !== false ) {
			$store = 'فروشگاه کامفی فیتس';
		}

		header( 'Content-Type: text/html; charset=utf-8' );

		$items = array();
		foreach ( $order->get_items() as $item ) {
			/** @var WC_Order_Item_Product $item */
			$qty   = $item->get_quantity();
			$total = (float) $item->get_total();
			$items[] = array(
				'name'       => $item->get_name(),
				'qty'        => $qty,
				'unit_price' => $qty > 0 ? $total / $qty : 0,
				'total'      => $total,
			);
		}

		$currency = $general['currency_label'] ?? 'تومان';

		include PANELSHOP_PLUGIN_DIR . 'templates/dashboard/invoice.php';
	}
}
