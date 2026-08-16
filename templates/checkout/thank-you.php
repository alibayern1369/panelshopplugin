<?php
/**
 * Thank you page template.
 *
 * @package PanelShop
 * @var WC_Order|null $order
 */

defined( 'ABSPATH' ) || exit;

$shop_url      = wc_get_page_permalink( 'shop' ) ?: home_url( '/' );
$dashboard_url = get_permalink( get_option( 'panelshop_dashboard_page_id' ) ) ?: wc_get_page_permalink( 'myaccount' );
$tracking_code = $order ? 'PS-' . $order->get_id() : '';

$hero_title    = 'سفارش شما با موفقیت ثبت شد';
$hero_subtitle = 'از خرید شما متشکریم. جزئیات سفارش در پایین آمده است.';

if ( $order ) {
	$status = $order->get_status();
	if ( in_array( $status, array( 'pending' ), true ) ) {
		$hero_title    = 'سفارش شما ثبت شد';
		$hero_subtitle = 'در انتظار پرداخت. لطفاً پرداخت را تکمیل کنید.';
	} elseif ( in_array( $status, array( 'on-hold' ), true ) ) {
		$hero_title    = 'سفارش شما ثبت شد';
		$hero_subtitle = 'سفارش در انتظار بررسی است. به‌زودی وضعیت آن به‌روز می‌شود.';
	} elseif ( in_array( $status, array( 'failed', 'cancelled' ), true ) ) {
		$hero_title    = 'سفارش ثبت شد اما تکمیل نشد';
		$hero_subtitle = 'در صورت نیاز با پشتیبانی تماس بگیرید یا دوباره تلاش کنید.';
	} elseif ( in_array( $status, array( 'completed' ), true ) ) {
		$hero_title    = 'سفارش شما تکمیل شد';
		$hero_subtitle = 'از خرید شما سپاسگزاریم. امیدواریم از محصول لذت ببرید.';
	}
}

$order_date = $order ? wp_date( 'Y/m/d H:i', $order->get_date_created()->getTimestamp() ) : '';

$timeline_steps = array(
	'ثبت سفارش',
	'تأیید پرداخت',
	'در حال پردازش',
	'ارسال شد',
	'تحویل شد',
);

$timeline_done = 1;
if ( $order ) {
	$status = $order->get_status();
	if ( in_array( $status, array( 'pending', 'on-hold' ), true ) ) {
		$timeline_done = 1;
	} elseif ( in_array( $status, array( 'processing' ), true ) ) {
		$timeline_done = 3;
	} elseif ( in_array( $status, array( 'shipped', 'wc-shipped' ), true ) ) {
		$timeline_done = 4;
	} elseif ( in_array( $status, array( 'completed' ), true ) ) {
		$timeline_done = 5;
	} elseif ( in_array( $status, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
		$timeline_done = 1;
	}
}
?>
<div id="panelshop-thank-you" class="panelshop-thank-you" dir="rtl">
	<div class="ps-thank-you-wrap">
		<div class="ps-thank-you-hero">
			<div class="ps-success-icon">
				<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
				<div class="ps-pulse-ring"></div>
			</div>
			<h1><?php echo esc_html( $hero_title ); ?></h1>
			<p><?php echo esc_html( $hero_subtitle ); ?></p>
		</div>

		<?php if ( $order ) : ?>
		<div class="ps-thank-you-card">
			<div class="ps-thank-you-banner">
				<div>
					<label>شماره سفارش</label>
					<strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>
				</div>
				<div>
					<label>تاریخ ثبت</label>
					<strong dir="ltr" style="display:block;text-align:right"><?php echo esc_html( $order_date ); ?></strong>
				</div>
				<div>
					<label>کد پیگیری</label>
					<div class="ps-tracking-row">
						<strong class="ps-tracking-code" id="ps-tracking-code"><?php echo esc_html( $tracking_code ); ?></strong>
						<button type="button" class="ps-copy-btn" id="ps-copy-tracking" title="کپی کد">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
						</button>
					</div>
				</div>
			</div>

			<div class="ps-thank-you-body">
				<div class="ps-status-timeline" aria-label="وضعیت سفارش">
					<?php foreach ( $timeline_steps as $i => $label ) : ?>
						<?php
						$step_num = $i + 1;
						$class    = '';
						if ( $step_num < $timeline_done ) {
							$class = 'done';
						} elseif ( $step_num === $timeline_done ) {
							$class = 'current';
						}
						?>
						<div class="ps-status-step <?php echo esc_attr( $class ); ?>">
							<div class="ps-status-dot">
								<?php if ( $step_num < $timeline_done ) : ?>
									<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
								<?php else : ?>
									<?php echo esc_html( (string) $step_num ); ?>
								<?php endif; ?>
							</div>
							<span><?php echo esc_html( $label ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="ps-thank-you-details">
					<div class="ps-detail-box">
						<label>
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
							آدرس تحویل
						</label>
						<p><?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: $order->get_formatted_billing_address() ); ?></p>
					</div>
					<div class="ps-detail-box">
						<label>
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/></svg>
							روش ارسال
						</label>
						<p><?php echo esc_html( $order->get_shipping_method() ?: '—' ); ?></p>
					</div>
					<div class="ps-detail-box">
						<label>
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
							روش پرداخت
						</label>
						<p><?php echo esc_html( $order->get_payment_method_title() ?: '—' ); ?></p>
					</div>
					<div class="ps-detail-box">
						<label>
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
							شماره تماس
						</label>
						<p dir="ltr" style="text-align:right"><?php echo esc_html( $order->get_billing_phone() ); ?></p>
					</div>
				</div>

				<div class="ps-thank-you-products">
					<h4>اقلام سفارش</h4>
					<?php foreach ( $order->get_items() as $item ) : ?>
						<?php
						/** @var WC_Order_Item_Product $item */
						$product = $item->get_product();
						$image   = $product ? wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) : '';
						?>
						<div class="ps-thank-you-product">
							<?php if ( $image ) : ?>
								<img src="<?php echo esc_url( $image ); ?>" alt="<?php echo esc_attr( $item->get_name() ); ?>">
							<?php else : ?>
								<div class="ps-thumb ps-thumb-placeholder" aria-hidden="true">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/></svg>
								</div>
							<?php endif; ?>
							<div class="ps-thank-you-product-info">
								<p class="ps-thank-you-product-name"><?php echo esc_html( $item->get_name() ); ?></p>
								<p class="ps-thank-you-product-qty">تعداد: <?php echo esc_html( (string) $item->get_quantity() ); ?></p>
							</div>
							<strong class="ps-thank-you-product-price"><?php echo esc_html( PanelShop_Frontend::format_price( (float) $item->get_total() ) ); ?></strong>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="ps-thank-you-total">
					<span>مبلغ پرداختی</span>
					<span><?php echo esc_html( PanelShop_Frontend::format_price( (float) $order->get_total() ) ); ?></span>
				</div>
			</div>
		</div>

		<div class="ps-thank-you-actions">
			<a href="<?php echo esc_url( $shop_url ); ?>" class="ps-btn ps-btn-primary ps-btn-lg">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
				بازگشت به فروشگاه
			</a>
			<a href="<?php echo esc_url( $dashboard_url ); ?>" class="ps-btn ps-btn-outline ps-btn-lg">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
				پیگیری سفارش
			</a>
		</div>

		<div class="ps-delivery-estimate">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
			<div>
				<strong>زمان تحویل تقریبی</strong>
				<p>۳ تا ۵ روز کاری پس از تأیید سفارش</p>
			</div>
		</div>
		<?php else : ?>
		<div class="ps-thank-you-card ps-thank-you-empty">
			<p>سفارش پیدا نشد یا دسترسی به آن ندارید.</p>
			<a href="<?php echo esc_url( $shop_url ); ?>" class="ps-btn ps-btn-primary ps-btn-lg" style="margin-top:16px">بازگشت به فروشگاه</a>
		</div>
		<?php endif; ?>
	</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const btn = document.getElementById('ps-copy-tracking');
  const codeEl = document.getElementById('ps-tracking-code');
  if (!btn || !codeEl) return;

  btn.addEventListener('click', function () {
    const code = codeEl.textContent?.trim();
    if (!code) return;

    const onCopied = function () {
      btn.title = 'کپی شد!';
      btn.style.background = 'rgba(255,255,255,0.4)';
      setTimeout(function () {
        btn.title = 'کپی کد';
        btn.style.background = '';
      }, 1500);
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code).then(onCopied);
    } else {
      const ta = document.createElement('textarea');
      ta.value = code;
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand('copy');
        onCopied();
      } catch (e) {}
      document.body.removeChild(ta);
    }
  });
});
</script>
