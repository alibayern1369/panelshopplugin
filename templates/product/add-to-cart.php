<?php
/**
 * Product purchase box + mobile bar.
 *
 * @package PanelShop
 * @var string $add_text
 * @var string $variable_text
 * @var string $checkout_text
 * @var string $out_of_stock_text
 * @var string $mobile_add_text
 * @var string $mobile_variable_text
 */

defined( 'ABSPATH' ) || exit;

$in_cart  = $initial_qty > 0;
$group_id = $product_id;
?>
<div
	class="ps-purchase-root"
	dir="rtl"
	data-ps-product-group="<?php echo esc_attr( (string) $group_id ); ?>"
	data-ps-default-price="<?php echo PanelShop_Product::encode_price_data_attr( $price_data ); ?>"
	data-ps-text-add="<?php echo esc_attr( $add_text ); ?>"
	data-ps-text-variable="<?php echo esc_attr( $variable_text ); ?>"
	data-ps-text-checkout="<?php echo esc_attr( $checkout_text ); ?>"
	data-ps-text-out-of-stock="<?php echo esc_attr( $out_of_stock_text ); ?>"
	data-ps-text-mobile-add="<?php echo esc_attr( $mobile_add_text ); ?>"
	data-ps-text-mobile-variable="<?php echo esc_attr( $mobile_variable_text ); ?>"
>
	<div class="ps-purchase-box-wrap">
		<div class="ps-purchase-box ps-card" id="ps-purchase-box-<?php echo esc_attr( (string) $product_id ); ?>">
			<div class="ps-purchase-busy" hidden aria-hidden="true">
				<span class="ps-purchase-busy-spinner"></span>
			</div>
			<?php
			PanelShop_Frontend::load_template(
				'product/price-display',
				array( 'price_data' => $price_data )
			);
			?>

			<div
				class="panelshop-product-cart ps-product-cart"
				id="ps-product-cart-<?php echo esc_attr( (string) $product_id ); ?>"
				data-product-id="<?php echo esc_attr( (string) $active_id ); ?>"
				data-ps-product-group="<?php echo esc_attr( (string) $group_id ); ?>"
				data-checkout-url="<?php echo esc_url( $checkout_url ); ?>"
				data-variable="<?php echo $is_variable ? '1' : '0'; ?>"
			>
				<?php if ( ! $in_stock ) : ?>
					<button type="button" class="ps-btn ps-btn-outline ps-product-out-of-stock" disabled><?php echo esc_html( $out_of_stock_text ); ?></button>
				<?php else : ?>
					<div class="ps-product-cart-default"<?php echo $in_cart ? ' hidden' : ''; ?>>
						<button type="button" class="ps-btn ps-btn-primary ps-product-add-btn ps-product-btn"<?php echo $is_variable ? ' disabled' : ''; ?>>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
							<span class="ps-product-add-label"><?php echo esc_html( $is_variable ? $variable_text : $add_text ); ?></span>
						</button>
					</div>

					<div class="ps-product-cart-active"<?php echo $in_cart ? '' : ' hidden'; ?>>
						<div class="ps-product-cart-row">
							<div class="ps-qty-pill ps-product-qty-pill">
								<button type="button" class="ps-qty-btn ps-product-qty-minus" aria-label="کاهش">−</button>
								<span class="ps-product-qty-value"><?php echo esc_html( (string) $initial_qty ); ?></span>
								<button type="button" class="ps-qty-btn ps-product-qty-plus" aria-label="افزایش">+</button>
							</div>
							<a href="<?php echo esc_url( $checkout_url ); ?>" class="ps-btn ps-btn-primary ps-product-checkout-link ps-product-btn">
								<span class="ps-checkout-label"><?php echo esc_html( $checkout_text ); ?></span>
								<img
									class="ps-checkout-arrow"
									src="<?php echo esc_url( PANELSHOP_PLUGIN_URL . 'assets/images/checkout-arrow.svg' ); ?>"
									alt=""
									width="18"
									height="18"
									decoding="async"
								>
							</a>
						</div>
					</div>

					<div class="ps-product-cart-message" hidden></div>
				<?php endif; ?>
			</div>

			<div class="ps-purchase-warranty">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
				<span><?php echo esc_html( $warranty_text ); ?></span>
			</div>
		</div>
	</div>

	<div class="ps-mobile-purchase-bar" dir="rtl" data-ps-product-group="<?php echo esc_attr( (string) $group_id ); ?>" hidden>
		<div class="ps-mobile-low-stock" hidden>
			<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
			<span class="ps-mobile-low-stock-text"></span>
		</div>
		<div class="ps-mobile-cart-message" hidden></div>
		<div class="ps-mobile-purchase-row">
			<div class="ps-mobile-actions">
				<div class="ps-mobile-cart-default"<?php echo $in_cart ? ' hidden' : ''; ?>>
					<button type="button" class="ps-btn ps-btn-primary ps-product-mobile-add ps-product-btn"<?php echo ( $is_variable || ! $in_stock ) ? ' disabled' : ''; ?>>
						<span class="ps-mobile-add-label"><?php echo esc_html( $is_variable ? $mobile_variable_text : $mobile_add_text ); ?></span>
					</button>
				</div>
				<div class="ps-mobile-cart-active"<?php echo $in_cart ? '' : ' hidden'; ?>>
					<div class="ps-mobile-active-row">
						<div class="ps-qty-pill ps-mobile-qty-pill">
							<button type="button" class="ps-qty-btn ps-mobile-qty-minus" aria-label="کاهش">−</button>
							<span class="ps-mobile-qty-value"><?php echo esc_html( (string) $initial_qty ); ?></span>
							<button type="button" class="ps-qty-btn ps-mobile-qty-plus" aria-label="افزایش">+</button>
						</div>
						<a href="<?php echo esc_url( $checkout_url ); ?>" class="ps-btn ps-btn-primary ps-mobile-checkout-link ps-product-btn">
							<span class="ps-checkout-label"><?php echo esc_html( $checkout_text ); ?></span>
							<img
								class="ps-checkout-arrow"
								src="<?php echo esc_url( PANELSHOP_PLUGIN_URL . 'assets/images/checkout-arrow.svg' ); ?>"
								alt=""
								width="16"
								height="16"
								decoding="async"
							>
						</a>
					</div>
				</div>
			</div>
			<div class="ps-mobile-price-wrap">
				<?php PanelShop_Frontend::load_template( 'product/price-display', array( 'price_data' => $price_data ) ); ?>
			</div>
		</div>
	</div>
</div>
