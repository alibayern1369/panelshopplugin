<?php
/**
 * Plugin Name:       PanelShop
 * Plugin URI:        https://panelshop.ir
 * Description:       پلاگین حرفه‌ای ووکامرس برای فروشگاه‌های فارسی — ورود OTP، چک‌اوت ۳ مرحله‌ای، داشبورد کاربری
 * Version:           1.3.5
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            PanelShop
 * Author URI:        https://panelshop.ir
 * Text Domain:       panelshop
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.0
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'PANELSHOP_LOADED' ) ) {
	if ( ! function_exists( 'panelshop_duplicate_notice' ) ) {
		function panelshop_duplicate_notice() {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-error"><p><strong>PanelShop:</strong> ';
			echo esc_html__( 'چند نسخه از پلاگین نصب شده (مثلاً panelshop و panelshop-1). از wp-content/plugins همه پوشه‌های panelshop* را حذف کنید، فقط یک panelshop بگذارید و دوباره فعال کنید.', 'panelshop' );
			echo '</p></div>';
		}
	}
	add_action( 'admin_notices', 'panelshop_duplicate_notice' );
	return;
}

define( 'PANELSHOP_LOADED', true );
define( 'PANELSHOP_VERSION', '1.3.5' );
define( 'PANELSHOP_PLUGIN_FILE', __FILE__ );
define( 'PANELSHOP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PANELSHOP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PANELSHOP_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Check PHP version.
 */
if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	add_action( 'admin_notices', function () {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'PanelShop requires PHP 8.0 or higher.', 'panelshop' );
		echo '</p></div>';
	} );
	return;
}

/**
 * Check WooCommerce dependency.
 */
function panelshop_check_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'PanelShop requires WooCommerce 8.0 or higher to be installed and active.', 'panelshop' );
			echo '</p></div>';
		} );
		return false;
	}

	if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '8.0', '<' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'PanelShop requires WooCommerce 8.0 or higher.', 'panelshop' );
			echo '</p></div>';
		} );
		return false;
	}

	return true;
}

/**
 * Activation hook.
 */
function panelshop_activate() {
	require_once PANELSHOP_PLUGIN_DIR . 'includes/admin/class-settings.php';
	require_once PANELSHOP_PLUGIN_DIR . 'includes/content/class-brand-content.php';
	require_once PANELSHOP_PLUGIN_DIR . 'includes/class-install-helper.php';
	require_once PANELSHOP_PLUGIN_DIR . 'includes/class-activator.php';
	PanelShop_Activator::activate();
}

/**
 * Deactivation hook.
 */
function panelshop_deactivate() {
	require_once PANELSHOP_PLUGIN_DIR . 'includes/class-deactivator.php';
	PanelShop_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'panelshop_activate' );
register_deactivation_hook( __FILE__, 'panelshop_deactivate' );

/**
 * Bootstrap plugin after plugins loaded.
 */
function panelshop_init() {
	if ( ! panelshop_check_woocommerce() ) {
		return;
	}

	add_action( 'before_woocommerce_init', function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', PANELSHOP_PLUGIN_FILE, true );
		}
	} );

	require_once PANELSHOP_PLUGIN_DIR . 'includes/admin/class-settings.php';
	require_once PANELSHOP_PLUGIN_DIR . 'includes/content/class-brand-content.php';
	require_once PANELSHOP_PLUGIN_DIR . 'includes/class-install-helper.php';
	require_once PANELSHOP_PLUGIN_DIR . 'includes/class-activator.php';
	PanelShop_Activator::maybe_upgrade();
	PanelShop_Install_Helper::on_plugin_ready();
	add_action( 'init', 'panelshop_ensure_pages', 5 );

	require_once PANELSHOP_PLUGIN_DIR . 'includes/class-panelshop.php';
	$plugin = PanelShop::get_instance();
	$plugin->run();
}
add_action( 'plugins_loaded', 'panelshop_init', 20 );

/**
 * Create missing plugin pages after WordPress rewrite is ready.
 */
function panelshop_ensure_pages(): void {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;

	if ( ! class_exists( 'PanelShop_Activator' ) ) {
		require_once PANELSHOP_PLUGIN_DIR . 'includes/class-activator.php';
	}

	PanelShop_Activator::ensure_pages();
}
