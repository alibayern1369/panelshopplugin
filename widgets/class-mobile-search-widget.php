<?php
/**
 * Elementor Mobile Search Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Mobile_Search_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_mobile_search';
	}

	public function get_name(): string {
		return 'panelshop_mobile_search';
	}

	public function get_title(): string {
		return __( 'PanelShop — Mobile Search', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-search-bold';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'search', 'mobile', 'drawer', 'menu', 'جستجو', 'موبایل', 'منو' ) );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-header-search', 'panelshop-mobile-search', 'panelshop-elementor' );
	}

	public function get_script_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-header-search' );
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
			'info',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => __( 'Full-width search bar for mobile drawer / side menu. Placeholder and results are configured in PanelShop → Header settings.', 'panelshop' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'mobile-search' );
			$this->render_editor_placeholder( __( 'Mobile drawer search', 'panelshop' ), 'eicon-search-bold' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'mobile-search' );
		$this->render_shortcode( 'panelshop_mobile_search' );
		$this->render_wrapper_end();
	}
}
