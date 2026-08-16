<?php
/**
 * Printable order invoice.
 *
 * @package PanelShop
 * @var WC_Order $order
 * @var string   $store
 * @var array<int, array{name: string, qty: int, unit_price: float, total: float}> $items
 */

defined( 'ABSPATH' ) || exit;

$currency       = $currency ?? ( PanelShop_Settings::get( 'general' )['currency_label'] ?? 'تومان' );
$subtotal       = (float) $order->get_subtotal();
$shipping       = (float) $order->get_shipping_total();
$discount       = (float) $order->get_discount_total();
$tax            = (float) $order->get_total_tax();
$grand_total    = (float) $order->get_total();
$billing_addr   = $order->get_formatted_billing_address();
$shipping_addr  = $order->get_formatted_shipping_address();
$payment_method = $order->get_payment_method_title();
$invoice_no     = $order->get_order_number();
$invoice_date   = $order->get_date_created() ? $order->get_date_created()->date_i18n( 'Y/m/d' ) : '';
$customer_name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
$customer_phone = $order->get_billing_phone();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>فاکتور فروش — <?php echo esc_html( $invoice_no ); ?></title>
	<style>
		* { box-sizing: border-box; }
		body {
			font-family: Tahoma, 'Segoe UI', sans-serif;
			margin: 0;
			padding: 24px;
			color: #0f172a;
			background: #f1f5f9;
			line-height: 1.65;
		}
		.invoice-wrap {
			max-width: 800px;
			margin: 0 auto;
		}
		.invoice {
			background: #fff;
			border: 1px solid #e2e8f0;
			border-radius: 4px;
			overflow: hidden;
			box-shadow: 0 8px 32px rgba(15, 23, 42, 0.08);
		}
		.invoice-top {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			gap: 24px;
			padding: 28px 32px 20px;
			border-bottom: 3px double #2563eb;
		}
		.store-block h1 {
			margin: 0 0 6px;
			font-size: 26px;
			font-weight: 900;
			color: #1e40af;
		}
		.store-block p {
			margin: 0;
			font-size: 13px;
			color: #64748b;
		}
		.invoice-meta-box {
			text-align: left;
			min-width: 200px;
		}
		.invoice-meta-box .title {
			font-size: 11px;
			color: #94a3b8;
			text-transform: uppercase;
			letter-spacing: 0.04em;
			margin-bottom: 4px;
		}
		.invoice-meta-box strong {
			display: block;
			font-size: 15px;
			color: #0f172a;
			margin-bottom: 10px;
		}
		.invoice-body { padding: 24px 32px 32px; }
		.info-grid {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 16px;
			margin-bottom: 28px;
		}
		.info-card {
			border: 1px solid #e2e8f0;
			border-radius: 10px;
			padding: 14px 16px;
			background: #f8fafc;
		}
		.info-card label {
			display: block;
			font-size: 11px;
			font-weight: 700;
			color: #64748b;
			margin-bottom: 6px;
		}
		.info-card p {
			margin: 0;
			font-size: 13px;
			color: #334155;
			line-height: 1.7;
		}
		table.items {
			width: 100%;
			border-collapse: collapse;
			font-size: 13px;
			margin-bottom: 20px;
		}
		table.items thead th {
			background: #f1f5f9;
			color: #475569;
			font-size: 12px;
			font-weight: 700;
			padding: 12px 10px;
			border: 1px solid #e2e8f0;
			text-align: right;
		}
		table.items tbody td {
			padding: 12px 10px;
			border: 1px solid #e2e8f0;
			vertical-align: top;
		}
		table.items tbody tr:nth-child(even) td {
			background: #fafbfc;
		}
		.totals {
			border: 1px solid #e2e8f0;
			border-radius: 10px;
			padding: 16px 20px;
			background: #f8fafc;
		}
		.totals-row {
			display: flex;
			justify-content: space-between;
			padding: 6px 0;
			font-size: 13px;
			color: #475569;
		}
		.totals-row.grand {
			margin-top: 8px;
			padding-top: 12px;
			border-top: 2px solid #2563eb;
			font-size: 18px;
			font-weight: 900;
			color: #1d4ed8;
		}
		.stamp-area {
			margin-top: 36px;
			display: flex;
			justify-content: flex-end;
			align-items: center;
			gap: 24px;
		}
		.stamp {
			width: 140px;
			height: 140px;
			border: 3px solid #dc2626;
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			text-align: center;
			color: #dc2626;
			font-size: 13px;
			font-weight: 800;
			line-height: 1.4;
			transform: rotate(-12deg);
			opacity: 0.85;
			position: relative;
		}
		.stamp::before {
			content: '';
			position: absolute;
			inset: 8px;
			border: 1px dashed #dc2626;
			border-radius: 50%;
		}
		.stamp span { position: relative; z-index: 1; }
		.stamp-note {
			font-size: 12px;
			color: #94a3b8;
			max-width: 220px;
			line-height: 1.6;
		}
		.actions {
			text-align: center;
			padding: 24px 0 8px;
		}
		.btn-print {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			padding: 12px 28px;
			background: #2563eb;
			color: #fff;
			border: none;
			border-radius: 12px;
			font-size: 14px;
			font-weight: 700;
			cursor: pointer;
		}
		@media print {
			body { background: #fff; padding: 0; }
			.actions { display: none; }
			.invoice { border: none; box-shadow: none; }
		}
		@media (max-width: 640px) {
			.invoice-top, .invoice-body { padding: 20px 16px; }
			.info-grid { grid-template-columns: 1fr; }
			.invoice-top { flex-direction: column; }
		}
	</style>
</head>
<body>
	<div class="invoice-wrap">
		<div class="invoice">
			<div class="invoice-top">
				<div class="store-block">
					<h1><?php echo esc_html( $store ); ?></h1>
					<p>فاکتور فروش — صادره از سیستم فروشگاه</p>
				</div>
				<div class="invoice-meta-box">
					<div class="title">شماره فاکتور</div>
					<strong>#<?php echo esc_html( $invoice_no ); ?></strong>
					<div class="title">تاریخ صدور</div>
					<strong><?php echo esc_html( $invoice_date ); ?></strong>
				</div>
			</div>

			<div class="invoice-body">
				<div class="info-grid">
					<div class="info-card">
						<label>مشخصات خریدار</label>
						<p>
							<strong><?php echo esc_html( $customer_name ); ?></strong><br>
							<span dir="ltr"><?php echo esc_html( $customer_phone ); ?></span>
						</p>
					</div>
					<div class="info-card">
						<label>آدرس ارسال / صورتحساب</label>
						<p><?php echo wp_kses_post( $shipping_addr ?: $billing_addr ?: '—' ); ?></p>
					</div>
					<div class="info-card">
						<label>روش پرداخت</label>
						<p><?php echo esc_html( $payment_method ?: '—' ); ?></p>
					</div>
					<div class="info-card">
						<label>وضعیت سفارش</label>
						<p><?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></p>
					</div>
				</div>

				<table class="items">
					<thead>
						<tr>
							<th style="width:42%">شرح کالا / خدمات</th>
							<th style="width:12%">تعداد</th>
							<th style="width:22%">قیمت واحد (<?php echo esc_html( $currency ); ?>)</th>
							<th style="width:22%">مبلغ (<?php echo esc_html( $currency ); ?>)</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $items as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['name'] ); ?></td>
							<td><?php echo esc_html( (string) $row['qty'] ); ?></td>
							<td><?php echo esc_html( number_format( $row['unit_price'], 0, '.', ',' ) ); ?></td>
							<td><?php echo esc_html( number_format( $row['total'], 0, '.', ',' ) ); ?></td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<div class="totals">
					<div class="totals-row">
						<span>جمع جزء</span>
						<span><?php echo esc_html( number_format( $subtotal, 0, '.', ',' ) ); ?> <?php echo esc_html( $currency ); ?></span>
					</div>
					<?php if ( $discount > 0 ) : ?>
					<div class="totals-row">
						<span>تخفیف</span>
						<span>− <?php echo esc_html( number_format( $discount, 0, '.', ',' ) ); ?> <?php echo esc_html( $currency ); ?></span>
					</div>
					<?php endif; ?>
					<?php if ( $shipping > 0 ) : ?>
					<div class="totals-row">
						<span>هزینه ارسال</span>
						<span><?php echo esc_html( number_format( $shipping, 0, '.', ',' ) ); ?> <?php echo esc_html( $currency ); ?></span>
					</div>
					<?php endif; ?>
					<?php if ( $tax > 0 ) : ?>
					<div class="totals-row">
						<span>مالیات</span>
						<span><?php echo esc_html( number_format( $tax, 0, '.', ',' ) ); ?> <?php echo esc_html( $currency ); ?></span>
					</div>
					<?php endif; ?>
					<div class="totals-row grand">
						<span>مبلغ قابل پرداخت</span>
						<span><?php echo esc_html( number_format( $grand_total, 0, '.', ',' ) ); ?> <?php echo esc_html( $currency ); ?></span>
					</div>
				</div>

				<div class="stamp-area">
					<p class="stamp-note">این فاکتور به‌صورت الکترونیکی صادر شده و بدون مهر و امضا معتبر است.</p>
					<div class="stamp" aria-hidden="true">
						<span>مهر تأیید<br><?php echo esc_html( $store ); ?></span>
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="actions">
		<button type="button" class="btn-print" onclick="window.print()">چاپ / ذخیره PDF</button>
	</div>
</body>
</html>
