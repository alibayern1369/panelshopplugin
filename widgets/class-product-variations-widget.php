<?php
/**
 * Elementor Product Variations Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Variations_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_variations';
	}

	public function get_name(): string {
		return 'panelshop_product_variations';
	}

	public function get_title(): string {
		return __( 'PanelShop — Product Variations', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-product-related';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'variations', 'product', 'color', 'size', 'متغیر', 'رنگ', 'سایز' ) );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-variations' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-variations', 'panelshop-elementor' );
	}

	protected function register_content_controls(): void {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Content', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product ID (optional)', 'panelshop' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'description' => __( 'Leave empty on single product pages to use current product.', 'panelshop' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'product-variations' );
			$this->render_editor_placeholder( __( 'Product variation picker', 'panelshop' ), 'eicon-product-related' );
			$this->render_wrapper_end();
			return;
		}

		$settings = $this->get_settings_for_display();
		$atts     = $this->build_product_shortcode_atts(
			$settings,
			array( 'product_source' => 'page' )
		);

		$this->render_wrapper_start( 'product-variations' );
		$this->render_shortcode( 'panelshop_product_variations', $atts );
		$this->render_wrapper_end();
	}
}
