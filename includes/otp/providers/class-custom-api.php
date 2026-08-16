<?php
/**
 * Custom API SMS provider.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Custom_API implements PanelShop_SMS_Provider_Interface {

	/**
	 * @var array<string, mixed>
	 */
	private array $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = PanelShop_Settings::get( 'sms' );
	}

	/**
	 * @inheritDoc
	 */
	public function get_name(): string {
		return 'custom';
	}

	/**
	 * @inheritDoc
	 */
	public function send( string $phone, string $message ): bool|WP_Error {
		$api_url = $this->settings['custom_api_url'] ?? '';
		$api_key = $this->settings['custom_api_key'] ?? '';

		if ( empty( $api_url ) ) {
			return new WP_Error( 'sms_config', __( 'Custom API URL is not configured.', 'panelshop' ) );
		}

		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );

		$response = wp_remote_post(
			$api_url,
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'phone'   => $phone,
						'message' => $message,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'sms_failed', __( 'Failed to send SMS via custom API.', 'panelshop' ) );
		}

		return true;
	}
}
