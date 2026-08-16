<?php
/**
 * Mock SMS provider for development / missing credentials.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Mock_SMS implements PanelShop_SMS_Provider_Interface {

	/**
	 * @inheritDoc
	 */
	public function get_name(): string {
		return 'mock';
	}

	/**
	 * @inheritDoc
	 */
	public function send( string $phone, string $message ): bool|WP_Error {
		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( sprintf( 'PanelShop Mock SMS to %s: %s', $phone, $message ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		/**
		 * Fires when mock SMS is sent (for dev tools / logging).
		 */
		do_action( 'panelshop_mock_sms_sent', $phone, $message );

		return true;
	}
}
