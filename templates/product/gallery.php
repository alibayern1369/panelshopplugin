<?php
/**
 * Product gallery — desktop hero + thumbs, mobile slider, lightbox shell.
 *
 * @package PanelShop
 * @var int                   $product_id
 * @var array<int, array>     $images
 * @var int                   $max_thumbs
 * @var int                   $total
 */

defined( 'ABSPATH' ) || exit;

$first       = $images[0] ?? PanelShop_Product_Gallery_Handler::placeholder_image();
$has_multi   = $total > 1;
$images_json = wp_json_encode( $images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
?>
<div
	class="panelshop-product-gallery ps-product-gallery"
	dir="rtl"
	data-ps-product-group="<?php echo esc_attr( (string) $product_id ); ?>"
	data-ps-max-thumbs="<?php echo esc_attr( (string) $max_thumbs ); ?>"
	data-ps-gallery-images="<?php echo esc_attr( (string) $images_json ); ?>"
>
	<div class="ps-gallery-desktop" aria-hidden="false">
		<button
			type="button"
			class="ps-gallery-hero"
			data-ps-gallery-open="0"
			aria-label="<?php esc_attr_e( 'مشاهده گالری کامل', 'panelshop' ); ?>"
		>
			<img
				class="ps-gallery-hero-img"
				src="<?php echo esc_url( $first['large'] ); ?>"
				alt="<?php echo esc_attr( $first['alt'] ); ?>"
				width="<?php echo esc_attr( (string) ( $first['width'] ?: 800 ) ); ?>"
				height="<?php echo esc_attr( (string) ( $first['height'] ?: 800 ) ); ?>"
				loading="eager"
				decoding="async"
			>
			<span class="ps-gallery-hero-overlay" aria-hidden="true">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
			</span>
		</button>

		<?php if ( $has_multi ) : ?>
			<div class="ps-gallery-thumbs" role="tablist" aria-label="<?php esc_attr_e( 'تصاویر محصول', 'panelshop' ); ?>"></div>
		<?php endif; ?>
	</div>

	<div class="ps-gallery-mobile">
		<div class="ps-gallery-slider" aria-roledescription="carousel">
			<div class="ps-gallery-slider-track"></div>
		</div>
		<?php if ( $has_multi ) : ?>
			<div class="ps-gallery-mobile-meta">
				<span class="ps-gallery-mobile-counter" aria-live="polite"><?php echo esc_html( sprintf( __( '%1$s از %2$s', 'panelshop' ), '1', (string) $total ) ); ?></span>
				<button type="button" class="ps-gallery-open-full ps-btn ps-btn-outline">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
					<span><?php esc_html_e( 'باز کردن گالری', 'panelshop' ); ?></span>
				</button>
			</div>
		<?php endif; ?>
	</div>
</div>
