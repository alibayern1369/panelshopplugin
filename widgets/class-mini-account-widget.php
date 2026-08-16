<?php
/**
 * Elementor Mini Account Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Mini_Account_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_mini_account';
	}

	public function get_name(): string {
		return 'panelshop_mini_account';
	}

	public function get_title(): string {
		return __( 'PanelShop — Mini Account', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-user-circle-o';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'account', 'user', 'login', 'حساب', 'کاربری' ) );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-mini-account', 'panelshop-elementor' );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-mini-account' );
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
			'dropdown_position',
			array(
				'label'   => __( 'Dropdown alignment', 'panelshop' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => array(
					''      => __( 'From settings', 'panelshop' ),
					'right' => __( 'Align right', 'panelshop' ),
					'left'  => __( 'Align left', 'panelshop' ),
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'mini-account' );
			$this->render_editor_placeholder( __( 'Header mini account', 'panelshop' ), 'eicon-user-circle-o' );
			$this->render_wrapper_end();
			return;
		}

		$settings = $this->get_settings_for_display();
		$atts     = array();
		if ( ! empty( $settings['dropdown_position'] ) ) {
			$atts['position'] = $settings['dropdown_position'];
		}

		$this->render_wrapper_start( 'mini-account' );
		$this->render_shortcode( 'panelshop_mini_account', $atts );
		$this->render_wrapper_end();
	}
}
