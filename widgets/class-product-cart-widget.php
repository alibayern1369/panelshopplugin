<?php
/**
 * Elementor Product Add-to-Cart Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Product_Cart_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_product_cart';
	}

	public function get_name(): string {
		return 'panelshop_add_to_cart';
	}

	public function get_title(): string {
		return __( 'PanelShop — افزودن به سبد', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-product-add-to-cart';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'cart', 'product', 'add', 'سبد', 'محصول', 'خرید', 'موبایل' ) );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-variations', 'panelshop-product-cart' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-product-purchase', 'panelshop-elementor' );
	}

	protected function skip_appearance_controls(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->register_content_controls();
		$this->register_price_style_controls();
		$this->register_button_style_controls();
		$this->register_qty_style_controls();
		$this->register_warranty_style_controls();
		$this->register_mobile_style_controls();
	}

	protected function register_content_controls(): void {
		$this->start_controls_section(
			'content_section',
			array(
				'label' => __( 'محتوا', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
			)
		);

		$this->register_product_source_controls( 'page' );

		$this->add_control(
			'add_text',
			array(
				'label'   => __( 'متن دکمه افزودن (دسکتاپ)', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'افزودن به سبد خرید',
			)
		);

		$this->add_control(
			'variable_text',
			array(
				'label'   => __( 'متن قبل از انتخاب متغیر', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'انتخاب گزینه محصول',
			)
		);

		$this->add_control(
			'checkout_text',
			array(
				'label'   => __( 'متن دکمه تسویه', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'تسویه حساب',
			)
		);

		$this->add_control(
			'out_of_stock_text',
			array(
				'label'   => __( 'متن ناموجود', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'ناموجود',
			)
		);

		$this->add_control(
			'mobile_add_text',
			array(
				'label'   => __( 'متن دکمه افزودن (موبایل)', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'افزودن به سبد',
			)
		);

		$this->add_control(
			'mobile_variable_text',
			array(
				'label'   => __( 'متن متغیر (موبایل)', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => 'انتخاب گزینه',
			)
		);

		$this->end_controls_section();
	}

	protected function register_price_style_controls(): void {
		$this->start_controls_section(
			'price_style',
			array(
				'label' => __( 'قیمت', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'price_size',
			array(
				'label'      => __( 'سایز قیمت', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 14, 'max' => 48 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 28 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-price-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'price_color',
			array(
				'label'     => __( 'رنگ قیمت', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#0f172a',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-price-color: {{VALUE}};',
				),
			)
		);

		$this->register_currency_icon_size_control( '{{WRAPPER}} .ps-purchase-root', 20 );

		$this->add_control(
			'currency_color',
			array(
				'label'     => __( 'رنگ «تومان»', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#64748b',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-currency-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'regular_size',
			array(
				'label'      => __( 'سایز قیمت خط‌خورده', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 22 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 14 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-regular-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'regular_color',
			array(
				'label'     => __( 'رنگ قیمت خط‌خورده', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#94a3b8',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-regular-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'badge_size',
			array(
				'label'      => __( 'سایز badge تخفیف', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 9, 'max' => 18 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 12 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-badge-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'badge_bg',
			array(
				'label'     => __( 'پس‌زمینه badge', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ef4444',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-badge-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'badge_color',
			array(
				'label'     => __( 'رنگ badge', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-badge-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_button_style_controls(): void {
		$this->start_controls_section(
			'button_style',
			array(
				'label' => __( 'دکمه‌ها', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'btn_bg',
			array(
				'label'     => __( 'پس‌زمینه دکمه', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#2563eb',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-product-btn-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_hover',
			array(
				'label'     => __( 'هاور دکمه', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#1d4ed8',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-product-btn-hover: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'btn_text_color',
			array(
				'label'     => __( 'رنگ متن دکمه', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-add-color: {{VALUE}}; --ps-cart-checkout-color: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'btn_height',
			array(
				'label'      => __( 'ارتفاع دکمه', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 36, 'max' => 64 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 48 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-btn-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'add_font_size',
			array(
				'label'      => __( 'سایز متن افزودن', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 11, 'max' => 22 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 15 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-add-font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'checkout_font_size',
			array(
				'label'      => __( 'سایز متن تسویه', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 20 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 14 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-checkout-font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_qty_style_controls(): void {
		$this->start_controls_section(
			'qty_style',
			array(
				'label' => __( 'کنترل تعداد', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'qty_bg',
			array(
				'label'     => __( 'پس‌زمینه', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-qty-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'qty_border',
			array(
				'label'     => __( 'حاشیه', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#e2e8f0',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-qty-border: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'qty_btn_size',
			array(
				'label'      => __( 'سایز دکمه +/-', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 24, 'max' => 44 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 34 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-qty-btn-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'qty_btn_bg',
			array(
				'label'     => __( 'پس‌زمینه +/-', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#f1f5f9',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-qty-btn-bg: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_warranty_style_controls(): void {
		$this->start_controls_section(
			'warranty_style',
			array(
				'label' => __( 'گارانتی', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'warranty_size',
			array(
				'label'      => __( 'سایز متن', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 10, 'max' => 16 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 12 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-warranty-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'warranty_color',
			array(
				'label'     => __( 'رنگ متن', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#64748b',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-warranty-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'warranty_icon_color',
			array(
				'label'     => __( 'رنگ آیکون', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#3b82f6',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-cart-warranty-icon-color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function register_mobile_style_controls(): void {
		$this->start_controls_section(
			'mobile_style',
			array(
				'label' => __( 'نوار موبایل', 'panelshop' ),
				'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'mobile_bar_bg',
			array(
				'label'     => __( 'پس‌زمینه نوار', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#ffffff',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-mobile-bar-bg: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'mobile_bar_border',
			array(
				'label'     => __( 'حاشیه بالا', 'panelshop' ),
				'type'      => \Elementor\Controls_Manager::COLOR,
				'default'   => '#e2e8f0',
				'selectors' => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-mobile-bar-border: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'mobile_price_size',
			array(
				'label'      => __( 'سایز قیمت موبایل', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 14, 'max' => 32 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 22 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-mobile-price-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'mobile_add_font_size',
			array(
				'label'      => __( 'سایز دکمه موبایل', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 11, 'max' => 18 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 15 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-mobile-add-font-size: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'mobile_btn_height',
			array(
				'label'      => __( 'ارتفاع دکمه موبایل', 'panelshop' ),
				'type'       => \Elementor\Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 36, 'max' => 56 ) ),
				'default'    => array( 'unit' => 'px', 'size' => 48 ),
				'selectors'  => array(
					'{{WRAPPER}} .ps-purchase-root' => '--ps-mobile-btn-height: {{SIZE}}{{UNIT}};',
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
				'product_source'       => 'page',
				'add_text'             => (string) ( $settings['add_text'] ?? 'افزودن به سبد خرید' ),
				'variable_text'        => (string) ( $settings['variable_text'] ?? 'انتخاب گزینه محصول' ),
				'checkout_text'        => (string) ( $settings['checkout_text'] ?? 'تسویه حساب' ),
				'out_of_stock_text'    => (string) ( $settings['out_of_stock_text'] ?? 'ناموجود' ),
				'mobile_add_text'      => (string) ( $settings['mobile_add_text'] ?? 'افزودن به سبد' ),
				'mobile_variable_text' => (string) ( $settings['mobile_variable_text'] ?? 'انتخاب گزینه' ),
			)
		);

		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'product-cart' );
			$this->render_editor_placeholder( __( 'افزودن به سبد — AJAX', 'panelshop' ), 'eicon-product-add-to-cart' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'product-cart' );
		$this->render_shortcode( 'panelshop_add_to_cart', $atts );
		$this->render_wrapper_end();
	}
}
