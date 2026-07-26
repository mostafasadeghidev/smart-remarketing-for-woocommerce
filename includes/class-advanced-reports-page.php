<?php
/**
 * Admin page controller (report, campaigns and settings tabs).
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prepares data and renders the admin page templates.
 */
class Advanced_Reports_Page {

	/**
	 * Segments service.
	 *
	 * @var Advanced_Reports_Segments
	 */
	private $segments;

	/**
	 * Campaigns service.
	 *
	 * @var Advanced_Reports_Campaigns
	 */
	private $campaigns;

	/**
	 * Messaging service.
	 *
	 * @var Advanced_Reports_Messaging
	 */
	private $messaging;

	/**
	 * Constructor.
	 *
	 * @param Advanced_Reports_Segments  $segments  Segments service.
	 * @param Advanced_Reports_Campaigns $campaigns Campaigns service.
	 * @param Advanced_Reports_Messaging $messaging Messaging service.
	 */
	public function __construct( Advanced_Reports_Segments $segments, Advanced_Reports_Campaigns $campaigns, Advanced_Reports_Messaging $messaging ) {
		$this->segments  = $segments;
		$this->campaigns = $campaigns;
		$this->messaging = $messaging;
	}

	/**
	 * Render the admin page.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'report'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		switch ( $tab ) {
			case 'campaigns':
				$this->render_campaigns_tab();
				return;
			case 'automation':
				$this->render_automation_tab();
				return;
			case 'notifications':
				$this->render_notifications_tab();
				return;
			case 'rfm':
				$this->render_rfm_tab();
				return;
			case 'trends':
				$this->render_trends_tab();
				return;
			case 'logs':
				$this->render_logs_tab();
				return;
			case 'guide':
				$this->render_guide_tab();
				return;
			case 'settings':
				$this->render_settings_tab();
				return;
		}

		$this->render_report_tab();
	}

	/**
	 * Render the shared tab navigation.
	 *
	 * @param string $active Active tab key.
	 */
	public static function render_tabs( $active ) {
		$tabs = array(
			'report'     => __( 'Report', 'smart-remarketing-for-woocommerce' ),
			'campaigns'  => __( 'Campaigns', 'smart-remarketing-for-woocommerce' ),
			'automation' => __( 'Automation', 'smart-remarketing-for-woocommerce' ),
			'notifications' => __( 'Notifications', 'smart-remarketing-for-woocommerce' ),
			'rfm'        => __( 'RFM analysis', 'smart-remarketing-for-woocommerce' ),
			'trends'     => __( 'Trends', 'smart-remarketing-for-woocommerce' ),
			'logs'       => __( 'Logs', 'smart-remarketing-for-woocommerce' ),
			'settings'   => __( 'Settings', 'smart-remarketing-for-woocommerce' ),
			'guide'      => __( 'Guide', 'smart-remarketing-for-woocommerce' ),
		);

		echo '<nav class="nav-tab-wrapper advanced-reports-tabs">';

		foreach ( $tabs as $key => $label ) {
			$url = ( 'report' === $key ) ? self::url() : self::url( array( 'tab' => $key ) );
			printf(
				'<a href="%1$s" class="nav-tab%2$s">%3$s</a>',
				esc_url( $url ),
				$active === $key ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}

		echo '</nav>';
	}

	/**
	 * Report tab: segment table with filters, bulk actions and compose panel.
	 */
	private function render_report_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$segment = isset( $_GET['segment'] ) ? sanitize_key( $_GET['segment'] ) : 'never';
		if ( ! $this->segments->is_valid_segment( $segment ) ) {
			$segment = 'never';
		}

		$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$per_page = isset( $_GET['per_page'] ) ? min( 100, max( 10, absint( $_GET['per_page'] ) ) ) : 20;
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$reg_from = isset( $_GET['reg_from'] ) ? sanitize_text_field( wp_unslash( $_GET['reg_from'] ) ) : '';
		$reg_to   = isset( $_GET['reg_to'] ) ? sanitize_text_field( wp_unslash( $_GET['reg_to'] ) ) : '';

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $reg_from ) ) {
			$reg_from = '';
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $reg_to ) ) {
			$reg_to = '';
		}

		$notice = array(
			'created' => isset( $_GET['ar_created'] ) ? absint( $_GET['ar_created'] ) : 0,
			'error'   => isset( $_GET['ar_error'] ) ? sanitize_key( $_GET['ar_error'] ) : '',
		);

		$context = array(
			'bought'     => isset( $_GET['bought'] ) ? absint( $_GET['bought'] ) : 0,
			'not_bought' => isset( $_GET['not_bought'] ) ? absint( $_GET['not_bought'] ) : 0,
		);

		$followup = isset( $_GET['followup'] ) ? sanitize_key( $_GET['followup'] ) : '';
		if ( ! $this->segments->is_valid_followup_filter( $followup ) ) {
			$followup = '';
		}
		// phpcs:enable

		// Follow-up filters are segment-independent so contacted users stay
		// findable even after they buy and leave their original segment.
		if ( '' !== $followup ) {
			$args = array(
				'role__not_in' => $this->segments->excluded_roles(),
				'meta_query'   => $this->segments->get_followup_meta_query( $followup ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			);
		} else {
			$args = $this->segments->get_user_query_args( $segment, $context );
		}
		$args['number']      = $per_page;
		$args['paged']       = $paged;
		$args['orderby']     = 'registered';
		$args['order']       = 'DESC';
		$args['count_total'] = true;

		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'user_nicename', 'display_name' );
		}

		$date_query = array();
		if ( $reg_from ) {
			$date_query[] = array(
				'after'     => $reg_from,
				'inclusive' => true,
			);
		}
		if ( $reg_to ) {
			$date_query[] = array(
				'before'    => $reg_to . ' 23:59:59',
				'inclusive' => true,
			);
		}
		if ( $date_query ) {
			$args['date_query'] = $date_query;
		}

		$user_query = new WP_User_Query( $args );
		$users      = $user_query->get_results();
		$total      = (int) $user_query->get_total();

		if ( ! empty( $users ) ) {
			update_meta_cache( 'user', wp_list_pluck( $users, 'ID' ) );
		}

		// Badge counts for the segment tabs.
		$counts = array();
		foreach ( array_keys( $this->segments->get_segments() ) as $key ) {
			$counts[ $key ] = $this->segments->count_segment( $key, ( 'product' === $key ) ? $context : array() );
		}

		$report = array(
			'segment'            => $segment,
			'segments'           => $this->segments->get_segments(),
			'segment_map'        => $this->segments->get_segment_map( $segment, $context ),
			'counts'             => $counts,
			'users'              => $users,
			'total'              => $total,
			'paged'              => $paged,
			'per_page'           => $per_page,
			'total_pages'        => (int) ceil( $total / $per_page ),
			'search'             => $search,
			'reg_from'           => $reg_from,
			'reg_to'             => $reg_to,
			'context'            => $context,
			'followup'           => $followup,
			'buyers'             => ( '' !== $followup || 'all' === $segment ) ? array_flip( $this->segments->get_buyer_user_ids() ) : array(),
			'history'            => $this->get_message_history( wp_list_pluck( $users, 'ID' ) ),
			'notice'             => $notice,
			'sms_configured'     => $this->messaging->sms_is_configured(),
			'telegram_configured' => $this->messaging->telegram_is_configured(),
			'refresh_url'        => wp_nonce_url( add_query_arg( 'ar_refresh', '1' ), 'advanced_reports_refresh' ),
			'segments_obj'       => $this->segments,
			'messaging'          => $this->messaging,
		);

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/admin-page.php';
	}

	/**
	 * Sent-message history for a set of users (one grouped query).
	 *
	 * @param int[] $user_ids User IDs.
	 * @return array user_id => { cnt, last_sent }
	 */
	private function get_message_history( $user_ids ) {
		$user_ids = array_filter( array_map( 'intval', (array) $user_ids ) );

		if ( empty( $user_ids ) ) {
			return array();
		}

		global $wpdb;

		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';
		$placeholders     = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin tables: names from $wpdb->prefix; the IN() placeholder list is built above and every value goes through $wpdb->prepare().
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.user_id, COUNT(*) AS cnt, MAX(c.created_at) AS last_sent
				 FROM {$recipients_table} r
				 INNER JOIN {$campaigns_table} c ON c.id = r.campaign_id
				 WHERE r.status = 'sent' AND r.user_id IN ({$placeholders})
				 GROUP BY r.user_id",
				$user_ids
			)
		);
		// phpcs:enable

		$history = array();
		foreach ( (array) $rows as $row ) {
			$history[ (int) $row->user_id ] = $row;
		}

		return $history;
	}

	/**
	 * Automation tab.
	 */
	private function render_automation_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$edit_id = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : '';
		$notices = array(
			'saved'   => ! empty( $_GET['ar_saved'] ),
			'deleted' => ! empty( $_GET['ar_deleted'] ),
		);
		// phpcs:enable

		$rules      = Advanced_Reports_Automation::get_rules();
		$rule_stats = advanced_reports()->automation->get_rule_stats();
		$edit_rule  = ( '' !== $edit_id && isset( $rules[ $edit_id ] ) ) ? $rules[ $edit_id ] : null;

		$segments             = array_diff_key( $this->segments->get_segments(), array( 'product' => 1 ) );
		$segments['no_login'] = __( 'Inactive users (no login)', 'smart-remarketing-for-woocommerce' );

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/automation-page.php';
	}

	/**
	 * RFM tab.
	 */
	private function render_rfm_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$paged      = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$search     = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$label      = isset( $_GET['rfm_label'] ) ? sanitize_key( $_GET['rfm_label'] ) : '';
		$min_orders = isset( $_GET['min_orders'] ) ? absint( $_GET['min_orders'] ) : 0;
		$orderby    = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'total';
		$date_from  = isset( $_GET['rfm_from'] ) ? sanitize_text_field( wp_unslash( $_GET['rfm_from'] ) ) : '';
		$date_to    = isset( $_GET['rfm_to'] ) ? sanitize_text_field( wp_unslash( $_GET['rfm_to'] ) ) : '';
		// phpcs:enable

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
			$date_from = '';
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
			$date_to = '';
		}

		if ( ! array_key_exists( $label, $this->segments->get_rfm_labels() ) ) {
			$label = '';
		}
		if ( ! in_array( $orderby, array( 'total', 'orders', 'last_order' ), true ) ) {
			$orderby = 'total';
		}

		$all_rows = $this->segments->get_rfm_rows(
			array(
				'search'     => $search,
				'label'      => $label,
				'min_orders' => $min_orders,
				'orderby'    => $orderby,
				'date_from'  => $date_from,
				'date_to'    => $date_to,
			)
		);

		$per_page    = 20;
		$total       = count( $all_rows );
		$total_pages = (int) ceil( $total / $per_page );
		$rfm_rows    = array_slice( $all_rows, ( $paged - 1 ) * $per_page, $per_page );

		$rfm_users = array();
		$ids       = wp_list_pluck( $rfm_rows, 'user_id' );
		if ( ! empty( $ids ) ) {
			foreach ( get_users( array( 'include' => $ids ) ) as $user ) {
				$rfm_users[ $user->ID ] = $user;
			}
		}

		$rfm = array(
			'paged'       => $paged,
			'total'       => $total,
			'total_pages' => $total_pages,
			'search'      => $search,
			'label'       => $label,
			'min_orders'  => $min_orders,
			'orderby'     => $orderby,
			'date_from'   => $date_from,
			'date_to'     => $date_to,
			'labels'      => $this->segments->get_rfm_labels(),
		);

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/rfm-page.php';
	}

	/**
	 * Trends tab.
	 */
	private function render_trends_tab() {
		$trends   = $this->segments->get_trends();
		$segments = array_diff_key( $this->segments->get_segments(), array( 'product' => 1 ) );

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/trends-page.php';
	}

	/**
	 * Logs tab: background event log with filters.
	 */
	private function render_logs_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$type    = isset( $_GET['log_type'] ) ? sanitize_key( $_GET['log_type'] ) : '';
		$status  = isset( $_GET['log_status'] ) ? sanitize_key( $_GET['log_status'] ) : '';
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$cleared = isset( $_GET['ar_cleared'] );
		// phpcs:enable

		$per_page = 30;
		$result   = Advanced_Reports_Logger::get_logs(
			array(
				'type'     => $type,
				'status'   => $status,
				'search'   => $search,
				'paged'    => $paged,
				'per_page' => $per_page,
			)
		);

		$logs = array(
			'rows'        => $result['rows'],
			'total'       => $result['total'],
			'total_pages' => (int) ceil( $result['total'] / $per_page ),
			'paged'       => $paged,
			'type'        => $type,
			'status'      => $status,
			'search'      => $search,
			'cleared'     => $cleared,
			'types'       => Advanced_Reports_Logger::get_type_labels(),
			'debug_on'    => Advanced_Reports_Logger::debug_enabled(),
			'clear_url'   => wp_nonce_url(
				add_query_arg( array( 'action' => 'advanced_reports_clear_logs' ), admin_url( 'admin-post.php' ) ),
				'advanced_reports_clear_logs'
			),
		);

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/logs-page.php';
	}

	/**
	 * Campaigns tab.
	 */
	private function render_campaigns_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$channel = isset( $_GET['channel'] ) ? sanitize_key( $_GET['channel'] ) : '';
		$view    = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0;
		$retried = isset( $_GET['ar_retried'] ) ? absint( $_GET['ar_retried'] ) : -1;
		// phpcs:enable

		// Campaign drill-down: per-recipient list with retry.
		if ( $view > 0 ) {
			$campaign = $this->campaigns->get_campaign( $view );

			if ( $campaign ) {
				$result      = $this->campaigns->get_recipients( $view, $paged, 50 );
				$recipients  = $result['rows'];
				$total       = $result['total'];
				$total_pages = (int) ceil( $total / 50 );

				$recipient_users = array();
				$ids             = array_filter( array_map( 'intval', wp_list_pluck( $recipients, 'user_id' ) ) );
				if ( ! empty( $ids ) ) {
					foreach ( get_users( array( 'include' => $ids ) ) as $user ) {
						$recipient_users[ $user->ID ] = $user;
					}
				}

				$retry_url = wp_nonce_url(
					add_query_arg(
						array(
							'action'   => 'advanced_reports_retry_failed',
							'campaign' => $view,
						),
						admin_url( 'admin-post.php' )
					),
					'advanced_reports_retry'
				);

				$ab = $this->campaigns->ab_analysis( $campaign );

				include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/campaign-detail-page.php';
				return;
			}
		}

		$per_page = 20;
		$result   = $this->campaigns->get_campaigns(
			array(
				'paged'    => $paged,
				'per_page' => $per_page,
				'search'   => $search,
				'channel'  => $channel,
			)
		);

		$campaigns   = $result['rows'];
		$total       = $result['total'];
		$total_pages = (int) ceil( $total / $per_page );

		$segments             = $this->segments->get_segments();
		$segments['no_login'] = __( 'Inactive users (no login)', 'smart-remarketing-for-woocommerce' );

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/campaigns-page.php';
	}

	/**
	 * Order notifications tab.
	 */
	private function render_notifications_tab() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$edit_id = isset( $_GET['edit'] ) ? sanitize_key( $_GET['edit'] ) : '';
		$notices = array(
			'saved'   => ! empty( $_GET['ar_saved'] ),
			'deleted' => ! empty( $_GET['ar_deleted'] ),
			'error'   => isset( $_GET['ar_error'] ) ? sanitize_key( $_GET['ar_error'] ) : '',
		);
		// phpcs:enable

		$notifications = advanced_reports()->notifications;
		$rules         = Advanced_Reports_Notifications::get_rules();
		$event_choices = $notifications->get_event_choices();
		$edit_rule     = ( '' !== $edit_id && isset( $rules[ $edit_id ] ) ) ? $rules[ $edit_id ] : null;
		$telegram_ok   = $this->messaging->telegram_is_configured();

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/notifications-page.php';
	}

	/**
	 * Developer guide tab.
	 */
	private function render_guide_tab() {
		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/guide-page.php';
	}

	/**
	 * Settings tab.
	 */
	private function render_settings_tab() {
		$settings  = Advanced_Reports_Settings::all();
		$providers = $this->messaging->get_providers();

		include ADVANCED_REPORTS_PLUGIN_PATH . 'templates/settings-page.php';
	}

	/**
	 * Base URL of the admin page.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public static function url( $args = array() ) {
		return add_query_arg(
			array_merge( array( 'page' => 'advanced-reports' ), $args ),
			admin_url( 'admin.php' )
		);
	}
}
