<?php
/**
 * Auth form template.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

$general = PanelShop_Settings::get( 'general' );
$auth_settings = PanelShop_Settings::get( 'auth' );
$plugin_name = $general['plugin_name'] ?? 'پنل‌شاپ';
$auth_title = $auth_settings['auth_page_title'] ?? 'ورود یا ثبت‌نام';
$auth_subtitle = $auth_settings['auth_page_subtitle'] ?? 'شماره موبایل خود را وارد کنید';
$auth_button = $auth_settings['auth_button_text'] ?? 'ادامه';
$auth_logo = trim( (string) ( $auth_settings['auth_logo'] ?? '' ) );
$auth_store_subtitle = $auth_settings['auth_store_subtitle'] ?? 'فروشگاه آنلاین شما';
$auth_powered_text = $auth_settings['auth_powered_text'] ?? 'قدرت گرفته از پنل‌شاپ';
?>
<div id="panelshop-auth" class="panelshop-auth ps-page-shell" dir="rtl">
	<div class="ps-auth-bg"></div>
	<div class="ps-auth-blobs" aria-hidden="true">
		<div class="ps-auth-blob ps-auth-blob-1"></div>
		<div class="ps-auth-blob ps-auth-blob-2"></div>
	</div>
	<div class="ps-auth-container">
		<div class="ps-auth-header">
			<div class="ps-auth-logo">
				<?php if ( $auth_logo ) : ?>
					<img src="<?php echo esc_url( $auth_logo ); ?>" alt="<?php echo esc_attr( $plugin_name ); ?>" class="ps-auth-logo-img">
				<?php else : ?>
					<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5L12 3z"/></svg>
				<?php endif; ?>
			</div>
			<h1 class="ps-auth-title"><?php echo esc_html( $plugin_name ); ?></h1>
			<p class="ps-auth-subtitle"><?php echo esc_html( $auth_store_subtitle ); ?></p>
		</div>

		<div class="ps-auth-card">
			<div class="ps-auth-steps" id="ps-auth-steps">
				<div class="ps-step active" data-step="phone"><span>۱</span></div>
				<div class="ps-step-line"></div>
				<div class="ps-step" data-step="otp"><span>۲</span></div>
				<div class="ps-step-line ps-step-register-line" style="display:none"></div>
				<div class="ps-step ps-step-register" data-step="register" style="display:none"><span>۳</span></div>
			</div>

			<div class="ps-auth-body">
				<div class="ps-auth-step" id="ps-step-phone">
					<div class="ps-step-header">
						<h2><?php echo esc_html( $auth_title ); ?></h2>
						<p><?php echo esc_html( $auth_subtitle ); ?></p>
					</div>
					<div class="ps-form-group">
						<label for="ps-phone">شماره موبایل</label>
						<div class="ps-input-icon">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
							<input type="tel" id="ps-phone" class="ps-input" placeholder="۰۹۱۲۳۴۵۶۷۸۹" maxlength="11" dir="ltr" autocomplete="tel">
						</div>
					</div>
					<button type="button" id="ps-phone-submit" class="ps-btn ps-btn-primary ps-btn-block">
						<?php echo esc_html( $auth_button ); ?>
					</button>
					<div class="ps-info-box">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
						<p>کد تأیید ۵ رقمی به شماره موبایل شما پیامک می‌شود.</p>
					</div>
					<div id="ps-auth-error" class="ps-auth-error" role="alert"></div>
				</div>

				<div class="ps-auth-step" id="ps-step-otp" style="display:none">
					<button type="button" class="ps-back-btn" id="ps-otp-back">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
						بازگشت
					</button>
					<div class="ps-step-header">
						<div class="ps-otp-icon">
							<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5L12 3z"/></svg>
						</div>
						<h2>کد تأیید را وارد کنید</h2>
						<p><span id="ps-otp-hint">کد تأیید به شماره </span><strong id="ps-otp-phone" dir="ltr"></strong> ارسال شد</p>
						<span class="ps-new-user-badge" id="ps-new-user-badge" style="display:none">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
							حساب جدید برای شما ایجاد می‌شود
						</span>
					</div>
					<div id="ps-otp-inputs" class="ps-otp-inputs" dir="ltr"></div>
					<input
						type="text"
						id="ps-otp-hidden"
						class="ps-otp-hidden"
						name="one-time-code"
						autocomplete="one-time-code"
						inputmode="numeric"
						pattern="[0-9]*"
						autocapitalize="off"
						autocorrect="off"
						spellcheck="false"
						aria-hidden="true"
						tabindex="-1"
					>
					<div id="ps-otp-error" class="ps-auth-error" role="alert"></div>
					<div id="ps-dev-code" class="ps-dev-code"></div>
					<button type="button" class="ps-clear-otp" id="ps-clear-otp">پاک کردن کد</button>
					<div class="ps-resend-area">
						<p id="ps-resend-timer">ارسال مجدد تا <span id="ps-countdown" dir="ltr">۲:۰۰</span></p>
						<button type="button" id="ps-resend-btn" class="ps-resend-btn" style="display:none">ارسال مجدد کد</button>
					</div>
					<div class="ps-loading-indicator" id="ps-otp-loading" style="display:none">
						<span class="ps-spinner"></span>
						در حال بررسی…
					</div>
				</div>

				<div class="ps-auth-step" id="ps-step-register" style="display:none">
					<button type="button" class="ps-back-btn" id="ps-register-back">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
						بازگشت
					</button>
					<div class="ps-step-header">
						<h2>تکمیل اطلاعات</h2>
						<p>نام و نام خانوادگی خود را وارد کنید</p>
					</div>
					<div class="ps-form-group">
						<label for="ps-first-name">نام</label>
						<input type="text" id="ps-first-name" class="ps-input" placeholder="نام خود را وارد کنید">
					</div>
					<div class="ps-form-group">
						<label for="ps-last-name">نام خانوادگی</label>
						<input type="text" id="ps-last-name" class="ps-input" placeholder="نام خانوادگی خود را وارد کنید">
					</div>
					<button type="button" id="ps-register-submit" class="ps-btn ps-btn-primary ps-btn-block">
						تکمیل ثبت‌نام و ورود
					</button>
					<div id="ps-register-error" class="ps-auth-error" role="alert"></div>
				</div>

				<div class="ps-auth-step" id="ps-step-success" style="display:none">
					<div class="ps-success">
						<div class="ps-success-icon">
							<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>
							<div class="ps-pulse-ring"></div>
						</div>
						<h2 id="ps-success-title">ورود موفق!</h2>
						<p id="ps-success-message">خوش آمدید! در حال انتقال به پنل کاربری…</p>
						<p class="ps-success-phone">شماره: <strong id="ps-success-phone-value" dir="ltr"></strong></p>
						<div class="ps-progress-bar"><div class="ps-progress-fill"></div></div>
					</div>
				</div>
			</div>
		</div>

		<p class="ps-auth-footer">
			<?php echo esc_html( $auth_powered_text ); ?>
		</p>
	</div>
</div>
