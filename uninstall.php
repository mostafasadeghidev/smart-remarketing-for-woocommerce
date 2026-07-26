<?php
/**
 * Uninstall routine for Smart Remarketing for WooCommerce.
 *
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * DATA SAFETY: campaigns, recipients, follow-up notes and settings are only
 * removed when the "Remove all plugin data on uninstall" option was enabled
 * by the administrator. By default everything is kept, so deleting and
 * reinstalling the plugin never loses data. Plugin updates never run this
 * file at all.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Always safe to remove: cached segment lists and scheduled events.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- uninstall cleanup of the plugin's own options and tables; the destructive part only runs behind the explicit opt-in setting.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_advanced_reports_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_advanced_reports_' ) . '%'
	)
);

wp_clear_scheduled_hook( 'advanced_reports_weekly_digest' );
wp_clear_scheduled_hook( 'advanced_reports_process_queue' );

// Destructive cleanup only when the administrator opted in.
$advanced_reports_settings = get_option( 'advanced_reports_settings', array() );

if ( empty( $advanced_reports_settings['delete_data_on_uninstall'] ) ) {
	return;
}

// Options.
delete_option( 'advanced_reports_version' );
delete_option( 'advanced_reports_settings' );
delete_option( 'advanced_reports_automations' );
delete_option( 'advanced_reports_notifications' );
delete_option( 'advanced_reports_trends' );

// User meta created by the plugin.
$wpdb->query(
	"DELETE FROM {$wpdb->usermeta}
	 WHERE meta_key IN ( '_advanced_reports_last_login', '_advanced_reports_status', '_advanced_reports_note',
		'_advanced_reports_status_date', '_advanced_reports_followup_date', '_advanced_reports_optout',
		'_advanced_reports_cart_updated' )"
);

// Plugin tables.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}advanced_reports_recipients" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}advanced_reports_campaigns" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}advanced_reports_logs" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:enable
