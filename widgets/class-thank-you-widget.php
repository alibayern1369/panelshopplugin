<?php
/**
 * Elementor Thank You Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Thank_You_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_thankyou';
	}

	public function get_name(): string {
		return 'panelshop_thank_you';
	}

	public function get_title(): string {
		return __( 'PanelShop — Thank You', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-check-circle';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'thank', 'order', 'تشکر', 'سفارش' ) );
	}

	public function get_style_depends(): array {
		return array(
			'panelshop-frontend',
			'panelshop-prototype-ui',
			'panelshop-thank-you',
			'panelshop-elementor',
		);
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
			'thankyou_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => '<p style="font-size:12px;color:#64748b">' . esc_html__( 'Shows order confirmation. Reads order_id from URL query or last session order.', 'panelshop' ) . '</p>',
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'thank-you' );
			$this->render_editor_placeholder( __( 'Order thank you page', 'panelshop' ), 'eicon-check-circle' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'thank-you' );
		$this->render_shortcode( 'panelshop_thank_you' );
		$this->render_wrapper_end();
	}
}
