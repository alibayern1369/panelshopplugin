<?php
/**
 * Contact page — glassmorphism form + channels.
 *
 * @package PanelShop
 * @var string $title
 * @var string $intro
 * @var string $updated
 * @var array  $sections
 * @var string $shop_url
 * @var array  $nav_links
 * @var string $home_url
 * @var array  $settings
 * @var array  $contact_info
 */

defined( 'ABSPATH' ) || exit;

$phone     = trim( (string) ( $contact_info['phone'] ?? '' ) );
$email     = trim( (string) ( $contact_info['email'] ?? '' ) );
$hours     = trim( (string) ( $settings['contact_hours'] ?? '' ) );
$whatsapp  = trim( (string) ( $settings['contact_whatsapp'] ?? '' ) );
$telegram  = trim( (string) ( $settings['contact_telegram'] ?? '' ) );
$instagram = trim( (string) ( $settings['contact_instagram'] ?? '' ) );
$address   = trim( (string) ( $settings['contact_address'] ?? '' ) );
$map       = trim( (string) ( $settings['contact_map_embed'] ?? '' ) );
$form_on   = ! isset( $settings['contact_form_enabled'] ) || ! empty( $settings['contact_form_enabled'] );
$form_title = trim( (string) ( $settings['contact_form_title'] ?? 'پیام به کامفی فیتس' ) );
$form_sub  = trim( (string) ( $settings['contact_form_subtitle'] ?? '' ) );

$wa_link = '';
if ( '' !== $whatsapp ) {
	$digits = preg_replace( '/\D+/', '', $whatsapp );
	if ( is_string( $digits ) && '' !== $digits ) {
		if ( str_starts_with( $digits, '0' ) ) {
			$digits = '98' . substr( $digits, 1 );
		}
		$wa_link = 'https://wa.me/' . $digits;
	}
}

$tg_link = '';
if ( '' !== $telegram ) {
	$tg_link = preg_match( '#^https?://#i', $telegram )
		? $telegram
		: 'https://t.me/' . ltrim( $telegram, '@' );
}

$ig_link = '';
if ( '' !== $instagram ) {
	$ig_link = preg_match( '#^https?://#i', $instagram )
		? $instagram
		: 'https://instagram.com/' . ltrim( $instagram, '@' );
}
?>
<div id="panelshop-legal" class="panelshop-legal panelshop-contact ps-page-shell ps-legal--contact" dir="rtl" itemscope itemtype="https://schema.org/ContactPage">
	<div class="ps-contact-container">
		<nav class="ps-legal-breadcrumb" aria-label="<?php esc_attr_e( 'مسیر صفحه', 'panelshop' ); ?>">
			<a href="<?php echo esc_url( $home_url ); ?>"><?php esc_html_e( 'خانه', 'panelshop' ); ?></a>
			<span class="ps-legal-breadcrumb-sep" aria-hidden="true">/</span>
			<span aria-current="page"><?php echo esc_html( $title ); ?></span>
		</nav>

		<header class="ps-contact-hero ps-glass-panel">
			<p class="ps-legal-brand">
				<span>کامفی فیتس</span>
				<span class="ps-legal-brand-sep" aria-hidden="true">·</span>
				<span lang="en" dir="ltr">Comfy Fits</span>
			</p>
			<h1 class="ps-about-title" itemprop="name"><?php echo esc_html( $title ); ?></h1>
			<?php if ( $intro ) : ?>
				<p class="ps-about-lead" itemprop="description"><?php echo esc_html( $intro ); ?></p>
			<?php endif; ?>
			<?php if ( $updated ) : ?>
				<p class="ps-legal-updated"><?php echo esc_html( sprintf( __( 'آخرین بروزرسانی: %s', 'panelshop' ), $updated ) ); ?></p>
			<?php endif; ?>
		</header>

		<div class="ps-contact-channels" aria-label="<?php esc_attr_e( 'راه‌های ارتباطی', 'panelshop' ); ?>">
			<?php if ( $phone ) : ?>
				<a class="ps-contact-channel ps-glass-panel" href="<?php echo esc_url( 'tel:' . preg_replace( '/\s+/', '', $phone ) ); ?>">
					<span class="ps-contact-channel-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
					</span>
					<span class="ps-contact-channel-label"><?php esc_html_e( 'تلفن', 'panelshop' ); ?></span>
					<span class="ps-contact-channel-value" dir="ltr"><?php echo esc_html( $phone ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( $email && is_email( $email ) ) : ?>
				<a class="ps-contact-channel ps-glass-panel" href="<?php echo esc_url( 'mailto:' . $email ); ?>">
					<span class="ps-contact-channel-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
					</span>
					<span class="ps-contact-channel-label"><?php esc_html_e( 'ایمیل', 'panelshop' ); ?></span>
					<span class="ps-contact-channel-value" dir="ltr"><?php echo esc_html( $email ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( $hours ) : ?>
				<div class="ps-contact-channel ps-glass-panel">
					<span class="ps-contact-channel-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
					</span>
					<span class="ps-contact-channel-label"><?php esc_html_e( 'ساعات پاسخگویی', 'panelshop' ); ?></span>
					<span class="ps-contact-channel-value"><?php echo esc_html( $hours ); ?></span>
				</div>
			<?php endif; ?>

			<?php if ( $wa_link ) : ?>
				<a class="ps-contact-channel ps-glass-panel" href="<?php echo esc_url( $wa_link ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="ps-contact-channel-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>
					</span>
					<span class="ps-contact-channel-label"><?php esc_html_e( 'واتساپ', 'panelshop' ); ?></span>
					<span class="ps-contact-channel-value" dir="ltr"><?php echo esc_html( $whatsapp ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( $tg_link ) : ?>
				<a class="ps-contact-channel ps-glass-panel" href="<?php echo esc_url( $tg_link ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="ps-contact-channel-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
					</span>
					<span class="ps-contact-channel-label"><?php esc_html_e( 'تلگرام', 'panelshop' ); ?></span>
					<span class="ps-contact-channel-value" dir="ltr"><?php echo esc_html( $telegram ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( $ig_link ) : ?>
				<a class="ps-contact-channel ps-glass-panel" href="<?php echo esc_url( $ig_link ); ?>" target="_blank" rel="noopener noreferrer">
					<span class="ps-contact-channel-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
					</span>
					<span class="ps-contact-channel-label"><?php esc_html_e( 'اینستاگرام', 'panelshop' ); ?></span>
					<span class="ps-contact-channel-value" dir="ltr"><?php echo esc_html( $instagram ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( $address ) : ?>
				<div class="ps-contact-channel ps-glass-panel ps-contact-channel--wide">
					<span class="ps-contact-channel-icon" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
					</span>
					<span class="ps-contact-channel-label"><?php esc_html_e( 'آدرس', 'panelshop' ); ?></span>
					<span class="ps-contact-channel-value"><?php echo esc_html( $address ); ?></span>
				</div>
			<?php endif; ?>
		</div>

		<div class="ps-contact-layout">
			<?php if ( $form_on ) : ?>
				<section class="ps-contact-form-wrap ps-glass-panel" aria-labelledby="ps-contact-form-heading">
					<h2 id="ps-contact-form-heading" class="ps-about-h2"><?php echo esc_html( $form_title ); ?></h2>
					<?php if ( $form_sub ) : ?>
						<p class="ps-about-lead"><?php echo esc_html( $form_sub ); ?></p>
					<?php endif; ?>

					<form id="ps-contact-form" class="ps-contact-form" novalidate>
						<?php wp_nonce_field( 'panelshop_contact_form', 'ps_contact_nonce' ); ?>
						<input type="text" name="ps_website" value="" class="ps-contact-honeypot" tabindex="-1" autocomplete="off" aria-hidden="true">

						<div class="ps-contact-form-grid">
							<div class="ps-form-group">
								<label for="ps-contact-name"><?php esc_html_e( 'نام و نام خانوادگی', 'panelshop' ); ?></label>
								<input type="text" id="ps-contact-name" name="name" class="ps-input" required maxlength="80" autocomplete="name">
							</div>
							<div class="ps-form-group">
								<label for="ps-contact-phone"><?php esc_html_e( 'شماره موبایل', 'panelshop' ); ?></label>
								<input type="tel" id="ps-contact-phone" name="phone" class="ps-input" dir="ltr" required maxlength="15" autocomplete="tel" inputmode="tel">
							</div>
							<div class="ps-form-group">
								<label for="ps-contact-email"><?php esc_html_e( 'ایمیل (اختیاری)', 'panelshop' ); ?></label>
								<input type="email" id="ps-contact-email" name="email" class="ps-input" dir="ltr" maxlength="120" autocomplete="email">
							</div>
							<div class="ps-form-group">
								<label for="ps-contact-subject"><?php esc_html_e( 'موضوع', 'panelshop' ); ?></label>
								<input type="text" id="ps-contact-subject" name="subject" class="ps-input" required maxlength="120">
							</div>
							<div class="ps-form-group ps-form-group--full">
								<label for="ps-contact-message"><?php esc_html_e( 'پیام شما', 'panelshop' ); ?></label>
								<textarea id="ps-contact-message" name="message" class="ps-input ps-textarea" rows="6" required maxlength="2000"></textarea>
							</div>
						</div>

						<div id="ps-contact-form-feedback" class="ps-contact-feedback" role="status" aria-live="polite" hidden></div>

						<button type="submit" class="ps-btn ps-btn-primary ps-btn-block" id="ps-contact-submit">
							<?php esc_html_e( 'ارسال پیام', 'panelshop' ); ?>
						</button>
					</form>
				</section>
			<?php endif; ?>

			<aside class="ps-contact-side">
				<?php if ( ! empty( $sections ) ) : ?>
					<div class="ps-glass-panel ps-contact-side-card">
						<h2 class="ps-about-h3"><?php esc_html_e( 'راهنمای تماس', 'panelshop' ); ?></h2>
						<?php foreach ( $sections as $section ) : ?>
							<div class="ps-contact-side-block">
								<?php if ( ! empty( $section['title'] ) ) : ?>
									<h3 class="ps-contact-side-title"><?php echo esc_html( $section['title'] ); ?></h3>
								<?php endif; ?>
								<div class="ps-about-prose">
									<?php echo PanelShop_Legal::format_body( $section['body'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $map ) : ?>
					<div class="ps-glass-panel ps-contact-map">
						<?php
						// Allow only iframe embeds from admin settings.
						echo wp_kses(
							$map,
							array(
								'iframe' => array(
									'src'             => true,
									'width'           => true,
									'height'          => true,
									'style'           => true,
									'allowfullscreen' => true,
									'loading'         => true,
									'referrerpolicy'  => true,
									'title'           => true,
									'class'           => true,
								),
							)
						);
						?>
					</div>
				<?php endif; ?>
			</aside>
		</div>

		<?php if ( ! empty( $nav_links ) ) : ?>
			<nav class="ps-legal-related" aria-label="<?php esc_attr_e( 'صفحات مرتبط', 'panelshop' ); ?>">
				<h2 class="ps-legal-related-title"><?php esc_html_e( 'صفحات مرتبط کامفی فیتس', 'panelshop' ); ?></h2>
				<ul class="ps-legal-related-list">
					<?php foreach ( $nav_links as $link ) : ?>
						<li>
							<a href="<?php echo esc_url( $link['url'] ); ?>" class="ps-legal-related-link"><?php echo esc_html( $link['label'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<footer class="ps-legal-footer">
			<a href="<?php echo esc_url( $shop_url ); ?>" class="ps-btn ps-btn-outline ps-legal-back">
				<?php esc_html_e( 'بازگشت به فروشگاه کامفی فیتس', 'panelshop' ); ?>
			</a>
		</footer>
	</div>
</div>
