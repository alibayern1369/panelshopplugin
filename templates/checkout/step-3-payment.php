<?php
/**
 * Checkout Step 3 - Payment.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

$terms_url   = PanelShop_Legal::get_page_url( 'terms' );
$returns_url = PanelShop_Legal::get_page_url( 'returns' );
?>
<div class="ps-checkout-step" id="ps-checkout-step-3" data-step="3" style="display:none">
	<div class="ps-checkout-layout">
		<div class="ps-checkout-main">
			<div class="ps-card">
				<h2 class="ps-card-title-icon">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
					روش پرداخت
				</h2>
				<div id="ps-payment-methods" class="ps-method-options"></div>
			</div>

			<div class="ps-card">
				<h2 class="ps-card-title-icon">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
					مرور نهایی سفارش
				</h2>
				<div id="ps-order-review" class="ps-order-review"></div>
			</div>

			<label class="ps-terms-label" for="ps-terms-agree">
				<input type="checkbox" id="ps-terms-agree" class="ps-checkbox" checked>
				<span>با
					<?php if ( $terms_url ) : ?>
						<a href="<?php echo esc_url( $terms_url ); ?>" class="ps-terms-link" target="_blank" rel="noopener noreferrer"><strong>شرایط و قوانین فروشگاه</strong></a>
					<?php else : ?>
						<strong>شرایط و قوانین فروشگاه</strong>
					<?php endif; ?>
					و
					<?php if ( $returns_url ) : ?>
						<a href="<?php echo esc_url( $returns_url ); ?>" class="ps-terms-link" target="_blank" rel="noopener noreferrer"><strong>سیاست بازگشت کالا</strong></a>
					<?php else : ?>
						<strong>سیاست بازگشت کالا</strong>
					<?php endif; ?>
					موافقم</span>
			</label>

			<?php PanelShop_Frontend::load_template( 'checkout/partials/vpn-notice' ); ?>

			<div class="ps-checkout-footer-nav">
				<button type="button" class="ps-btn ps-btn-outline" id="ps-step3-back">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
					<span class="ps-btn-text">مرحله قبل</span>
				</button>
				<button type="button" class="ps-btn ps-btn-accent" id="ps-place-order">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
					<span class="ps-btn-text">پرداخت و ثبت سفارش</span>
				</button>
			</div>
		</div>

		<div class="ps-checkout-sidebar">
			<?php PanelShop_Frontend::load_template( 'checkout/partials/order-summary', array( 'suffix' => '-3' ) ); ?>
		</div>
	</div>
</div>
