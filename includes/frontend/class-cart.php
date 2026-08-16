<?php
/**
 * Cart handler.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Cart {

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_cart', array( $this, 'render_cart' ) );
	}

	/**
	 * Render cart shortcode.
	 */
	public function render_cart( array $atts = array() ): string {
		if ( ! WC()->cart ) {
			wc_load_cart();
		}

		$checkout_url = PanelShop_Auth_Handler::get_checkout_page_url();
		if ( PanelShop_Auth_Handler::checkout_requires_login() && ! is_user_logged_in() ) {
			$checkout_url = PanelShop_Auth_Handler::get_checkout_login_url();
		}

		PanelShop_Frontend::enqueue();

		ob_start();
		?>
		<div id="panelshop-cart" class="panelshop-cart" dir="rtl">
			<div class="ps-card">
				<h2 class="ps-card-title"><?php esc_html_e( 'Shopping Cart', 'panelshop' ); ?></h2>
				<div id="ps-cart-items" class="ps-cart-items">
					<p class="ps-loading"><?php esc_html_e( 'Loading...', 'panelshop' ); ?></p>
				</div>
				<div class="ps-cart-footer">
					<div class="ps-cart-total">
						<span><?php esc_html_e( 'Total:', 'panelshop' ); ?></span>
						<span id="ps-cart-total">0</span>
					</div>
					<a href="<?php echo esc_url( $checkout_url ); ?>" class="ps-btn ps-btn-primary ps-btn-block">
						<?php esc_html_e( 'Proceed to Checkout', 'panelshop' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
