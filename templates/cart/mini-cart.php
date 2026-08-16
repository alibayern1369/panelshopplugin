<?php
/**
 * Mini cart template.
 *
 * @package PanelShop
 *
 * @var string $position
 * @var string $checkout_url
 * @var string $cart_url
 * @var string $shop_url
 * @var string $empty_text
 * @var string $continue_text
 * @var bool   $show_badge
 * @var string $dropdown_id
 * @var string $icon_markup
 */

defined( 'ABSPATH' ) || exit;
?>
<div
	class="panelshop-mini-cart ps-mini-cart"
	dir="rtl"
	data-position="<?php echo esc_attr( $position ); ?>"
	data-show-badge="<?php echo $show_badge ? '1' : '0'; ?>"
	data-checkout-url="<?php echo esc_url( $checkout_url ); ?>"
	data-cart-url="<?php echo esc_url( $cart_url ); ?>"
	data-shop-url="<?php echo esc_url( $shop_url ); ?>"
>
	<button
		type="button"
		class="ps-mini-cart-trigger"
		aria-expanded="false"
		aria-controls="<?php echo esc_attr( $dropdown_id ); ?>"
		aria-label="سبد خرید"
	>
		<span class="ps-mini-cart-icon" aria-hidden="true">
			<?php echo $icon_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized markup ?>
		</span>
		<?php if ( $show_badge ) : ?>
			<span class="ps-mini-cart-badge" hidden aria-hidden="true">۰</span>
		<?php endif; ?>
	</button>

	<div
		id="<?php echo esc_attr( $dropdown_id ); ?>"
		class="ps-mini-cart-dropdown"
		role="region"
		aria-label="سبد خرید"
		hidden
	>
		<div class="ps-mini-cart-panel">
			<div class="ps-mini-cart-header">
				<div class="ps-mini-cart-header-text">
					<strong>سبد خرید</strong>
					<span class="ps-mini-cart-count-label"></span>
				</div>
				<button type="button" class="ps-mini-cart-close" aria-label="بستن">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
				</button>
			</div>

			<div class="ps-mini-cart-body">
				<div class="ps-mini-cart-items">
					<div class="ps-mini-cart-loading">
						<span class="ps-mini-cart-spinner"></span>
						<span>در حال بارگذاری...</span>
					</div>
				</div>

				<div class="ps-mini-cart-empty" hidden>
					<div class="ps-mini-cart-empty-icon" aria-hidden="true">
						<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25">
							<path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
							<line x1="3" y1="6" x2="21" y2="6"/>
							<path d="M16 10a4 4 0 01-8 0"/>
						</svg>
					</div>
					<p><?php echo esc_html( $empty_text ); ?></p>
					<a href="<?php echo esc_url( $shop_url ); ?>" class="ps-btn ps-btn-outline ps-mini-cart-continue">
						<?php echo esc_html( $continue_text ); ?>
					</a>
				</div>
			</div>

			<div class="ps-mini-cart-footer" hidden>
				<div class="ps-mini-cart-total-row">
					<span>جمع کل:</span>
					<strong class="ps-mini-cart-total">۰</strong>
				</div>
				<a href="<?php echo esc_url( $checkout_url ); ?>" class="ps-btn ps-btn-primary ps-btn-block ps-mini-cart-checkout">
					ادامه تسویه حساب
				</a>
			</div>
		</div>
	</div>

	<div class="ps-mini-cart-backdrop" hidden aria-hidden="true"></div>
</div>
