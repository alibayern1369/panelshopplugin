<?php
/**
 * Elementor Product Card Meta Widget (price + colors in one row).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Card_Meta_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_card_meta';
	}

	public function get_name(): string {
		return 'panelshop_product_card_meta';
	}

	public function get_title(): string {
		return __( 'PanelShop — Card Price & Colors', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-products';
	}

	public function get_keywords(): array {
		return array_merge(
			parent::get_keywords(),
			array( 'price', 'color', 'loop', 'card', 'row', 'قیمت', 'رنگ', 'کارت', 'لوپ', 'ردیف' )
		);
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend' );
	}

	public function get_style_depends(): array {
		return array(
			'panelshop-frontend',
			'panelshop-product-purchase',
			'panelshop-product-colors',
			'panelshop-product-card-meta',
			'panelshop-elementor',
		);
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_row_controls();
		$this->register_price_controls();
		$this->register_color_controls();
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

		$this->add_control(
			'max_visible',
			array(
				'label'   => __( 'Visible colors', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 20,
				'step'    => 1,
				'default' => 3,
			)
		);

		$this->end_controls_section();
	}

	protected function register_row_controls(): void {
		$this->start_controls_section(
			'row_section',
			array(
				'label' => __( 'Row layout', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'row_align',
			array(
				'label'                => __( 'Row alignment in column', 'panelshop' ),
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
					'{{WRAPPER}} .elementor-widget-container' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'row_gap',
			array(
				'label'      => __( 'Gap between colors & price', 'panelshop' ),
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
					'{{WRAPPER}} .ps-product-card-meta' => '--ps-card-meta-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'row_height',
			array(
				'label'      => __( 'Row min height', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 16, 'max' => 48 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 22,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-card-meta' => '--ps-card-meta-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_price_controls(): void {
		$this->start_controls_section(
			'price_section',
			array(
				'label' => __( 'Price', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'final_price_size',
			array(
				'label'      => __( 'Final price size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 9, 'max' => 28 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 14,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-card-meta' => '--ps-card-price-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->register_currency_icon_size_control( '{{WRAPPER}} .ps-product-card-meta', 16 );

		$this->add_responsive_control(
			'regular_price_size',
			array(
				'label'      => __( 'Regular price size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 8, 'max' => 16 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 10,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-card-meta' => '--ps-card-regular-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'discount_badge_size',
			array(
				'label'      => __( 'Discount badge size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 7, 'max' => 14 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 9,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-card-meta' => '--ps-card-badge-size: {{SIZE}}{{UNIT}};',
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

	protected function register_color_controls(): void {
		$this->start_controls_section(
			'colors_section',
			array(
				'label' => __( 'Color swatches', 'panelshop' ),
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
					'px' => array( 'min' => 8, 'max' => 24 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 12,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-card-meta' => '--ps-card-color-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'circle_gap',
			array(
				'label'      => __( 'Circle gap', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 12 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 4,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-card-meta' => '--ps-card-color-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'more_bg_color',
			array(
				'label'     => __( '+N background', 'panelshop' ),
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

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( ! $this->is_enabled() ) {
			echo '<p class="panelshop-elementor-disabled">' . esc_html__( 'This widget is disabled in PanelShop settings.', 'panelshop' ) . '</p>';
			return;
		}

		PanelShop_Frontend::enqueue();

		$settings = $this->get_settings_for_display();
		$atts     = $this->build_product_shortcode_atts(
			$settings,
			array(
				'max_visible' => (string) max( 1, min( 20, absint( $settings['max_visible'] ?? 3 ) ) ),
			)
		);

		$product_id = PanelShop_Product::resolve_product_id( $atts );

		if ( $this->is_elementor_editor() && ! $product_id ) {
			echo '<div class="panelshop-elementor-placeholder" style="min-height:48px;padding:12px">';
			echo '<strong>' . esc_html__( 'Card price & colors', 'panelshop' ) . '</strong>';
			echo '<span>' . esc_html__( 'Live preview on frontend / loop', 'panelshop' ) . '</span>';
			echo '</div>';
			return;
		}

		$parts = array();
		foreach ( $atts as $key => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}
			$parts[] = $key . '="' . esc_attr( (string) $value ) . '"';
		}

		$shortcode = '[panelshop_product_card_meta' . ( $parts ? ' ' . implode( ' ', $parts ) : '' ) . ']';
		echo do_shortcode( $shortcode ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
