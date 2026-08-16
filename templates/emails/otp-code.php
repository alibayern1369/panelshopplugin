<?php
/**
 * OTP email template.
 *
 * @package PanelShop
 * @var string $code OTP code.
 * @var string $phone Phone number.
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
	<meta charset="UTF-8">
	<title><?php esc_html_e( 'Verification Code', 'panelshop' ); ?></title>
</head>
<body style="font-family: Tahoma, sans-serif; direction: rtl; text-align: right; padding: 20px;">
	<h2><?php esc_html_e( 'Your verification code', 'panelshop' ); ?></h2>
	<p><?php esc_html_e( 'Your verification code for PanelShop is:', 'panelshop' ); ?></p>
	<p style="font-size: 32px; font-weight: bold; letter-spacing: 8px; direction: ltr; text-align: center;"><?php echo esc_html( $code ); ?></p>
	<p><?php esc_html_e( 'This code expires in 2 minutes.', 'panelshop' ); ?></p>
	<p style="color: #666; font-size: 12px;"><?php echo esc_html( $phone ); ?></p>
</body>
</html>
