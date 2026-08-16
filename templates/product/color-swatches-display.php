<?php
/**
 * Product color swatches (display only).
 *
 * @package PanelShop
 * @var array<int, array{hex: string, label: string}> $visible_colors
 * @var int                                          $overflow_count
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $visible_colors ) ) {
	return;
}
?>
<div class="ps-product-colors" role="presentation" aria-hidden="true">
	<?php foreach ( $visible_colors as $color ) : ?>
		<span class="ps-color-dot" title="<?php echo esc_attr( $color['label'] ); ?>">
			<span class="ps-color-dot-inner" style="background-color:<?php echo esc_attr( $color['hex'] ); ?>"></span>
		</span>
	<?php endforeach; ?>
	<?php if ( $overflow_count > 0 ) : ?>
		<span class="ps-color-dot ps-color-dot--more">
			<span class="ps-color-dot-inner">+<?php echo esc_html( PanelShop_Format::format_number( $overflow_count ) ); ?></span>
		</span>
	<?php endif; ?>
</div>
