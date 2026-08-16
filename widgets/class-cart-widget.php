<?php
/**
 * Elementor Cart Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Cart_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_cart';
	}

	public function get_name(): string {
		return 'panelshop_cart';
	}

	public function get_title(): string {
		return __( 'PanelShop — Cart', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-basket';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'cart', 'basket', 'سبد' ) );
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
			'checkout_button_text',
			array(
				'label'   => __( 'Checkout button text', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::TEXT,
				'default' => __( 'Proceed to Checkout', 'panelshop' ),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'cart' );
			$this->render_editor_placeholder( __( 'Shopping cart', 'panelshop' ), 'eicon-basket' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'cart' );
		$this->render_shortcode( 'panelshop_cart' );
		$this->render_wrapper_end();
	}
}
