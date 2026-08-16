<?php
/**
 * Compact order summary for checkout steps 2–3.
 *
 * @package PanelShop
 * @var string $suffix ID suffix, e.g. '-2' or '-3'.
 */

defined( 'ABSPATH' ) || exit;

$suffix = isset( $suffix ) ? (string) $suffix : '-2';
?>
<div class="ps-card ps-order-summary">
	<div class="ps-summary-header">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
		<?php esc_html_e( 'Order Summary', 'panelshop' ); ?>
	</div>
	<div class="ps-summary-body">
		<div class="ps-summary-items-scroll" id="ps-summary-items<?php echo esc_attr( $suffix ); ?>"></div>
		<div class="ps-summary-totals">
			<div class="ps-summary-row">
				<span><?php esc_html_e( 'Subtotal', 'panelshop' ); ?></span>
				<span id="ps-summary-subtotal<?php echo esc_attr( $suffix ); ?>">0</span>
			</div>
			<div class="ps-summary-row">
				<span><?php esc_html_e( 'Shipping', 'panelshop' ); ?></span>
				<span id="ps-summary-shipping<?php echo esc_attr( $suffix ); ?>">—</span>
			</div>
			<div class="ps-summary-total">
				<span><?php esc_html_e( 'Total', 'panelshop' ); ?></span>
				<span id="ps-summary-total<?php echo esc_attr( $suffix ); ?>">0</span>
			</div>
		</div>
	</div>
</div>
