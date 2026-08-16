<?php
/**
 * The core plugin class.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop {

	/**
	 * @var PanelShop|null
	 */
	private static ?PanelShop $instance = null;

	/**
	 * @var PanelShop_Loader
	 */
	protected PanelShop_Loader $loader;

	/**
	 * Get singleton instance.
	 */
	public static function get_instance(): PanelShop {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->load_dependencies();
		PanelShop_Activator::upgrade_db();
		$this->set_locale();
		$this->define_admin_hooks();
		$this->define_public_hooks();
		$this->define_api_hooks();
		$this->define_integration_hooks();
	}

	/**
	 * Load required files.
	 */
	private function load_dependencies(): void {
		require_once PANELSHOP_PLUGIN_DIR . 'includes/class-activator.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/class-install-helper.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/class-loader.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/class-i18n.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/helpers/class-format.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/helpers/class-currency.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/admin/class-settings.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/content/class-brand-content.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/otp/providers/class-sms-provider-interface.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/otp/providers/class-melipayamak.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/otp/providers/class-kavenegar.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/otp/providers/class-custom-api.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/otp/providers/class-mock.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/otp/class-otp-manager.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/security/class-recaptcha.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/auth/class-auth-handler.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/checkout/class-checkout-handler.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/payments/class-zarinpal-api.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/payments/class-snapppay-api.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/api/class-rest-api.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-frontend.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-auth.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-checkout.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-legal.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-dashboard.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-invoice.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-cart.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-mini-cart.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/search/class-search-handler.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-mini-account.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-header-search.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-header-ajax.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/cart/class-product-cart-handler.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/cart/class-product-variations-handler.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/cart/class-product-attributes-handler.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/cart/class-product-gallery-handler.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-product.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-product-gallery.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-wishlist.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-product-ajax.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/frontend/class-checkout-ajax.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/admin/class-admin.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/admin/class-ajax-handlers.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/notifications/class-order-sms.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/integrations/class-woocommerce.php';
		require_once PANELSHOP_PLUGIN_DIR . 'includes/integrations/class-elementor.php';

		$this->loader = new PanelShop_Loader();
	}

	/**
	 * Set locale.
	 */
	private function set_locale(): void {
		$plugin_i18n = new PanelShop_i18n();
		$this->loader->add_action( 'init', $plugin_i18n, 'load_plugin_textdomain' );
	}

	/**
	 * Admin hooks.
	 */
	private function define_admin_hooks(): void {
		$admin = new PanelShop_Admin();
		$this->loader->add_action( 'admin_menu', $admin, 'add_admin_menu' );
		$this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_assets' );

		$ajax = new PanelShop_Ajax_Handlers();
		$this->loader->add_action( 'wp_ajax_panelshop_save_settings', $ajax, 'save_settings' );
		$this->loader->add_action( 'wp_ajax_panelshop_test_sms', $ajax, 'test_sms' );
		$this->loader->add_action( 'wp_ajax_panelshop_ensure_pages', $ajax, 'ensure_pages' );

		add_action( 'admin_notices', array( 'PanelShop_Install_Helper', 'maybe_wrong_folder_notice' ) );
		add_action( 'admin_notices', array( 'PanelShop_Install_Helper', 'maybe_duplicate_notice' ) );
		add_action( 'admin_notices', array( 'PanelShop_Install_Helper', 'maybe_zarinpal_config_notice' ) );
		add_action( 'admin_notices', array( 'PanelShop_Install_Helper', 'maybe_recovery_notice' ) );
	}

	/**
	 * Public hooks.
	 */
	private function define_public_hooks(): void {
		$frontend = new PanelShop_Frontend();
		$this->loader->add_action( 'wp', $frontend, 'maybe_disable_wp_emojis' );
		$this->loader->add_filter( 'get_avatar_url', $frontend, 'filter_avatar_url', 10, 3 );
		$this->loader->add_action( 'wp_enqueue_scripts', $frontend, 'enqueue_assets' );

		$auth = new PanelShop_Auth();
		$this->loader->add_action( 'init', $auth, 'register_shortcodes' );

		$checkout = new PanelShop_Checkout();
		$this->loader->add_action( 'init', $checkout, 'register_shortcodes' );
		$this->loader->add_action( 'template_redirect', $checkout, 'maybe_require_login', 4 );

		$legal = new PanelShop_Legal();
		$this->loader->add_action( 'init', $legal, 'register_shortcodes' );
		$this->loader->add_action( 'init', $legal, 'register_seo' );
		$this->loader->add_action( 'wp_ajax_panelshop_contact_form', $legal, 'handle_contact_form' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_contact_form', $legal, 'handle_contact_form' );

		$dashboard = new PanelShop_Dashboard();
		$this->loader->add_action( 'init', $dashboard, 'register_shortcodes' );
		$this->loader->add_action( 'template_redirect', $dashboard, 'maybe_require_login', 4 );

		$cart = new PanelShop_Cart();
		$this->loader->add_action( 'init', $cart, 'register_shortcodes' );

		$mini_cart = new PanelShop_Mini_Cart();
		$this->loader->add_action( 'init', $mini_cart, 'register_shortcodes' );

		$mini_account = new PanelShop_Mini_Account();
		$this->loader->add_action( 'init', $mini_account, 'register_shortcodes' );

		$header_search = new PanelShop_Header_Search();
		$this->loader->add_action( 'init', $header_search, 'register_shortcodes' );

		$header_ajax = new PanelShop_Header_Ajax();
		$this->loader->add_action( 'wp_ajax_panelshop_header_search', $header_ajax, 'header_search' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_header_search', $header_ajax, 'header_search' );

		$product = new PanelShop_Product();
		$this->loader->add_action( 'init', $product, 'register_shortcodes' );

		$product_gallery = new PanelShop_Product_Gallery();
		$this->loader->add_action( 'init', $product_gallery, 'register_shortcodes' );

		$product_ajax = new PanelShop_Product_Ajax();
		$this->loader->add_action( 'wp_ajax_panelshop_product_check', $product_ajax, 'check_product' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_product_check', $product_ajax, 'check_product' );
		$this->loader->add_action( 'wp_ajax_panelshop_product_variations', $product_ajax, 'get_variations' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_product_variations', $product_ajax, 'get_variations' );
		$this->loader->add_action( 'wp_ajax_panelshop_product_add', $product_ajax, 'add_product' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_product_add', $product_ajax, 'add_product' );
		$this->loader->add_action( 'wp_ajax_panelshop_product_remove', $product_ajax, 'remove_product' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_product_remove', $product_ajax, 'remove_product' );

		$checkout_ajax = new PanelShop_Checkout_Ajax();
		$this->loader->add_action( 'wp_ajax_panelshop_checkout_save_step', $checkout_ajax, 'checkout_save_step' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_checkout_save_step', $checkout_ajax, 'checkout_save_step' );
		$this->loader->add_action( 'wp_ajax_panelshop_checkout_cart', $checkout_ajax, 'checkout_cart' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_checkout_cart', $checkout_ajax, 'checkout_cart' );
		$this->loader->add_action( 'wp_ajax_panelshop_checkout_update_cart', $checkout_ajax, 'checkout_update_cart' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_checkout_update_cart', $checkout_ajax, 'checkout_update_cart' );
		$this->loader->add_action( 'wp_ajax_panelshop_checkout_apply_coupon', $checkout_ajax, 'checkout_apply_coupon' );
		$this->loader->add_action( 'wp_ajax_nopriv_panelshop_checkout_apply_coupon', $checkout_ajax, 'checkout_apply_coupon' );
		$this->loader->add_action( 'wp_ajax_panelshop_get_addresses', $checkout_ajax, 'get_addresses' );
		$this->loader->add_action( 'wp_ajax_panelshop_save_address', $checkout_ajax, 'save_address' );
		$this->loader->add_action( 'wp_ajax_panelshop_delete_address', $checkout_ajax, 'delete_address' );
	}

	/**
	 * REST API hooks.
	 */
	private function define_api_hooks(): void {
		$api = new PanelShop_REST_API();
		$this->loader->add_action( 'rest_api_init', $api, 'register_routes' );
	}

	/**
	 * Integration hooks.
	 */
	private function define_integration_hooks(): void {
		$wc = new PanelShop_WooCommerce();
		$this->loader->add_action( 'template_redirect', $wc, 'handle_zarinpal_callback', 1 );
		$this->loader->add_filter( 'redirect_canonical', $wc, 'bypass_canonical_for_zarinpal_return', 10, 2 );
		$this->loader->add_action( 'init', $wc, 'init', 5 );

		PanelShop_Zarinpal_API::init();
		PanelShop_SnappPay_API::init();

		PanelShop_Invoice::init();

		$elementor = new PanelShop_Elementor();
		$elementor->init();
	}

	/**
	 * Run the loader.
	 */
	public function run(): void {
		$this->loader->run();
	}

	/**
	 * Get loader.
	 */
	public function get_loader(): PanelShop_Loader {
		return $this->loader;
	}
}
