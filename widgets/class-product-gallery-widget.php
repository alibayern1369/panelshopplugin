<?php
/**
 * Elementor Product Gallery Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Gallery_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_gallery';
	}

	public function get_name(): string {
		return 'panelshop_product_gallery';
	}

	public function get_title(): string {
		return __( 'PanelShop — Product Gallery', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	public function get_keywords(): array {
		return array_merge(
			parent::get_keywords(),
			array( 'gallery', 'product', 'images', 'photos', 'lightbox', 'گالری', 'محصول', 'تصویر', 'عکس' )
		);
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-gallery' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-gallery', 'panelshop-elementor' );
	}

	protected function skip_appearance_controls(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_gallery_style_controls();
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
				'description' => __( 'Leave empty on single product pages to use the current product automatically.', 'panelshop' ),
			)
		);

		$this->add_control(
			'max_thumbs',
			array(
				'label'       => __( 'Max visible thumbnails', 'panelshop' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 3,
				'max'         => 8,
				'step'        => 1,
				'default'     => 5,
				'description' => __( 'When there are more images, the last slot becomes a “+X more” button.', 'panelshop' ),
			)
		);

		$this->end_controls_section();
	}

	protected function register_gallery_style_controls(): void {
		$this->start_controls_section(
			'gallery_style_section',
			array(
				'label' => __( 'Gallery', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'hero_radius',
			array(
				'label'      => __( 'Hero border radius', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 32 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-gallery-hero'   => 'border-radius: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .ps-gallery-slider' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'thumb_gap',
			array(
				'label'      => __( 'Thumbnail gap', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 4, 'max' => 24 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-gallery-thumbs' => 'gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'thumb_active_color',
			array(
				'label'     => __( 'Active thumbnail border', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ps-gallery-thumb.is-active' => 'border-color: {{VALUE}}; box-shadow: 0 0 0 1px {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$extra    = array( 'product_source' => 'page' );

		if ( isset( $settings['max_thumbs'] ) && '' !== (string) $settings['max_thumbs'] ) {
			$extra['max_thumbs'] = (string) max( 3, min( 8, absint( $settings['max_thumbs'] ) ) );
		}

		$atts = $this->build_product_shortcode_atts( $settings, $extra );

		$product_id = PanelShop_Product::resolve_product_id( $atts );
		if ( $this->is_elementor_editor() && ! $product_id ) {
			echo '<div dir="rtl">';
			$this->render_editor_placeholder( __( 'Product gallery', 'panelshop' ), 'eicon-gallery-grid' );
			echo '</div>';
			return;
		}

		$this->render_shortcode( 'panelshop_product_gallery', $atts );
	}
}
