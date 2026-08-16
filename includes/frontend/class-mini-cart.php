<?php
/**
 * Header mini cart (dropdown).
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Mini_Cart {

	/**
	 * Default mini cart trigger SVG.
	 */
	public static function get_default_icon_svg(): string {
		return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>';
	}

	/**
	 * Render mini cart trigger icon (media library image, custom SVG, or default).
	 */
	public static function get_icon_markup(): string {
		$settings = PanelShop_Settings::get( 'cart' );
		$icon_url = trim( (string) ( $settings['mini_cart_icon'] ?? '' ) );

		if ( '' !== $icon_url ) {
			return sprintf(
				'<img class="ps-mini-cart-icon-img" src="%s" alt="" width="24" height="24" decoding="async" aria-hidden="true">',
				esc_url( $icon_url )
			);
		}

		return self::get_icon_svg();
	}

	/**
	 * Resolve icon SVG from settings (legacy inline SVG).
	 */
	public static function get_icon_svg(): string {
		$settings = PanelShop_Settings::get( 'cart' );
		$custom   = trim( (string) ( $settings['mini_cart_icon_svg'] ?? '' ) );

		if ( '' === $custom ) {
			return self::get_default_icon_svg();
		}

		$sanitized = self::sanitize_icon_svg( $custom );
		return '' !== $sanitized ? $sanitized : self::get_default_icon_svg();
	}

	/**
	 * Allow safe inline SVG for mini cart icon.
	 *
	 * @param string $svg Raw SVG markup.
	 */
	public static function sanitize_icon_svg( string $svg ): string {
		$allowed = array(
			'svg'      => array(
				'width'              => true,
				'height'             => true,
				'viewbox'            => true,
				'viewBox'            => true,
				'fill'               => true,
				'stroke'             => true,
				'stroke-width'       => true,
				'stroke-linecap'     => true,
				'stroke-linejoin'    => true,
				'class'              => true,
				'aria-hidden'        => true,
				'xmlns'              => true,
				'role'               => true,
				'focusable'          => true,
			),
			'path'     => array(
				'd'             => true,
				'fill'          => true,
				'stroke'        => true,
				'stroke-width'  => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
			'line'     => array(
				'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true,
				'stroke' => true, 'stroke-width' => true,
			),
			'circle'   => array(
				'cx' => true, 'cy' => true, 'r' => true,
				'fill' => true, 'stroke' => true, 'stroke-width' => true,
			),
			'polyline' => array(
				'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true,
			),
			'polygon'  => array(
				'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true,
			),
			'rect'     => array(
				'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true,
				'fill' => true, 'stroke' => true, 'stroke-width' => true,
			),
			'g'        => array(
				'fill' => true, 'stroke' => true, 'transform' => true,
			),
		);

		$svg = wp_kses( $svg, $allowed );

		if ( ! is_string( $svg ) || false === stripos( $svg, '<svg' ) ) {
			return '';
		}

		return $svg;
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_mini_cart', array( $this, 'render_mini_cart' ) );
	}

	/**
	 * Render mini cart shortcode.
	 *
	 * @param array<string, mixed> $atts Shortcode attributes.
	 */
	public function render_mini_cart( array $atts = array() ): string {
		$cart_settings = PanelShop_Settings::get( 'cart' );
		if ( empty( $cart_settings['mini_cart_enabled'] ) ) {
			return '';
		}

		if ( ! WC()->cart ) {
			wc_load_cart();
		}

		$atts = shortcode_atts(
			array(
				'position' => $cart_settings['side_cart_position'] ?? 'right',
			),
			$atts,
			'panelshop_mini_cart'
		);

		$position = in_array( $atts['position'], array( 'left', 'right' ), true ) ? $atts['position'] : 'right';

		$checkout_url = PanelShop_Auth_Handler::get_checkout_page_url();
		if ( PanelShop_Auth_Handler::checkout_requires_login() && ! is_user_logged_in() ) {
			$checkout_url = PanelShop_Auth_Handler::get_checkout_login_url();
		}

		$cart_page_id = (int) get_option( 'panelshop_cart_page_id' );
		$cart_url     = $cart_page_id ? get_permalink( $cart_page_id ) : '';
		$shop_url     = wc_get_page_permalink( 'shop' ) ?: home_url( '/' );

		$empty_text     = $cart_settings['empty_cart_text'] ?? __( 'Your cart is empty', 'panelshop' );
		$continue_text  = $cart_settings['continue_shopping_text'] ?? __( 'Continue shopping', 'panelshop' );
		$show_badge     = ! empty( $cart_settings['show_item_count'] );
		$dropdown_id    = wp_unique_id( 'ps-mini-cart-panel-' );

		PanelShop_Frontend::enqueue();
		wp_enqueue_style( 'panelshop-mini-cart' );
		wp_enqueue_script( 'panelshop-mini-cart' );

		ob_start();
		PanelShop_Frontend::load_template(
			'cart/mini-cart',
			array(
				'position'      => $position,
				'checkout_url'  => $checkout_url,
				'cart_url'      => $cart_url,
				'shop_url'      => $shop_url,
				'empty_text'    => $empty_text,
				'continue_text' => $continue_text,
				'show_badge'    => $show_badge,
				'dropdown_id'   => $dropdown_id,
				'icon_markup'   => self::get_icon_markup(),
			)
		);
		return ob_get_clean();
	}
}
