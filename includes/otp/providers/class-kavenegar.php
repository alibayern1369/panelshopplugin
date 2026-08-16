<?php
/**
 * Kavenegar SMS provider.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Kavenegar implements PanelShop_SMS_Provider_Interface {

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
		return 'kavenegar';
	}

	/**
	 * @inheritDoc
	 */
	public function send( string $phone, string $message ): bool|WP_Error {
		$api_key = $this->settings['kavenegar_api_key'] ?? '';
		$sender  = $this->settings['kavenegar_sender'] ?? '';

		if ( empty( $api_key ) || empty( $sender ) ) {
			return new WP_Error( 'sms_config', __( 'Kavenegar credentials are not configured.', 'panelshop' ) );
		}

		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );
		$phone = ltrim( $phone, '0' );

		$url = sprintf(
			'https://api.kavenegar.com/v1/%s/sms/send.json',
			rawurlencode( $api_key )
		);

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 30,
				'body'    => array(
					'receptor' => $phone,
					'sender'   => $sender,
					'message'  => $message,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return new WP_Error( 'sms_failed', __( 'Failed to send SMS via Kavenegar.', 'panelshop' ) );
		}

		return true;
	}
}
