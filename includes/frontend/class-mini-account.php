<?php
/**
 * Header mini account dropdown.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Mini_Account {

	/**
	 * Default account icon SVG.
	 */
	public static function get_default_icon_svg(): string {
		return '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
	}

	/**
	 * Icon markup from settings.
	 */
	public static function get_icon_markup(): string {
		$settings = PanelShop_Settings::get( 'header' );
		$icon_url = trim( (string) ( $settings['mini_account_icon'] ?? '' ) );

		if ( '' !== $icon_url ) {
			return sprintf(
				'<img class="ps-mini-account-icon-img" src="%s" alt="" width="24" height="24" decoding="async" aria-hidden="true">',
				esc_url( $icon_url )
			);
		}

		return self::get_default_icon_svg();
	}

	/**
	 * Account panel data for REST/AJAX.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_account_data(): array {
		$settings      = PanelShop_Settings::get( 'header' );
		$dashboard_url = self::get_dashboard_url();
		$auth_url      = PanelShop_Auth_Handler::get_dashboard_login_url();

		if ( ! is_user_logged_in() ) {
			return array(
				'logged_in'     => false,
				'auth_url'      => $auth_url,
				'guest_title'   => $settings['mini_account_guest_title'] ?? 'ورود / ثبت‌نام',
				'guest_text'    => $settings['mini_account_guest_text'] ?? 'با شماره موبایل وارد شوید',
				'guest_button'  => $settings['mini_account_guest_button'] ?? 'ورود به حساب',
			);
		}

		$user   = wp_get_current_user();
		$phone  = get_user_meta( $user->ID, 'billing_phone', true );
		$name   = trim( $user->first_name . ' ' . $user->last_name );
		if ( '' === $name ) {
			$name = $user->display_name;
		}
		$letter = mb_substr( $name ?: '؟', 0, 1 );

		$links = array(
			array(
				'key'   => 'dashboard',
				'label' => 'پنل کاربری',
				'url'   => self::get_dashboard_tab_url( 'overview' ),
				'icon'  => 'grid',
			),
			array(
				'key'   => 'orders',
				'label' => 'سفارش‌ها',
				'url'   => self::get_dashboard_tab_url( 'orders' ),
				'icon'  => 'package',
			),
		);

		$dashboard_settings = PanelShop_Settings::get( 'dashboard' );
		$enabled_tabs       = $dashboard_settings['enabled_tabs'] ?? array();

		if ( in_array( 'wishlist', $enabled_tabs, true ) ) {
			$links[] = array(
				'key'   => 'wishlist',
				'label' => 'علاقه‌مندی‌ها',
				'url'   => self::get_dashboard_tab_url( 'wishlist' ),
				'icon'  => 'heart',
			);
		}

		$links[] = array(
			'key'   => 'addresses',
			'label' => 'آدرس‌ها',
			'url'   => self::get_dashboard_tab_url( 'addresses' ),
			'icon'  => 'pin',
		);

		return array(
			'logged_in'    => true,
			'name'         => $name,
			'phone'        => is_string( $phone ) ? $phone : '',
			'avatar_letter'=> $letter,
			'dashboard_url'=> $dashboard_url,
			'logout_url'   => wp_logout_url( home_url( '/' ) ),
			'links'        => $links,
		);
	}

	/**
	 * Dashboard page URL.
	 */
	public static function get_dashboard_url(): string {
		$page_id = (int) get_option( 'panelshop_dashboard_page_id' );
		if ( $page_id ) {
			return get_permalink( $page_id ) ?: '';
		}
		return function_exists( 'wc_get_page_permalink' ) ? ( wc_get_page_permalink( 'myaccount' ) ?: '' ) : '';
	}

	/**
	 * Dashboard URL with a specific tab open.
	 *
	 * @param string $tab Tab key (overview, orders, addresses, ...).
	 */
	public static function get_dashboard_tab_url( string $tab ): string {
		$base = self::get_dashboard_url();
		if ( '' === $base ) {
			return '';
		}

		$tab = sanitize_key( $tab );
		if ( '' === $tab || 'overview' === $tab ) {
			return $base;
		}

		return add_query_arg( 'ps_tab', $tab, $base );
	}

	/**
	 * Register shortcodes.
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'panelshop_mini_account', array( $this, 'render_mini_account' ) );
	}

	/**
	 * Render mini account shortcode.
	 *
	 * @param array<string, mixed> $atts Attributes.
	 */
	public function render_mini_account( array $atts = array() ): string {
		$header_settings = PanelShop_Settings::get( 'header' );
		if ( empty( $header_settings['mini_account_enabled'] ) ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'position' => $header_settings['mini_account_position'] ?? 'right',
			),
			$atts,
			'panelshop_mini_account'
		);

		$position    = in_array( $atts['position'], array( 'left', 'right' ), true ) ? $atts['position'] : 'right';
		$dropdown_id = wp_unique_id( 'ps-mini-account-panel-' );

		PanelShop_Frontend::enqueue();
		wp_enqueue_style( 'panelshop-mini-account' );
		wp_enqueue_script( 'panelshop-mini-account' );

		ob_start();
		PanelShop_Frontend::load_template(
			'header/mini-account',
			array(
				'position'    => $position,
				'dropdown_id' => $dropdown_id,
				'icon_markup' => self::get_icon_markup(),
				'account'     => self::get_account_data(),
			)
		);
		return ob_get_clean();
	}
}
