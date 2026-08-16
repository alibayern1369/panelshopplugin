<?php
/**
 * Elementor Product Colors Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Colors_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_colors';
	}

	public function get_name(): string {
		return 'panelshop_product_colors';
	}

	public function get_title(): string {
		return __( 'PanelShop — Product Colors', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-paint-brush';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'color', 'swatch', 'loop', 'card', 'رنگ', 'لوپ', 'کارت', 'دایره' ) );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-colors', 'panelshop-elementor' );
	}

	protected function skip_appearance_controls(): bool {
		return true;
	}

	protected function uses_compact_elementor_shell(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_swatch_controls();
		$this->register_content_align_controls();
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

		$this->add_control(
			'max_visible',
			array(
				'label'       => __( 'Visible colors', 'panelshop' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 1,
				'max'         => 20,
				'step'        => 1,
				'default'     => 4,
				'description' => __( 'Remaining colors appear as +N circle.', 'panelshop' ),
			)
		);

		$this->end_controls_section();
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
					'{{WRAPPER}} .panelshop-product-colors-wrap' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_swatch_controls(): void {
		$this->start_controls_section(
			'layout_section',
			array(
				'label' => __( 'Swatches', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'circle_size',
			array(
				'label'      => __( 'Circle size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 40 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 16,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-colors' => '--ps-color-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'circle_gap',
			array(
				'label'      => __( 'Gap', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 24 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 6,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-colors' => '--ps-color-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'more_bg_color',
			array(
				'label'     => __( '+N circle background', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#f1f5f9',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-colors' => '--ps-color-more-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'more_text_color',
			array(
				'label'     => __( '+N text color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#475569',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-colors' => '--ps-color-more-text: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'more_font_size',
			array(
				'label'      => __( '+N font size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 6, 'max' => 20 ),
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-colors' => '--ps-color-more-font: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$atts     = $this->build_product_shortcode_atts(
			$settings,
			array(
				'max_visible' => (string) max( 1, min( 20, absint( $settings['max_visible'] ?? 4 ) ) ),
			)
		);

		$product_id = PanelShop_Product::resolve_product_id( $atts );
		if ( $this->is_elementor_editor() && ! $product_id ) {
			echo '<div dir="rtl">';
			$this->render_editor_placeholder( __( 'Product colors', 'panelshop' ), 'eicon-paint-brush' );
			echo '</div>';
			return;
		}

		$this->render_shortcode( 'panelshop_product_colors', $atts );
	}
}
