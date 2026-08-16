<?php
/**
 * Elementor Checkout Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Checkout_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_checkout';
	}

	public function get_name(): string {
		return 'panelshop_checkout';
	}

	public function get_title(): string {
		return __( 'PanelShop — Checkout', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-cart-medium';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'checkout', 'payment', 'تسویه', 'پرداخت' ) );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-checkout' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-checkout', 'panelshop-elementor' );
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
			'checkout_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => '<p style="font-size:12px;color:#64748b;line-height:1.6">' . esc_html__( 'Renders the 3-step PanelShop checkout. Requires items in the cart. Guest checkout follows plugin settings.', 'panelshop' ) . '</p>',
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'checkout' );
			$this->render_editor_placeholder( __( '3-step checkout flow', 'panelshop' ), 'eicon-cart-medium' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'checkout' );
		$this->render_shortcode( 'panelshop_checkout' );
		$this->render_wrapper_end();
	}
}
