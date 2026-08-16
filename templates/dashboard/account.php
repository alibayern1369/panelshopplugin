<?php
defined( 'ABSPATH' ) || exit;
$user            = wp_get_current_user();
$password_was_set = (bool) get_user_meta( $user->ID, 'panelshop_password_set', true );
?>
<h1 class="ps-page-title">تنظیمات حساب</h1>
<div class="ps-account-card ps-card">
	<div class="ps-form-row">
		<div class="ps-form-group">
			<label for="ps-account-first-name">نام</label>
			<input type="text" id="ps-account-first-name" class="ps-input" value="<?php echo esc_attr( $user->first_name ); ?>">
		</div>
		<div class="ps-form-group">
			<label for="ps-account-last-name">نام خانوادگی</label>
			<input type="text" id="ps-account-last-name" class="ps-input" value="<?php echo esc_attr( $user->last_name ); ?>">
		</div>
	</div>
	<div class="ps-form-group">
		<label for="ps-account-email">ایمیل</label>
		<input type="email" id="ps-account-email" class="ps-input" dir="ltr" value="<?php echo esc_attr( $user->user_email ); ?>">
	</div>
	<?php if ( $password_was_set ) : ?>
	<div class="ps-form-group">
		<label for="ps-account-current-password">رمز عبور فعلی</label>
		<input type="password" id="ps-account-current-password" class="ps-input" autocomplete="current-password" placeholder="برای تغییر رمز لازم است">
	</div>
	<?php endif; ?>
	<div class="ps-form-group">
		<label for="ps-account-password">رمز عبور جدید</label>
		<input type="password" id="ps-account-password" class="ps-input" autocomplete="new-password" placeholder="حداقل ۸ کاراکتر؛ خالی = بدون تغییر" data-password-set="<?php echo $password_was_set ? '1' : '0'; ?>">
	</div>
	<button type="button" class="ps-btn ps-btn-primary" id="ps-save-account">ذخیره تغییرات</button>
	<div id="ps-account-message" class="ps-message" style="display:none"></div>
</div>
