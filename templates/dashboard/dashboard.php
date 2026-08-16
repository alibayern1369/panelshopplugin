<?php
/**
 * User dashboard main template.
 *
 * @package PanelShop
 * @var array<int, string> $enabled_tabs
 */

defined( 'ABSPATH' ) || exit;

$user = wp_get_current_user();
$enabled_tabs = isset( $enabled_tabs ) && is_array( $enabled_tabs ) ? $enabled_tabs : array( 'overview', 'orders', 'downloads', 'addresses', 'account', 'wishlist', 'notifications', 'support', 'branches' );

$nav_tabs = array(
	'overview'      => 'نمای کلی',
	'orders'        => 'سفارش‌ها',
	'downloads'     => 'دانلودها',
	'addresses'     => 'آدرس‌ها',
	'account'       => 'حساب کاربری',
	'wishlist'      => 'علاقه‌مندی‌ها',
	'notifications' => 'اعلان‌ها',
	'support'       => 'پشتیبانی',
	'branches'      => 'شعب حضوری',
);
?>
<div id="panelshop-dashboard" class="panelshop-dashboard ps-page-shell" dir="rtl">
	<div class="ps-dashboard-layout">
		<div class="ps-dashboard-shell">
			<nav class="ps-dashboard-mobile-nav" id="ps-dashboard-mobile-nav" aria-label="منوی داشبورد"></nav>
			<div class="ps-dashboard-inner">
				<aside class="ps-dashboard-sidebar">
					<div class="ps-user-info">
						<div class="ps-avatar"><?php echo esc_html( mb_substr( $user->first_name ?: $user->display_name, 0, 1 ) ); ?></div>
						<div>
							<strong><?php echo esc_html( $user->display_name ); ?></strong>
							<span><?php echo esc_html( get_user_meta( $user->ID, 'billing_phone', true ) ); ?></span>
						</div>
					</div>
					<nav class="ps-dashboard-nav">
						<?php
						$first_tab = true;
						foreach ( $nav_tabs as $tab_key => $tab_label ) :
							if ( ! in_array( $tab_key, $enabled_tabs, true ) ) {
								continue;
							}
							?>
						<button type="button" class="ps-nav-item<?php echo $first_tab ? ' active' : ''; ?>" data-tab="<?php echo esc_attr( $tab_key ); ?>" data-label="<?php echo esc_attr( $tab_label ); ?>">
							<?php if ( 'overview' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
							<?php elseif ( 'orders' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
							<?php elseif ( 'downloads' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
							<?php elseif ( 'addresses' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
							<?php elseif ( 'account' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
							<?php elseif ( 'wishlist' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
							<?php elseif ( 'notifications' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
							<?php elseif ( 'branches' === $tab_key ) : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
							<?php else : ?>
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 015.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
							<?php endif; ?>
							<?php echo esc_html( $tab_label ); ?>
							<?php if ( 'notifications' === $tab_key ) : ?>
							<span class="ps-badge" id="ps-notif-badge" style="display:none">0</span>
							<?php endif; ?>
						</button>
							<?php
							$first_tab = false;
						endforeach;
						?>
					</nav>
					<button type="button" class="ps-nav-item ps-logout-tab" data-tab="logout" data-label="خروج">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
						خروج
					</button>
				</aside>

				<main class="ps-dashboard-content">
					<div class="ps-tab-stage" id="ps-tab-stage">
					<div class="ps-tab-panel active" id="ps-tab-overview">
						<div class="ps-welcome-banner">
							<h2>سلام <?php echo esc_html( $user->first_name ?: $user->display_name ); ?>!</h2>
							<p>به پنل کاربری خوش آمدید</p>
						</div>
						<div class="ps-stats-grid" id="ps-stats-grid">
							<div class="ps-stat-card" data-goto="orders">
								<div class="ps-stat-icon pending">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
								</div>
								<div class="ps-stat-content">
									<span class="ps-stat-value" id="ps-stat-active">—</span>
									<span class="ps-stat-label">سفارش‌های جاری</span>
								</div>
							</div>
							<div class="ps-stat-card" data-goto="orders">
								<div class="ps-stat-icon orders">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
								</div>
								<div class="ps-stat-content">
									<span class="ps-stat-value" id="ps-stat-completed">—</span>
									<span class="ps-stat-label">سفارش‌های تحویل‌شده</span>
								</div>
							</div>
							<div class="ps-stat-card">
								<div class="ps-stat-icon spent">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg>
								</div>
								<div class="ps-stat-content">
									<span class="ps-stat-value" id="ps-stat-spent">—</span>
									<span class="ps-stat-label">کل مبلغ خرید</span>
								</div>
							</div>
							<div class="ps-stat-card" data-goto="wishlist">
								<div class="ps-stat-icon wishlist">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
								</div>
								<div class="ps-stat-content">
									<span class="ps-stat-value" id="ps-stat-wishlist">—</span>
									<span class="ps-stat-label">علاقه‌مندی‌ها</span>
								</div>
							</div>
						</div>
						<div class="ps-section-card">
							<h3>خریدهای قبلی</h3>
							<div id="ps-recent-purchases" class="ps-recent-purchases-grid">
								<p class="ps-loading">در حال بارگذاری…</p>
							</div>
						</div>
					</div>

					<div class="ps-tab-panel" id="ps-tab-orders">
						<?php PanelShop_Frontend::load_template( 'dashboard/orders' ); ?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-downloads">
						<?php PanelShop_Frontend::load_template( 'dashboard/downloads' ); ?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-addresses">
						<?php PanelShop_Frontend::load_template( 'dashboard/addresses' ); ?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-account">
						<?php PanelShop_Frontend::load_template( 'dashboard/account' ); ?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-wishlist">
						<?php PanelShop_Frontend::load_template( 'dashboard/wishlist' ); ?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-notifications">
						<?php PanelShop_Frontend::load_template( 'dashboard/notifications' ); ?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-support">
						<?php
						PanelShop_Frontend::load_template(
							'dashboard/support',
							array(
								'support_settings' => isset( $dashboard_settings ) ? $dashboard_settings : PanelShop_Settings::get( 'dashboard' ),
							)
						);
						?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-branches">
						<?php PanelShop_Frontend::load_template( 'dashboard/branches' ); ?>
					</div>
					<div class="ps-tab-panel" id="ps-tab-logout">
						<?php PanelShop_Frontend::load_template( 'dashboard/logout' ); ?>
					</div>
					</div>
				</main>
			</div>
		</div>
	</div>
</div>

<?php
PanelShop_Frontend::load_template(
	'dashboard/address-modal',
	array(
		'provinces' => isset( $provinces ) && is_array( $provinces ) ? $provinces : PanelShop_Checkout_Handler::get_iran_provinces(),
	)
);
?>
