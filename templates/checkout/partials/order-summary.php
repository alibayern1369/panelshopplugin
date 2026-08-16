<?php
/**
 * Order summary sidebar.
 *
 * @package PanelShop
 * @var string $suffix Optional ID suffix (e.g. '-2').
 */

defined( 'ABSPATH' ) || exit;

$suffix = isset( $suffix ) ? (string) $suffix : '';
?>
<div class="ps-card ps-order-summary">
	<div class="ps-summary-header">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
		خلاصه سفارش
	</div>
	<div class="ps-summary-body">
		<div class="ps-summary-items-scroll" id="ps-summary-items<?php echo esc_attr( $suffix ); ?>"></div>

		<div class="ps-coupon-form">
			<div class="ps-coupon-input-wrap">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
				<input type="text" class="ps-input ps-coupon-code-input" placeholder="کد تخفیف">
			</div>
			<button type="button" class="ps-btn ps-btn-primary ps-apply-coupon-btn">اعمال</button>
		</div>
		<div class="ps-coupon-message" style="display:none"></div>

		<div class="ps-summary-totals">
			<div class="ps-summary-row">
				<span id="ps-summary-items-label<?php echo esc_attr( $suffix ); ?>">جمع محصولات</span>
				<span id="ps-summary-subtotal<?php echo esc_attr( $suffix ); ?>">۰</span>
			</div>
			<div class="ps-summary-row">
				<span>هزینه ارسال</span>
				<span id="ps-summary-shipping<?php echo esc_attr( $suffix ); ?>">—</span>
			</div>
			<div class="ps-summary-row ps-discount" id="ps-summary-discount-row<?php echo esc_attr( $suffix ); ?>" style="display:none">
				<span>تخفیف</span>
				<span id="ps-summary-discount<?php echo esc_attr( $suffix ); ?>">۰</span>
			</div>
			<div class="ps-summary-total">
				<span>مبلغ قابل پرداخت</span>
				<span id="ps-summary-total<?php echo esc_attr( $suffix ); ?>">۰</span>
			</div>
		</div>

		<div class="ps-security-badge">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
			<p>تمامی اطلاعات شما رمزنگاری شده و محفوظ است</p>
		</div>
	</div>
</div>
