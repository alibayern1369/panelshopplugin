<?php
/**
 * Header widgets AJAX handlers.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Header_Ajax {

	/**
	 * Verify AJAX nonce.
	 */
	private function verify_nonce(): void {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			wp_send_json_error( array( 'message' => 'نشست منقضی شده است. لطفاً صفحه را رفرش کنید.' ), 403 );
		}
	}

	/**
	 * Product search for header widget.
	 */
	public function header_search(): void {
		try {
			$this->verify_nonce();

			$payload = isset( $_POST['payload'] ) ? json_decode( wp_unslash( $_POST['payload'] ), true ) : array();
			if ( ! is_array( $payload ) ) {
				$payload = array();
			}

			$query = sanitize_text_field( $payload['q'] ?? '' );
			$limit = absint( $payload['limit'] ?? 6 );
			$settings = PanelShop_Settings::get( 'header' );
			if ( ! empty( $settings['header_search_results_limit'] ) ) {
				$limit = absint( $settings['header_search_results_limit'] );
			}

			wp_send_json_success( PanelShop_Search_Handler::search_products( $query, $limit ) );
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'message' => 'خطا در جستجو' ) );
		}
	}
}
