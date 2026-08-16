<?php
/**
 * Product card wishlist button.
 *
 * @package PanelShop
 * @var int  $product_id
 * @var bool $in_wishlist
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ps-product-card-wishlist" data-product-id="<?php echo esc_attr( (string) absint( $product_id ?? 0 ) ); ?>">
	<?php
	PanelShop_Frontend::load_template(
		'product/wishlist-button',
		array(
			'product_id'  => $product_id,
			'in_wishlist' => $in_wishlist,
		)
	);
	?>
</div>
