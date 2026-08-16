<?php
/**
 * Mini account template.
 *
 * @package PanelShop
 *
 * @var string $position
 * @var string $dropdown_id
 * @var string $icon_markup
 * @var array<string, mixed> $account
 */

defined( 'ABSPATH' ) || exit;

$logged_in = ! empty( $account['logged_in'] );
?>
<div
	class="panelshop-mini-account ps-mini-account"
	dir="rtl"
	data-position="<?php echo esc_attr( $position ); ?>"
	data-logged-in="<?php echo $logged_in ? '1' : '0'; ?>"
>
	<button
		type="button"
		class="ps-mini-account-trigger"
		aria-expanded="false"
		aria-controls="<?php echo esc_attr( $dropdown_id ); ?>"
		aria-label="حساب کاربری"
	>
		<span class="ps-mini-account-icon" aria-hidden="true">
			<?php echo $icon_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</span>
	</button>

	<div
		id="<?php echo esc_attr( $dropdown_id ); ?>"
		class="ps-mini-account-dropdown"
		role="region"
		aria-label="حساب کاربری"
		hidden
	>
		<div class="ps-mini-account-panel">
			<?php if ( ! $logged_in ) : ?>
				<div class="ps-mini-account-guest">
					<div class="ps-mini-account-guest-icon" aria-hidden="true">
						<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.25"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
					</div>
					<strong><?php echo esc_html( $account['guest_title'] ?? 'ورود / ثبت‌نام' ); ?></strong>
					<p><?php echo esc_html( $account['guest_text'] ?? 'با شماره موبایل وارد شوید' ); ?></p>
					<a href="<?php echo esc_url( $account['auth_url'] ?? '#' ); ?>" class="ps-btn ps-btn-primary ps-btn-block">
						<?php echo esc_html( $account['guest_button'] ?? 'ورود به حساب' ); ?>
					</a>
				</div>
			<?php else : ?>
				<div class="ps-mini-account-header">
					<div class="ps-mini-account-avatar"><?php echo esc_html( $account['avatar_letter'] ?? '؟' ); ?></div>
					<div class="ps-mini-account-user">
						<strong><?php echo esc_html( $account['name'] ?? '' ); ?></strong>
						<?php if ( ! empty( $account['phone'] ) ) : ?>
							<span dir="ltr"><?php echo esc_html( $account['phone'] ); ?></span>
						<?php endif; ?>
					</div>
				</div>
				<nav class="ps-mini-account-links" aria-label="منوی حساب">
					<?php foreach ( (array) ( $account['links'] ?? array() ) as $link ) : ?>
						<a href="<?php echo esc_url( $link['url'] ?? '#' ); ?>" class="ps-mini-account-link">
							<span><?php echo esc_html( $link['label'] ?? '' ); ?></span>
						</a>
					<?php endforeach; ?>
				</nav>
				<div class="ps-mini-account-footer">
					<a href="<?php echo esc_url( $account['logout_url'] ?? '#' ); ?>" class="ps-mini-account-logout">خروج از حساب</a>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="ps-mini-account-backdrop" hidden aria-hidden="true"></div>
</div>
