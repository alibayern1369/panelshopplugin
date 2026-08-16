<?php
/**
 * Google reCAPTCHA v3 helper.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Recaptcha {

	const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

	/**
	 * Whether captcha is enabled and keys are set.
	 */
	public static function is_enabled(): bool {
		$security = PanelShop_Settings::get( 'security' );
		if ( empty( $security['recaptcha_enabled'] ) ) {
			return false;
		}

		return '' !== self::get_site_key() && '' !== self::get_secret_key();
	}

	/**
	 * Public site key.
	 */
	public static function get_site_key(): string {
		$security = PanelShop_Settings::get( 'security' );
		return sanitize_text_field( (string) ( $security['recaptcha_site_key'] ?? '' ) );
	}

	/**
	 * Secret key (server-only).
	 */
	public static function get_secret_key(): string {
		$security = PanelShop_Settings::get( 'security' );
		return sanitize_text_field( (string) ( $security['recaptcha_secret_key'] ?? '' ) );
	}

	/**
	 * Minimum score for v3 (0.0–1.0).
	 */
	public static function get_min_score(): float {
		$security = PanelShop_Settings::get( 'security' );
		$score    = (float) ( $security['recaptcha_min_score'] ?? 0.5 );
		return max( 0.1, min( 1.0, $score ) );
	}

	/**
	 * Data for frontend localize.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_js_config(): array {
		return array(
			'enabled' => self::is_enabled(),
			'siteKey' => self::get_site_key(),
			'version' => 'v3',
		);
	}

	/**
	 * Verify token from client.
	 *
	 * @param string $token  Token from grecaptcha.execute.
	 * @param string $action Expected action name.
	 * @return true|WP_Error
	 */
	public static function verify( string $token, string $action = 'otp_send' ) {
		if ( ! self::is_enabled() ) {
			return true;
		}

		$token = trim( $token );
		if ( '' === $token ) {
			return new WP_Error(
				'recaptcha_missing',
				'تأیید امنیتی انجام نشد. صفحه را رفرش کنید و دوباره تلاش کنید.',
				array( 'status' => 403 )
			);
		}

		$response = wp_remote_post(
			self::VERIFY_URL,
			array(
				'timeout' => 12,
				'body'    => array(
					'secret'   => self::get_secret_key(),
					'response' => $token,
					'remoteip' => PanelShop_OTP_Manager::get_client_ip(),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			// Fail-open if Google is unreachable from the server (common on some hosts).
			return true;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 200 || $code >= 300 ) {
			return true;
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['success'] ) ) {
			return new WP_Error(
				'recaptcha_failed',
				'تأیید امنیتی ناموفق بود. لطفاً دوباره تلاش کنید.',
				array( 'status' => 403 )
			);
		}

		if ( ! empty( $body['action'] ) && $action !== (string) $body['action'] ) {
			return new WP_Error(
				'recaptcha_action',
				'تأیید امنیتی نامعتبر است.',
				array( 'status' => 403 )
			);
		}

		$score = isset( $body['score'] ) ? (float) $body['score'] : 1.0;
		if ( $score < self::get_min_score() ) {
			return new WP_Error(
				'recaptcha_score',
				'درخواست مشکوک تشخیص داده شد. لطفاً کمی بعد دوباره تلاش کنید.',
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Read token from REST request.
	 */
	public static function token_from_request( WP_REST_Request $request ): string {
		$token = $request->get_param( 'recaptcha_token' );
		if ( ! $token ) {
			$token = $request->get_header( 'X-PanelShop-Recaptcha' );
		}
		return is_string( $token ) ? sanitize_text_field( $token ) : '';
	}
}
