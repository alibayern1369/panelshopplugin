<?php
/**
 * Dashboard support tab.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

$support_settings = isset( $support_settings ) && is_array( $support_settings )
	? $support_settings
	: PanelShop_Settings::get( 'dashboard' );

$support_title    = $support_settings['support_title'] ?? 'پشتیبانی فروشگاه';
$support_subtitle = $support_settings['support_subtitle'] ?? 'برای پیگیری سفارش یا سوالات با ما در تماس باشید';
$support_phone    = trim( (string) ( $support_settings['support_phone'] ?? '' ) );
$support_mobile   = trim( (string) ( $support_settings['support_mobile'] ?? '' ) );
$support_hours    = trim( (string) ( $support_settings['support_hours'] ?? '' ) );
$has_contact      = $support_phone || $support_mobile;
?>
<h1 class="ps-page-title"><?php echo esc_html( $support_title ); ?></h1>

<?php if ( $support_subtitle ) : ?>
	<p class="ps-support-intro"><?php echo esc_html( $support_subtitle ); ?></p>
<?php endif; ?>

<?php if ( $has_contact ) : ?>
	<div class="ps-support-contact-grid">
		<?php if ( $support_phone ) : ?>
			<a class="ps-support-contact-card" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $support_phone ) ); ?>">
				<span class="ps-support-contact-icon" aria-hidden="true">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
				</span>
				<span class="ps-support-contact-body">
					<span class="ps-support-contact-label">تلفن ثابت</span>
					<strong class="ps-support-contact-value" dir="ltr"><?php echo esc_html( $support_phone ); ?></strong>
				</span>
				<span class="ps-support-contact-action">تماس</span>
			</a>
		<?php endif; ?>

		<?php if ( $support_mobile ) : ?>
			<a class="ps-support-contact-card ps-support-contact-card--mobile" href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $support_mobile ) ); ?>">
				<span class="ps-support-contact-icon" aria-hidden="true">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
				</span>
				<span class="ps-support-contact-body">
					<span class="ps-support-contact-label">موبایل پشتیبانی</span>
					<strong class="ps-support-contact-value" dir="ltr"><?php echo esc_html( $support_mobile ); ?></strong>
				</span>
				<span class="ps-support-contact-action">تماس</span>
			</a>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( $support_hours ) : ?>
	<div class="ps-support-hours-card">
		<span class="ps-support-hours-icon" aria-hidden="true">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
		</span>
		<div>
			<span class="ps-support-hours-label">ساعات پاسخگویی</span>
			<p><?php echo esc_html( $support_hours ); ?></p>
		</div>
	</div>
<?php endif; ?>

<div class="ps-support-tickets-section">
	<h2 class="ps-section-title">تیکت‌های پشتیبانی</h2>
	<div id="ps-support-tickets-list" class="ps-support-tickets-list">
		<p class="ps-loading">در حال بارگذاری…</p>
	</div>
	<button type="button" class="ps-support-add-dashed" id="ps-new-ticket-btn">
		<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
		ارسال تیکت جدید
	</button>
</div>

<div id="ps-support-modal" class="ps-modal ps-support-modal" style="display:none" aria-hidden="true">
	<div class="ps-modal-backdrop" data-close-support-modal></div>
	<div class="ps-modal-content">
		<div class="ps-modal-header">
			<h3>تیکت جدید</h3>
			<button type="button" class="ps-modal-close" data-close-support-modal aria-label="بستن">×</button>
		</div>
		<div class="ps-modal-body">
			<div class="ps-form-group">
				<label for="ps-support-subject">موضوع</label>
				<input type="text" id="ps-support-subject" class="ps-input" placeholder="مثلاً مشکل در سفارش">
			</div>
			<div class="ps-form-group">
				<label for="ps-support-message">پیام</label>
				<textarea id="ps-support-message" class="ps-input ps-textarea" rows="5" placeholder="متن پیام شما…"></textarea>
			</div>
		</div>
		<div class="ps-modal-footer">
			<button type="button" class="ps-btn ps-btn-outline" data-close-support-modal>انصراف</button>
			<button type="button" class="ps-btn ps-btn-primary" id="ps-send-support">ارسال تیکت</button>
		</div>
		<div id="ps-support-message-box" class="ps-message" style="display:none;margin:0 20px 16px"></div>
	</div>
</div>
