<?php
/**
 * Elementor Dashboard Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Dashboard_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_dashboard';
	}

	public function get_name(): string {
		return 'panelshop_dashboard';
	}

	public function get_title(): string {
		return __( 'PanelShop — User Dashboard', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-person';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'dashboard', 'account', 'داشبورد', 'حساب' ) );
	}

	public function get_style_depends(): array {
		return array(
			'panelshop-frontend',
			'panelshop-prototype-ui',
			'panelshop-dashboard',
			'panelshop-elementor',
		);
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-dashboard' );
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
			'dashboard_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => '<p style="font-size:12px;color:#64748b">' . esc_html__( 'Only visible to logged-in users. Others are redirected to the auth page.', 'panelshop' ) . '</p>',
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() && ! is_user_logged_in() ) {
			$this->render_wrapper_start( 'dashboard' );
			$this->render_editor_placeholder( __( 'User dashboard', 'panelshop' ), 'eicon-person' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'dashboard' );
		$this->render_shortcode( 'panelshop_dashboard' );
		$this->render_wrapper_end();
	}
}
