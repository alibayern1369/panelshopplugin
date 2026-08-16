<?php
/**
 * Frontend assets and helpers.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Frontend {

	/**
	 * @var bool
	 */
	private static bool $assets_enqueued = false;

	/**
	 * PanelShop page option keys.
	 *
	 * @return array<int, string>
	 */
	private static function get_page_option_keys(): array {
		return array(
			'panelshop_auth_page_id',
			'panelshop_checkout_page_id',
			'panelshop_dashboard_page_id',
			'panelshop_cart_page_id',
			'panelshop_thankyou_page_id',
			'panelshop_about_page_id',
			'panelshop_contact_page_id',
			'panelshop_terms_page_id',
			'panelshop_returns_page_id',
		);
	}

	/**
	 * Whether current request is a PanelShop plugin page or shortcode page.
	 */
	public static function should_opt_out_external_assets(): bool {
		if ( self::is_plugin_page() ) {
			return true;
		}

		global $post;
		if ( ! is_a( $post, 'WP_Post' ) ) {
			return false;
		}

		$shortcodes = array(
			'panelshop_auth',
			'panelshop_checkout',
			'panelshop_about',
			'panelshop_contact',
			'panelshop_terms',
			'panelshop_returns',
			'panelshop_dashboard',
			'panelshop_cart',
			'panelshop_mini_cart',
			'panelshop_mini_account',
			'panelshop_header_search',
			'panelshop_mobile_search',
			'panelshop_thank_you',
			'panelshop_add_to_cart',
			'panelshop_product_variations',
			'panelshop_product_price',
			'panelshop_product_gallery',
			'panelshop_product_colors',
			'panelshop_product_card_meta',
			'panelshop_product_single_actions',
			'panelshop_product_card_wishlist',
		);

		foreach ( $shortcodes as $sc ) {
			if ( has_shortcode( $post->post_content, $sc ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the current singular page is a PanelShop page.
	 */
	public static function is_plugin_page(): bool {
		if ( ! is_singular() ) {
			return false;
		}

		$page_id = get_queried_object_id();
		foreach ( self::get_page_option_keys() as $key ) {
			if ( $page_id && $page_id === (int) get_option( $key ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Disable WordPress emoji scripts (s.w.org SVG CDN).
	 */
	public function maybe_disable_wp_emojis(): void {
		if ( is_admin() || ! self::should_opt_out_external_assets() ) {
			return;
		}

		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}

	/**
	 * Use local placeholder avatar instead of Gravatar on PanelShop pages.
	 *
	 * @param string $url Avatar URL.
	 */
	public function filter_avatar_url( $url, $id_or_email = 0, $args = array() ): string {
		if ( ! self::should_opt_out_external_assets() ) {
			return (string) $url;
		}

		$args  = is_array( $args ) ? $args : array();
		$size  = max( 48, min( 256, absint( $args['size'] ?? 96 ) ) );
		$svg  = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 96 96"><rect fill="#e2e8f0" width="96" height="96" rx="48"/><circle cx="48" cy="36" r="16" fill="#94a3b8"/><path fill="#94a3b8" d="M16 84c0-14 14-22 32-22s32 8 32 22"/></svg>';

		return 'data:image/svg+xml,' . rawurlencode( $svg );
	}

	/**
	 * Enqueue frontend assets when shortcode is present.
	 */
	public function enqueue_assets(): void {
		if ( self::$assets_enqueued ) {
			return;
		}

		global $post;
		if ( ! is_a( $post, 'WP_Post' ) ) {
			return;
		}

		$shortcodes = array( 'panelshop_auth', 'panelshop_checkout', 'panelshop_about', 'panelshop_contact', 'panelshop_terms', 'panelshop_returns', 'panelshop_dashboard', 'panelshop_cart', 'panelshop_mini_cart', 'panelshop_mini_account', 'panelshop_header_search', 'panelshop_mobile_search', 'panelshop_thank_you', 'panelshop_add_to_cart', 'panelshop_product_variations', 'panelshop_product_price', 'panelshop_product_gallery', 'panelshop_product_colors', 'panelshop_product_card_meta', 'panelshop_product_single_actions', 'panelshop_product_card_wishlist' );
		$has_shortcode = false;

		foreach ( $shortcodes as $sc ) {
			if ( has_shortcode( $post->post_content, $sc ) ) {
				$has_shortcode = true;
				break;
			}
		}

		if ( ! $has_shortcode && ! is_account_page() && ! is_checkout() ) {
			return;
		}

		self::enqueue();
	}

	/**
	 * Register widget-specific script/style handles (for Elementor depends).
	 */
	public static function register_widget_assets(): void {
		$widgets = array(
			'auth'                => array( 'css' => 'auth.css', 'js' => array( 'auth.js', 'otp.js' ) ),
			'checkout'            => array( 'css' => 'checkout.css', 'js' => array( 'checkout.js' ) ),
			'product-cart'        => array( 'css' => 'product-purchase.css', 'js' => array( 'product-cart.js' ) ),
			'product-variations'  => array( 'css' => 'product-variations.css', 'js' => array( 'product-variations.js' ) ),
			'product-price'       => array( 'css' => 'product-price.css', 'js' => array( 'product-price.js' ) ),
			'product-gallery'     => array( 'css' => 'product-gallery.css', 'js' => array( 'product-gallery.js' ) ),
			'product-colors'      => array( 'css' => 'product-colors.css', 'js' => array() ),
			'product-attributes'  => array( 'css' => 'product-attributes.css', 'js' => array() ),
			'product-card-meta'   => array( 'css' => 'product-card-meta.css', 'js' => array() ),
			'product-actions'     => array( 'css' => 'product-actions.css', 'js' => array( 'product-wishlist.js' ) ),
			'dashboard'           => array( 'css' => 'dashboard.css', 'js' => array( 'dashboard.js' ) ),
			'thank-you'             => array( 'css' => 'thank-you.css', 'js' => array() ),
		);

		foreach ( $widgets as $slug => $assets ) {
			if ( $assets['css'] ) {
				$css_deps = array( 'panelshop-frontend' );
				if ( 'auth' === $slug ) {
					$css_deps[] = 'panelshop-prototype-ui';
				}
				if ( 'thank-you' === $slug ) {
					$css_deps[] = 'panelshop-prototype-ui';
				}
				if ( 'product-price' === $slug ) {
					$css_deps[] = 'panelshop-product-purchase';
				}
				if ( 'product-card-meta' === $slug ) {
					$css_deps[] = 'panelshop-product-purchase';
					$css_deps[] = 'panelshop-product-colors';
				}
				wp_register_style(
					'panelshop-' . $slug,
					PANELSHOP_PLUGIN_URL . 'assets/css/' . $assets['css'],
					$css_deps,
					PANELSHOP_VERSION
				);
			}
			foreach ( $assets['js'] as $js ) {
				$handle = 'panelshop-' . str_replace( '.js', '', $js );
				if ( 'otp' === $handle ) {
					$handle = 'panelshop-otp';
				}
				$deps = array( 'panelshop-frontend', 'panelshop-icons' );
				if ( 'panelshop-product-cart' === $handle ) {
					$deps[] = 'panelshop-product-variations';
				}
				if ( 'panelshop-product-price' === $handle ) {
					$deps = array( 'panelshop-frontend' );
				}
				if ( 'panelshop-product-gallery' === $handle ) {
					$deps = array( 'panelshop-frontend' );
				}
				if ( 'panelshop-product-wishlist' === $handle ) {
					$deps = array( 'panelshop-frontend' );
				}
				if ( 'panelshop-auth' === $handle ) {
					$deps[] = 'panelshop-otp';
				}
				wp_register_script(
					$handle,
					PANELSHOP_PLUGIN_URL . 'assets/js/' . $js,
					$deps,
					PANELSHOP_VERSION,
					true
				);
			}
		}

		wp_register_style(
			'panelshop-product-purchase',
			PANELSHOP_PLUGIN_URL . 'assets/css/product-purchase.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_register_style(
			'panelshop-elementor',
			PANELSHOP_PLUGIN_URL . 'assets/css/elementor.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_register_style(
			'panelshop-mini-cart',
			PANELSHOP_PLUGIN_URL . 'assets/css/mini-cart.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_register_script(
			'panelshop-mini-cart',
			PANELSHOP_PLUGIN_URL . 'assets/js/mini-cart.js',
			array( 'panelshop-frontend', 'jquery' ),
			PANELSHOP_VERSION,
			true
		);

		wp_register_style(
			'panelshop-mini-account',
			PANELSHOP_PLUGIN_URL . 'assets/css/mini-account.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_register_script(
			'panelshop-mini-account',
			PANELSHOP_PLUGIN_URL . 'assets/js/mini-account.js',
			array( 'panelshop-frontend', 'jquery' ),
			PANELSHOP_VERSION,
			true
		);

		wp_register_style(
			'panelshop-header-search',
			PANELSHOP_PLUGIN_URL . 'assets/css/header-search.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_register_script(
			'panelshop-header-search',
			PANELSHOP_PLUGIN_URL . 'assets/js/header-search.js',
			array( 'panelshop-frontend', 'jquery' ),
			PANELSHOP_VERSION,
			true
		);

		wp_register_style(
			'panelshop-mobile-search',
			PANELSHOP_PLUGIN_URL . 'assets/css/mobile-search.css',
			array( 'panelshop-header-search' ),
			PANELSHOP_VERSION
		);

		wp_localize_script(
			'panelshop-product-gallery',
			'panelshopGalleryI18n',
			array(
				'openGallery' => __( 'باز کردن گالری', 'panelshop' ),
				'close'       => __( 'بستن', 'panelshop' ),
				'prev'        => __( 'تصویر قبلی', 'panelshop' ),
				'next'        => __( 'تصویر بعدی', 'panelshop' ),
				'counter'     => __( '%1$s از %2$s', 'panelshop' ),
				'zoom'        => __( 'مشاهده گالری کامل', 'panelshop' ),
				'moreImages'  => __( '+%d', 'panelshop' ),
			)
		);
	}

	/**
	 * Force enqueue assets.
	 */
	public static function enqueue(): void {
		self::register_widget_assets();

		if ( self::$assets_enqueued ) {
			return;
		}

		wp_enqueue_script(
			'panelshop-compat',
			PANELSHOP_PLUGIN_URL . 'assets/js/compat.js',
			array(),
			PANELSHOP_VERSION,
			false
		);

		wp_enqueue_style(
			'panelshop-frontend',
			PANELSHOP_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			PANELSHOP_VERSION
		);

		if ( PanelShop_Settings::should_load_vazirmatn_font() ) {
			wp_enqueue_style(
				'panelshop-fonts',
				PANELSHOP_PLUGIN_URL . 'assets/css/fonts.css',
				array(),
				PANELSHOP_VERSION
			);
		}

		wp_enqueue_style(
			'panelshop-icons',
			PANELSHOP_PLUGIN_URL . 'assets/css/icons.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_style(
			'panelshop-rtl',
			PANELSHOP_PLUGIN_URL . 'assets/css/rtl.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		wp_enqueue_style(
			'panelshop-prototype-ui',
			PANELSHOP_PLUGIN_URL . 'assets/css/prototype-ui.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);

		$styling = PanelShop_Settings::get( 'styling' );
		$radius  = max( 0, min( 32, absint( $styling['border_radius'] ?? 12 ) ) );
		$max_w   = max( 960, min( 1920, absint( $styling['layout_max_width'] ?? 1280 ) ) );
		$primary = sanitize_hex_color( $styling['primary_color'] ?? '#2563eb' ) ?: '#2563eb';
		$accent  = sanitize_hex_color( $styling['accent_color'] ?? '#22c55e' ) ?: '#22c55e';
		$font    = PanelShop_Settings::get_font_family_css();
		$general = PanelShop_Settings::get( 'general' );
		$currency_icon_h = max( 10, min( 48, absint( $general['currency_icon_height'] ?? 20 ) ) );

		wp_add_inline_style(
			'panelshop-frontend',
			':root {
				--ps-font: ' . $font . ';
				--ps-currency-icon-height: ' . $currency_icon_h . 'px;
				--ps-currency-icon-height-compact: ' . max( 10, $currency_icon_h - 4 ) . 'px;
				--ps-mobile-currency-icon-height: ' . max( 12, $currency_icon_h - 2 ) . 'px;
				--ps-primary-500: ' . $primary . ';
				--ps-primary-600: ' . $primary . ';
				--ps-primary-700: ' . $primary . ';
				--ps-accent-500: ' . $accent . ';
				--ps-accent-600: ' . $accent . ';
				--ps-radius: ' . $radius . 'px;
				--ps-radius-lg: ' . ( $radius + 4 ) . 'px;
				--ps-radius-xl: ' . ( $radius + 12 ) . 'px;
				--ps-layout-max-width: ' . $max_w . 'px;
			}'
		);

		wp_enqueue_script(
			'panelshop-icons',
			PANELSHOP_PLUGIN_URL . 'assets/js/icons.js',
			array(),
			PANELSHOP_VERSION,
			true
		);

		wp_enqueue_script(
			'panelshop-frontend',
			PANELSHOP_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'panelshop-compat', 'panelshop-icons' ),
			PANELSHOP_VERSION,
			true
		);

		wp_enqueue_script(
			'panelshop-addresses',
			PANELSHOP_PLUGIN_URL . 'assets/js/addresses.js',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION,
			true
		);

		wp_localize_script( 'panelshop-frontend', 'panelshopData', self::get_js_data() );

		self::$assets_enqueued = true;
	}

	/**
	 * Get localized JS data.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_js_data(): array {
		$general = PanelShop_Settings::get( 'general' );
		$styling = PanelShop_Settings::get( 'styling' );
		$otp     = PanelShop_Settings::get( 'otp' );

		$data = array(
			'apiUrl'    => rest_url( 'panelshop/v1/' ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'isLoggedIn'=> is_user_logged_in(),
			'currency'      => PanelShop_Currency::get_label(),
			'currencyLabel' => PanelShop_Currency::get_label(),
			'currencyHtml'  => PanelShop_Currency::get_markup( 'ps-currency-inline' ),
			'currencyUsesSvg' => PanelShop_Currency::uses_custom_unit(),
			'primaryColor' => $styling['primary_color'] ?? '#2563eb',
			'thankYouUrl' => get_permalink( get_option( 'panelshop_thankyou_page_id' ) ) ?: '',
			'dashboardUrl' => get_permalink( get_option( 'panelshop_dashboard_page_id' ) ) ?: wc_get_page_permalink( 'myaccount' ),
			'otpLength' => absint( $otp['code_length'] ?? 5 ),
			'otpExpiry' => absint( $otp['expiry_seconds'] ?? 120 ),
			'mockSms'   => PanelShop_OTP_Manager::can_expose_dev_code(),
			'recaptcha' => PanelShop_Recaptcha::get_js_config(),
			'redirectTo' => self::resolve_auth_redirect_to(),
			'i18n'      => array(
				'loading'      => __( 'Loading...', 'panelshop' ),
				'error'        => 'خطایی رخ داد. لطفاً صفحه را رفرش کنید.',
				'success'      => __( 'Success!', 'panelshop' ),
				'invalidPhone' => __( 'Invalid phone number.', 'panelshop' ),
				'invalidCode'  => __( 'Invalid OTP code.', 'panelshop' ),
				'continue'     => __( 'Continue', 'panelshop' ),
				'back'         => __( 'Back', 'panelshop' ),
				'save'         => __( 'Save', 'panelshop' ),
				'delete'       => __( 'Delete', 'panelshop' ),
				'edit'         => __( 'Edit', 'panelshop' ),
				'cancel'       => __( 'Cancel', 'panelshop' ),
				'toman'        => $general['currency_label'] ?? 'تومان',
			),
			'miniCart'  => array(
				'loading'   => 'در حال بارگذاری...',
				'loadError' => 'خطا در بارگذاری سبد',
				'empty'     => 'سبد خرید شما خالی است',
				'itemOne'   => '۱ کالا',
			),
		);

		return apply_filters( 'panelshop_js_data', $data );
	}

	/**
	 * Post-auth redirect for auth.js (checkout vs dashboard).
	 */
	public static function resolve_auth_redirect_to(): string {
		if ( ! empty( $_GET['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$url = PanelShop_Auth_Handler::sanitize_redirect_url( wp_unslash( $_GET['redirect_to'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $url ) {
				return $url;
			}
		}

		if ( ! empty( $_GET['panelshop_auth_intent'] ) && 'checkout' === sanitize_key( wp_unslash( $_GET['panelshop_auth_intent'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return PanelShop_Auth_Handler::get_checkout_page_url();
		}

		return '';
	}

	/**
	 * Load a template file.
	 *
	 * @param string               $template Template path relative to templates/.
	 * @param array<string, mixed> $args Template args.
	 */
	public static function load_template( string $template, array $args = array() ): void {
		$path = PANELSHOP_PLUGIN_DIR . 'templates/' . $template . '.php';

		if ( ! file_exists( $path ) ) {
			return;
		}

		if ( ! empty( $args ) ) {
			extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		}

		include $path;
	}

	/**
	 * Format price in Persian.
	 */
	public static function format_price( float $price ): string {
		return PanelShop_Format::format_number( $price ) . ' ' . PanelShop_Currency::get_label();
	}
}
