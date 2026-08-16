<?php
/**
 * Product gallery shortcode for single product / Elementor templates.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Gallery {

	/**
	 * Register shortcode.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_product_gallery', array( $this, 'render_gallery' ) );
	}

	/**
	 * Enqueue gallery assets.
	 */
	private function enqueue_gallery_assets( int $product_id, array $images ): void {
		PanelShop_Frontend::enqueue();

		wp_enqueue_style( 'panelshop-product-gallery' );
		wp_enqueue_script( 'panelshop-product-gallery' );
	}

	/**
	 * Render product gallery shortcode.
	 */
	public function render_gallery( array $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'product_id'     => '',
				'product_source' => 'page',
				'max_thumbs'     => '5',
			),
			$atts,
			'panelshop_product_gallery'
		);

		$product_id = PanelShop_Product::resolve_product_id( $atts );
		$product    = $product_id ? wc_get_product( $product_id ) : null;

		if ( ! $product ) {
			return '';
		}

		$max_thumbs = max( 3, min( 8, absint( $atts['max_thumbs'] ) ) );
		$images     = PanelShop_Product_Gallery_Handler::get_gallery_images( $product_id );

		$this->enqueue_gallery_assets( $product_id, $images );

		ob_start();
		PanelShop_Frontend::load_template(
			'product/gallery',
			array(
				'product_id' => $product_id,
				'images'     => $images,
				'max_thumbs' => $max_thumbs,
				'total'      => count( $images ),
			)
		);
		return ob_get_clean();
	}
}
