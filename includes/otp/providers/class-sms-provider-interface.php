<?php
/**
 * SMS provider interface.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

interface PanelShop_SMS_Provider_Interface {

	/**
	 * Send SMS message.
	 *
	 * @param string $phone Recipient phone.
	 * @param string $message Message body.
	 * @return bool|WP_Error
	 */
	public function send( string $phone, string $message ): bool|WP_Error;

	/**
	 * Provider name.
	 */
	public function get_name(): string;
}
