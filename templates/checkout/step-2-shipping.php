<?php
/**
 * Checkout Step 2 - Shipping.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ps-checkout-step" id="ps-checkout-step-2" data-step="2" style="display:none">
	<div class="ps-checkout-layout">
		<div class="ps-checkout-main">
			<div class="ps-card">
				<h2 class="ps-card-title-icon">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
					انتخاب شیوه ارسال
				</h2>
				<div id="ps-shipping-methods" class="ps-method-options"></div>
			</div>

			<div class="ps-checkout-footer-nav">
				<button type="button" class="ps-btn ps-btn-outline" id="ps-step2-back">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
					<span class="ps-btn-text">مرحله قبل</span>
				</button>
				<button type="button" class="ps-btn ps-btn-primary" id="ps-step2-next">
					<span class="ps-btn-text">ادامه</span>
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
				</button>
			</div>
		</div>

		<div class="ps-checkout-sidebar">
			<?php PanelShop_Frontend::load_template( 'checkout/partials/order-summary', array( 'suffix' => '-2' ) ); ?>
		</div>
	</div>
</div>
