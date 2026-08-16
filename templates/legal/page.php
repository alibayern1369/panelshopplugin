<?php
/**
 * Content page — glass card layout (about / contact / terms / returns).
 *
 * @package PanelShop
 * @var string                              $page_type about|contact|terms|returns
 * @var string                              $title
 * @var string                              $intro
 * @var string                              $updated
 * @var array<int, array{title: string, body: string}> $sections
 * @var string                              $shop_url
 * @var array<int, array{type: string, label: string, url: string}> $nav_links
 * @var array{phone: string, email: string} $contact_info
 * @var string                              $home_url
 */

defined( 'ABSPATH' ) || exit;

$icons = array(
	'about'   => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>',
	'contact' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>',
	'terms'   => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
	'returns' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg>',
);

$page_icon = $icons[ $page_type ] ?? $icons['terms'];
$has_phone = ! empty( $contact_info['phone'] );
$has_email = ! empty( $contact_info['email'] ) && is_email( $contact_info['email'] );
?>
<div id="panelshop-legal" class="panelshop-legal ps-page-shell ps-legal--<?php echo esc_attr( $page_type ); ?>" dir="rtl" itemscope itemtype="https://schema.org/WebPage">
	<div class="ps-legal-container">
		<nav class="ps-legal-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'panelshop' ); ?>">
			<a href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'خانه', 'panelshop' ); ?></a>
			<span class="ps-legal-breadcrumb-sep" aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $title ); ?></span>
		</nav>

		<header class="ps-legal-header">
			<div class="ps-legal-header-icon" aria-hidden="true">
				<?php echo $page_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			</div>
			<div class="ps-legal-header-text">
				<p class="ps-legal-brand">
					<span itemprop="about">کامفی فیتس</span>
					<span class="ps-legal-brand-sep" aria-hidden="true">·</span>
					<span lang="en" dir="ltr">Comfy Fits</span>
				</p>
				<h1 class="ps-legal-title" itemprop="headline"><?php echo esc_html( $title ); ?></h1>
				<?php if ( $intro ) : ?>
					<p class="ps-legal-intro" itemprop="description"><?php echo esc_html( $intro ); ?></p>
				<?php endif; ?>
				<?php if ( $updated ) : ?>
					<p class="ps-legal-updated"><?php echo esc_html( sprintf( __( 'آخرین بروزرسانی: %s', 'panelshop' ), $updated ) ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( 'contact' === $page_type && ( $has_phone || $has_email ) ) : ?>
			<div class="ps-legal-contact-grid" aria-label="<?php esc_attr_e( 'اطلاعات تماس', 'panelshop' ); ?>">
				<?php if ( $has_phone ) : ?>
					<a class="ps-card ps-legal-contact-card" href="<?php echo esc_url( 'tel:' . preg_replace( '/\s+/', '', $contact_info['phone'] ) ); ?>">
						<span class="ps-legal-contact-label"><?php esc_html_e( 'تلفن', 'panelshop' ); ?></span>
						<span class="ps-legal-contact-value" dir="ltr"><?php echo esc_html( $contact_info['phone'] ); ?></span>
					</a>
				<?php endif; ?>
				<?php if ( $has_email ) : ?>
					<a class="ps-card ps-legal-contact-card" href="<?php echo esc_url( 'mailto:' . $contact_info['email'] ); ?>">
						<span class="ps-legal-contact-label"><?php esc_html_e( 'ایمیل', 'panelshop' ); ?></span>
						<span class="ps-legal-contact-value" dir="ltr"><?php echo esc_html( $contact_info['email'] ); ?></span>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="ps-legal-cards">
			<?php if ( empty( $sections ) ) : ?>
				<div class="ps-card ps-legal-card ps-legal-card--empty">
					<p><?php esc_html_e( 'متن این صفحه هنوز در پنل پنل‌شاپ → صفحات محتوا تنظیم نشده است.', 'panelshop' ); ?></p>
				</div>
			<?php else : ?>
				<?php foreach ( $sections as $index => $section ) : ?>
					<article class="ps-card ps-legal-card">
						<?php if ( ! empty( $section['title'] ) ) : ?>
							<h2 class="ps-legal-card-title">
								<span class="ps-legal-card-index"><?php echo esc_html( (string) ( $index + 1 ) ); ?></span>
								<?php echo esc_html( $section['title'] ); ?>
							</h2>
						<?php elseif ( 1 === count( $sections ) ) : ?>
							<h2 class="ps-legal-card-title ps-legal-card-title--plain"><?php echo esc_html( $title ); ?></h2>
						<?php endif; ?>
						<div class="ps-legal-card-body">
							<?php echo PanelShop_Legal::format_body( $section['body'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</article>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<?php if ( ! empty( $nav_links ) ) : ?>
			<nav class="ps-legal-related" aria-label="<?php esc_attr_e( 'صفحات مرتبط', 'panelshop' ); ?>">
				<h2 class="ps-legal-related-title"><?php esc_html_e( 'بیشتر درباره کامفی فیتس', 'panelshop' ); ?></h2>
				<ul class="ps-legal-related-list">
					<?php foreach ( $nav_links as $link ) : ?>
						<li>
							<a href="<?php echo esc_url( $link['url'] ); ?>" class="ps-legal-related-link">
								<?php echo esc_html( $link['label'] ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<footer class="ps-legal-footer">
			<a href="<?php echo esc_url( $shop_url ); ?>" class="ps-btn ps-btn-outline ps-legal-back">
				<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
				<?php esc_html_e( 'بازگشت به فروشگاه کامفی فیتس', 'panelshop' ); ?>
			</a>
		</footer>
	</div>
</div>
