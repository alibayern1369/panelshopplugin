<?php
/**
 * Elementor Single Product Actions Widget (wishlist + share).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Single_Actions_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_single_actions';
	}

	public function get_name(): string {
		return 'panelshop_product_single_actions';
	}

	public function get_title(): string {
		return __( 'PanelShop — Product Wishlist & Share', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-heart';
	}

	public function get_keywords(): array {
		return array_merge(
			parent::get_keywords(),
			array( 'wishlist', 'share', 'heart', 'single', 'علاقه', 'اشتراک', 'محصول', 'تکی' )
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

		$this->add_control(
			'product_id',
			array(
				'label'       => __( 'Product ID (optional)', 'panelshop' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'description' => __( 'Leave empty on single product page.', 'panelshop' ),
			)
		);

		$this->add_control(
			'show_share',
			array(
				'label'        => __( 'Show share button', 'panelshop' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'panelshop' ),
				'label_off'    => __( 'No', 'panelshop' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();
	}

	protected function register_style_controls(): void {
		$this->start_controls_section(
			'style_section',
			array(
				'label' => __( 'Icons', 'panelshop' ),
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
					'px' => array( 'min' => 24, 'max' => 56 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 36,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_gap',
			array(
				'label'      => __( 'Gap between rows', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array( 'min' => 0, 'max' => 24 ),
				),
				'default'    => array(
					'unit' => 'px',
					'size' => 8,
				),
				'selectors'  => array(
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-gap: {{SIZE}}{{UNIT}};',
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
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-color: {{VALUE}};',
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
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-bg: {{VALUE}};',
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
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-bg-hover: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'icon_active_color',
			array(
				'label'     => __( 'Wishlist active color', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#db2777',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-active: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_bg_active_color',
			array(
				'label'     => __( 'Wishlist active background', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-bg-active: {{VALUE}};',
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
					'{{WRAPPER}} .ps-product-single-actions' => '--ps-action-hover: {{VALUE}};',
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
				'product_source' => 'page',
				'show_share'     => ( isset( $settings['show_share'] ) && 'yes' === $settings['show_share'] ) ? '1' : '0',
			)
		);

		$product_id = PanelShop_Product::resolve_product_id( $atts );
		if ( $this->is_elementor_editor() && ! $product_id ) {
			echo '<div dir="rtl" class="ps-product-single-actions" style="--ps-action-size:36px;--ps-action-gap:8px">';
			$this->render_editor_placeholder( __( 'Wishlist & share', 'panelshop' ), 'eicon-heart' );
			echo '</div>';
			return;
		}

		$this->render_shortcode( 'panelshop_product_single_actions', $atts );
	}
}
