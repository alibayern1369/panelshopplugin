<?php defined( 'ABSPATH' ) || exit; ?>
<div class="ps-logout-panel">
	<div class="ps-logout-confirm-card">
		<div class="ps-logout-icon" aria-hidden="true">
			<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
				<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
				<polyline points="16 17 21 12 16 7"/>
				<line x1="21" y1="12" x2="9" y2="12"/>
			</svg>
		</div>
		<h2 class="ps-page-title">خروج از حساب کاربری</h2>
		<p class="ps-logout-message">آیا مطمئن هستید که می‌خواهید از حساب کاربری خود خارج شوید؟</p>
		<div class="ps-logout-actions">
			<a href="<?php echo esc_url( wp_logout_url( home_url() ) ); ?>" class="ps-btn ps-btn-danger" id="ps-logout-confirm">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
				بله، خارج شو
			</a>
			<button type="button" class="ps-btn ps-btn-outline" id="ps-logout-cancel">انصراف</button>
		</div>
	</div>
</div>
