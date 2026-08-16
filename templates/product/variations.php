<?php
/**
 * Product variation picker.
 *
 * @package PanelShop
 * @var int                  $product_id
 * @var array<string, mixed> $variation_data
 */

defined( 'ABSPATH' ) || exit;
?>
<div
	class="panelshop-product-variations ps-product-variations"
	data-ps-product-group="<?php echo esc_attr( (string) $product_id ); ?>"
	dir="rtl"
>
	<?php foreach ( $variation_data['attributes'] as $attribute ) : ?>
		<div class="ps-variation-group" data-attribute="<?php echo esc_attr( $attribute['name'] ); ?>" data-type="<?php echo esc_attr( $attribute['type'] ); ?>">
			<div class="ps-variation-head">
				<span class="ps-variation-label"><?php echo esc_html( $attribute['label'] ); ?>:</span>
				<span class="ps-variation-selected">
					<?php if ( 'color' === $attribute['type'] ) : ?>
						<span class="ps-variation-selected-dot" hidden></span>
					<?php endif; ?>
					<span class="ps-variation-selected-text"><?php echo count( $attribute['options'] ) > 1 ? esc_html__( 'انتخاب کنید', 'panelshop' ) : '—'; ?></span>
				</span>
			</div>
			<div class="ps-variation-options<?php echo 'color' === $attribute['type'] ? ' is-color' : ' is-box'; ?>">
				<?php foreach ( $attribute['options'] as $option ) : ?>
					<?php if ( 'color' === $attribute['type'] ) : ?>
						<button
							type="button"
							class="ps-color-swatch"
							data-value="<?php echo esc_attr( $option['value'] ); ?>"
							data-label="<?php echo esc_attr( $option['label'] ); ?>"
							data-hex="<?php echo esc_attr( $option['hex'] ?? '#e2e8f0' ); ?>"
							title="<?php echo esc_attr( $option['label'] ); ?>"
							aria-label="<?php echo esc_attr( $option['label'] ); ?>"
						>
							<span class="ps-color-swatch-inner" style="background-color:<?php echo esc_attr( $option['hex'] ?? '#e2e8f0' ); ?>"></span>
							<span class="ps-color-swatch-check" aria-hidden="true">
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
							</span>
						</button>
					<?php else : ?>
						<button
							type="button"
							class="ps-box-option"
							data-value="<?php echo esc_attr( $option['value'] ); ?>"
							data-label="<?php echo esc_attr( $option['label'] ); ?>"
						>
							<span class="ps-box-option-text"><?php echo esc_html( $option['label'] ); ?></span>
							<span class="ps-box-option-check" aria-hidden="true">
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
							</span>
						</button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>
</div>
