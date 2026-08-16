<?php
/**
 * Elementor Product Attributes / Features Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Attributes_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_attributes';
	}

	public function get_name(): string {
		return 'panelshop_product_attributes';
	}

	public function get_title(): string {
		return __( 'PanelShop — ویژگی‌های محصول', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-info-box';
	}

	public function get_keywords(): array {
		return array_merge(
			parent::get_keywords(),
			array( 'attributes', 'features', 'specs', 'product', 'ویژگی', 'مشخصات', 'محصول', 'کارت' )
		);
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-attributes', 'panelshop-elementor' );
	}

	protected function skip_appearance_controls(): bool {
		return true;
	}

	protected function uses_compact_elementor_shell(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_layout_controls();
		$this->register_card_style_controls();
	}

	protected function register_content_controls(): void {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'Content', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->register_product_source_controls( 'page' );

		$this->add_control(
			'exclude_colors',
			array(
				'label'        => __( 'Exclude color attributes', 'panelshop' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'panelshop' ),
				'label_off'    => __( 'No', 'panelshop' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'description'  => __( 'Hide color-type attributes (shown in the colors widget).', 'panelshop' ),
			)
		);

		$this->end_controls_section();
	}

	protected function register_layout_controls(): void {
		$this->start_controls_section(
			'layout_section',
			array(
				'label' => __( 'Layout', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'panelshop' ),
				'type'           => \Elementor\Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 4,
				'step'           => 1,
				'default'        => 2,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-cols: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'grid_gap',
			array(
				'label'      => __( 'Gap', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 32 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 10,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_card_style_controls(): void {
		$this->start_controls_section(
			'card_section',
			array(
				'label' => __( 'Cards', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#f8fafc',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-card-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'card_border',
			array(
				'label'     => __( 'Border', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#f1f5f9',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-card-border: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Radius', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 24 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 12,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-card-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'label_size',
			array(
				'label'      => __( 'Label size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 10, 'max' => 18 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 12,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-label-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => __( 'Label color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#64748b',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-label-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'value_size',
			array(
				'label'      => __( 'Value size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 12, 'max' => 22 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 14,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-value-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'value_color',
			array(
				'label'     => __( 'Value color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1e293b',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-attributes' => '--ps-attr-value-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Editor preview when product context is missing.
	 */
	private function render_editor_preview(): void {
		$sample = array(
			array(
				'label' => 'جنس',
				'value' => 'پنبه',
			),
			array(
				'label' => 'برند',
				'value' => 'نمونه',
			),
			array(
				'label' => 'کشور سازنده',
				'value' => 'ایران',
			),
		);

		echo '<div class="panelshop-product-attributes-wrap" data-ps-preview="1">';
		PanelShop_Frontend::load_template(
			'product/attributes-display',
			array( 'attributes' => $sample )
		);
		echo '</div>';
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$atts     = $this->build_product_shortcode_atts(
			$settings,
			array(
				'exclude_colors' => ( 'yes' === ( $settings['exclude_colors'] ?? 'yes' ) ) ? '1' : '0',
			)
		);

		$product_id = PanelShop_Product::resolve_product_id( $atts );
		if ( $this->is_elementor_editor() && ! $product_id ) {
			echo '<div dir="rtl">';
			$this->render_editor_preview();
			echo '</div>';
			return;
		}

		$this->render_shortcode( 'panelshop_product_attributes', $atts );
	}
}
