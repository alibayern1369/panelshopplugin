<?php
/**
 * Define the internationalization functionality.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_i18n {

	/**
	 * Load plugin text domain.
	 */
	public function load_plugin_textdomain(): void {
		load_plugin_textdomain(
			'panelshop',
			false,
			dirname( PANELSHOP_PLUGIN_BASENAME ) . '/languages/'
		);
	}
}
