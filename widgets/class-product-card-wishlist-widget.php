<?php
/**
 * Elementor Product Card Wishlist Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Card_Wishlist_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_card_wishlist';
	}

	public function get_name(): string {
		return 'panelshop_product_card_wishlist';
	}

	public function get_title(): string {
		return __( 'PanelShop — Card Wishlist', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-favorite';
	}

	public function get_keywords(): array {
		return array_merge(
			parent::get_keywords(),
			array( 'wishlist', 'heart', 'loop', 'card', 'علاقه', 'کارت', 'لوپ', 'قلب' )
		);
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-actions', 'panelshop-elementor' );
	}

	protected function skip_appearance_controls(): bool {
		return true;
	}

	protected function uses_compact_elementor_shell(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_style_controls();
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

		$this->end_controls_section();
	}

	protected function register_style_controls(): void {
		$this->start_controls_section(
			'style_section',
			array(
				'label' => __( 'Icon', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => __( 'Icon size', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 20, 'max' => 48 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 32,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-card-wishlist' => '--ps-action-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => __( 'Icon color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#64748b',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-card-wishlist' => '--ps-action-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_bg_color',
			array(
				'label'     => __( 'Button background', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-card-wishlist' => '--ps-action-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_bg_hover_color',
			array(
				'label'     => __( 'Button background (hover)', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-card-wishlist' => '--ps-action-bg-hover: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'icon_active_color',
			array(
				'label'     => __( 'Active color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#db2777',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-card-wishlist' => '--ps-action-active: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_bg_active_color',
			array(
				'label'     => __( 'Active background', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-card-wishlist' => '--ps-action-bg-active: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'icon_hover_color',
			array(
				'label'     => __( 'Hover color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#334155',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-card-wishlist' => '--ps-action-hover: {{VALUE}};',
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
			echo '<div dir="rtl" class="ps-product-card-wishlist" style="--ps-action-size:32px">';
			$this->render_editor_placeholder( __( 'Card wishlist', 'panelshop' ), 'eicon-favorite' );
			echo '</div>';
			return;
		}

		$this->render_shortcode( 'panelshop_product_card_wishlist', $atts );
	}
}
