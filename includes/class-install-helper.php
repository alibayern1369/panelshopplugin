<?php
/**
 * Install / duplicate detection and settings recovery.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Install_Helper {

	/**
	 * Run after activation or version upgrade.
	 */
	public static function on_plugin_ready(): void {
		self::recover_settings_from_backup();
		self::recover_zarinpal_from_backup();
		self::migrate_zarinpal_to_settings();
		self::ensure_settings_backup();
	}

	/**
	 * Create first backup when settings exist but snapshot was never saved.
	 */
	public static function ensure_settings_backup(): void {
		if ( false !== get_option( 'panelshop_settings_backup', false ) ) {
			return;
		}

		$checkout = PanelShop_Settings::get( 'checkout' );
		$sms      = PanelShop_Settings::get( 'sms' );

		$has_data = '' !== trim( (string) ( $checkout['zarinpal_merchant_id'] ?? '' ) )
			|| '' !== trim( (string) ( $sms['melipayamak_username'] ?? '' ) )
			|| '' !== trim( (string) ( $sms['kavenegar_api_key'] ?? '' ) );

		if ( $has_data ) {
			PanelShop_Settings::backup_all();
		}
	}

	/**
	 * Persist Zarinpal settings (merchant + CNAME API domain) after reinstall or legacy WC plugin.
	 */
	public static function migrate_zarinpal_to_settings(): void {
		$defaults = PanelShop_Settings::get_defaults()['checkout'] ?? array();
		$checkout = get_option( 'panelshop_checkout', false );
		if ( ! is_array( $checkout ) ) {
			$checkout = is_array( $defaults ) ? $defaults : array();
		}

		$changed = false;

		$merchant = trim( (string) ( $checkout['zarinpal_merchant_id'] ?? '' ) );
		if ( '' === $merchant ) {
			$legacy = get_option( 'woocommerce_WC_ZPal_settings', array() );
			if ( is_array( $legacy ) && ! empty( $legacy['merchantcode'] ) ) {
				$checkout['zarinpal_merchant_id'] = sanitize_text_field( (string) $legacy['merchantcode'] );
				$changed                          = true;
				if ( ! empty( $legacy['sandbox'] ) ) {
					$checkout['zarinpal_sandbox'] = true;
				}
			}
		}

		$domain = trim( (string) ( $checkout['zarinpal_payment_domain'] ?? '' ) );
		if ( '' === $domain ) {
			$suggested = self::resolve_zarinpal_payment_domain( $checkout );
			if ( '' !== $suggested ) {
				$checkout['zarinpal_payment_domain'] = $suggested;
				$changed                             = true;
			}
		}

		if ( ! isset( $checkout['zarinpal_enabled'] ) ) {
			$checkout['zarinpal_enabled'] = true;
			$changed                      = true;
		}

		if ( $changed ) {
			update_option( 'panelshop_checkout', $checkout );
			if ( class_exists( 'PanelShop_Settings' ) ) {
				PanelShop_Settings::backup_all();
			}
		}
	}

	/**
	 * Restore Zarinpal-only fields from backup when other settings still exist.
	 */
	public static function recover_zarinpal_from_backup(): void {
		$backup = get_option( 'panelshop_settings_backup', false );
		if ( ! is_array( $backup ) || empty( $backup['checkout'] ) || ! is_array( $backup['checkout'] ) ) {
			return;
		}

		$backup_checkout = $backup['checkout'];
		$checkout        = PanelShop_Settings::get( 'checkout' );
		$changed         = false;

		$zarinpal_keys = array(
			'zarinpal_merchant_id',
			'zarinpal_payment_domain',
			'zarinpal_api_base',
			'zarinpal_title',
			'zarinpal_subtitle',
			'zarinpal_logo',
			'zarinpal_sandbox',
			'zarinpal_enabled',
		);

		foreach ( $zarinpal_keys as $key ) {
			$current = $checkout[ $key ] ?? '';
			$stored  = $backup_checkout[ $key ] ?? '';

			if ( is_bool( $stored ) || is_bool( $current ) ) {
				if ( empty( $current ) && ! empty( $stored ) ) {
					$checkout[ $key ] = $stored;
					$changed          = true;
				}
				continue;
			}

			if ( '' === trim( (string) $current ) && '' !== trim( (string) $stored ) ) {
				$checkout[ $key ] = $stored;
				$changed          = true;
			}
		}

		if ( $changed ) {
			update_option( 'panelshop_checkout', $checkout );
			update_option( 'panelshop_settings_recovered_at', time() );
		}
	}

	/**
	 * Suggest CNAME payment subdomain (v1.1.2: payment.comfyfits.ir for API on foreign hosts).
	 *
	 * @param array<string, mixed> $checkout Current checkout settings.
	 */
	private static function resolve_zarinpal_payment_domain( array $checkout ): string {
		if ( defined( 'PANELSHOP_ZARINPAL_PAYMENT_DOMAIN' ) && PANELSHOP_ZARINPAL_PAYMENT_DOMAIN ) {
			$constant = trim( (string) PANELSHOP_ZARINPAL_PAYMENT_DOMAIN );
			if ( '' !== $constant ) {
				if ( ! preg_match( '#^https?://#i', $constant ) ) {
					$constant = 'https://' . $constant;
				}
				return untrailingslashit( esc_url_raw( $constant ) );
			}
		}

		$backup = get_option( 'panelshop_settings_backup', false );
		if ( is_array( $backup ) && ! empty( $backup['checkout']['zarinpal_payment_domain'] ) ) {
			return untrailingslashit( esc_url_raw( (string) $backup['checkout']['zarinpal_payment_domain'] ) );
		}

		$merchant = trim( (string) ( $checkout['zarinpal_merchant_id'] ?? '' ) );
		$legacy   = get_option( 'woocommerce_WC_ZPal_settings', array() );
		$has_ctx  = '' !== $merchant
			|| ( is_array( $legacy ) && ! empty( $legacy['merchantcode'] ) );

		if ( ! $has_ctx ) {
			return '';
		}

		$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $home_host ) || '' === $home_host ) {
			return '';
		}

		$home_host = preg_replace( '/^www\./', '', strtolower( $home_host ) );
		$candidate = 'https://payment.' . $home_host;

		if ( class_exists( 'PanelShop_Zarinpal_API' ) && PanelShop_Zarinpal_API::is_zarinpal_cname_proxy( $candidate ) ) {
			return $candidate;
		}

		$proxy_host = wp_parse_url( $candidate, PHP_URL_HOST );
		if ( is_string( $proxy_host ) && $proxy_host !== $home_host ) {
			return $candidate;
		}

		return '';
	}

	/**
	 * Restore settings when checkout/Zarinpal was wiped (e.g. after uninstall + reinstall).
	 */
	public static function recover_settings_from_backup(): void {
		$backup = get_option( 'panelshop_settings_backup', false );
		if ( ! is_array( $backup ) || empty( $backup ) ) {
			return;
		}

		if ( ! self::backup_has_useful_data( $backup ) ) {
			return;
		}

		if ( ! self::current_settings_look_reset() ) {
			return;
		}

		foreach ( $backup as $group => $data ) {
			if ( ! is_string( $group ) || ! is_array( $data ) ) {
				continue;
			}
			update_option( 'panelshop_' . $group, $data );
		}

		update_option( 'panelshop_settings_recovered_at', time() );
	}

	/**
	 * @param array<string, mixed> $backup Backup payload.
	 */
	private static function backup_has_useful_data( array $backup ): bool {
		$checkout = $backup['checkout'] ?? array();
		if ( ! is_array( $checkout ) ) {
			return false;
		}

		return '' !== trim( (string) ( $checkout['zarinpal_merchant_id'] ?? '' ) )
			|| '' !== trim( (string) ( $backup['sms']['melipayamak_username'] ?? '' ) )
			|| '' !== trim( (string) ( $backup['sms']['kavenegar_api_key'] ?? '' ) );
	}

	private static function current_settings_look_reset(): bool {
		$checkout = PanelShop_Settings::get( 'checkout' );
		$sms      = PanelShop_Settings::get( 'sms' );

		$merchant_empty = '' === trim( (string) ( $checkout['zarinpal_merchant_id'] ?? '' ) );
		$sms_empty      = '' === trim( (string) ( $sms['melipayamak_username'] ?? '' ) )
			&& '' === trim( (string) ( $sms['kavenegar_api_key'] ?? '' ) );

		return $merchant_empty && $sms_empty;
	}

	/**
	 * Current plugin folder slug (e.g. panelshop, panelshop-1, panelshop1).
	 */
	public static function get_plugin_folder_slug(): string {
		return basename( dirname( PANELSHOP_PLUGIN_FILE ) );
	}

	/**
	 * Whether the plugin lives in the canonical folder name.
	 */
	public static function is_canonical_folder(): bool {
		return 'panelshop' === self::get_plugin_folder_slug();
	}

	/**
	 * Admin notice when folder is panelshop-1 / panelshop1 instead of panelshop.
	 */
	public static function maybe_wrong_folder_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( self::is_canonical_folder() ) {
			return;
		}

		$folder = self::get_plugin_folder_slug();

		echo '<div class="notice notice-warning"><p><strong>PanelShop:</strong> ';
		printf(
			/* translators: %s: actual plugin folder name on server */
			esc_html__( 'افزونه در پوشه «%s» نصب شده — نه «panelshop». این معمولاً به‌خاطر آپلود zip از وردپرس یا وجود پوشه قبلی است.', 'panelshop' ),
			esc_html( $folder )
		);
		echo '<br><strong>' . esc_html__( 'راه‌حل (File Manager):', 'panelshop' ) . '</strong> ';
		echo esc_html__( '۱) افزونه را غیرفعال کنید  ۲) همه پوشه‌های panelshop* را حذف کنید (سطل زباله cPanel را هم خالی کنید)  ۳) پوشه جدید بسازید: panelshop  ۴) فایل‌های افزونه را داخل آن کپی کنید  ۵) فعال کنید.', 'panelshop' );
		echo '<br><code dir="ltr" style="direction:ltr;display:inline-block;margin-top:6px">wp-content/plugins/panelshop/panelshop.php</code>';
		echo '</p></div>';
	}

	/**
	 * @return array<int, string> Plugin basenames (e.g. panelshop/panelshop.php).
	 */
	public static function find_panelshop_plugin_files(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$found    = array();
		$plugins  = get_plugins();

		foreach ( $plugins as $plugin_file => $data ) {
			$name = (string) ( $data['Name'] ?? '' );
			$slug = dirname( $plugin_file );

			if ( 'PanelShop' !== $name && ! preg_match( '#^panelshop[\d-]*/panelshop\.php$#', $plugin_file ) ) {
				continue;
			}

			if ( false !== stripos( $plugin_file, 'panelshop' ) ) {
				$found[] = $plugin_file;
			}
		}

		return array_values( array_unique( $found ) );
	}

	/**
	 * Admin notice when more than one PanelShop folder is installed.
	 */
	public static function maybe_duplicate_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$files = self::find_panelshop_plugin_files();
		if ( count( $files ) < 2 ) {
			return;
		}

		$active = (array) get_option( 'active_plugins', array() );
		$list   = implode( ', ', array_map( 'esc_html', $files ) );

		echo '<div class="notice notice-error"><p><strong>PanelShop:</strong> ';
		echo esc_html__( 'چند پوشه افزونه نصب شده است. فقط یکی باید فعال باشد.', 'panelshop' );
		echo '<br><code dir="ltr" style="direction:ltr;display:inline-block;margin-top:6px">' . $list . '</code>';
		echo '<br>';
		echo esc_html__( 'از File Manager/FTP پوشه اضافی (مثل panelshop-1) را حذف کنید. برای آپدیت، فایل‌های داخل panelshop را Replace کنید — از «آپلود پلاگین» استفاده نکنید.', 'panelshop' );
		echo '</p></div>';
	}

	/**
	 * Notice after settings were auto-recovered from backup.
	 */
	/**
	 * Warn when Zarinpal is enabled but required fields are missing.
	 */
	public static function maybe_zarinpal_config_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! class_exists( 'PanelShop_Zarinpal_API' ) || ! PanelShop_Zarinpal_API::is_enabled() ) {
			return;
		}

		$checkout = PanelShop_Settings::get( 'checkout' );
		$merchant = trim( (string) ( $checkout['zarinpal_merchant_id'] ?? '' ) );
		$domain   = trim( (string) ( $checkout['zarinpal_payment_domain'] ?? '' ) );

		if ( '' === $merchant ) {
			$merchant = PanelShop_Zarinpal_API::get_merchant_id();
		}

		$missing = array();
		if ( '' === $merchant ) {
			$missing[] = __( 'مرچنت‌کد UUID', 'panelshop' );
		}
		if ( '' === $domain ) {
			$missing[] = __( 'دامنه CNAME API (مثلاً https://payment.comfyfits.ir)', 'panelshop' );
		}

		if ( empty( $missing ) ) {
			return;
		}

		$url = admin_url( 'admin.php?page=panelshop#checkout' );
		echo '<div class="notice notice-warning"><p><strong>PanelShop — زرین‌پال:</strong> ';
		echo esc_html__( 'درگاه فعال است ولی این موارد خالی است:', 'panelshop' );
		echo ' <code dir="ltr">' . esc_html( implode( ', ', $missing ) ) . '</code>. ';
		printf(
			'<a href="%s">%s</a>',
			esc_url( $url ),
			esc_html__( 'پنل‌شاپ → تسویه حساب', 'panelshop' )
		);
		echo '<br><span dir="ltr" style="direction:ltr;display:inline-block;margin-top:4px">Callback: ' . esc_html( home_url( '/?wc-api=panelshop_zarinpal' ) ) . '</span>';
		echo '</p></div>';
	}

	public static function maybe_recovery_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$recovered = (int) get_option( 'panelshop_settings_recovered_at', 0 );
		if ( ! $recovered || ( time() - $recovered ) > WEEK_IN_SECONDS ) {
			return;
		}

		echo '<div class="notice notice-success is-dismissible"><p><strong>PanelShop:</strong> ';
		echo esc_html__( 'تنظیمات از پشتیبان خودکار بازیابی شد (مرچنت زرین‌پال و سایر موارد). لطفاً یک بار در پنل‌شاپ بررسی و ذخیره کنید.', 'panelshop' );
		echo '</p></div>';
	}
}
