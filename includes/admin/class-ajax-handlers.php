<?php
/**
 * Admin AJAX handlers.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Ajax_Handlers {

	/**
	 * Save settings via AJAX.
	 */
	public function save_settings(): void {
		check_ajax_referer( 'panelshop_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'panelshop' ) ) );
		}

		$settings = isset( $_POST['settings'] ) ? json_decode( wp_unslash( $_POST['settings'] ), true ) : array();

		if ( ! is_array( $settings ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid settings data.', 'panelshop' ) ) );
		}

		PanelShop_Settings::update_all( $settings );
		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'panelshop' ) ) );
	}

	/**
	 * Test SMS via AJAX.
	 */
	public function test_sms(): void {
		check_ajax_referer( 'panelshop_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'panelshop' ) ) );
		}

		$phone = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
		$provider = PanelShop_OTP_Manager::get_provider();

		if ( $provider instanceof PanelShop_Melipayamak ) {
			$otp_body_id   = $provider->get_otp_body_id();
			$order_body_id = $provider->get_order_body_id();

			if ( $otp_body_id > 0 ) {
				$result = $provider->send_by_base_number( $phone, array( '12345' ), $otp_body_id );
			} elseif ( $order_body_id > 0 ) {
				$result = $provider->send_by_base_number(
					$phone,
					array( 'تست', '09120000000', 'محصول آزمایشی', '۱۰۰٬۰۰۰ تومان', 'آنلاین', 'پست', 'تهران' ),
					$order_body_id
				);
			} else {
				$result = $provider->send( $phone, 'تست پنل‌شاپ — PanelShop' );
			}
		} else {
			$result = $provider->send( $phone, __( 'PanelShop test message.', 'panelshop' ) );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => __( 'SMS sent successfully.', 'panelshop' ) ) );
	}

	/**
	 * Recreate missing plugin pages.
	 */
	public function ensure_pages(): void {
		check_ajax_referer( 'panelshop_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'panelshop' ) ) );
		}

		PanelShop_Activator::ensure_pages();

		wp_send_json_success(
			array(
				'message' => __( 'Plugin pages are ready.', 'panelshop' ),
				'pages'   => PanelShop_Activator::get_page_urls(),
			)
		);
	}
}
