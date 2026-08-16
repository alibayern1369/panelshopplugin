<?php
/**
 * User dashboard handler.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Dashboard {

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_dashboard', array( $this, 'render_dashboard' ) );
	}

	/**
	 * Redirect guests before page output (works with Elementor; shortcode redirect alone can fail).
	 */
	public function maybe_require_login(): void {
		if ( is_user_logged_in() ) {
			return;
		}

		$dashboard_page_id = (int) get_option( 'panelshop_dashboard_page_id' );
		if ( ! $dashboard_page_id || ! is_page( $dashboard_page_id ) ) {
			return;
		}

		$dashboard_url = get_permalink( $dashboard_page_id ) ?: '';
		wp_safe_redirect( PanelShop_Auth_Handler::get_dashboard_login_url() );
		exit;
	}

	/**
	 * Render dashboard shortcode.
	 */
	public function render_dashboard( array $atts = array() ): string {
		if ( ! is_user_logged_in() ) {
			$dashboard_page_id = (int) get_option( 'panelshop_dashboard_page_id' );
			$dashboard_url     = $dashboard_page_id ? get_permalink( $dashboard_page_id ) : '';
			$login_url = PanelShop_Auth_Handler::get_dashboard_login_url();

			if ( $login_url ) {
				wp_safe_redirect( $login_url );
				exit;
			}

			return '<p class="panelshop-notice">' . esc_html__( 'Please log in to view your dashboard.', 'panelshop' ) . '</p>';
		}

		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-dashboard',
			PANELSHOP_PLUGIN_URL . 'assets/css/dashboard.css',
			array( 'panelshop-frontend', 'panelshop-prototype-ui', 'panelshop-icons' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_script(
			'panelshop-dashboard',
			PANELSHOP_PLUGIN_URL . 'assets/js/dashboard.js',
			array( 'panelshop-frontend', 'panelshop-addresses', 'panelshop-icons' ),
			PANELSHOP_VERSION,
			true
		);

		$dashboard_settings = PanelShop_Settings::get( 'dashboard' );
		$enabled_tabs       = $dashboard_settings['enabled_tabs'] ?? array();
		$provinces          = PanelShop_Checkout_Handler::get_iran_provinces();

		wp_localize_script(
			'panelshop-dashboard',
			'panelshopDashboard',
			array(
				'provinces' => $provinces,
			)
		);

		ob_start();
		PanelShop_Frontend::load_template(
			'dashboard/dashboard',
			array(
				'enabled_tabs'       => $enabled_tabs,
				'provinces'          => $provinces,
				'dashboard_settings' => $dashboard_settings,
			)
		);
		return ob_get_clean();
	}
}
