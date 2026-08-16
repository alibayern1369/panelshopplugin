<?php
/**
 * Price display partial.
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
<div class="ps-product-price" data-on-sale="<?php echo $on_sale ? '1' : '0'; ?>" dir="rtl">
	<div class="ps-price-row ps-price-row--meta<?php echo ! $on_sale ? ' is-placeholder' : ''; ?>"<?php echo ! $on_sale ? ' aria-hidden="true"' : ''; ?>>
		<span class="ps-price-regular"><?php echo esc_html( PanelShop_Format::format_number( $on_sale ? $regular : 0 ) ); ?></span>
		<span class="ps-price-discount-badge"><?php echo esc_html( $on_sale ? PanelShop_Format::format_percent( $discount ) : '۰٪' ); ?></span>
	</div>
	<div class="ps-price-row ps-price-row--main">
		<?php if ( $is_range ) : ?>
			<span class="ps-price-range">
				<span class="ps-price-range-from"><?php echo esc_html( PanelShop_Format::format_number( $price_min ) ); ?></span>
				<span class="ps-price-range-sep"><?php esc_html_e( 'تا', 'panelshop' ); ?></span>
				<span class="ps-price-range-to"><?php echo esc_html( PanelShop_Format::format_number( $price_max ) ); ?></span>
			</span>
		<?php else : ?>
			<span class="ps-price-final"><?php echo esc_html( PanelShop_Format::format_number( $display ) ); ?></span>
		<?php endif; ?>
		<?php PanelShop_Frontend::load_template( 'partials/currency-unit' ); ?>
	</div>
</div>
