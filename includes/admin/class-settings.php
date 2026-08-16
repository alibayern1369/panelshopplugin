<?php
/**
 * Plugin settings helper.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Settings {

	/**
	 * Get all default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'general' => array(
				'plugin_name'       => 'پنل‌شاپ',
				'store_phone'       => '',
				'store_email'       => '',
				'currency_label'       => 'تومان',
				'currency_icon'        => '',
				'currency_svg'         => '',
				'currency_icon_height' => '20',
				'redirect_after_login' => '',
				'developer_name'    => 'علی دلاور',
				'developer_url'     => 'https://klandweb.ir',
				'developer_phone'   => '09358807027',
			),
			'styling' => array(
				'primary_color'   => '#2563eb',
				'accent_color'    => '#22c55e',
				'border_radius'   => '12',
				'layout_max_width'=> '1280',
				'font_family'     => 'Vazirmatn',
				'rtl_enabled'     => true,
			),
			'dashboard' => array(
				'enabled_tabs'       => array( 'overview', 'orders', 'downloads', 'addresses', 'account', 'wishlist', 'notifications', 'support', 'branches' ),
				'show_stats'         => true,
				'show_recent_orders' => true,
				'support_title'      => 'پشتیبانی فروشگاه',
				'support_subtitle'   => 'برای پیگیری سفارش یا سوالات با ما در تماس باشید',
				'support_phone'      => '',
				'support_mobile'     => '',
				'support_hours'      => 'شنبه تا پنج‌شنبه، ۹ تا ۱۸',
			),
			'cart' => array(
				'mini_cart_enabled' => true,
				'ajax_add_to_cart'  => true,
				'show_item_count'   => true,
				'side_cart_position'=> 'right',
				'empty_cart_text'   => 'سبد خرید شما خالی است',
				'continue_shopping_text' => 'ادامه خرید',
				'add_to_cart_btn_color' => '#2563eb',
				'add_to_cart_btn_hover' => '#1d4ed8',
				'warranty_text'       => 'گارانتی اصالت و سلامت فیزیکی کالا',
				'low_stock_threshold' => 5,
				'mini_cart_icon'      => '',
				'mini_cart_icon_svg'  => '',
			),
			'header' => array(
				'mini_account_enabled'         => true,
				'mini_account_icon'            => '',
				'mini_account_position'        => 'right',
				'mini_account_guest_title'     => 'ورود / ثبت‌نام',
				'mini_account_guest_text'      => 'با شماره موبایل وارد شوید',
				'mini_account_guest_button'    => 'ورود به حساب',
				'header_search_enabled'        => true,
				'header_search_icon'           => '',
				'header_search_expanded_width' => 260,
				'header_search_placeholder'    => 'جستجو در محصولات...',
				'header_search_min_chars'      => 2,
				'header_search_results_limit'  => 6,
			),
			'checkout' => array(
				'steps_enabled'          => true,
				'guest_checkout'         => false,
				'show_order_notes'       => true,
				'use_wc_shipping'        => true,
				'use_wc_payment'         => true,
				'fallback_custom_shipping' => true,
				'fallback_custom_payment'  => true,
				'zarinpal_enabled'        => true,
				'zarinpal_merchant_id'    => '',
				'zarinpal_sandbox'        => false,
				'zarinpal_title'          => 'پرداخت آنلاین (زرین‌پال)',
				'zarinpal_subtitle'       => '',
				'zarinpal_logo'           => '',
				'zarinpal_payment_domain' => '',
				'zarinpal_api_base'       => '',
				'snapppay_enabled'        => false,
				'snapppay_client_id'      => '',
				'snapppay_client_secret'  => '',
				'snapppay_username'       => '',
				'snapppay_password'       => '',
				'snapppay_base_url'       => 'https://api.snapppay.ir',
				'snapppay_api_base'       => '',
				'snapppay_title'          => 'پرداخت اقساطی اسنپ‌پی',
				'snapppay_subtitle'       => '۴ قسط ماهانه بدون سود، چک و ضامن',
				'snapppay_logo'           => '',
				'method_icon_size'        => 52,
				'method_icon_radius'      => 10,
			),
			'legal' => array_merge(
				array(
					'about_title'           => 'درباره کامفی فیتس | برند لباس راحت و باکیفیت',
					'about_intro'           => 'کامفی فیتس (Comfy Fits) فروشگاه و برند لباس با تمرکز بر راحتی واقعی، فیت مناسب، پارچه‌های باکیفیت، دوخت تمیز و چاپ ماندگار برای استایل هرروزه.',
					'about_updated'         => '',
					'about_seo_title'       => 'درباره کامفی فیتس | Comfy Fits برند لباس',
					'about_seo_description' => 'درباره کامفی فیتس (Comfy Fits): برند لباس با پارچه‌های باکیفیت، دوخت استاندارد، چاپ پلاستیزول بادوام و طراحی مینیمال. آشنایی با فروشگاه کامفی فیتس و محصولات شاخص.',
					'about_content'         => "## خرید از کامفی فیتس\nاگر به‌دنبال لباس راحت با کیفیت قابل اعتماد هستید، خرید از کامفی فیتس یعنی انتخاب راحتی بدون قربانی‌کردن ظاهر، دوخت و دوام.\n\n## برند کامفی فیتس برای چه کسانی است؟\nبرای کسانی که لباس را برای زندگی واقعی می‌خواهند؛ استفاده روزانه، سفر، خانه، دانشگاه و استایل مینیمال بدون پیچیدگی.\n\n## تفاوت فروشگاه کامفی فیتس\nتمرکز روی جنس پارچه، کیفیت دوخت، فیت کاربردی و چاپ با دوام؛ همراه با شفافیت و احترام به مشتری.",
					'contact_title'           => 'تماس با کامفی فیتس',
					'contact_intro'           => 'برای سوال درباره سفارش، سایز، مرجوعی یا محصولات برند کامفی فیتس (Comfy Fits) از فرم زیر پیام بفرستید یا از راه‌های ارتباطی استفاده کنید.',
					'contact_updated'         => '',
					'contact_seo_title'       => 'تماس با کامفی فیتس | Comfy Fits',
					'contact_seo_description' => 'تماس با فروشگاه آنلاین کامفی فیتس (Comfy Fits)؛ فرم پیام، پشتیبانی سفارش و راه‌های ارتباطی برند لباس کامفی فیتس.',
					'contact_content'         => "## پشتیبانی مشتریان کامفی فیتس\nتیم پشتیبانی آماده پاسخگویی درباره سفارش، سایز، مرجوعی و وضعیت ارسال است.\n\n## قبل از ارسال پیام\nشماره سفارش و شماره موبایلی که با آن خرید کرده‌اید را آماده داشته باشید تا پیگیری سریع‌تر انجام شود.\n\n## همکاری و پیشنهادها\nبرای همکاری یا پیشنهاد محصول، از فرم تماس استفاده کنید؛ پیام شما بررسی می‌شود.",
					'terms_title'             => 'قوانین و مقررات',
					'terms_intro'             => 'لطفاً پیش از خرید از فروشگاه آنلاین کامفی فیتس (Comfy Fits) این قوانین را مطالعه کنید.',
					'terms_updated'           => '',
					'terms_seo_title'         => 'قوانین و مقررات کامفی فیتس | Comfy Fits',
					'terms_seo_description'   => 'قوانین و مقررات خرید از فروشگاه آنلاین لباس کامفی فیتس (Comfy Fits)؛ شرایط سفارش، پرداخت، ارسال و استفاده از خدمات.',
					'terms_content'           => "## پذیرش شرایط\nبا ثبت سفارش یا استفاده از خدمات فروشگاه کامفی فیتس، مشتری این قوانین را می‌پذیرد. متن حاضر چارچوب کلی ارائه خدمات است و جزئیات اجرایی ممکن است با به‌روزرسانی فروشگاه تغییر کند.\n\n## ثبت سفارش\nسفارش پس از تکمیل اطلاعات و انتخاب روش ارسال در سامانه ثبت می‌شود. تا زمان تأیید نهایی پرداخت (در صورت پرداخت آنلاین)، سفارش قطعی محسوب نمی‌شود.\n\n## قیمت و پرداخت\nقیمت نمایش‌داده‌شده در صفحه محصول مبنای فروش است. مبلغ نهایی در مرحله تسویه حساب مشخص می‌شود. پرداخت از طریق درگاه‌های فعال فروشگاه انجام می‌گیرد.\n\n## ارسال و تحویل\nزمان و هزینه ارسال بسته به روش انتخابی و مقصد متفاوت است و در تسویه حساب نمایش داده می‌شود. مسئولیت صحت آدرس و شماره تماس بر عهده مشتری است.\n\n## مشخصات کالا\nتلاش می‌شود تصاویر و توضیحات محصولات برند کامفی فیتس دقیق باشد؛ با این حال تفاوت جزئی رنگ یا بافت در نمایشگرهای مختلف طبیعی است.\n\n## مسئولیت مشتری\nانتخاب سایز و بررسی مشخصات پیش از خرید بر عهده مشتری است. در صورت نیاز به راهنمایی، از صفحه تماس با ما استفاده کنید.\n\n## تغییر قوانین\nفروشگاه می‌تواند این متن را به‌روزرسانی کند. نسخه منتشرشده در همین صفحه معتبر است. تاریخ بروزرسانی را می‌توانید در فیلد مربوطه در پنل ادمین ثبت کنید.\n\n## موضوعات قابل ویرایش توسط مدیریت\nمواردی مانند مهلت دقیق لغو سفارش، شرایط ویژه فروش، یا محدودیت‌های خاص را در همین بخش مطابق سیاست واقعی کسب‌وکار تکمیل کنید.",
					'returns_title'           => 'سیاست مرجوعی',
					'returns_intro'           => 'رضایت شما برای کامفی فیتس مهم است. شرایط مرجوعی و تعویض کالا را در ادامه بخوانید.',
					'returns_updated'         => '',
					'returns_seo_title'       => 'سیاست مرجوعی کامفی فیتس | Comfy Fits',
					'returns_seo_description' => 'سیاست مرجوعی و تعویض کالا در فروشگاه آنلاین کامفی فیتس (Comfy Fits)؛ شرایط پذیرش، مهلت درخواست و نکات مهم قبل از بازگرداندن لباس.',
					'returns_content'         => "## هدف سیاست مرجوعی\nهدف ما فراهم‌کردن تجربه خرید شفاف از برند لباس کامفی فیتس است. این سیاست چارچوب کلی مرجوعی را توضیح می‌دهد؛ جزئیات اجرایی را مدیریت فروشگاه می‌تواند مطابق رویه واقعی ویرایش کند.\n\n## مهلت درخواست\nدر صورت عدم رضایت از کالا، معمولاً می‌توانید تا چند روز پس از دریافت، درخواست مرجوعی یا تعویض ثبت کنید. <strong>مهلت دقیق را در این بخش مطابق سیاست فروشگاه خود وارد کنید</strong> (مثلاً ۷ روز کاری).\n\n## شرایط پذیرش\nکالا باید سالم، بدون نشانه استفاده نامتعارف، با اتیکت و در بسته‌بندی اولیه باشد. لباس‌هایی که شسته، لک‌شده یا تغییر شکل داده باشند معمولاً قابل پذیرش نیستند.\n\n## کالاهای غیرقابل مرجوعی\nمواردی مانند کالاهای شخصی‌سازی‌شده، کالاهای بهداشتی بازشده، یا محصولاتی که در توضیحات‌شان «غیرقابل مرجوعی» ذکر شده، ممکن است مشمول این سیاست نباشند. فهرست دقیق را اینجا تکمیل کنید.\n\n## روند درخواست\nاز طریق صفحه «تماس با ما» یا پشتیبانی فروشگاه، شماره سفارش و علت مرجوعی را اعلام کنید. پس از بررسی، راهنمای ارسال مرجوعی به شما اعلام می‌شود.\n\n## هزینه ارسال مرجوعی\nمسئولیت و مبلغ هزینه ارسال مرجوعی بسته به دلیل مرجوعی و سیاست فروشگاه متفاوت است. <strong>این بخش را مطابق رویه واقعی فروشگاه ویرایش کنید</strong>.\n\n## بازپرداخت یا تعویض\nپس از تأیید سلامت کالا، بازپرداخت یا تعویض طبق روش توافق‌شده انجام می‌شود. زمان دقیق واریز به بانک مبدأ یا روش پرداخت بستگی دارد.\n\n## نکته مهم\nاین متن جایگزین مشاوره حقوقی تخصصی نیست. برای انطباق کامل با الزامات کسب‌وکار خود، متن را در پنل ادمین بازبینی و تکمیل کنید.",
				),
				class_exists( 'PanelShop_Brand_Content' ) ? PanelShop_Brand_Content::legal_extras() : array()
			),
			'auth' => array(
				'otp_login_only'    => true,
				'auto_register'     => true,
				'redirect_url'      => '',
				'require_name'      => true,
				'custom_auth_page'  => true,
				'auth_page_title'   => 'ورود یا ثبت‌نام',
				'auth_page_subtitle'=> 'شماره موبایل خود را وارد کنید',
				'auth_button_text'  => 'ادامه',
				'auth_logo'         => '',
				'auth_store_subtitle' => 'فروشگاه آنلاین شما',
				'auth_powered_text' => 'قدرت گرفته از پنل‌شاپ',
			),
			'otp' => array(
				'code_length'       => 5,
				'expiry_seconds'    => 120,
				'max_attempts'      => 5,
				'resend_cooldown'   => 120,
				'phone_hourly_limit'=> 5,
				'email_fallback'    => false,
				'otp_enabled'       => true,
				'rate_limit_enabled'=> true,
				'lock_after_fail'   => true,
			),
			'sms' => array(
				'provider'          => 'melipayamak',
				'melipayamak_username' => '',
				'melipayamak_password' => '',
				'melipayamak_from'  => '',
				'melipayamak_otp_body_id'   => '',
				'melipayamak_order_body_id' => '',
				'melipayamak_customer_order_body_id' => '',
				'kavenegar_api_key' => '',
				'kavenegar_sender'  => '',
				'custom_api_url'    => '',
				'custom_api_key'    => '',
				'otp_template'      => 'کد تأیید شما: {code}',
				'order_notify_template' => 'سفارش #{order_id}
{customer_name} - {customer_phone}
{address}
{items}
مبلغ: {total}
ارسال: {shipping_method}
پرداخت: {payment_method}',
				'admin_phone'       => '',
				'admin_phones'      => '',
				'notify_new_order'  => true,
				'notify_customer_order_placed' => true,
				'customer_order_template' => 'مشتری گرامی {customer_name} 🌟 سفارش شما با موفقیت ثبت شد. 🧾 کد سفارش: {order_id} 💰 مبلغ: {total} 📦 وضعیت: {order_status} از اعتماد شما به «کامفی فیتس» سپاسگزاریم 💙',
				'notify_order_status' => false,
				'notify_shipped'    => false,
			),
			'api' => array(
				'rate_limit'        => 30,
				'enable_rest'       => true,
			),
			'security' => array(
				'max_otp_attempts'       => 5,
				'ip_rate_limit'          => 20,
				'block_duration'         => 3600,
				'protect_rest_api'       => true,
				'login_rate_limit'       => true,
				'recaptcha_enabled'      => false,
				'recaptcha_site_key'     => '',
				'recaptcha_secret_key'   => '',
				'recaptcha_min_score'    => 0.5,
				'hide_wp_login'          => false,
			),
			'integrations' => array(
				'replace_wc_checkout'   => false,
				'replace_wc_myaccount'  => false,
				'disable_wc_styles'     => true,
			),
			'elementor' => array(
				'widgets_enabled' => true,
				'widget_auth'     => true,
				'widget_checkout' => true,
				'widget_dashboard'=> true,
			'widget_cart'         => true,
			'widget_mini_cart'    => true,
			'widget_mini_account' => true,
			'widget_header_search'=> true,
			'widget_mobile_search'=> true,
			'widget_product_cart' => true,
				'widget_product_variations' => true,
				'widget_product_price'      => true,
				'widget_product_gallery'    => true,
				'widget_product_colors'     => true,
				'widget_product_attributes' => true,
				'widget_product_card_meta'  => true,
				'widget_product_single_actions' => true,
				'widget_product_card_wishlist'  => true,
				'widget_thankyou'     => true,
			),
			'shipping_methods' => array(
				array(
					'id'      => 1,
					'name'    => 'پست پیشتاز',
					'desc'    => 'تحویل ۲ تا ۴ روز کاری',
					'price'   => 45000,
					'time'    => '۲-۴ روز',
					'icon'    => 'truck',
					'logo'    => '',
					'enabled' => true,
				),
				array(
					'id'      => 2,
					'name'    => 'پیک موتوری',
					'desc'    => 'تحویل همان روز در تهران',
					'price'   => 85000,
					'time'    => 'امروز',
					'icon'    => 'bike',
					'logo'    => '',
					'enabled' => true,
				),
			),
			'payment_methods' => array(
				array(
					'id'          => 1,
					'name'        => 'پرداخت آنلاین',
					'desc'        => 'درگاه بانکی',
					'icon'        => 'credit-card',
					'logo'        => '',
					'type'        => 'redirect',
					'payment_url' => '',
					'enabled'     => true,
				),
				array(
					'id'          => 2,
					'name'        => 'پرداخت در محل',
					'desc'        => 'پرداخت هنگام تحویل',
					'icon'        => 'wallet',
					'logo'        => '',
					'type'        => 'cod',
					'payment_url' => '',
					'enabled'     => true,
				),
			),
		);
	}

	/**
	 * Groups stored as indexed lists (shipping/payment methods), not key-value maps.
	 *
	 * @param string $group Group key.
	 */
	private static function is_list_group( string $group ): bool {
		return in_array( $group, array( 'shipping_methods', 'payment_methods' ), true );
	}

	/**
	 * @param string $group Group key.
	 */
	public static function is_list_group_public( string $group ): bool {
		return self::is_list_group( $group );
	}

	/**
	 * Get a settings group.
	 *
	 * @param string $group Group key.
	 * @return array<string, mixed>
	 */
	public static function get( string $group ): array {
		$defaults = self::get_defaults();
		$default  = $defaults[ $group ] ?? array();
		$stored   = get_option( 'panelshop_' . $group, false );

		if ( false === $stored || ! is_array( $stored ) ) {
			return $default;
		}

		if ( self::is_list_group( $group ) ) {
			return $stored;
		}

		return array_merge( $default, $stored );
	}

	/**
	 * Update a settings group.
	 *
	 * @param string               $group Group key.
	 * @param array<string, mixed> $data Settings data.
	 */
	public static function update( string $group, array $data ): void {
		$defaults = self::get_defaults();
		$default  = $defaults[ $group ] ?? array();

		if ( ! self::is_list_group( $group ) && is_array( $default ) ) {
			$data = array_merge( $default, $data );
		}

		update_option( 'panelshop_' . $group, $data );
	}

	/**
	 * Get all settings merged.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		$all = array();
		foreach ( array_keys( self::get_defaults() ) as $group ) {
			$all[ $group ] = self::get( $group );
		}
		return $all;
	}

	/**
	 * Update all settings from array.
	 *
	 * @param array<string, mixed> $settings Settings.
	 */
	public static function update_all( array $settings ): void {
		$defaults = self::get_defaults();
		foreach ( $defaults as $group => $default ) {
			if ( ! isset( $settings[ $group ] ) ) {
				continue;
			}
			if ( is_array( $settings[ $group ] ) ) {
				self::update( $group, $settings[ $group ] );
			}
		}
		self::backup_all();
	}

	/**
	 * Snapshot all settings for reinstall / recovery.
	 */
	public static function backup_all(): void {
		update_option( 'panelshop_settings_backup', self::get_all(), false );
	}

	/**
	 * CSS font-family stack for --ps-font from admin styling settings.
	 */
	public static function get_font_family_css(): string {
		$styling = self::get( 'styling' );
		$font    = sanitize_key( (string) ( $styling['font_family'] ?? 'Vazirmatn' ) );

		$map = array(
			'Vazirmatn'  => "'Vazirmatn', system-ui, sans-serif",
			'IRANSans'   => "'IRANSans', 'Iranian Sans', Tahoma, sans-serif",
			'Ravagh'     => '"Ravagh", Tahoma, sans-serif',
			'Yekan'      => "'Yekan', 'Yekan Bakh', Tahoma, sans-serif",
			'system-ui'  => 'system-ui, -apple-system, Tahoma, sans-serif',
			'elementor'  => 'var(--e-global-typography-primary-font-family, "Ravagh", sans-serif)',
		);

		return $map[ $font ] ?? $map['Vazirmatn'];
	}

	/**
	 * Whether plugin should enqueue Vazirmatn @font-face bundle.
	 */
	public static function should_load_vazirmatn_font(): bool {
		$styling = self::get( 'styling' );
		return 'Vazirmatn' === sanitize_key( (string) ( $styling['font_family'] ?? 'Vazirmatn' ) );
	}
}
