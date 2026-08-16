<?php
/**
 * Melipayamak SMS provider.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Melipayamak implements PanelShop_SMS_Provider_Interface {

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
		return 'melipayamak';
	}

	/**
	 * @inheritDoc
	 */
	public function send( string $phone, string $message ): bool|WP_Error {
		$username = $this->settings['melipayamak_username'] ?? '';
		$password = $this->settings['melipayamak_password'] ?? '';
		$from     = $this->settings['melipayamak_from'] ?? '';

		if ( empty( $username ) || empty( $password ) || empty( $from ) ) {
			return new WP_Error( 'sms_config', __( 'Melipayamak credentials are not configured.', 'panelshop' ) );
		}

		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );

		$body = wp_json_encode(
			array(
				'username' => $username,
				'password' => $password,
				'to'       => $phone,
				'from'     => $from,
				'text'     => $message,
				'isFlash'  => false,
			)
		);

		$response = wp_remote_post(
			'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body'    => $body,
			)
		);

		return $this->parse_rest_response( $response, true );
	}

	/**
	 * Send SMS via Melipayamak shared service pattern (SendByBaseNumber).
	 *
	 * @param string              $phone   Recipient phone.
	 * @param array<int, string>  $text    Pattern variables in order ({0}, {1}, …).
	 * @param int                 $body_id Approved pattern bodyId from Melipayamak panel.
	 */
	public function send_by_base_number( string $phone, array $text, int $body_id ): bool|WP_Error {
		$username = $this->settings['melipayamak_username'] ?? '';
		$password = $this->settings['melipayamak_password'] ?? '';

		if ( empty( $username ) || empty( $password ) ) {
			return new WP_Error( 'sms_config', 'اطلاعات ملی‌پیامک کامل نیست.' );
		}

		if ( $body_id <= 0 ) {
			return new WP_Error( 'invalid_body_id', 'کد متن الگو (bodyId) معتبر نیست.' );
		}

		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );
		$text  = array_map(
			static function ( $value ) {
				return self::sanitize_pattern_value( (string) $value );
			},
			$text
		);

		if ( ! class_exists( 'SoapClient' ) ) {
			return new WP_Error( 'soap_missing', 'افزونه SOAP PHP روی سرور فعال نیست. با هاست تماس بگیرید.' );
		}

		try {
			$client = new SoapClient(
				'http://api.payamak-panel.com/post/send.asmx?wsdl',
				array(
					'encoding'           => 'UTF-8',
					'connection_timeout' => 30,
					'cache_wsdl'         => WSDL_CACHE_NONE,
				)
			);

			$data = array(
				'username' => $username,
				'password' => $password,
				'text'     => $text,
				'to'       => $phone,
				'bodyId'   => $body_id,
			);

			$response = $client->SendByBaseNumber( $data );
			$result   = is_object( $response ) && isset( $response->SendByBaseNumberResult )
				? (string) $response->SendByBaseNumberResult
				: (string) $response;

			return $this->parse_pattern_result( $result );
		} catch ( SoapFault $e ) {
			return new WP_Error( 'soap_fault', 'خطای SOAP ملی‌پیامک: ' . $e->getMessage() );
		} catch ( Exception $e ) {
			return new WP_Error( 'sms_failed', 'خطا در ارسال الگوی ملی‌پیامک: ' . $e->getMessage() );
		}
	}

	/**
	 * Send OTP via Melipayamak dedicated API (template is set in Melipayamak panel).
	 *
	 * @param string $phone Recipient phone.
	 * @param string $code  Numeric OTP code.
	 */
	public function send_otp( string $phone, string $code ): bool|WP_Error {
		$username = $this->settings['melipayamak_username'] ?? '';
		$password = $this->settings['melipayamak_password'] ?? '';
		$from     = $this->settings['melipayamak_from'] ?? '';

		if ( empty( $username ) || empty( $password ) || empty( $from ) ) {
			return new WP_Error( 'sms_config', 'اطلاعات ملی‌پیامک کامل نیست.' );
		}

		$phone = PanelShop_OTP_Manager::normalize_phone( $phone );
		$code  = preg_replace( '/\D/', '', PanelShop_OTP_Manager::normalize_digits( $code ) );

		if ( '' === $code ) {
			return new WP_Error( 'invalid_code', 'کد OTP نامعتبر است.' );
		}

		$response = wp_remote_post(
			'https://rest.payamak-panel.com/api/SendSMS/SendOtp',
			array(
				'timeout' => 30,
				'body'    => array(
					'username' => $username,
					'password' => $password,
					'to'       => $phone,
					'from'     => $from,
					'code'     => $code,
				),
			)
		);

		return $this->parse_rest_response( $response, true );
	}

	/**
	 * Get configured OTP pattern bodyId.
	 */
	public function get_otp_body_id(): int {
		return absint( $this->settings['melipayamak_otp_body_id'] ?? 0 );
	}

	/**
	 * Get configured customer order-confirmation pattern bodyId.
	 */
	public function get_customer_order_body_id(): int {
		return absint( $this->settings['melipayamak_customer_order_body_id'] ?? 0 );
	}

	/**
	 * Get configured new-order pattern bodyId.
	 */
	public function get_order_body_id(): int {
		return absint( $this->settings['melipayamak_order_body_id'] ?? 0 );
	}

	/**
	 * Trim pattern variable for SMS length limits.
	 */
	private static function sanitize_pattern_value( string $value ): string {
		$value = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $value ) ) );

		if ( mb_strlen( $value ) > 200 ) {
			$value = mb_substr( $value, 0, 197 ) . '...';
		}

		return $value;
	}

	/**
	 * Parse SendByBaseNumber SOAP result.
	 */
	private function parse_pattern_result( string $raw ): bool|WP_Error {
		$raw = trim( $raw );

		if ( '' === $raw ) {
			return new WP_Error( 'sms_failed', 'پاسخ خالی از ملی‌پیامک (الگو).' );
		}

		if ( is_numeric( $raw ) ) {
			$value = (int) $raw;

			if ( $value > 0 ) {
				return true;
			}

			return new WP_Error( 'sms_failed', $this->translate_pattern_error_code( $value ) );
		}

		// recId success is often a long numeric string (> 15 digits per docs).
		if ( preg_match( '/^\d{10,}$/', $raw ) ) {
			return true;
		}

		if ( preg_match( '/^-?\d+$/', $raw ) ) {
			$value = (int) $raw;
			if ( $value > 0 ) {
				return true;
			}
			return new WP_Error( 'sms_failed', $this->translate_pattern_error_code( $value ) );
		}

		return new WP_Error( 'sms_failed', 'ملی‌پیامک (الگو): ' . $raw );
	}

	/**
	 * Parse Melipayamak REST API response.
	 *
	 * @param array|WP_Error $response     HTTP response.
	 * @param bool           $json_fallback Try JSON body parsing.
	 */
	private function parse_rest_response( array|WP_Error $response, bool $json_fallback = true ): bool|WP_Error {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$http_code = wp_remote_retrieve_response_code( $response );
		$raw       = trim( (string) wp_remote_retrieve_body( $response ) );

		if ( $http_code < 200 || $http_code >= 300 ) {
			return new WP_Error( 'sms_failed', 'خطا در ارسال پیامک ملی‌پیامک. ' . $raw );
		}

		if ( is_numeric( $raw ) ) {
			$value = (int) $raw;
			if ( $value > 0 ) {
				return true;
			}
			return new WP_Error( 'sms_failed', $this->translate_error_code( $value ) );
		}

		if ( $json_fallback ) {
			$data = json_decode( $raw, true );
			if ( is_array( $data ) && isset( $data['Value'] ) && is_numeric( $data['Value'] ) ) {
				$value = (int) $data['Value'];
				if ( $value > 0 ) {
					return true;
				}
				return new WP_Error( 'sms_failed', $this->translate_error_code( $value ) );
			}
		}

		if ( '' === $raw ) {
			return new WP_Error( 'sms_failed', 'پاسخ خالی از ملی‌پیامک.' );
		}

		return true;
	}

	/**
	 * Human-readable Melipayamak SendByBaseNumber error codes.
	 */
	private function translate_pattern_error_code( int $code ): string {
		$messages = array(
			-19 => 'از محدودیت ساعتی فراتر رفته‌اید.',
			-18 => 'شماره گیرنده نامعتبر است.',
			-17 => 'متن پیامک خالی است.',
			-16 => 'شماره گیرنده یافت نشد.',
			-12 => 'مدارک کاربر در ملی‌پیامک کامل نیست.',
			-11 => 'پیامک ارسال نشد.',
			-10 => 'متن پیامک حاوی لینک است.',
			-7  => 'خطا در شماره فرستنده — با پشتیبانی تماس بگیرید.',
			-6  => 'خطای داخلی ملی‌پیامک — با پشتیبانی تماس بگیرید.',
			-5  => 'متغیرهای ارسالی با الگوی تأییدشده همخوانی ندارند (ترتیب یا تعداد).',
			-4  => 'کد متن (bodyId) صحیح نیست یا هنوز تأیید نشده.',
			-3  => 'خط ارسالی در سیستم تعریف نشده است.',
			-2  => 'هر بار فقط یک شماره گیرنده مجاز است.',
			-1  => 'دسترسی وب‌سرویس غیرفعال است.',
			0   => 'نام کاربری یا رمز ملی‌پیامک اشتباه است.',
			2   => 'اعتبار پنل ملی‌پیامک کافی نیست.',
			6   => 'سامانه ملی‌پیامک در حال بروزرسانی است.',
			7   => 'متن حاوی کلمه فیلتر شده است.',
			10  => 'کاربر ملی‌پیامک فعال نیست.',
			11  => 'پیامک ارسال نشد.',
			12  => 'مدارک کاربر در ملی‌پیامک کامل نیست.',
			108 => 'IP شما در ملی‌پیامک مسدود شده است.',
			109 => 'IP مجاز در پنل ملی‌پیامک تنظیم نشده است.',
			110 => 'در ملی‌پیامک باید از ApiKey استفاده کنید.',
		);

		if ( isset( $messages[ $code ] ) ) {
			return $messages[ $code ] . ' (کد ' . $code . ')';
		}

		if ( $code < 0 ) {
			return 'خطای الگوی ملی‌پیامک: ' . $code;
		}

		return 'ملی‌پیامک الگو را رد کرد. (کد ' . $code . ')';
	}

	/**
	 * Human-readable Melipayamak REST error codes.
	 */
	private function translate_error_code( int $code ): string {
		$messages = array(
			0   => 'نام کاربری یا رمز ملی‌پیامک اشتباه است.',
			2   => 'اعتبار پنل ملی‌پیامک کافی نیست.',
			3   => 'محدودیت ارسال روزانه ملی‌پیامک.',
			4   => 'محدودیت حجم ارسال ملی‌پیامک.',
			5   => 'شماره فرستنده ملی‌پیامک معتبر نیست.',
			6   => 'سامانه ملی‌پیامک در حال بروزرسانی است.',
			7   => 'متن پیامک حاوی کلمه فیلتر شده است. متن را در پنل ملی‌پیامک بررسی کنید.',
			9   => 'ارسال از خطوط عمومی از طریق وب‌سرویس مجاز نیست.',
			10  => 'کاربر ملی‌پیامک فعال نیست.',
			11  => 'پیامک ارسال نشد.',
			12  => 'مدارک کاربر در ملی‌پیامک کامل نیست.',
			14  => 'متن پیامک حاوی لینک است.',
			15  => 'برای چند شماره باید «لغو11» در متن باشد.',
			16  => 'شماره گیرنده یافت نشد.',
			17  => 'متن پیامک خالی است.',
			18  => 'شماره گیرنده نامعتبر است.',
			35  => 'شماره در لیست سیاه مخابرات است.',
			108 => 'IP شما در ملی‌پیامک مسدود شده است.',
			109 => 'IP مجاز در پنل ملی‌پیامک تنظیم نشده است.',
			110 => 'در ملی‌پیامک باید از ApiKey استفاده کنید.',
		);

		if ( isset( $messages[ $code ] ) ) {
			return $messages[ $code ] . ' (کد ' . $code . ')';
		}

		if ( $code < 0 ) {
			return 'خطای ملی‌پیامک: ' . $code;
		}

		return 'ملی‌پیامک پیام را رد کرد. (کد ' . $code . ')';
	}
}
