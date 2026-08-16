<?php
/**
 * Fired during plugin activation.
 *
 * @package PanelShop
 */

defined( 'ABSPATH' ) || exit;

class PanelShop_Activator {

	/**
	 * Activate plugin.
	 */
	public static function activate(): void {
		self::create_tables();
		self::set_default_options();
		self::merge_settings_defaults();
		if ( class_exists( 'PanelShop_Brand_Content' ) ) {
			PanelShop_Brand_Content::maybe_seed_about_fields();
		}
		if ( class_exists( 'PanelShop_Install_Helper' ) ) {
			PanelShop_Install_Helper::on_plugin_ready();
		}
		update_option( 'panelshop_version', PANELSHOP_VERSION );
		flush_rewrite_rules();
	}

	/**
	 * Run DB/settings upgrades when plugin version changes (safe for existing installs).
	 */
	public static function maybe_upgrade(): void {
		$stored = get_option( 'panelshop_version', '' );
		if ( is_string( $stored ) && version_compare( $stored, PANELSHOP_VERSION, '>=' ) ) {
			return;
		}

		self::upgrade_db();
		self::merge_settings_defaults();
		if ( class_exists( 'PanelShop_Brand_Content' ) ) {
			PanelShop_Brand_Content::maybe_seed_about_fields();
		}
		if ( class_exists( 'PanelShop_Install_Helper' ) ) {
			PanelShop_Install_Helper::on_plugin_ready();
		}
		update_option( 'panelshop_version', PANELSHOP_VERSION );
		update_option( 'panelshop_db_version', PANELSHOP_VERSION );
	}

	/**
	 * Create custom database tables.
	 */
	private static function create_tables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		$otp_table = $wpdb->prefix . 'panelshop_otp';
		$notifications_table = $wpdb->prefix . 'panelshop_notifications';
		$reads_table = $wpdb->prefix . 'panelshop_notification_reads';

		$sql = "CREATE TABLE {$otp_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			phone VARCHAR(15) NOT NULL,
			code VARCHAR(64) NOT NULL,
			type VARCHAR(20) NOT NULL DEFAULT 'login',
			attempts TINYINT NOT NULL DEFAULT 0,
			verified TINYINT(1) NOT NULL DEFAULT 0,
			ip_address VARCHAR(45) DEFAULT NULL,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			expires_at DATETIME DEFAULT NULL,
			PRIMARY KEY (id),
			KEY idx_phone (phone),
			KEY idx_code (code)
		) {$charset_collate};

		CREATE TABLE {$notifications_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			title VARCHAR(255) NOT NULL,
			message TEXT,
			type VARCHAR(20) NOT NULL DEFAULT 'info',
			icon VARCHAR(32) NOT NULL DEFAULT '',
			icon_image VARCHAR(500) NOT NULL DEFAULT '',
			target VARCHAR(20) NOT NULL DEFAULT 'all',
			is_active TINYINT(1) NOT NULL DEFAULT 1,
			created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			updated_at DATETIME DEFAULT NULL,
			PRIMARY KEY (id)
		) {$charset_collate};

		CREATE TABLE {$reads_table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			notification_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			read_at DATETIME DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY unique_read (notification_id, user_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		self::upgrade_db();
		update_option( 'panelshop_db_version', PANELSHOP_VERSION );
	}

	/**
	 * Add columns / schema changes for existing installs.
	 */
	public static function upgrade_db(): void {
		global $wpdb;

		$table = $wpdb->prefix . 'panelshop_notifications';
		$columns = $wpdb->get_col( "DESC {$table}", 0 );

		if ( ! in_array( 'icon', $columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN icon VARCHAR(32) NOT NULL DEFAULT '' AFTER type" );
		}
		if ( ! in_array( 'icon_image', $columns, true ) ) {
			$wpdb->query( "ALTER TABLE {$table} ADD COLUMN icon_image VARCHAR(500) NOT NULL DEFAULT '' AFTER icon" );
		}

		// OTP codes are stored as HMAC-SHA256 (64 hex chars); older installs used VARCHAR(10).
		$otp_table = $wpdb->prefix . 'panelshop_otp';
		$otp_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $otp_table ) );
		if ( $otp_exists === $otp_table ) {
			$code_col = $wpdb->get_row( "SHOW COLUMNS FROM {$otp_table} LIKE 'code'" );
			if ( $code_col && isset( $code_col->Type ) && preg_match( '/varchar\((\d+)\)/i', (string) $code_col->Type, $m ) ) {
				if ( (int) $m[1] < 64 ) {
					$wpdb->query( "ALTER TABLE {$otp_table} MODIFY code VARCHAR(64) NOT NULL" );
				}
			}
		}
	}

	/**
	 * Set default plugin options.
	 */
	private static function set_default_options(): void {
		$defaults = PanelShop_Settings::get_defaults();

		foreach ( $defaults as $key => $value ) {
			$option_name = 'panelshop_' . $key;
			if ( false === get_option( $option_name ) ) {
				add_option( $option_name, $value );
			}
		}
	}

	/**
	 * Merge new default keys into stored settings without overwriting user choices.
	 */
	public static function merge_settings_defaults(): void {
		$defaults = PanelShop_Settings::get_defaults();

		foreach ( $defaults as $group => $default_values ) {
			if ( ! is_array( $default_values ) || PanelShop_Settings::is_list_group_public( $group ) ) {
				continue;
			}

			$option_name = 'panelshop_' . $group;
			$stored      = get_option( $option_name, false );

			if ( false === $stored || ! is_array( $stored ) ) {
				continue;
			}

			$merged = array_merge( $default_values, $stored );
			if ( $merged !== $stored ) {
				update_option( $option_name, $merged );
			}
		}
	}

	/**
	 * Default PanelShop pages.
	 *
	 * @return array<string, array{title: string, shortcode: string, slug: string}>
	 */
	public static function get_page_definitions(): array {
		return array(
			'panelshop_auth_page_id'      => array(
				'title'     => 'ورود / ثبت‌نام',
				'shortcode' => '[panelshop_auth]',
				'slug'      => 'login',
			),
			'panelshop_checkout_page_id'  => array(
				'title'     => 'تسویه حساب',
				'shortcode' => '[panelshop_checkout]',
				'slug'      => 'checkout-panelshop',
			),
			'panelshop_dashboard_page_id' => array(
				'title'     => 'حساب کاربری',
				'shortcode' => '[panelshop_dashboard]',
				'slug'      => 'my-account-panelshop',
			),
			'panelshop_cart_page_id'      => array(
				'title'     => 'سبد خرید',
				'shortcode' => '[panelshop_cart]',
				'slug'      => 'cart-panelshop',
			),
			'panelshop_thankyou_page_id'  => array(
				'title'     => 'سفارش ثبت شد',
				'shortcode' => '[panelshop_thank_you]',
				'slug'      => 'order-received',
			),
			'panelshop_about_page_id'    => array(
				'title'     => 'درباره ما',
				'shortcode' => '[panelshop_about]',
				'slug'      => 'darbare-ma',
			),
			'panelshop_contact_page_id'  => array(
				'title'     => 'تماس با ما',
				'shortcode' => '[panelshop_contact]',
				'slug'      => 'tamas-ba-ma',
			),
			'panelshop_terms_page_id'     => array(
				'title'     => 'قوانین و مقررات',
				'shortcode' => '[panelshop_terms]',
				'slug'      => 'terms-panelshop',
			),
			'panelshop_returns_page_id'   => array(
				'title'     => 'سیاست مرجوعی',
				'shortcode' => '[panelshop_returns]',
				'slug'      => 'returns-panelshop',
			),
		);
	}

	/**
	 * Ensure required pages exist (also repairs stale option IDs after reinstall).
	 *
	 * @return array<string, int> Map of option keys to page IDs that were created or relinked.
	 */
	public static function ensure_pages(): array {
		if ( ! did_action( 'init' ) ) {
			return array();
		}

		$changed = array();

		foreach ( self::get_page_definitions() as $option_key => $page ) {
			$stored_id = (int) get_option( $option_key );

			if ( $stored_id && self::is_valid_page( $stored_id ) ) {
				continue;
			}

			$existing = get_page_by_path( $page['slug'], OBJECT, 'page' );
			if ( $existing && self::is_valid_page( (int) $existing->ID ) ) {
				update_option( $option_key, (int) $existing->ID );
				$changed[ $option_key ] = (int) $existing->ID;
				continue;
			}

			$page_id = wp_insert_post(
				array(
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_content' => $page['shortcode'],
					'post_status'  => 'publish',
					'post_type'    => 'page',
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				continue;
			}

			$page_id = (int) $page_id;
			if ( $page_id > 0 ) {
				update_option( $option_key, $page_id );
				$changed[ $option_key ] = $page_id;
			}
		}

		return $changed;
	}

	/**
	 * Get public URLs for plugin pages.
	 *
	 * @return array<string, string>
	 */
	public static function get_page_urls(): array {
		return array(
			'auth'      => get_permalink( get_option( 'panelshop_auth_page_id' ) ) ?: '',
			'checkout'  => get_permalink( get_option( 'panelshop_checkout_page_id' ) ) ?: '',
			'dashboard' => get_permalink( get_option( 'panelshop_dashboard_page_id' ) ) ?: '',
			'cart'      => get_permalink( get_option( 'panelshop_cart_page_id' ) ) ?: '',
			'thankyou'  => get_permalink( get_option( 'panelshop_thankyou_page_id' ) ) ?: '',
			'about'     => get_permalink( get_option( 'panelshop_about_page_id' ) ) ?: '',
			'contact'   => get_permalink( get_option( 'panelshop_contact_page_id' ) ) ?: '',
			'terms'     => get_permalink( get_option( 'panelshop_terms_page_id' ) ) ?: '',
			'returns'   => get_permalink( get_option( 'panelshop_returns_page_id' ) ) ?: '',
		);
	}

	/**
	 * @param int $page_id Page ID.
	 */
	private static function is_valid_page( int $page_id ): bool {
		$post = get_post( $page_id );

		return $post instanceof WP_Post
			&& 'page' === $post->post_type
			&& in_array( $post->post_status, array( 'publish', 'private', 'draft' ), true );
	}
}
