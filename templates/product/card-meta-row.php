<?php
/**
 * Product card row — colors (right) + price (left), single horizontal line.
 *
 * @package PanelShop
 * @var array<string, mixed>              $price_data
 * @var array<int, array{hex: string, label: string}> $visible_colors
 * @var int                               $overflow_count
 * @var bool                              $has_colors
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ps-product-card-meta<?php echo ! $has_colors ? ' is-no-colors' : ''; ?>">
	<div class="ps-card-meta-colors">
		<?php if ( $has_colors ) : ?>
			<?php
			PanelShop_Frontend::load_template(
				'product/color-swatches-display',
				array(
					'visible_colors' => $visible_colors,
					'overflow_count' => $overflow_count,
				)
			);
			?>
		<?php endif; ?>
	</div>
	<div class="ps-card-meta-price">
		<?php
		PanelShop_Frontend::load_template(
			'product/price-display-compact',
			array( 'price_data' => $price_data )
		);
		?>
	</div>
</div>
