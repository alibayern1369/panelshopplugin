<?php
/**
 * Wishlist heart button.
 *
 * @package PanelShop
 * @var int  $product_id
 * @var bool $in_wishlist
 */

defined( 'ABSPATH' ) || exit;

$product_id  = absint( $product_id ?? 0 );
$in_wishlist = ! empty( $in_wishlist );
?>
<button
	type="button"
	class="ps-wishlist-btn<?php echo $in_wishlist ? ' is-active' : ''; ?>"
	data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
	aria-pressed="<?php echo $in_wishlist ? 'true' : 'false'; ?>"
	aria-label="<?php echo esc_attr( $in_wishlist ? 'حذف از علاقه‌مندی‌ها' : 'افزودن به علاقه‌مندی‌ها' ); ?>"
>
	<span class="ps-wishlist-icon" aria-hidden="true">
		<svg class="ps-heart-outline" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true">
			<path d="M12 20.5l-1.05-.96C5.4 14.36 2 11.28 2 7.5 2 4.42 4.42 2 7.5 2c1.74 0 3.41.81 4.5 2.09C13.09 2.81 14.76 2 16.5 2 19.58 2 22 4.42 22 7.5c0 3.78-3.4 6.86-8.95 12.04L12 20.5z"/>
		</svg>
		<svg class="ps-heart-filled" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true">
			<path d="M12 20.5l-1.05-.96C5.4 14.36 2 11.28 2 7.5 2 4.42 4.42 2 7.5 2c1.74 0 3.41.81 4.5 2.09C13.09 2.81 14.76 2 16.5 2 19.58 2 22 4.42 22 7.5c0 3.78-3.4 6.86-8.95 12.04L12 20.5z"/>
		</svg>
	</span>
</button>
