<?php
/**
 * Compact single-line price for product cards.
 *
 * @package PanelShop
 * @var array<string, mixed> $price_data
 */

defined( 'ABSPATH' ) || exit;

$on_sale      = ! empty( $price_data['on_sale'] );
$regular      = (float) ( $price_data['regular'] ?? 0 );
$sale         = (float) ( $price_data['sale'] ?? 0 );
$discount     = (int) ( $price_data['discount'] ?? 0 );
$is_variable  = ! empty( $price_data['is_variable'] );
$price_min    = (float) ( $price_data['price_min'] ?? 0 );
$price_max    = (float) ( $price_data['price_max'] ?? 0 );
$display_mode = (string) ( $price_data['display_mode'] ?? 'single' );
$is_range     = 'range' === $display_mode && $is_variable && $price_min > 0 && $price_max > $price_min;

if ( isset( $price_data['display'] ) ) {
	$display = (float) $price_data['display'];
} elseif ( $is_variable && $price_min > 0 ) {
	$display = $price_min;
} else {
	$display = $on_sale ? $sale : $regular;
}
?>
<div class="ps-product-price ps-product-price--compact" data-on-sale="<?php echo $on_sale ? '1' : '0'; ?>">
	<?php if ( $on_sale ) : ?>
		<span class="ps-price-regular"><?php echo esc_html( PanelShop_Format::format_number( $regular ) ); ?></span>
		<span class="ps-price-discount-badge"><?php echo esc_html( PanelShop_Format::format_percent( $discount ) ); ?></span>
	<?php endif; ?>
	<?php if ( $is_range ) : ?>
		<span class="ps-price-range ps-price-range--compact">
			<span class="ps-price-range-from"><?php echo esc_html( PanelShop_Format::format_number( $price_min ) ); ?></span>
			<span class="ps-price-range-sep"><?php esc_html_e( 'تا', 'panelshop' ); ?></span>
			<span class="ps-price-range-to"><?php echo esc_html( PanelShop_Format::format_number( $price_max ) ); ?></span>
		</span>
	<?php else : ?>
		<span class="ps-price-final"><?php echo esc_html( PanelShop_Format::format_number( $display ) ); ?></span>
	<?php endif; ?>
	<?php PanelShop_Frontend::load_template( 'partials/currency-unit' ); ?>
</div>
