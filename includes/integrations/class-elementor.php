<?php
/**
 * Elementor integration — Phase E.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Elementor {

	/**
	 * @var bool
	 */
	private static bool $bootstrapped = false;

	/**
	 * @var bool
	 */
	private static bool $widgets_registered = false;

	/**
	 * @var bool
	 */
	private static bool $disabled_notice_added = false;

	/**
	 * Bootstrap when Elementor is available.
	 */
	public function init(): void {
		add_action( 'init', array( 'PanelShop_Frontend', 'register_widget_assets' ) );
		add_action( 'elementor/loaded', array( $this, 'bootstrap' ) );

		if ( did_action( 'elementor/loaded' ) ) {
			$this->bootstrap();
		}
	}

	/**
	 * Register hooks after Elementor loads.
	 */
	public function bootstrap(): void {
		if ( self::$bootstrapped ) {
			return;
		}

		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			if ( is_admin() ) {
				add_action( 'admin_notices', array( $this, 'elementor_missing_notice' ) );
			}
			return;
		}

		$settings = PanelShop_Settings::get( 'elementor' );
		if ( isset( $settings['widgets_enabled'] ) && ! $settings['widgets_enabled'] ) {
			if ( ! self::$disabled_notice_added && is_admin() ) {
				self::$disabled_notice_added = true;
				add_action( 'admin_notices', array( $this, 'widgets_disabled_notice' ) );
			}
			return;
		}

		self::$bootstrapped = true;

		add_action( 'elementor/elements/categories_registered', array( $this, 'add_category' ) );

		if ( did_action( 'elementor/elements/categories_registered' ) ) {
			$this->add_category( \Elementor\Plugin::instance()->elements_manager );
		}

		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
		add_action( 'elementor/widgets/widgets_registered', array( $this, 'register_widgets' ) );

		if ( did_action( 'elementor/widgets/register' ) || did_action( 'elementor/widgets/widgets_registered' ) ) {
			$this->register_widgets( \Elementor\Plugin::instance()->widgets_manager );
		}

		add_action( 'elementor/frontend/after_enqueue_styles', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( $this, 'enqueue_assets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Admin notice when Elementor is not installed.
	 */
	public function elementor_missing_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( $screen->id, 'panelshop' ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'PanelShop Elementor widgets require the Elementor plugin to be installed and active.', 'panelshop' );
		echo '</p></div>';
	}

	/**
	 * Notice when widgets are disabled in PanelShop settings.
	 */
	public function widgets_disabled_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( $screen->id, 'panelshop' ) ) {
			return;
		}

		$url = admin_url( 'admin.php?page=panelshop' );
		echo '<div class="notice notice-info"><p>';
		printf(
			/* translators: %s: settings URL */
			esc_html__( 'PanelShop Elementor widgets are disabled. Enable them in %s.', 'panelshop' ),
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'PanelShop → Elementor widgets', 'panelshop' ) . '</a>'
		);
		echo '</p></div>';
	}

	/**
	 * Enqueue PanelShop + Elementor compatibility styles.
	 */
	public function enqueue_assets(): void {
		PanelShop_Frontend::enqueue();

		wp_enqueue_style(
			'panelshop-elementor',
			PANELSHOP_PLUGIN_URL . 'assets/css/elementor.css',
			array( 'panelshop-frontend' ),
			PANELSHOP_VERSION
		);
	}

	/**
	 * Register widget category.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elements manager.
	 */
	public function add_category( $elements_manager ): void {
		$elements_manager->add_category(
			'panelshop',
			array(
				'title' => __( 'PanelShop', 'panelshop' ),
				'icon'  => 'fa fa-store',
			)
		);
	}

	/**
	 * Register enabled widgets.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
	 */
	public function register_widgets( $widgets_manager ): void {
		if ( self::$widgets_registered ) {
			return;
		}

		require_once PANELSHOP_PLUGIN_DIR . 'widgets/class-widget-base.php';

		$map = array(
			'widget_auth'               => 'class-auth-widget.php',
			'widget_checkout'           => 'class-checkout-widget.php',
			'widget_dashboard'          => 'class-dashboard-widget.php',
			'widget_cart'               => 'class-cart-widget.php',
			'widget_mini_cart'          => 'class-mini-cart-widget.php',
			'widget_mini_account'       => 'class-mini-account-widget.php',
			'widget_header_search'      => 'class-header-search-widget.php',
			'widget_mobile_search'      => 'class-mobile-search-widget.php',
			'widget_product_cart'       => 'class-product-cart-widget.php',
			'widget_product_variations' => 'class-product-variations-widget.php',
			'widget_product_price'      => 'class-product-price-widget.php',
			'widget_product_gallery'    => 'class-product-gallery-widget.php',
			'widget_product_colors'     => 'class-product-colors-widget.php',
			'widget_product_attributes' => 'class-product-attributes-widget.php',
			'widget_product_card_meta'  => 'class-product-card-meta-widget.php',
			'widget_product_single_actions' => 'class-product-single-actions-widget.php',
			'widget_product_card_wishlist'  => 'class-product-card-wishlist-widget.php',
			'widget_thankyou'           => 'class-thank-you-widget.php',
		);

		$settings = PanelShop_Settings::get( 'elementor' );
		$registered = 0;

		foreach ( $map as $setting_key => $file ) {
			if ( isset( $settings[ $setting_key ] ) && ! $settings[ $setting_key ] ) {
				continue;
			}

			$path = PANELSHOP_PLUGIN_DIR . 'widgets/' . $file;
			if ( ! file_exists( $path ) ) {
				continue;
			}

			require_once $path;

			$class = $this->get_widget_class( $file );
			if ( ! $class || ! class_exists( $class ) ) {
				continue;
			}

			$instance = new $class();

			if ( method_exists( $widgets_manager, 'register' ) ) {
				$widgets_manager->register( $instance );
				++$registered;
			} elseif ( method_exists( $widgets_manager, 'register_widget_type' ) ) {
				$widgets_manager->register_widget_type( $instance );
				++$registered;
			}
		}

		if ( $registered > 0 ) {
			self::$widgets_registered = true;
		}
	}

	/**
	 * Resolve widget class name from file.
	 */
	private function get_widget_class( string $file ): string {
		$map = array(
			'class-auth-widget.php'               => 'PanelShop_Auth_Widget',
			'class-checkout-widget.php'           => 'PanelShop_Checkout_Widget',
			'class-dashboard-widget.php'          => 'PanelShop_Dashboard_Widget',
			'class-cart-widget.php'               => 'PanelShop_Cart_Widget',
			'class-mini-cart-widget.php'          => 'PanelShop_Mini_Cart_Widget',
			'class-mini-account-widget.php'       => 'PanelShop_Mini_Account_Widget',
			'class-header-search-widget.php'      => 'PanelShop_Header_Search_Widget',
			'class-mobile-search-widget.php'      => 'PanelShop_Mobile_Search_Widget',
			'class-product-cart-widget.php'       => 'PanelShop_Product_Cart_Widget',
			'class-product-variations-widget.php' => 'PanelShop_Product_Variations_Widget',
			'class-product-price-widget.php'      => 'PanelShop_Product_Price_Widget',
			'class-product-gallery-widget.php'    => 'PanelShop_Product_Gallery_Widget',
			'class-product-colors-widget.php'     => 'PanelShop_Product_Colors_Widget',
			'class-product-attributes-widget.php' => 'PanelShop_Product_Attributes_Widget',
			'class-product-card-meta-widget.php'  => 'PanelShop_Product_Card_Meta_Widget',
			'class-product-single-actions-widget.php' => 'PanelShop_Product_Single_Actions_Widget',
			'class-product-card-wishlist-widget.php'  => 'PanelShop_Product_Card_Wishlist_Widget',
			'class-thank-you-widget.php'          => 'PanelShop_Thank_You_Widget',
		);
		return $map[ $file ] ?? '';
	}
}
