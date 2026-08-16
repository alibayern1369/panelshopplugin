<?php
/**
 * Elementor Auth Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Auth_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_auth';
	}

	public function get_name(): string {
		return 'panelshop_auth';
	}

	public function get_title(): string {
		return __( 'PanelShop — Login / Register', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-lock-user';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'auth', 'otp', 'login', 'ورود', 'ثبت‌نام' ) );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-auth', 'panelshop-otp' );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-prototype-ui', 'panelshop-auth', 'panelshop-elementor' );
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
			'redirect_url',
			array(
				'label'       => __( 'Redirect after login', 'panelshop' ),
				'type'        => \Elementor\Controls_Manager::URL,
				'placeholder' => __( 'Dashboard URL (default)', 'panelshop' ),
				'default'     => array( 'url' => '' ),
			)
		);

		$this->add_control(
			'show_info',
			array(
				'label'        => __( 'Show OTP info box', 'panelshop' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'label_on'     => __( 'Yes', 'panelshop' ),
				'label_off'    => __( 'No', 'panelshop' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		if ( $this->is_elementor_editor() && is_user_logged_in() ) {
			$this->render_wrapper_start( 'auth' );
			$this->render_editor_placeholder( __( 'Auth form (OTP login)', 'panelshop' ), 'eicon-lock-user' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'auth' );

		$atts = array();
		if ( ! empty( $settings['redirect_url']['url'] ) ) {
			$atts['redirect_to'] = $settings['redirect_url']['url'];
		}

		$this->render_shortcode( 'panelshop_auth', $atts );
		$this->render_wrapper_end();
	}
}
