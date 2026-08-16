<?php
/**
 * Product attributes card grid (no section title).
 *
 * @package PanelShop
 * @var array<int, array{label: string, value: string}> $attributes
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $attributes ) ) {
	return;
}
?>
<div class="ps-product-attributes" role="list">
	<?php foreach ( $attributes as $attribute ) : ?>
		<div class="ps-attr-card" role="listitem">
			<span class="ps-attr-label"><?php echo esc_html( $attribute['label'] ); ?></span>
			<span class="ps-attr-value"><?php echo esc_html( $attribute['value'] ); ?></span>
		</div>
	<?php endforeach; ?>
</div>
