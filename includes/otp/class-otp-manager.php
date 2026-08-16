<?php
/**
 * OTP Manager.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_OTP_Manager {

	/**
	 * Get SMS provider instance.
	 */
	public static function get_provider(): PanelShop_SMS_Provider_Interface {
		$settings = PanelShop_Settings::get( 'sms' );
		$provider = $settings['provider'] ?? 'melipayamak';

		if ( 'mock' === $provider || self::should_use_mock_provider() ) {
			return new PanelShop_Mock_SMS();
		}

		return match ( $provider ) {
			'kavenegar' => new PanelShop_Kavenegar(),
			'custom'    => new PanelShop_Custom_API(),
			default     => new PanelShop_Melipayamak(),
		};
	}

	/**
	 * Use mock when credentials are missing.
	 */
	public static function should_use_mock_provider(): bool {
		$settings = PanelShop_Settings::get( 'sms' );
		$provider = $settings['provider'] ?? 'melipayamak';

		if ( 'mock' === $provider ) {
			return true;
		}

		if ( 'kavenegar' === $provider ) {
			return empty( $settings['kavenegar_api_key'] ) || empty( $settings['kavenegar_sender'] );
		}

		if ( 'custom' === $provider ) {
			return empty( $settings['custom_api_url'] );
		}

		return empty( $settings['melipayamak_username'] )
			|| empty( $settings['melipayamak_password'] )
			|| empty( $settings['melipayamak_from'] );
	}

	/**
	 * Convert Persian/Arabic digits to ASCII.
	 */
	public static function normalize_digits( string $input ): string {
		$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$latin   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

		$input = str_replace( $persian, $latin, $input );
		return str_replace( $arabic, $latin, $input );
	}

	/**
	 * Normalize Iranian phone number.
	 */
	public static function normalize_phone( string $phone ): string {
		$phone = preg_replace( '/\D/', '', self::normalize_digits( $phone ) );

		if ( str_starts_with( $phone, '98' ) && strlen( $phone ) === 12 ) {
			$phone = '0' . substr( $phone, 2 );
		}

		if ( str_starts_with( $phone, '9' ) && strlen( $phone ) === 10 ) {
			$phone = '0' . $phone;
		}

		return $phone;
	}

	/**
	 * Validate Iranian mobile number.
	 */
	public static function is_valid_phone( string $phone ): bool {
		$phone = self::normalize_phone( $phone );
		return (bool) preg_match( '/^09\d{9}$/', $phone );
	}

	/**
	 * Generate OTP code.
	 */
	public static function generate_code(): string {
		$settings = PanelShop_Settings::get( 'otp' );
		$length   = absint( $settings['code_length'] ?? 5 );
		$length   = max( 4, min( 8, $length ) );

		$min = (int) pow( 10, $length - 1 );
		$max = (int) pow( 10, $length ) - 1;

		return (string) wp_rand( $min, $max );
	}

	/**
	 * Check if phone is temporarily blocked.
	 */
	public static function is_phone_blocked( string $phone ): bool {
		return (bool) get_transient( self::block_key( $phone ) );
	}

	/**
	 * Block phone after too many failures.
	 */
	public static function block_phone( string $phone ): void {
		$otp_settings = PanelShop_Settings::get( 'otp' );
		if ( isset( $otp_settings['lock_after_fail'] ) && empty( $otp_settings['lock_after_fail'] ) ) {
			return;
		}

		$security = PanelShop_Settings::get( 'security' );
		$duration = absint( $security['block_duration'] ?? 3600 );
		set_transient( self::block_key( $phone ), 1, max( 60, $duration ) );
	}

	/**
	 * Hash OTP for storage (never store plaintext).
	 */
	public static function hash_code( string $code ): string {
		return hash_hmac( 'sha256', $code, wp_salt( 'auth' ) );
	}

	/**
	 * Compare submitted code to stored value (hashed or legacy plaintext).
	 */
	public static function code_matches( string $stored, string $code ): bool {
		$stored = (string) $stored;
		$code   = (string) $code;

		if ( '' === $stored || '' === $code ) {
			return false;
		}

		// New hashed rows are 64-char hex.
		if ( preg_match( '/^[a-f0-9]{64}$/i', $stored ) ) {
			return hash_equals( strtolower( $stored ), self::hash_code( $code ) );
		}

		// Legacy plaintext OTP (expires quickly).
		return hash_equals( $stored, $code );
	}

	/**
	 * Block transient key.
	 */
	private static function block_key( string $phone ): string {
		return 'panelshop_block_' . md5( self::normalize_phone( $phone ) );
	}

	/**
	 * Whether OTP send rate limits are enabled.
	 */
	public static function rate_limits_enabled(): bool {
		$otp = PanelShop_Settings::get( 'otp' );
		return ! isset( $otp['rate_limit_enabled'] ) || ! empty( $otp['rate_limit_enabled'] );
	}

	/**
	 * Check IP rate limit.
	 */
	public static function check_rate_limit( string $ip ): bool|WP_Error {
		if ( ! self::rate_limits_enabled() ) {
			return true;
		}

		$security = PanelShop_Settings::get( 'security' );
		$limit    = absint( $security['ip_rate_limit'] ?? 20 );
		$limit    = max( 1, $limit );
		$key      = 'panelshop_rate_ip_' . md5( $ip ?: 'unknown' );
		$count    = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return new WP_Error( 'rate_limit', __( 'Too many requests. Please try again later.', 'panelshop' ), array( 'status' => 429 ) );
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Check per-phone send rate limit.
	 */
	public static function check_phone_rate_limit( string $phone ): bool|WP_Error {
		if ( ! self::rate_limits_enabled() ) {
			return true;
		}

		$otp_settings = PanelShop_Settings::get( 'otp' );
		$limit        = absint( $otp_settings['phone_hourly_limit'] ?? 5 );
		$limit        = max( 1, $limit );
		$key          = 'panelshop_rate_phone_' . md5( self::normalize_phone( $phone ) );
		$count        = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return new WP_Error( 'phone_rate_limit', __( 'Too many OTP requests for this number. Try again later.', 'panelshop' ), array( 'status' => 429 ) );
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Rate-limit login / OTP verify attempts per IP.
	 */
	public static function check_login_rate_limit( string $ip ): bool|WP_Error {
		$security = PanelShop_Settings::get( 'security' );
		if ( isset( $security['login_rate_limit'] ) && empty( $security['login_rate_limit'] ) ) {
			return true;
		}

		$limit = absint( $security['ip_rate_limit'] ?? 20 );
		$limit = max( 5, $limit );
		$key   = 'panelshop_rate_login_' . md5( $ip ?: 'unknown' );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return new WP_Error( 'login_rate_limit', 'تلاش‌های ورود بیش از حد مجاز است. کمی بعد دوباره امتحان کنید.', array( 'status' => 429 ) );
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * API request rate limit (per minute) for auth endpoints.
	 */
	public static function check_api_rate_limit( string $ip ): bool|WP_Error {
		$api   = PanelShop_Settings::get( 'api' );
		$limit = absint( $api['rate_limit'] ?? 30 );
		$limit = max( 5, $limit );
		$key   = 'panelshop_rate_api_' . md5( $ip ?: 'unknown' );
		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return new WP_Error( 'api_rate_limit', 'تعداد درخواست‌ها بیش از حد است. کمی صبر کنید.', array( 'status' => 429 ) );
		}

		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Send OTP to phone.
	 *
	 * @param string $phone Phone number.
	 * @param string $type OTP type: login, register, reset.
	 * @return array|WP_Error
	 */
	public static function send( string $phone, string $type = 'login' ): array|WP_Error {
		global $wpdb;

		$otp_settings = PanelShop_Settings::get( 'otp' );
		if ( isset( $otp_settings['otp_enabled'] ) && empty( $otp_settings['otp_enabled'] ) ) {
			return new WP_Error( 'otp_disabled', 'ورود با کد یکبارمصرف غیرفعال است.', array( 'status' => 403 ) );
		}

		$phone = self::normalize_phone( sanitize_text_field( $phone ) );

		if ( ! self::is_valid_phone( $phone ) ) {
			return new WP_Error( 'invalid_phone', __( 'Invalid phone number.', 'panelshop' ), array( 'status' => 400 ) );
		}

		if ( self::is_phone_blocked( $phone ) ) {
			return new WP_Error( 'phone_blocked', __( 'This number is temporarily blocked. Please try again later.', 'panelshop' ), array( 'status' => 429 ) );
		}

		$ip = self::get_client_ip();
		$rate_check = self::check_rate_limit( $ip );
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		$phone_rate = self::check_phone_rate_limit( $phone );
		if ( is_wp_error( $phone_rate ) ) {
			return $phone_rate;
		}

		$settings = PanelShop_Settings::get( 'otp' );
		$expiry   = absint( $settings['expiry_seconds'] ?? 120 );
		$code     = self::generate_code();

		$table = $wpdb->prefix . 'panelshop_otp';

		$wpdb->update(
			$table,
			array( 'verified' => 2 ),
			array(
				'phone'    => $phone,
				'verified' => 0,
			),
			array( '%d' ),
			array( '%s', '%d' )
		);

		$inserted = $wpdb->insert(
			$table,
			array(
				'phone'      => $phone,
				'code'       => self::hash_code( $code ),
				'type'       => sanitize_text_field( $type ),
				'attempts'   => 0,
				'verified'   => 0,
				'ip_address' => $ip,
				'expires_at' => gmdate( 'Y-m-d H:i:s', time() + $expiry ),
			),
			array( '%s', '%s', '%s', '%d', '%d', '%s', '%s' )
		);

		if ( false === $inserted ) {
			return new WP_Error( 'otp_store_failed', 'ذخیره کد تأیید ناموفق بود. لطفاً دوباره تلاش کنید.', array( 'status' => 500 ) );
		}

		$delivery = self::deliver_code( $phone, $code );
		if ( is_wp_error( $delivery ) ) {
			return $delivery;
		}

		$response = array(
			'success'    => true,
			'expires_in' => $expiry,
			'phone'      => $phone,
			'provider'   => $delivery['provider'] ?? 'sms',
		);

		if ( ! empty( $delivery['dev_code'] ) && self::can_expose_dev_code() ) {
			$response['dev_code'] = $delivery['dev_code'];
		}

		return $response;
	}

	/**
	 * Deliver OTP via SMS and optional email fallback.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private static function deliver_code( string $phone, string $code ): array|WP_Error {
		$provider      = self::get_provider();
		$provider_name = $provider->get_name();
		$result        = null;

		if ( $provider instanceof PanelShop_Melipayamak ) {
			$body_id = $provider->get_otp_body_id();
			if ( $body_id > 0 ) {
				$result = $provider->send_by_base_number( $phone, array( $code ), $body_id );
			} else {
				$result = $provider->send_otp( $phone, $code );
			}
		} else {
			$message = self::build_otp_message( $phone, $code );
			$result  = $provider->send( $phone, $message );
		}

		if ( is_wp_error( $result ) ) {
			$otp_settings = PanelShop_Settings::get( 'otp' );
			if ( ! empty( $otp_settings['email_fallback'] ) ) {
				$sent = self::send_email_fallback( $phone, $code );
				if ( $sent ) {
					return array( 'provider' => 'email' );
				}
			}
			return $result;
		}

		$response = array( 'provider' => $provider_name );

		if ( 'mock' === $provider_name && self::can_expose_dev_code() ) {
			$response['dev_code'] = $code;
		}

		return $response;
	}

	/**
	 * Build OTP SMS text for providers that use free-form messages.
	 */
	private static function build_otp_message( string $phone, string $code ): string {
		$sms_settings = PanelShop_Settings::get( 'sms' );
		$otp_settings = PanelShop_Settings::get( 'otp' );
		$template     = (string) ( $sms_settings['otp_template'] ?? 'کد تأیید شما: {code}' );
		$expiry       = absint( $otp_settings['expiry_seconds'] ?? 120 );
		$minutes      = max( 1, (int) ceil( $expiry / 60 ) );

		$message = str_replace(
			array( '{code}', '{phone}', '{expire}' ),
			array( $code, $phone, (string) $minutes ),
			$template
		);

		if ( ! str_contains( $message, $code ) ) {
			$message = trim( $message . ' ' . $code );
		}

		return trim( preg_replace( '/\s+/u', ' ', $message ) );
	}

	/**
	 * Whether dev code can be returned in API (debug + mock only).
	 */
	public static function can_expose_dev_code(): bool {
		return defined( 'WP_DEBUG' ) && WP_DEBUG && self::should_use_mock_provider();
	}

	/**
	 * Email fallback when SMS fails (if user exists with email).
	 */
	private static function send_email_fallback( string $phone, string $code ): bool {
		$user = self::find_user_by_phone( $phone );
		if ( ! $user || ! is_email( $user->user_email ) || str_contains( $user->user_email, '@no-reply.' ) ) {
			return false;
		}

		ob_start();
		PanelShop_Frontend::load_template(
			'emails/otp-code',
			array(
				'code'  => $code,
				'phone' => $phone,
			)
		);
		$body = ob_get_clean();

		$subject = sprintf(
			/* translators: %s: site name */
			__( '%s - Verification Code', 'panelshop' ),
			get_bloginfo( 'name' )
		);

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		return (bool) wp_mail( $user->user_email, $subject, $body, $headers );
	}

	/**
	 * Verify OTP code (one-time; consumed on success).
	 *
	 * @param string $phone Phone.
	 * @param string $code Code.
	 * @return array|WP_Error
	 */
	public static function verify( string $phone, string $code ): array|WP_Error {
		global $wpdb;

		$phone = self::normalize_phone( sanitize_text_field( $phone ) );
		$code  = preg_replace( '/\D/', '', self::normalize_digits( sanitize_text_field( $code ) ) );

		$otp_settings = PanelShop_Settings::get( 'otp' );
		$expected_len = max( 4, min( 8, absint( $otp_settings['code_length'] ?? 5 ) ) );

		if ( strlen( $code ) !== $expected_len ) {
			return new WP_Error(
				'invalid_code_length',
				sprintf( 'کد تأیید باید %d رقم باشد.', $expected_len ),
				array( 'status' => 400 )
			);
		}

		if ( self::is_phone_blocked( $phone ) ) {
			return new WP_Error( 'phone_blocked', __( 'This number is temporarily blocked.', 'panelshop' ), array( 'status' => 429 ) );
		}

		$table        = $wpdb->prefix . 'panelshop_otp';
		$max_attempts = absint( $otp_settings['max_attempts'] ?? 5 );
		$security     = PanelShop_Settings::get( 'security' );
		$max_attempts = max( $max_attempts, absint( $security['max_otp_attempts'] ?? 5 ) );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE phone = %s AND verified = 0 ORDER BY id DESC LIMIT 1",
				$phone
			)
		);

		if ( ! $row ) {
			return new WP_Error( 'otp_not_found', 'کد تأیید منقضی شده. لطفاً کد جدید بگیرید.', array( 'status' => 400 ) );
		}

		// expires_at is stored with gmdate() (UTC); parse as UTC so local TZ (e.g. Asia/Tehran) does not mark codes expired immediately.
		$expires_ts = strtotime( (string) $row->expires_at . ' UTC' );
		if ( false === $expires_ts || $expires_ts < time() ) {
			$wpdb->update(
				$table,
				array( 'verified' => 2 ),
				array( 'id' => $row->id ),
				array( '%d' ),
				array( '%d' )
			);
			return new WP_Error( 'otp_expired', 'کد تأیید منقضی شده. لطفاً دوباره درخواست دهید.', array( 'status' => 400 ) );
		}

		if ( (int) $row->attempts >= $max_attempts ) {
			self::block_phone( $phone );
			return new WP_Error( 'max_attempts', 'تعداد تلاش‌ها بیش از حد مجاز است. کمی بعد دوباره امتحان کنید.', array( 'status' => 400 ) );
		}

		if ( ! self::code_matches( (string) $row->code, $code ) ) {
			$new_attempts = (int) $row->attempts + 1;
			$wpdb->update(
				$table,
				array( 'attempts' => $new_attempts ),
				array( 'id' => $row->id ),
				array( '%d' ),
				array( '%d' )
			);

			if ( $new_attempts >= $max_attempts ) {
				self::block_phone( $phone );
			}

			return new WP_Error( 'invalid_code', 'کد تأیید اشتباه است. آخرین کد دریافتی را وارد کنید.', array( 'status' => 400 ) );
		}

		// Consume immediately (one-time use).
		$wpdb->update(
			$table,
			array(
				'verified' => 2,
				'attempts' => (int) $row->attempts,
			),
			array( 'id' => $row->id ),
			array( '%d', '%d' ),
			array( '%d' )
		);

		return array(
			'verified' => true,
			'type'     => $row->type,
			'phone'    => $phone,
		);
	}

	/**
	 * Resend OTP.
	 */
	public static function resend( string $phone, string $type = 'login' ): array|WP_Error {
		$settings = PanelShop_Settings::get( 'otp' );
		$cooldown = absint( $settings['resend_cooldown'] ?? 120 );
		$phone    = self::normalize_phone( $phone );
		$key      = 'panelshop_resend_' . md5( $phone );

		if ( get_transient( $key ) ) {
			$remaining = get_option( '_transient_timeout_' . $key, 0 ) - time();
			return new WP_Error(
				'resend_cooldown',
				sprintf(
					/* translators: %d: seconds */
					__( 'Please wait %d seconds before requesting a new code.', 'panelshop' ),
					max( 1, $remaining )
				),
				array( 'status' => 429 )
			);
		}

		set_transient( $key, 1, $cooldown );
		return self::send( $phone, $type );
	}

	/**
	 * Get client IP address (prefer REMOTE_ADDR; proxy headers only when trusted).
	 */
	public static function get_client_ip(): string {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Only honor X-Forwarded-For / Client-IP when behind a trusted reverse proxy.
		 * define( 'PANELSHOP_TRUST_PROXY', true ); in wp-config.php
		 */
		$trust_proxy = ( defined( 'PANELSHOP_TRUST_PROXY' ) && PANELSHOP_TRUST_PROXY )
			|| (bool) apply_filters( 'panelshop_trust_proxy_headers', false );

		if ( $trust_proxy ) {
			if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
				$candidate = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
				if ( self::is_valid_ip( $candidate ) ) {
					return $candidate;
				}
			}
			if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
				$parts     = explode( ',', (string) wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
				$candidate = sanitize_text_field( trim( $parts[0] ) );
				if ( self::is_valid_ip( $candidate ) ) {
					return $candidate;
				}
			}
			if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
				$candidate = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
				if ( self::is_valid_ip( $candidate ) ) {
					return $candidate;
				}
			}
		}

		return self::is_valid_ip( $remote ) ? $remote : '0.0.0.0';
	}

	/**
	 * Validate IPv4/IPv6.
	 */
	private static function is_valid_ip( string $ip ): bool {
		return (bool) filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Find user by phone number (exact meta / known username patterns only).
	 */
	public static function find_user_by_phone( string $phone ): ?WP_User {
		$phone     = self::normalize_phone( $phone );
		$alt_phone = ltrim( $phone, '0' );

		$meta_keys = array( 'panelshop_phone', 'billing_phone' );
		$values    = array_unique(
			array(
				$phone,
				$alt_phone,
				'+98' . $alt_phone,
				'98' . $alt_phone,
				'0' . $alt_phone,
			)
		);

		foreach ( $meta_keys as $meta_key ) {
			foreach ( $values as $value ) {
				if ( '' === $value ) {
					continue;
				}
				$users = get_users(
					array(
						'meta_key'   => $meta_key,
						'meta_value' => $value,
						'number'     => 1,
						'count_total'=> false,
					)
				);
				if ( ! empty( $users ) ) {
					return $users[0];
				}
			}
		}

		$username = 'ps_' . substr( $phone, -8 );
		$user     = get_user_by( 'login', $username );
		if ( $user ) {
			return $user;
		}

		$legacy = get_user_by( 'login', 'user_' . substr( $phone, -8 ) );
		if ( $legacy ) {
			return $legacy;
		}

		return null;
	}
}
