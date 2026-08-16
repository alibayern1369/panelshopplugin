<?php
/**
 * Fired during plugin deactivation.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Deactivator {

	/**
	 * Deactivate plugin.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
