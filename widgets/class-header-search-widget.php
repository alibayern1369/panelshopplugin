<?php
/**
 * Elementor Header Search Widget.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Header_Search_Widget extends PanelShop_Widget_Base {

	protected function get_widget_setting_key(): string {
		return 'widget_header_search';
	}

	public function get_name(): string {
		return 'panelshop_header_search';
	}

	public function get_title(): string {
		return __( 'PanelShop — Header Search', 'panelshop' );
	}

	public function get_icon(): string {
		return 'eicon-search';
	}

	public function get_keywords(): array {
		return array_merge( parent::get_keywords(), array( 'search', 'product', 'جستجو', 'سرچ' ) );
	}

	public function get_style_depends(): array {
		return array( 'panelshop-frontend', 'panelshop-header-search', 'panelshop-elementor' );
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
				'raw'             => __( 'Placeholder, icon and width are configured in PanelShop → Header settings.', 'panelshop' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		if ( $this->is_elementor_editor() ) {
			$this->render_wrapper_start( 'header-search' );
			$this->render_editor_placeholder( __( 'Expandable header search', 'panelshop' ), 'eicon-search' );
			$this->render_wrapper_end();
			return;
		}

		$this->render_wrapper_start( 'header-search' );
		$this->render_shortcode( 'panelshop_header_search' );
		$this->render_wrapper_end();
	}
}
