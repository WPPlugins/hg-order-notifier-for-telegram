<?php
/**
 * Uninstall: runs when the plugin is deleted from the Plugins screen.
 *
 * Data is removed only when the "Delete settings and the log table" option
 * was switched on, and never while the Pro plugin is installed (it uses the
 * same data).
 *
 * @package HGWTN
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Cleans up the current site.
 */
function hgwtn_uninstall_current_site() {
	global $wpdb;

	wp_clear_scheduled_hook( 'hgwtn_purge_logs' );

	if ( file_exists( WP_PLUGIN_DIR . '/hg-woo-telegram-notifier-pro/hg-woo-telegram-notifier-pro.php' ) ) {
		return;
	}

	$settings = get_option( 'hgwtn_settings', array() );
	if ( is_array( $settings ) && ! empty( $settings['delete_on_uninstall'] ) ) {
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}hgwtn_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.NotPrepared -- one-off DROP of own custom table on uninstall, nothing to cache, no user input.
		delete_option( 'hgwtn_settings' );
		delete_option( 'hgwtn_db_version' );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $hgwtn_site_id ) {
		switch_to_blog( $hgwtn_site_id );
		hgwtn_uninstall_current_site();
		restore_current_blog();
	}
} else {
	hgwtn_uninstall_current_site();
}
