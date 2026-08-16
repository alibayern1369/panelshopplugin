<?php
/**
 * Elementor Product Price Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Price_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_price';
	}

	public function get_name(): string {
		return 'panelshop_product_price';
	}

	public function get_title(): string {
		return __( 'PanelShop — Product Price', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-product-price';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'price', 'product', 'loop', 'card', 'قیمت', 'محصول', 'تخفیف', 'لوپ', 'کارت' ) );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-purchase', 'panelshop-product-price', 'panelshop-elementor' );
	}

	protected function skip_appearance_controls(): bool {
		return true;
	}

	protected function uses_compact_elementor_shell(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_price_typography_controls();
		$this->register_content_align_controls();
	}

	protected function register_content_align_controls(): void {
		$this->start_controls_section(
			'align_section',
			array(
				'label' => __( 'Content alignment', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'content_align',
			array(
				'label'                => __( 'Align', 'panelshop' ),
				'type'                 => \Elementor\Controls_Manager::CHOOSE,
				'options'              => array(
					'right'  => array(
						'title' => __( 'Right', 'panelshop' ),
						'icon'  => 'eicon-text-align-right',
					),
					'center' => array(
						'title' => __( 'Center', 'panelshop' ),
						'icon'  => 'eicon-text-align-center',
					),
					'left'   => array(
						'title' => __( 'Left', 'panelshop' ),
						'icon'  => 'eicon-text-align-left',
					),
				),
				'default'              => 'right',
				'selectors_dictionary' => array(
					'right'  => 'flex-start',
					'center' => 'center',
					'left'   => 'flex-end',
				),
				'selectors'            => array(
					'{{WRAPPER}} .panelshop-product-price-wrap' => 'align-items: {{VALUE}};',
					'{{WRAPPER}} .ps-price-row--meta'           => 'justify-content: {{VALUE}};',
					'{{WRAPPER}} .ps-price-row--main'           => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_content_controls(): void {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Content', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->register_product_source_controls( 'auto' );
		$this->register_price_mode_control();

		$this->end_controls_section();
	}

	protected function register_price_typography_controls(): void {
		$this->start_controls_section(
			'price_typography_section',
			array(
				'label' => __( 'Price typography', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'final_price_size',
			array(
				'label'      => __( 'Final price size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 10, 'max' => 72 ),
					'em'  => array( 'min' => 0.5, 'max' => 4, 'step' => 0.05 ),
					'rem' => array( 'min' => 0.5, 'max' => 4, 'step' => 0.05 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-price-final' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->register_currency_icon_size_control( '{{WRAPPER}} .panelshop-product-price-wrap', 20 );

		$this->add_responsive_control(
			'regular_price_size',
			array(
				'label'      => __( 'Regular price size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 8, 'max' => 32 ),
					'em'  => array( 'min' => 0.5, 'max' => 2, 'step' => 0.05 ),
					'rem' => array( 'min' => 0.5, 'max' => 2, 'step' => 0.05 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-price-regular' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'discount_badge_size',
			array(
				'label'      => __( 'Discount badge size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px'  => array( 'min' => 8, 'max' => 24 ),
					'em'  => array( 'min' => 0.5, 'max' => 1.5, 'step' => 0.05 ),
					'rem' => array( 'min' => 0.5, 'max' => 1.5, 'step' => 0.05 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-price-discount-badge' => 'font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'discount_badge_color',
			array(
				'label'     => __( 'Discount badge color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ps-price-discount-badge' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'regular_price_color',
			array(
				'label'     => __( 'Regular price color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ps-price-regular' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'final_price_color',
			array(
				'label'     => __( 'Final price color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .ps-price-final' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$atts     = $this->build_product_shortcode_atts( $settings );

		$product_id = PanelShop_Product::resolve_product_id( $atts );
		if ( $this->is_elementor_editor() && ! $product_id ) {
			echo '<div dir="rtl">';
			$this->render_editor_placeholder( __( 'Product price', 'panelshop' ), 'eicon-product-price' );
			echo '</div>';
			return;
		}

		$this->render_shortcode( 'panelshop_product_price', $atts );
	}
}
