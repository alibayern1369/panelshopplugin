<?php
/**
 * Admin — Header widgets settings panel (server-rendered).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

$header     = PanelShop_Settings::get( 'header' );
$cart       = PanelShop_Settings::get( 'cart' );
$cart_icon  = trim( (string) ( $cart['mini_cart_icon'] ?? '' ) );
$hs         = wp_parse_args(
	is_array( $header ) ? $header : array(),
	PanelShop_Settings::get_defaults()['header'] ?? array()
);

$toggle_on = static function ( $value ): string {
	return ( ! isset( $value ) || false !== $value ) ? ' on' : '';
};
?>
<div class="ps-admin-card">
	<h3>مینی‌کارت هدر</h3>
	<div class="ps-admin-info">آیکون سبد خرید در هدر. تنظیمات رفتار سبد در تب «سبد خرید» است.</div>
	<div class="ps-field">
		<label>آیکون مینی‌کارت</label>
		<div class="ps-inline-actions">
			<input type="text" id="ps-mini-cart-icon-url" data-group="cart" data-key="mini_cart_icon" value="<?php echo esc_attr( $cart_icon ); ?>" dir="ltr" placeholder="https://...">
			<button type="button" class="button" id="ps-mini-cart-icon-pick">انتخاب از کتابخانه</button>
			<button type="button" class="button" id="ps-mini-cart-icon-clear">حذف</button>
		</div>
		<div id="ps-mini-cart-icon-preview" class="ps-logo-preview ps-mini-cart-icon-preview" <?php echo $cart_icon ? '' : 'hidden'; ?>>
			<?php if ( $cart_icon ) : ?>
				<img src="<?php echo esc_url( $cart_icon ); ?>" alt="" width="24" height="24">
			<?php endif; ?>
		</div>
		<div class="ps-admin-info">PNG، SVG یا WebP. حداکثر نمایش ۲۴×۲۴ پیکسل. خالی = آیکون پیش‌فرض.</div>
	</div>
</div>

<div class="ps-admin-card">
	<h3>مینی حساب کاربری</h3>
	<div class="ps-admin-info">برای مهمان فقط دکمه ورود نمایش داده می‌شود. بدون پیگیری سفارش.</div>
	<div class="ps-toggle">
		<div><label>فعال‌سازی مینی حساب</label></div>
		<button type="button" class="ps-switch<?php echo esc_attr( $toggle_on( $hs['mini_account_enabled'] ?? true ) ); ?>" data-group="header" data-key="mini_account_enabled" data-type="toggle"></button>
	</div>
	<div class="ps-field">
		<label>تراز پنل</label>
		<select data-group="header" data-key="mini_account_position">
			<option value="right" <?php selected( $hs['mini_account_position'] ?? 'right', 'right' ); ?>>راست</option>
			<option value="left" <?php selected( $hs['mini_account_position'] ?? 'right', 'left' ); ?>>چپ</option>
		</select>
	</div>
	<div class="ps-field">
		<label>آیکون حساب کاربری</label>
		<div class="ps-inline-actions">
			<input type="text" id="ps-mini-account-icon-url" data-group="header" data-key="mini_account_icon" value="<?php echo esc_attr( $hs['mini_account_icon'] ?? '' ); ?>" dir="ltr" placeholder="https://...">
			<button type="button" class="button" id="ps-mini-account-icon-pick">انتخاب از کتابخانه</button>
			<button type="button" class="button" id="ps-mini-account-icon-clear">حذف</button>
		</div>
		<div id="ps-mini-account-icon-preview" class="ps-logo-preview ps-mini-cart-icon-preview" <?php echo ! empty( $hs['mini_account_icon'] ) ? '' : 'hidden'; ?>>
			<?php if ( ! empty( $hs['mini_account_icon'] ) ) : ?>
				<img src="<?php echo esc_url( $hs['mini_account_icon'] ); ?>" alt="" width="24" height="24">
			<?php endif; ?>
		</div>
		<div class="ps-admin-info">حداکثر نمایش ۲۴×۲۴ پیکسل. خالی = آیکون پیش‌فرض.</div>
	</div>
	<div class="ps-field">
		<label>عنوان پنل مهمان</label>
		<input type="text" data-group="header" data-key="mini_account_guest_title" value="<?php echo esc_attr( $hs['mini_account_guest_title'] ?? 'ورود / ثبت‌نام' ); ?>">
	</div>
	<div class="ps-field">
		<label>متن پنل مهمان</label>
		<input type="text" data-group="header" data-key="mini_account_guest_text" value="<?php echo esc_attr( $hs['mini_account_guest_text'] ?? 'با شماره موبایل وارد شوید' ); ?>">
	</div>
	<div class="ps-field">
		<label>دکمه ورود مهمان</label>
		<input type="text" data-group="header" data-key="mini_account_guest_button" value="<?php echo esc_attr( $hs['mini_account_guest_button'] ?? 'ورود به حساب' ); ?>">
	</div>
</div>

<div class="ps-admin-card">
	<h3>جستجوی محصول (هدر)</h3>
	<div class="ps-admin-info">ویجت موبایل: <code dir="ltr">[panelshop_mobile_search]</code> — نوار تمام‌عرض برای منوی کناری.</div>
	<div class="ps-toggle">
		<div><label>فعال‌سازی جستجو</label></div>
		<button type="button" class="ps-switch<?php echo esc_attr( $toggle_on( $hs['header_search_enabled'] ?? true ) ); ?>" data-group="header" data-key="header_search_enabled" data-type="toggle"></button>
	</div>
	<div class="ps-field">
		<label>آیکون جستجو</label>
		<div class="ps-inline-actions">
			<input type="text" id="ps-header-search-icon-url" data-group="header" data-key="header_search_icon" value="<?php echo esc_attr( $hs['header_search_icon'] ?? '' ); ?>" dir="ltr" placeholder="https://...">
			<button type="button" class="button" id="ps-header-search-icon-pick">انتخاب از کتابخانه</button>
			<button type="button" class="button" id="ps-header-search-icon-clear">حذف</button>
		</div>
		<div id="ps-header-search-icon-preview" class="ps-logo-preview ps-mini-cart-icon-preview" <?php echo ! empty( $hs['header_search_icon'] ) ? '' : 'hidden'; ?>>
			<?php if ( ! empty( $hs['header_search_icon'] ) ) : ?>
				<img src="<?php echo esc_url( $hs['header_search_icon'] ); ?>" alt="" width="24" height="24">
			<?php endif; ?>
		</div>
	</div>
	<div class="ps-field">
		<label>عرض بازشده (px)</label>
		<input type="number" data-group="header" data-key="header_search_expanded_width" value="<?php echo esc_attr( (string) ( $hs['header_search_expanded_width'] ?? 260 ) ); ?>" min="180" max="420">
	</div>
	<div class="ps-field">
		<label>متن placeholder</label>
		<input type="text" data-group="header" data-key="header_search_placeholder" value="<?php echo esc_attr( $hs['header_search_placeholder'] ?? 'جستجو در محصولات...' ); ?>">
	</div>
	<div class="ps-field">
		<label>حداقل کاراکتر جستجو</label>
		<input type="number" data-group="header" data-key="header_search_min_chars" value="<?php echo esc_attr( (string) ( $hs['header_search_min_chars'] ?? 2 ) ); ?>" min="1" max="5">
	</div>
	<div class="ps-field">
		<label>تعداد نتایج</label>
		<input type="number" data-group="header" data-key="header_search_results_limit" value="<?php echo esc_attr( (string) ( $hs['header_search_results_limit'] ?? 6 ) ); ?>" min="3" max="12">
	</div>
</div>

<div class="ps-admin-card">
	<h3>شورت‌کدهای هدر</h3>
	<div class="ps-shortcode-row">
		<label>مینی‌کارت</label>
		<div class="ps-inline-actions">
			<input type="text" readonly value="[panelshop_mini_cart]" class="ps-shortcode-input" dir="ltr">
			<button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_mini_cart]">کپی</button>
		</div>
	</div>
	<div class="ps-shortcode-row">
		<label>مینی حساب</label>
		<div class="ps-inline-actions">
			<input type="text" readonly value="[panelshop_mini_account]" class="ps-shortcode-input" dir="ltr">
			<button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_mini_account]">کپی</button>
		</div>
	</div>
	<div class="ps-shortcode-row">
		<label>جستجو (هدر)</label>
		<div class="ps-inline-actions">
			<input type="text" readonly value="[panelshop_header_search]" class="ps-shortcode-input" dir="ltr">
			<button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_header_search]">کپی</button>
		</div>
	</div>
	<div class="ps-shortcode-row">
		<label>جستجو (موبایل)</label>
		<div class="ps-inline-actions">
			<input type="text" readonly value="[panelshop_mobile_search]" class="ps-shortcode-input" dir="ltr">
			<button type="button" class="button ps-copy-shortcode" data-shortcode="[panelshop_mobile_search]">کپی</button>
		</div>
	</div>
</div>
