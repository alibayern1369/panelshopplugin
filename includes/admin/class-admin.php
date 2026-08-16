<?php
/**
 * Admin panel.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Admin {

	/**
	 * Add admin menu.
	 */
	public function add_admin_menu(): void {
		add_menu_page(
			'پنل‌شاپ',
			'پنل‌شاپ',
			'manage_options',
			'panelshop',
			array( $this, 'render_admin_page' ),
			'dashicons-store',
			56
		);
	}

	/**
	 * Enqueue admin assets.
	 */
	public function enqueue_assets( string $hook ): void {
		if ( 'toplevel_page_panelshop' !== $hook ) {
			return;
		}

		wp_enqueue_media();

		if ( PanelShop_Settings::should_load_vazirmatn_font() ) {
			wp_enqueue_style(
				'panelshop-admin-fonts',
				PANELSHOP_PLUGIN_URL . 'assets/css/fonts.css',
				array(),
				PANELSHOP_VERSION
			);
		}

		wp_enqueue_style(
			'panelshop-admin',
			PANELSHOP_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			PANELSHOP_VERSION
		);

		wp_add_inline_style(
			'panelshop-admin',
			':root { --ps-font: ' . PanelShop_Settings::get_font_family_css() . '; }'
		);

		wp_enqueue_script(
			'panelshop-admin-icons',
			PANELSHOP_PLUGIN_URL . 'assets/js/icons.js',
			array(),
			PANELSHOP_VERSION,
			true
		);

		wp_enqueue_script(
			'panelshop-admin',
			PANELSHOP_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'panelshop-admin-icons' ),
			PANELSHOP_VERSION,
			true
		);

		wp_localize_script(
			'panelshop-admin',
			'panelshopAdmin',
			array(
				'apiUrl'    => rest_url( 'panelshop/v1/' ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'ajaxNonce' => wp_create_nonce( 'panelshop_nonce' ),
				'settings'  => PanelShop_Settings::get_all(),
				'pages'     => PanelShop_Activator::get_page_urls(),
				'headerDefaults' => PanelShop_Settings::get_defaults()['header'] ?? array(),
				'tabLabels'      => array(
					'general'        => 'تنظیمات عمومی',
					'styling'        => 'ظاهر و برندینگ',
					'dashboard'      => 'داشبورد کاربری',
					'cart'           => 'سبد خرید',
					'header'         => 'هدر',
					'checkout'       => 'تسویه حساب',
					'legal'          => 'صفحات محتوا',
					'auth'           => 'ورود / ثبت‌نام',
					'otp'            => 'رمز یکبار مصرف',
					'sms'            => 'سرویس پیامک',
					'api'            => 'وب سرویس / API',
					'notifications'  => 'اعلان‌ها',
					'security'       => 'امنیت',
					'integrations'   => 'یکپارچه‌سازی',
					'elementor'      => 'ویجت‌های المنتور',
				),
				'paymentUrls' => array(
					'callbackSample' => home_url( '/?panelshop_zarinpal_return=1&order_id=123&key=wc_order_xxxxx' ),
					'returnSample'   => add_query_arg(
						array(
							'order_id' => '123',
							'key'      => 'wc_order_xxxxx',
						),
						PanelShop_Checkout_Handler::get_thank_you_base_url()
					),
					'gateways' => PanelShop_Checkout_Handler::get_gateway_callback_urls(),
				),
				'i18n'      => array(
					'saved'           => 'تنظیمات با موفقیت ذخیره شد.',
					'error'           => 'خطا در ذخیره تنظیمات.',
					'confirm'         => 'تنظیمات به حالت اولیه بازگردانده شود؟',
					'saving'          => 'در حال ذخیره…',
					'reset'           => 'بازنشانی',
					'save'            => 'ذخیره تنظیمات',
					'cancel'          => 'انصراف',
					'close'           => 'بستن',
					'modalSave'       => 'ذخیره',
					'copied'          => 'شورت‌کد کپی شد.',
					'smsSent'         => 'پیامک تست ارسال شد.',
					'smsError'        => 'خطا در ارسال پیامک.',
					'nameRequired'    => 'نام الزامی است.',
					'notifRequired'   => 'عنوان و متن اعلان الزامی است.',
					'loadingNotifs'   => 'در حال بارگذاری اعلان‌ها…',
					'noNotifs'        => 'اعلانی ثبت نشده است.',
					'loadNotifsError' => 'خطا در بارگذاری اعلان‌ها.',
					'pickLogo'        => 'انتخاب از کتابخانه',
					'removeLogo'      => 'حذف لوگو',
					'logoUrl'         => 'آدرس لوگو (اختیاری)',
					'paymentType'     => 'نوع پرداخت',
					'paymentUrl'      => 'لینک پرداخت',
					'paymentUrlHelp'  => 'متغیرها: {order_id} {order_number} {order_key} {order_total} {return_url}',
				),
			)
		);
	}

	/**
	 * Render admin page.
	 */
	public function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap" id="panelshop-admin" dir="rtl" lang="fa">
			<div class="ps-admin-layout">
				<aside class="ps-admin-sidebar">
					<div class="ps-admin-logo">
						<span class="dashicons dashicons-store" aria-hidden="true"></span>
						<div class="ps-admin-logo-text">
							<h2>پنل‌شاپ</h2>
							<span class="ps-version">نسخه <?php echo esc_html( PANELSHOP_VERSION ); ?></span>
						</div>
					</div>
					<nav class="ps-admin-nav" id="ps-admin-nav" aria-label="بخش‌های تنظیمات">
						<div class="ps-nav-group">
							<span class="ps-nav-group-label">پایه</span>
							<button type="button" class="ps-admin-tab active" data-tab="general">تنظیمات عمومی</button>
							<button type="button" class="ps-admin-tab" data-tab="styling">ظاهر و برندینگ</button>
						</div>
						<div class="ps-nav-group">
							<span class="ps-nav-group-label">بخش‌های فروشگاه</span>
							<button type="button" class="ps-admin-tab" data-tab="dashboard">داشبورد کاربری</button>
							<button type="button" class="ps-admin-tab" data-tab="cart">سبد خرید</button>
							<button type="button" class="ps-admin-tab" data-tab="header">هدر</button>
							<button type="button" class="ps-admin-tab" data-tab="checkout">تسویه حساب</button>
							<button type="button" class="ps-admin-tab" data-tab="legal">صفحات محتوا</button>
							<button type="button" class="ps-admin-tab" data-tab="auth">ورود / ثبت‌نام</button>
						</div>
						<div class="ps-nav-group">
							<span class="ps-nav-group-label">سرویس‌ها</span>
							<button type="button" class="ps-admin-tab" data-tab="otp">رمز یکبار مصرف</button>
							<button type="button" class="ps-admin-tab" data-tab="sms">سرویس پیامک</button>
							<button type="button" class="ps-admin-tab" data-tab="api">وب‌سرویس API</button>
						</div>
						<div class="ps-nav-group">
							<span class="ps-nav-group-label">پیشرفته</span>
							<button type="button" class="ps-admin-tab" data-tab="notifications">اعلان‌ها</button>
							<button type="button" class="ps-admin-tab" data-tab="security">امنیت</button>
							<button type="button" class="ps-admin-tab" data-tab="integrations">یکپارچه‌سازی</button>
							<button type="button" class="ps-admin-tab" data-tab="elementor">ویجت‌های المنتور</button>
						</div>
					</nav>
				</aside>

				<main class="ps-admin-content">
					<div class="ps-admin-header">
						<div class="ps-admin-header-main">
							<h1 id="ps-admin-title">تنظیمات عمومی</h1>
							<p class="ps-admin-subtitle">مدیریت تنظیمات فروشگاه فارسی پنل‌شاپ</p>
						</div>
						<div class="ps-admin-actions">
							<button type="button" class="button ps-btn-ghost" id="ps-reset-settings">بازنشانی</button>
							<button type="button" class="button button-primary ps-btn-save" id="ps-save-settings">ذخیره تنظیمات</button>
						</div>
					</div>
					<div id="ps-admin-message" class="ps-admin-message" hidden role="status"></div>
					<template id="ps-tpl-panel-header"><?php PanelShop_Frontend::load_template( 'admin/panel-header' ); ?></template>
					<div id="ps-admin-panels" class="ps-admin-panels"></div>
				</main>
			</div>

			<div id="ps-admin-modal" class="ps-admin-modal" hidden aria-hidden="true">
				<div class="ps-admin-modal-backdrop"></div>
				<div class="ps-admin-modal-box" role="dialog" aria-modal="true" aria-labelledby="ps-admin-modal-title">
					<div class="ps-admin-modal-header">
						<h3 id="ps-admin-modal-title"></h3>
						<button type="button" class="ps-admin-modal-close" aria-label="بستن">&times;</button>
					</div>
					<div class="ps-admin-modal-body" id="ps-admin-modal-body"></div>
					<div class="ps-admin-modal-footer">
						<button type="button" class="button ps-admin-modal-close">انصراف</button>
						<button type="button" class="button button-primary" id="ps-admin-modal-save">ذخیره</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
