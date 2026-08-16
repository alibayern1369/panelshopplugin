<?php
/**
 * Product attributes / features for display widgets.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Attributes_Handler {

	/**
	 * Visible product attributes formatted for display.
	 *
	 * @param int                  $product_id Product ID.
	 * @param array<string, mixed> $args       exclude_colors (bool).
	 * @return array<int, array{label: string, value: string}>
	 */
	public static function get_display_attributes( int $product_id, array $args = array() ): array {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}

		$exclude_colors = ! empty( $args['exclude_colors'] );
		$items          = array();

		foreach ( $product->get_attributes() as $attribute ) {
			if ( ! $attribute->get_visible() ) {
				continue;
			}

			$name  = $attribute->get_name();
			$label = wc_attribute_label( $name, $product );
			$slug  = sanitize_title( str_replace( 'pa_', '', $name ) );

			if ( $exclude_colors && PanelShop_Product_Variations_Handler::is_color_attribute( $slug, $label ) ) {
				continue;
			}

			$value = self::format_attribute_value( $product, $attribute );
			if ( '' === trim( $value ) ) {
				continue;
			}

			$items[] = array(
				'label' => $label,
				'value' => $value,
			);
		}

		return $items;
	}

	/**
	 * @param WC_Product           $product   Product.
	 * @param WC_Product_Attribute $attribute Attribute object.
	 */
	private static function format_attribute_value( WC_Product $product, WC_Product_Attribute $attribute ): string {
		if ( $attribute->is_taxonomy() ) {
			$terms = wc_get_product_terms(
				$product->get_id(),
				$attribute->get_name(),
				array( 'fields' => 'names' )
			);

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				return '';
			}

			return implode( '، ', array_map( 'wp_strip_all_tags', $terms ) );
		}

		$options = $attribute->get_options();
		if ( ! empty( $options ) ) {
			return implode( '، ', array_map( 'wp_strip_all_tags', $options ) );
		}

		return wp_strip_all_tags( (string) $product->get_attribute( $attribute->get_name() ) );
	}
}
