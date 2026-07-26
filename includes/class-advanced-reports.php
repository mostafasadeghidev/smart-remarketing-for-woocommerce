<?php
/**
 * Main plugin class — wires all services together.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin singleton.
 */
final class Advanced_Reports {

	const PAGE_SLUG = 'advanced-reports';

	/**
	 * Singleton instance.
	 *
	 * @var Advanced_Reports|null
	 */
	private static $instance = null;

	/**
	 * Segments service.
	 *
	 * @var Advanced_Reports_Segments
	 */
	public $segments;

	/**
	 * Settings service.
	 *
	 * @var Advanced_Reports_Settings
	 */
	public $settings;

	/**
	 * Messaging service.
	 *
	 * @var Advanced_Reports_Messaging
	 */
	public $messaging;

	/**
	 * Coupons service.
	 *
	 * @var Advanced_Reports_Coupons
	 */
	public $coupons;

	/**
	 * Campaigns service.
	 *
	 * @var Advanced_Reports_Campaigns
	 */
	public $campaigns;

	/**
	 * Export service.
	 *
	 * @var Advanced_Reports_Export
	 */
	public $export;

	/**
	 * Page controller.
	 *
	 * @var Advanced_Reports_Page
	 */
	public $page;

	/**
	 * Automation service.
	 *
	 * @var Advanced_Reports_Automation
	 */
	public $automation;

	/**
	 * Order notifications service.
	 *
	 * @var Advanced_Reports_Notifications
	 */
	public $notifications;

	/**
	 * REST API controller.
	 *
	 * @var Advanced_Reports_API
	 */
	public $api;

	/**
	 * Get the singleton instance.
	 *
	 * @return Advanced_Reports
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: build services and register hooks.
	 */
	private function __construct() {
		$this->settings  = new Advanced_Reports_Settings();
		$this->segments  = new Advanced_Reports_Segments();
		$this->messaging = new Advanced_Reports_Messaging( $this->segments );
		$this->coupons   = new Advanced_Reports_Coupons();
		$this->campaigns  = new Advanced_Reports_Campaigns( $this->segments, $this->messaging );
		$this->export     = new Advanced_Reports_Export( $this->segments );
		$this->automation    = new Advanced_Reports_Automation( $this->segments, $this->campaigns, $this->messaging );
		$this->notifications = new Advanced_Reports_Notifications( $this->messaging );
		$this->api           = new Advanced_Reports_API( $this->segments, $this->campaigns );
		$this->page       = new Advanced_Reports_Page( $this->segments, $this->campaigns, $this->messaging );

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'maybe_upgrade' ) );
		add_action( 'init', array( $this, 'ensure_events' ) );
		add_action( 'init', array( $this, 'maybe_handle_unsubscribe' ) );
		add_action( 'rest_api_init', array( $this->api, 'register_routes' ) );

		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_action( 'admin_init', array( $this->settings, 'register' ) );
		add_action( 'admin_init', array( $this, 'maybe_refresh_cache' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );

		// Endpoints that must run before any HTML output.
		add_action( 'admin_post_advanced_reports_export', array( $this->export, 'handle' ) );
		add_action( 'admin_post_advanced_reports_campaign', array( $this->campaigns, 'handle_create' ) );
		add_action( 'admin_post_advanced_reports_save_automation', array( $this->automation, 'handle_save' ) );
		add_action( 'admin_post_advanced_reports_delete_automation', array( $this->automation, 'handle_delete' ) );
		add_action( 'admin_post_advanced_reports_save_notification', array( $this->notifications, 'handle_save' ) );
		add_action( 'admin_post_advanced_reports_delete_notification', array( $this->notifications, 'handle_delete' ) );
		add_action( 'admin_post_advanced_reports_retry_failed', array( $this->campaigns, 'handle_retry_failed' ) );
		add_action( 'admin_post_advanced_reports_export_config', array( $this, 'handle_export_config' ) );
		add_action( 'admin_post_advanced_reports_import_config', array( $this, 'handle_import_config' ) );
		add_action( 'admin_post_advanced_reports_clear_logs', array( $this, 'handle_clear_logs' ) );
		add_action( 'wp_ajax_advanced_reports_followup', array( $this, 'ajax_save_followup' ) );
		add_action( 'wp_ajax_advanced_reports_test_send', array( $this, 'ajax_test_send' ) );
		add_action( 'wp_ajax_advanced_reports_telegram_check', array( $this, 'ajax_telegram_check' ) );
		add_action( 'admin_post_advanced_reports_export_rfm', array( $this->export, 'handle_rfm' ) );

		// Front-end / background hooks.
		add_action( 'wp_login', array( $this, 'track_last_login' ), 10, 2 );
		add_action( 'woocommerce_cart_updated', array( $this, 'track_cart_activity' ) );
		add_action( 'woocommerce_new_order', array( $this, 'clear_cache' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'clear_cache' ) );
		add_action( 'woocommerce_order_status_changed', array( $this->campaigns, 'maybe_track_conversion' ), 20, 3 );

		// Instant order notifications (Telegram).
		add_action( 'woocommerce_new_order', array( $this->notifications, 'handle_new_order' ), 30 );
		add_action( 'woocommerce_order_status_changed', array( $this->notifications, 'handle_status_changed' ), 30, 3 );
		add_action( 'woocommerce_order_note_added', array( $this->notifications, 'handle_note_added' ), 30, 2 );

		// Cron.
		add_action( 'advanced_reports_process_queue', array( $this->messaging, 'process_queue' ) );
		add_action( 'advanced_reports_weekly_digest', array( $this, 'send_weekly_digest' ) );
		add_action( 'advanced_reports_run_automations', array( $this->automation, 'run' ) );
		add_action( 'advanced_reports_daily_snapshot', array( $this->segments, 'record_snapshot' ) );
		add_action( 'advanced_reports_daily_snapshot', array( 'Advanced_Reports_Logger', 'purge' ), 20 );
		add_action( 'advanced_reports_notify_sms', array( $this, 'cron_send_sms' ), 10, 2 );

		// WordPress privacy tools (personal data export / erasure).
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_privacy_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_privacy_eraser' ) );
	}

	/**
	 * Deferred SMS delivery for order notifications (cron callback).
	 *
	 * @param string $recipient Phone number.
	 * @param string $message   Message text.
	 */
	public function cron_send_sms( $recipient, $message ) {
		$this->messaging->send_sms( $recipient, $message );
	}

	/**
	 * Download settings + automation + notification rules as JSON.
	 */
	public function handle_export_config() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_config' );

		$payload = array(
			'plugin'        => 'advanced-reports',
			'version'       => ADVANCED_REPORTS_VERSION,
			'settings'      => Advanced_Reports_Settings::all(),
			'automations'   => Advanced_Reports_Automation::get_rules(),
			'notifications' => Advanced_Reports_Notifications::get_rules(),
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="advanced-reports-config-' . gmdate( 'Y-m-d' ) . '.json"' );

		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Empty the event log (button in the Logs tab).
	 */
	public function handle_clear_logs() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_clear_logs' );

		Advanced_Reports_Logger::clear_all();

		wp_safe_redirect(
			Advanced_Reports_Page::url(
				array(
					'tab'        => 'logs',
					'ar_cleared' => 1,
				)
			)
		);
		exit;
	}

	/**
	 * Restore settings + rules from an uploaded JSON export.
	 */
	public function handle_import_config() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_config' );

		$back = Advanced_Reports_Page::url( array( 'tab' => 'settings' ) );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		if ( empty( $_FILES['ar_config']['tmp_name'] ) ) {
			wp_safe_redirect( add_query_arg( 'ar_import', 'no_file', $back ) );
			exit;
		}

		$raw  = file_get_contents( sanitize_text_field( $_FILES['ar_config']['tmp_name'] ) ); // phpcs:ignore
		$data = json_decode( (string) $raw, true );
		// phpcs:enable

		if ( ! is_array( $data ) || ! isset( $data['plugin'] ) || 'advanced-reports' !== $data['plugin'] ) {
			wp_safe_redirect( add_query_arg( 'ar_import', 'invalid', $back ) );
			exit;
		}

		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			update_option( Advanced_Reports_Settings::OPTION, $this->settings->sanitize( $data['settings'] ) );
		}

		if ( isset( $data['automations'] ) && is_array( $data['automations'] ) ) {
			update_option( Advanced_Reports_Automation::OPTION, array_map( array( $this, 'sanitize_imported_rule' ), $data['automations'] ), false );
		}

		if ( isset( $data['notifications'] ) && is_array( $data['notifications'] ) ) {
			update_option( Advanced_Reports_Notifications::OPTION, array_map( array( $this, 'sanitize_imported_rule' ), $data['notifications'] ), false );
		}

		wp_safe_redirect( add_query_arg( 'ar_import', 'ok', $back ) );
		exit;
	}

	/**
	 * Basic sanitization for an imported rule array.
	 *
	 * @param mixed $rule Rule data.
	 * @return array
	 */
	public function sanitize_imported_rule( $rule ) {
		$rule  = is_array( $rule ) ? $rule : array();
		$clean = array();

		foreach ( $rule as $key => $value ) {
			$key = sanitize_key( $key );

			if ( is_array( $value ) ) {
				$clean[ $key ] = array_values( array_map( 'sanitize_key', $value ) );
			} elseif ( 'template' === $key || 'message' === $key || 'subject' === $key ) {
				$clean[ $key ] = sanitize_textarea_field( (string) $value );
			} elseif ( is_numeric( $value ) ) {
				$clean[ $key ] = (int) $value;
			} else {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		return $clean;
	}

	/**
	 * Register the personal-data exporter (WordPress privacy tools).
	 *
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public function register_privacy_exporter( $exporters ) {
		$exporters['advanced-reports'] = array(
			'exporter_friendly_name' => __( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ),
			'callback'               => array( $this, 'privacy_export' ),
		);
		return $exporters;
	}

	/**
	 * Register the personal-data eraser (WordPress privacy tools).
	 *
	 * @param array $erasers Registered erasers.
	 * @return array
	 */
	public function register_privacy_eraser( $erasers ) {
		$erasers['advanced-reports'] = array(
			'eraser_friendly_name' => __( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ),
			'callback'             => array( $this, 'privacy_erase' ),
		);
		return $erasers;
	}

	/**
	 * Export the plugin's personal data for a user (privacy tools).
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public function privacy_export( $email ) {
		$user = get_user_by( 'email', $email );
		$data = array();

		if ( $user ) {
			$fields = array(
				'_advanced_reports_status'        => __( 'Follow-up status', 'smart-remarketing-for-woocommerce' ),
				'_advanced_reports_note'          => __( 'Note', 'smart-remarketing-for-woocommerce' ),
				'_advanced_reports_followup_date' => __( 'Next follow-up', 'smart-remarketing-for-woocommerce' ),
			);

			$items = array();
			foreach ( $fields as $meta_key => $label ) {
				$value = get_user_meta( $user->ID, $meta_key, true );
				if ( '' !== (string) $value ) {
					$items[] = array(
						'name'  => $label,
						'value' => (string) $value,
					);
				}
			}

			if ( $items ) {
				$data[] = array(
					'group_id'    => 'advanced-reports',
					'group_label' => __( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ),
					'item_id'     => 'advanced-reports-' . $user->ID,
					'data'        => $items,
				);
			}
		}

		return array(
			'data' => $data,
			'done' => true,
		);
	}

	/**
	 * Erase the plugin's personal data for a user (privacy tools).
	 *
	 * @param string $email Email address.
	 * @return array
	 */
	public function privacy_erase( $email ) {
		$removed = false;
		$user    = get_user_by( 'email', $email );

		if ( $user ) {
			foreach ( array( '_advanced_reports_status', '_advanced_reports_note', '_advanced_reports_followup_date', '_advanced_reports_status_date', '_advanced_reports_last_login', '_advanced_reports_cart_updated' ) as $meta_key ) {
				if ( delete_user_meta( $user->ID, $meta_key ) ) {
					$removed = true;
				}
			}

			global $wpdb;
			$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- privacy-eraser update on the plugin's own table; name from $wpdb->prefix, value prepared.
			$anonymized = $wpdb->query( $wpdb->prepare( "UPDATE {$recipients_table} SET recipient = '' WHERE user_id = %d", $user->ID ) );
			$removed    = $removed || $anonymized > 0;
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Unsubscribe URL for a user (used in every campaign e-mail).
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function unsubscribe_url( $user_id ) {
		return add_query_arg(
			array(
				'ar_action' => 'unsubscribe',
				'ar_uid'    => (int) $user_id,
				'ar_token'  => self::unsubscribe_token( $user_id ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Deterministic unsubscribe token for a user.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public static function unsubscribe_token( $user_id ) {
		return substr( wp_hash( 'advanced-reports-optout-' . (int) $user_id ), 0, 16 );
	}

	/**
	 * Handle unsubscribe links on the front end.
	 */
	public function maybe_handle_unsubscribe() {
		if ( ! isset( $_GET['ar_action'], $_GET['ar_uid'], $_GET['ar_token'] ) || 'unsubscribe' !== $_GET['ar_action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$user_id = absint( $_GET['ar_uid'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token   = sanitize_text_field( wp_unslash( $_GET['ar_token'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $user_id || ! hash_equals( self::unsubscribe_token( $user_id ), $token ) || ! get_userdata( $user_id ) ) {
			wp_die( esc_html__( 'Invalid unsubscribe link.', 'smart-remarketing-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		update_user_meta( $user_id, '_advanced_reports_optout', 1 );

		wp_die(
			esc_html__( 'You have been unsubscribed and will not receive further messages from this shop.', 'smart-remarketing-for-woocommerce' ),
			'',
			array( 'response' => 200 )
		);
	}

	/**
	 * Make sure recurring events survive plugin updates done by file
	 * replacement (which never re-runs activation).
	 */
	public function ensure_events() {
		if ( ! wp_next_scheduled( 'advanced_reports_run_automations' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'advanced_reports_run_automations' );
		}
		if ( ! wp_next_scheduled( 'advanced_reports_daily_snapshot' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'advanced_reports_daily_snapshot' );
		}
	}

	/**
	 * Send a test message to the current admin (AJAX).
	 */
	public function ajax_test_send() {
		check_ajax_referer( 'advanced_reports_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) ), 403 );
		}

		$channel   = isset( $_POST['channel'] ) ? sanitize_key( $_POST['channel'] ) : 'email';
		$subject   = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$message   = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$recipient = isset( $_POST['recipient'] ) ? sanitize_text_field( wp_unslash( $_POST['recipient'] ) ) : '';

		if ( '' === trim( $message ) ) {
			wp_send_json_error( array( 'message' => __( 'Please write a message before creating a campaign.', 'smart-remarketing-for-woocommerce' ) ) );
		}

		// Optional: render the template against a real order so the test
		// shows exactly what a live notification would look like.
		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$success  = __( 'Test message sent. Check your inbox or phone.', 'smart-remarketing-for-woocommerce' );

		if ( $order_id > 0 ) {
			$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;

			if ( ! $order ) {
				wp_send_json_error( array( 'message' => __( 'Order not found.', 'smart-remarketing-for-woocommerce' ) ) );
			}

			$note    = $this->notifications->get_latest_note_content( $order );
			$message = $this->notifications->replace_order_placeholders( $message, $order, $note );

			$test_source = isset( $_POST['source'] ) ? sanitize_key( $_POST['source'] ) : '';
			$test_coupon = isset( $_POST['coupon_filter'] ) ? sanitize_key( $_POST['coupon_filter'] ) : '';

			$success = $this->notifications->order_matches_conditions( $order, $test_source, $test_coupon )
				? __( 'Test sent with real order data — this order matches the rule conditions.', 'smart-remarketing-for-woocommerce' )
				: __( 'Test sent with real order data — note: this order does not match the rule conditions and would not be notified in reality.', 'smart-remarketing-for-woocommerce' );
		}

		$result = $this->messaging->send_test( $channel, $subject, $message, $recipient );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( array( 'message' => $success ) );
	}

	/**
	 * Verify the Telegram bot token typed in the settings field (AJAX).
	 */
	public function ajax_telegram_check() {
		check_ajax_referer( 'advanced_reports_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) ), 403 );
		}

		$token  = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		$result = $this->messaging->check_telegram( $token );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %s: Telegram bot username. */
					__( 'Connected successfully — bot @%s is ready.', 'smart-remarketing-for-woocommerce' ),
					$result
				),
			)
		);
	}

	/**
	 * Load translations.
	 */
	public function load_textdomain() {
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- still required: the bundled Persian and Kurdish translations ship inside the plugin's /languages folder and are not served by translate.wordpress.org.
		load_plugin_textdomain( 'smart-remarketing-for-woocommerce', false, dirname( plugin_basename( ADVANCED_REPORTS_PLUGIN_FILE ) ) . '/languages' );
	}

	/**
	 * Run the schema upgrade when the plugin was updated by file replacement.
	 */
	public function maybe_upgrade() {
		if ( get_option( 'advanced_reports_version' ) !== ADVANCED_REPORTS_VERSION ) {
			advanced_reports_install_schema();
			update_option( 'advanced_reports_version', ADVANCED_REPORTS_VERSION, false );
		}
	}

	/**
	 * Admin menu.
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ),
			__( 'Smart Remarketing', 'smart-remarketing-for-woocommerce' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this->page, 'render' )
		);
	}

	/**
	 * Assets, only on the plugin page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function admin_enqueue_scripts( $hook ) {
		if ( 'woocommerce_page_advanced-reports' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'advanced-reports-admin',
			ADVANCED_REPORTS_PLUGIN_URL . 'assets/admin.css',
			array(),
			ADVANCED_REPORTS_VERSION
		);

		wp_enqueue_script(
			'advanced-reports-admin',
			ADVANCED_REPORTS_PLUGIN_URL . 'assets/admin.js',
			array( 'jquery' ),
			ADVANCED_REPORTS_VERSION,
			true
		);

		wp_localize_script(
			'advanced-reports-admin',
			'advancedReports',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'advanced_reports_ajax' ),
				'i18n'    => array(
					'saved'      => __( 'Saved.', 'smart-remarketing-for-woocommerce' ),
					'error'      => __( 'Could not save. Please try again.', 'smart-remarketing-for-woocommerce' ),
					'testError'  => __( 'The test could not be sent — check the configuration details and try again.', 'smart-remarketing-for-woocommerce' ),
					'selectUser' => __( 'Please select at least one user first.', 'smart-remarketing-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Manual cache refresh (admin_init so we can redirect cleanly).
	 */
	public function maybe_refresh_cache() {
		if ( ! isset( $_GET['ar_refresh'], $_GET['page'] ) || self::PAGE_SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		check_admin_referer( 'advanced_reports_refresh' );

		$this->clear_cache();

		wp_safe_redirect( remove_query_arg( array( 'ar_refresh', '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Clear the segment caches.
	 */
	public function clear_cache() {
		$this->segments->clear_cache();
	}

	/**
	 * Record the last login time of every user.
	 *
	 * @param string  $user_login Login name (unused).
	 * @param WP_User $user       User object.
	 */
	public function track_last_login( $user_login, $user ) {
		if ( $user instanceof WP_User ) {
			update_user_meta( $user->ID, '_advanced_reports_last_login', time() );
		}
	}

	/**
	 * Record when a logged-in user last changed their cart, so automation
	 * rules can wait until a cart has been untouched for N hours.
	 */
	public function track_cart_activity() {
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), '_advanced_reports_cart_updated', time() );
		}
	}

	/**
	 * Save follow-up status / note for a user (AJAX).
	 */
	public function ajax_save_followup() {
		check_ajax_referer( 'advanced_reports_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) ), 403 );
		}

		$user_id       = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$status        = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : '';
		$note          = isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : '';
		$followup_date = isset( $_POST['followup_date'] ) ? sanitize_text_field( wp_unslash( $_POST['followup_date'] ) ) : '';

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'User no longer exists.', 'smart-remarketing-for-woocommerce' ) ), 400 );
		}

		if ( ! in_array( $status, array( '', 'contacted', 'responded', 'no_answer' ), true ) ) {
			$status = '';
		}

		// Record when the status last changed.
		$previous = get_user_meta( $user_id, '_advanced_reports_status', true );
		if ( $previous !== $status ) {
			update_user_meta( $user_id, '_advanced_reports_status_date', time() );
		}

		update_user_meta( $user_id, '_advanced_reports_status', $status );
		update_user_meta( $user_id, '_advanced_reports_note', $note );

		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $followup_date ) ) {
			update_user_meta( $user_id, '_advanced_reports_followup_date', $followup_date );
		} else {
			delete_user_meta( $user_id, '_advanced_reports_followup_date' );
		}

		wp_send_json_success();
	}

	/**
	 * Dashboard widget with segment counts.
	 */
	public function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'advanced_reports_widget',
			__( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	/**
	 * Dashboard widget content.
	 */
	public function render_dashboard_widget() {
		echo '<ul class="advanced-reports-widget-list">';

		foreach ( $this->segments->get_segments() as $key => $label ) {
			printf(
				'<li><a href="%1$s"><strong>%2$s</strong> %3$s</a></li>',
				esc_url( Advanced_Reports_Page::url( array( 'segment' => $key ) ) ),
				esc_html( number_format_i18n( $this->segments->count_segment( $key ) ) ),
				esc_html( $label )
			);
		}

		$due = $this->segments->count_due_followups();
		printf(
			'<li><a href="%1$s"><strong>%2$s</strong> %3$s</a></li>',
			esc_url( Advanced_Reports_Page::url( array( 'followup' => 'due' ) ) ),
			esc_html( number_format_i18n( $due ) ),
			esc_html__( 'Follow-ups due today', 'smart-remarketing-for-woocommerce' )
		);

		echo '</ul>';

		printf(
			'<p><a class="button button-small" href="%1$s">%2$s</a></p>',
			esc_url( Advanced_Reports_Page::url( array( 'tab' => 'campaigns' ) ) ),
			esc_html__( 'View campaigns', 'smart-remarketing-for-woocommerce' )
		);
	}

	/**
	 * Weekly digest e-mail for the shop admin.
	 */
	public function send_weekly_digest() {
		$settings  = Advanced_Reports_Settings::all();
		$recipient = ! empty( $settings['digest_recipient'] ) && is_email( $settings['digest_recipient'] )
			? $settings['digest_recipient']
			: get_option( 'admin_email' );

		$lines   = array();
		$lines[] = __( 'Weekly customer report', 'smart-remarketing-for-woocommerce' );
		$lines[] = '';

		foreach ( $this->segments->get_segments() as $key => $label ) {
			$lines[] = sprintf( '%s: %s', $label, number_format_i18n( $this->segments->count_segment( $key ) ) );
		}

		$stats   = $this->campaigns->stats_last_week();
		$lines[] = '';
		/* translators: %s: number of campaigns. */
		$lines[] = sprintf( __( 'Campaigns created in the last 7 days: %s', 'smart-remarketing-for-woocommerce' ), number_format_i18n( $stats['campaigns'] ) );
		/* translators: %s: number of messages. */
		$lines[] = sprintf( __( 'Messages sent in the last 7 days: %s', 'smart-remarketing-for-woocommerce' ), number_format_i18n( $stats['sent'] ) );
		/* translators: %s: number of conversions. */
		$lines[] = sprintf( __( 'Campaign conversions in the last 7 days: %s', 'smart-remarketing-for-woocommerce' ), number_format_i18n( $stats['converted'] ) );
		$lines[] = '';
		$lines[] = Advanced_Reports_Page::url();

		$subject = sprintf(
			/* translators: %s: site name. */
			__( '[%s] Weekly customer report', 'smart-remarketing-for-woocommerce' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
		);

		wp_mail( $recipient, $subject, implode( "\n", $lines ) );

		// Optional copy to a Telegram chat.
		$digest_chat = Advanced_Reports_Settings::get( 'digest_telegram' );
		if ( '' !== $digest_chat && $this->messaging->telegram_is_configured() ) {
			$this->messaging->send_telegram( $digest_chat, implode( "\n", $lines ) );
		}
	}
}
