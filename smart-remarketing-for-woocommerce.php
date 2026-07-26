<?php
/**
 * Plugin Name: Smart Remarketing for WooCommerce
 * Plugin URI: https://github.com/mostafasadeghidev/smart-remarketing-for-woocommerce
 * Description: Customer segmentation and remarketing for WooCommerce: users without purchases, abandoned carts, one-time buyers, at-risk customers, SMS/email campaigns with personal coupons and conversion tracking.
 * Version: 5.3.1
 * Author: Mostafa Sadeghi
 * Author URI: https://github.com/mostafasadeghidev
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smart-remarketing-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 7.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 5.0
 * WC tested up to: 9.6
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ADVANCED_REPORTS_VERSION', '5.3.1' );
define( 'ADVANCED_REPORTS_PLUGIN_FILE', __FILE__ );
define( 'ADVANCED_REPORTS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ADVANCED_REPORTS_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );

// Declare compatibility with WooCommerce custom order tables (HPOS).
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Create / update the plugin database tables.
 *
 * DATA SAFETY POLICY: this function only uses dbDelta, which creates missing
 * tables and adds missing columns but NEVER drops tables, columns or rows.
 * Every upgrade path of this plugin must stay non-destructive so existing
 * campaigns, recipients and settings always survive updates.
 */
function advanced_reports_install_schema() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset_collate = $wpdb->get_charset_collate();
	$campaigns       = $wpdb->prefix . 'advanced_reports_campaigns';
	$recipients      = $wpdb->prefix . 'advanced_reports_recipients';

	dbDelta(
		"CREATE TABLE {$campaigns} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL DEFAULT '',
			segment varchar(40) NOT NULL DEFAULT '',
			channel varchar(20) NOT NULL DEFAULT 'email',
			subject varchar(190) NOT NULL DEFAULT '',
			message text NULL,
			coupon_enabled tinyint(1) NOT NULL DEFAULT 0,
			scheduled_at datetime NULL,
			ab_group varchar(32) NOT NULL DEFAULT '',
			rule_id varchar(32) NOT NULL DEFAULT '',
			revenue decimal(18,2) NOT NULL DEFAULT 0,
			total int(11) NOT NULL DEFAULT 0,
			sent int(11) NOT NULL DEFAULT 0,
			failed int(11) NOT NULL DEFAULT 0,
			converted int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) {$charset_collate};"
	);

	dbDelta(
		"CREATE TABLE {$recipients} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			campaign_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			recipient varchar(190) NOT NULL DEFAULT '',
			coupon_code varchar(50) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'pending',
			error text NULL,
			converted tinyint(1) NOT NULL DEFAULT 0,
			converted_at datetime NULL,
			PRIMARY KEY  (id),
			KEY campaign_id (campaign_id),
			KEY user_id (user_id),
			KEY status (status)
		) {$charset_collate};"
	);

	$logs = $wpdb->prefix . 'advanced_reports_logs';

	dbDelta(
		"CREATE TABLE {$logs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			type varchar(32) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT '',
			context varchar(190) NOT NULL DEFAULT '',
			message text NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY type (type)
		) {$charset_collate};"
	);
}

/**
 * Plugin activation.
 *
 * Registered at the top level of the file so it actually runs on activation.
 */
function advanced_reports_activate() {
	if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'Smart Remarketing for WooCommerce requires PHP 7.4 or higher.', 'smart-remarketing-for-woocommerce' ) );
	}

	$active_plugins = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$active_plugins = array_merge( $active_plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}

	if ( ! class_exists( 'WooCommerce' ) && ! in_array( 'woocommerce/woocommerce.php', $active_plugins, true ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'Smart Remarketing for WooCommerce requires WooCommerce. Please install and activate WooCommerce first.', 'smart-remarketing-for-woocommerce' ) );
	}

	advanced_reports_install_schema();

	update_option( 'advanced_reports_version', ADVANCED_REPORTS_VERSION, false );

	// Schedule the weekly digest if it is enabled in the settings.
	$settings = get_option( 'advanced_reports_settings', array() );
	if ( ! empty( $settings['digest_enabled'] ) && ! wp_next_scheduled( 'advanced_reports_weekly_digest' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'advanced_reports_weekly_digest' );
	}

	// Automation runner and daily trend snapshot.
	if ( ! wp_next_scheduled( 'advanced_reports_run_automations' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'advanced_reports_run_automations' );
	}
	if ( ! wp_next_scheduled( 'advanced_reports_daily_snapshot' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'advanced_reports_daily_snapshot' );
	}
}
register_activation_hook( __FILE__, 'advanced_reports_activate' );

/**
 * Plugin deactivation — only removes plugin-owned scheduled events and caches.
 */
function advanced_reports_deactivate() {
	wp_clear_scheduled_hook( 'advanced_reports_weekly_digest' );
	wp_clear_scheduled_hook( 'advanced_reports_process_queue' );
	wp_clear_scheduled_hook( 'advanced_reports_run_automations' );
	wp_clear_scheduled_hook( 'advanced_reports_daily_snapshot' );

	if ( class_exists( 'Advanced_Reports' ) ) {
		Advanced_Reports::get_instance()->clear_cache();
	}
}
register_deactivation_hook( __FILE__, 'advanced_reports_deactivate' );

// Bootstrap after WooCommerce has loaded.
add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' .
						esc_html__( 'Smart Remarketing for WooCommerce requires WooCommerce. Please install and activate WooCommerce first.', 'smart-remarketing-for-woocommerce' ) .
						'</p></div>';
				}
			);
			return;
		}

		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-settings.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-logger.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-segments.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-messaging.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-coupons.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-campaigns.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-export.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-automation.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-notifications.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-api.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports-page.php';
		require_once ADVANCED_REPORTS_PLUGIN_PATH . 'includes/class-advanced-reports.php';

		advanced_reports();
	}
);

/**
 * Main plugin instance.
 *
 * @return Advanced_Reports
 */
function advanced_reports() {
	return Advanced_Reports::get_instance();
}
