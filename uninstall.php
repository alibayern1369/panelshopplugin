<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package PanelShop
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$tables = array(
	$wpdb->prefix . 'panelshop_otp',
	$wpdb->prefix . 'panelshop_notifications',
	$wpdb->prefix . 'panelshop_notification_reads',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

/**
 * Settings (Zarinpal, SMS, …) are kept by default so FTP replace / reinstall does not wipe the store config.
 * To delete all PanelShop data on uninstall, add to wp-config.php:
 * define( 'PANELSHOP_WIPE_DATA_ON_UNINSTALL', true );
 */
if ( defined( 'PANELSHOP_WIPE_DATA_ON_UNINSTALL' ) && PANELSHOP_WIPE_DATA_ON_UNINSTALL ) {
	$options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
			'panelshop_%'
		)
	);

	foreach ( $options as $option ) {
		delete_option( $option );
	}
}
