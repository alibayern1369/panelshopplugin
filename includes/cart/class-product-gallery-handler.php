<?php
/**
 * WooCommerce product gallery data for PanelShop gallery widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Gallery_Handler {

	/**
	 * Build normalized gallery image list for the current product.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $hero_size  Hero / slider image size.
	 * @param string $thumb_size Thumbnail size.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_gallery_images(
		int $product_id,
		string $hero_size = 'woocommerce_single',
		string $thumb_size = 'woocommerce_gallery_thumbnail'
	): array {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}

		$attachment_ids = array();
		$featured_id    = (int) $product->get_image_id();
		$gallery_ids    = array_map( 'absint', (array) $product->get_gallery_image_ids() );

		if ( $featured_id > 0 ) {
			$attachment_ids[] = $featured_id;
		}

		foreach ( $gallery_ids as $gallery_id ) {
			if ( $gallery_id > 0 && ! in_array( $gallery_id, $attachment_ids, true ) ) {
				$attachment_ids[] = $gallery_id;
			}
		}

		if ( empty( $attachment_ids ) ) {
			return array( self::placeholder_image() );
		}

		$images = array();
		foreach ( $attachment_ids as $attachment_id ) {
			$formatted = self::format_attachment( $attachment_id, $hero_size, $thumb_size );
			if ( $formatted ) {
				$images[] = $formatted;
			}
		}

		return ! empty( $images ) ? $images : array( self::placeholder_image() );
	}

	/**
	 * Format one attachment for gallery JSON / templates.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function format_attachment(
		int $attachment_id,
		string $hero_size = 'woocommerce_single',
		string $thumb_size = 'woocommerce_gallery_thumbnail'
	): ?array {
		if ( $attachment_id <= 0 ) {
			return null;
		}

		$full  = wp_get_attachment_image_src( $attachment_id, 'full' );
		$large = wp_get_attachment_image_src( $attachment_id, $hero_size );
		$thumb = wp_get_attachment_image_src( $attachment_id, $thumb_size );

		if ( ! $full || empty( $full[0] ) ) {
			return null;
		}

		$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		if ( ! is_string( $alt ) || '' === trim( $alt ) ) {
			$alt = get_the_title( $attachment_id );
		}

		return array(
			'id'     => $attachment_id,
			'full'   => (string) $full[0],
			'large'  => (string) ( $large[0] ?? $full[0] ),
			'thumb'  => (string) ( $thumb[0] ?? $large[0] ?? $full[0] ),
			'alt'    => (string) $alt,
			'width'  => (int) ( $large[1] ?? $full[1] ?? 0 ),
			'height' => (int) ( $large[2] ?? $full[2] ?? 0 ),
		);
	}

	/**
	 * Placeholder when product has no images.
	 *
	 * @return array<string, mixed>
	 */
	public static function placeholder_image(): array {
		$src = function_exists( 'wc_placeholder_img_src' )
			? wc_placeholder_img_src( 'woocommerce_single' )
			: PANELSHOP_PLUGIN_URL . 'assets/images/placeholder-product.svg';

		return array(
			'id'     => 0,
			'full'   => $src,
			'large'  => $src,
			'thumb'  => $src,
			'alt'    => __( 'تصویر محصول', 'panelshop' ),
			'width'  => 600,
			'height' => 600,
		);
	}
}
