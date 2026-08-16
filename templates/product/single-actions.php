<?php
/**
 * Single product vertical actions — wishlist + share.
 *
 * @package PanelShop
 * @var int    $product_id
 * @var bool   $in_wishlist
 * @var bool   $show_share
 * @var string $share_url
 * @var string $share_title
 */

defined( 'ABSPATH' ) || exit;

$show_share = ! isset( $show_share ) || $show_share;
?>
<div
	class="ps-product-single-actions"
	data-product-id="<?php echo esc_attr( (string) absint( $product_id ?? 0 ) ); ?>"
	<?php if ( $show_share ) : ?>
		data-share-url="<?php echo esc_url( $share_url ?? '' ); ?>"
		data-share-title="<?php echo esc_attr( $share_title ?? '' ); ?>"
	<?php endif; ?>
>
	<?php
	PanelShop_Frontend::load_template(
		'product/wishlist-button',
		array(
			'product_id'  => $product_id,
			'in_wishlist' => $in_wishlist,
		)
	);
	?>

	<?php if ( $show_share ) : ?>
		<button type="button" class="ps-share-btn" aria-label="اشتراک‌گذاری">
			<span class="ps-share-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true">
					<circle cx="18" cy="5" r="3"/>
					<circle cx="6" cy="12" r="3"/>
					<circle cx="18" cy="19" r="3"/>
					<path d="M8.59 13.51l6.83 3.98M15.41 6.51l-6.82 3.98"/>
				</svg>
			</span>
		</button>
	<?php endif; ?>
</div>
