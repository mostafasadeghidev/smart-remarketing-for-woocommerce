<?php
/**
 * Campaigns: creation, listing and conversion tracking.
 *
 * A campaign is a snapshot of the users a message was sent to. When one of
 * those users later places a paid order, the campaign records a conversion —
 * so you can measure whether your remarketing actually worked.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign service.
 */
class Advanced_Reports_Campaigns {

	/**
	 * Segments service.
	 *
	 * @var Advanced_Reports_Segments
	 */
	private $segments;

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
	 * @param Advanced_Reports_Messaging $messaging Messaging service.
	 */
	public function __construct( Advanced_Reports_Segments $segments, Advanced_Reports_Messaging $messaging ) {
		$this->segments  = $segments;
		$this->messaging = $messaging;
	}

	/**
	 * Handle the campaign form (admin-post endpoint).
	 */
	public function handle_create() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_campaign' );

		$segment = isset( $_POST['segment'] ) ? sanitize_key( $_POST['segment'] ) : 'never';
		if ( ! $this->segments->is_valid_segment( $segment ) ) {
			$segment = 'never';
		}

		$channel = isset( $_POST['ar_channel'] ) ? sanitize_key( $_POST['ar_channel'] ) : 'email';
		if ( ! in_array( $channel, array( 'email', 'sms', 'telegram' ), true ) ) {
			$channel = 'email';
		}

		$scope     = ( isset( $_POST['ar_scope'] ) && 'all' === $_POST['ar_scope'] ) ? 'all' : 'selected';
		$name      = isset( $_POST['ar_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_name'] ) ) : '';
		$subject   = isset( $_POST['ar_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_subject'] ) ) : '';
		$message   = isset( $_POST['ar_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ar_message'] ) ) : '';
		$message_b = isset( $_POST['ar_message_b'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ar_message_b'] ) ) : '';
		$ab_test   = ! empty( $_POST['ar_ab'] ) && '' !== trim( $message_b );
		$coupon    = empty( $_POST['ar_coupon'] ) ? 0 : 1;
		$search    = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
		$reg_from  = isset( $_POST['reg_from'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_from'] ) ) : '';
		$reg_to    = isset( $_POST['reg_to'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_to'] ) ) : '';

		$context = array(
			'bought'     => isset( $_POST['bought'] ) ? absint( $_POST['bought'] ) : 0,
			'not_bought' => isset( $_POST['not_bought'] ) ? absint( $_POST['not_bought'] ) : 0,
		);

		$followup = isset( $_POST['followup'] ) ? sanitize_key( $_POST['followup'] ) : '';
		if ( ! $this->segments->is_valid_followup_filter( $followup ) ) {
			$followup = '';
		}

		// Optional scheduling (site timezone → GMT).
		$scheduled_at = '';
		$raw_schedule = isset( $_POST['ar_schedule'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_schedule'] ) ) : '';
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $raw_schedule ) ) {
			$gmt = get_gmt_from_date( str_replace( 'T', ' ', $raw_schedule ) . ':00' );
			if ( strtotime( $gmt . ' UTC' ) > time() ) {
				$scheduled_at = $gmt;
			}
		}

		$back = add_query_arg(
			array(
				'page'    => 'advanced-reports',
				'segment' => $segment,
			),
			admin_url( 'admin.php' )
		);

		if ( '' === trim( $message ) ) {
			wp_safe_redirect( add_query_arg( 'ar_error', 'no_message', $back ) );
			exit;
		}

		if ( 'sms' === $channel && ! $this->messaging->sms_is_configured() ) {
			wp_safe_redirect( add_query_arg( 'ar_error', 'no_provider', $back ) );
			exit;
		}

		if ( 'telegram' === $channel && ! $this->messaging->telegram_is_configured() ) {
			wp_safe_redirect( add_query_arg( 'ar_error', 'no_provider', $back ) );
			exit;
		}

		// Collect target users.
		if ( 'all' === $scope ) {
			$user_ids = $this->query_segment_user_ids( $segment, $search, $reg_from, $reg_to, $context, $followup );
		} else {
			$user_ids = isset( $_POST['user_ids'] ) ? array_map( 'absint', (array) $_POST['user_ids'] ) : array();
			$user_ids = array_values( array_filter( $user_ids ) );
		}

		if ( empty( $user_ids ) ) {
			wp_safe_redirect( add_query_arg( 'ar_error', 'no_users', $back ) );
			exit;
		}

		/**
		 * Filter the maximum number of recipients per campaign.
		 *
		 * @param int $max Maximum recipients.
		 */
		$max      = (int) apply_filters( 'advanced_reports_max_campaign_recipients', 5000 );
		$user_ids = array_slice( $user_ids, 0, $max );

		if ( '' === $name ) {
			$name = sprintf(
				/* translators: 1: segment label, 2: date. */
				__( '%1$s — %2$s', 'smart-remarketing-for-woocommerce' ),
				$this->segment_label( $segment ),
				date_i18n( get_option( 'date_format' ) )
			);
		}

		$base_args = array(
			'name'         => $name,
			'segment'      => $segment,
			'channel'      => $channel,
			'subject'      => $subject,
			'message'      => $message,
			'coupon'       => $coupon,
			'scheduled_at' => $scheduled_at,
			'ab_group'     => '',
			'rule_id'      => '',
		);

		if ( $ab_test && count( $user_ids ) >= 2 ) {
			// A/B test: split the audience randomly in half, one variant each.
			shuffle( $user_ids );
			$half     = (int) ceil( count( $user_ids ) / 2 );
			$group    = uniqid( 'ab' );
			$half_a   = array_slice( $user_ids, 0, $half );
			$half_b   = array_slice( $user_ids, $half );

			$args_a             = $base_args;
			$args_a['name']     = $name . ' — A';
			$args_a['ab_group'] = $group;
			$campaign_id        = $this->create( $args_a, $half_a );

			$args_b             = $base_args;
			$args_b['name']     = $name . ' — B';
			$args_b['message']  = $message_b;
			$args_b['ab_group'] = $group;
			$this->create( $args_b, $half_b );
		} else {
			$campaign_id = $this->create( $base_args, $user_ids );
		}

		if ( ! $campaign_id ) {
			wp_safe_redirect( add_query_arg( 'ar_error', 'create_failed', $back ) );
			exit;
		}

		if ( '' !== $scheduled_at ) {
			// Wake the queue up when the campaign becomes due.
			wp_schedule_single_event( strtotime( $scheduled_at . ' UTC' ), 'advanced_reports_process_queue' );
		} else {
			// Send a small first batch right away for instant feedback; the rest
			// is handled by WP-Cron so a slow provider cannot time out this request.
			$this->messaging->process_queue( 10 );
		}

		wp_safe_redirect( add_query_arg( array( 'ar_created' => $campaign_id ), $back ) );
		exit;
	}

	/**
	 * Create a campaign and its recipient snapshot rows.
	 *
	 * @param array $args     name, segment, channel, subject, message, coupon.
	 * @param int[] $user_ids Target user IDs.
	 * @return int Campaign ID, or 0 on failure.
	 */
	public function create( $args, $user_ids ) {
		global $wpdb;

		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';
		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$inserted = $wpdb->insert(
			$campaigns_table,
			array(
				'name'           => $args['name'],
				'segment'        => $args['segment'],
				'channel'        => $args['channel'],
				'subject'        => $args['subject'],
				'message'        => $args['message'],
				'coupon_enabled' => (int) $args['coupon'],
				'scheduled_at'   => empty( $args['scheduled_at'] ) ? null : $args['scheduled_at'],
				'ab_group'       => isset( $args['ab_group'] ) ? $args['ab_group'] : '',
				'rule_id'        => isset( $args['rule_id'] ) ? $args['rule_id'] : '',
				'total'          => count( $user_ids ),
				'created_at'     => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		if ( ! $inserted ) {
			return 0;
		}

		$campaign_id = (int) $wpdb->insert_id;

		update_meta_cache( 'user', $user_ids );

		$telegram_chat_key = apply_filters( 'advanced_reports_telegram_chat_id_key', 'telegram_chat_id' );

		foreach ( $user_ids as $user_id ) {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				continue;
			}

			if ( $this->segments->is_opted_out( $user_id ) ) {
				$recipient = '';
				$status    = 'failed';
				$error     = __( 'The user has unsubscribed.', 'smart-remarketing-for-woocommerce' );
			} elseif ( 'sms' === $args['channel'] ) {
				$recipient = $this->messaging->normalize_phone( $this->segments->get_user_phone( $user_id ) );
				$status    = ( '' === $recipient ) ? 'failed' : 'pending';
				$error     = ( '' === $recipient ) ? __( 'The user has no phone number.', 'smart-remarketing-for-woocommerce' ) : '';
			} elseif ( 'telegram' === $args['channel'] ) {
				$recipient = (string) get_user_meta( $user_id, $telegram_chat_key, true );
				$status    = ( '' === $recipient ) ? 'failed' : 'pending';
				$error     = ( '' === $recipient ) ? __( 'The user has no Telegram chat ID.', 'smart-remarketing-for-woocommerce' ) : '';
			} else {
				$recipient = $user->user_email;
				$status    = is_email( $recipient ) ? 'pending' : 'failed';
				$error     = is_email( $recipient ) ? '' : __( 'Invalid e-mail address.', 'smart-remarketing-for-woocommerce' );
			}

			$wpdb->insert(
				$recipients_table,
				array(
					'campaign_id' => $campaign_id,
					'user_id'     => $user_id,
					'recipient'   => $recipient,
					'status'      => $status,
					'error'       => $error,
				),
				array( '%d', '%d', '%s', '%s', '%s' )
			);

			if ( 'failed' === $status ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: name from $wpdb->prefix, values prepared.
				$wpdb->query( $wpdb->prepare( "UPDATE {$campaigns_table} SET failed = failed + 1 WHERE id = %d", $campaign_id ) );
			}
		}
		// phpcs:enable

		return $campaign_id;
	}

	/**
	 * List campaigns with pagination, search and channel filter.
	 *
	 * @param array $args { paged, per_page, search, channel }.
	 * @return array { rows: array, total: int }
	 */
	public function get_campaigns( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'paged'    => 1,
			'per_page' => 20,
			'search'   => '',
			'channel'  => '',
		);
		$args     = array_merge( $defaults, (array) $args );

		$campaigns_table = $wpdb->prefix . 'advanced_reports_campaigns';

		$where  = ' WHERE 1=1';
		$values = array();

		if ( '' !== $args['search'] ) {
			$where   .= ' AND name LIKE %s';
			$values[] = '%' . $wpdb->esc_like( $args['search'] ) . '%';
		}

		if ( in_array( $args['channel'], array( 'email', 'sms', 'telegram' ), true ) ) {
			$where   .= ' AND channel = %s';
			$values[] = $args['channel'];
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$count_sql = "SELECT COUNT(*) FROM {$campaigns_table}{$where}";
		$total     = (int) ( $values ? $wpdb->get_var( $wpdb->prepare( $count_sql, $values ) ) : $wpdb->get_var( $count_sql ) );

		$per_page = min( 100, max( 5, (int) $args['per_page'] ) );
		$offset   = ( max( 1, (int) $args['paged'] ) - 1 ) * $per_page;
		$values[] = $per_page;
		$values[] = $offset;

		$rows = (array) $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$campaigns_table}{$where} ORDER BY id DESC LIMIT %d OFFSET %d", $values )
		);
		// phpcs:enable

		return array(
			'rows'  => $rows,
			'total' => $total,
		);
	}

	/**
	 * One campaign row.
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return object|null
	 */
	public function get_campaign( $campaign_id ) {
		global $wpdb;

		$campaigns_table = $wpdb->prefix . 'advanced_reports_campaigns';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: name from $wpdb->prefix, values prepared.
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$campaigns_table} WHERE id = %d", (int) $campaign_id ) );
	}

	/**
	 * Paginated recipients of a campaign, failures first.
	 *
	 * @param int $campaign_id Campaign ID.
	 * @param int $paged       Page number.
	 * @param int $per_page    Rows per page.
	 * @return array { rows: array, total: int }
	 */
	public function get_recipients( $campaign_id, $paged = 1, $per_page = 50 ) {
		global $wpdb;

		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$per_page         = min( 200, max( 10, (int) $per_page ) );
		$offset           = ( max( 1, (int) $paged ) - 1 ) * $per_page;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$recipients_table} WHERE campaign_id = %d", (int) $campaign_id )
		);

		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$recipients_table}
				 WHERE campaign_id = %d
				 ORDER BY FIELD( status, 'failed', 'pending', 'sent' ), id ASC
				 LIMIT %d OFFSET %d",
				(int) $campaign_id,
				$per_page,
				$offset
			)
		);
		// phpcs:enable

		return array(
			'rows'  => $rows,
			'total' => $total,
		);
	}

	/**
	 * Re-queue the failed recipients of a campaign (admin-post endpoint).
	 */
	public function handle_retry_failed() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_retry' );

		$campaign_id = isset( $_GET['campaign'] ) ? absint( $_GET['campaign'] ) : 0;

		global $wpdb;

		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';

		// Only rows with an actual destination can be retried; rows that
		// failed because the user has no phone / unsubscribed stay failed.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$retried = (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$recipients_table}
				 SET status = 'pending', error = ''
				 WHERE campaign_id = %d AND status = 'failed' AND recipient <> ''",
				$campaign_id
			)
		);

		if ( $retried > 0 ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$campaigns_table} SET failed = GREATEST( 0, failed - %d ) WHERE id = %d",
					$retried,
					$campaign_id
				)
			);

			$this->messaging->process_queue( 10 );
		}
		// phpcs:enable

		wp_safe_redirect(
			Advanced_Reports_Page::url(
				array(
					'tab'        => 'campaigns',
					'view'       => $campaign_id,
					'ar_retried' => $retried,
				)
			)
		);
		exit;
	}

	/**
	 * Mark conversions when a campaign user places a paid order.
	 *
	 * Hooked to woocommerce_order_status_changed.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $from     Previous status.
	 * @param string $to       New status.
	 */
	public function maybe_track_conversion( $order_id, $from, $to ) {
		$paid_statuses = array_map(
			static function ( $status ) {
				return preg_replace( '/^wc-/', '', $status );
			},
			$this->segments->get_purchase_statuses()
		);

		if ( ! in_array( $to, $paid_statuses, true ) ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$user_id = (int) $order->get_customer_id();
		if ( $user_id <= 0 ) {
			return;
		}

		global $wpdb;

		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$campaign_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT campaign_id FROM {$recipients_table} WHERE user_id = %d AND converted = 0",
				$user_id
			)
		);

		if ( empty( $campaign_ids ) ) {
			return;
		}

		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$recipients_table}
				 SET converted = 1, converted_at = %s
				 WHERE user_id = %d AND converted = 0",
				current_time( 'mysql', true ),
				$user_id
			)
		);

		$order_total = (float) $order->get_total();

		foreach ( $campaign_ids as $campaign_id ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$campaigns_table} c
					 SET c.converted = ( SELECT COUNT(*) FROM {$recipients_table} r WHERE r.campaign_id = c.id AND r.converted = 1 ),
						c.revenue = c.revenue + %f
					 WHERE c.id = %d",
					$order_total,
					(int) $campaign_id
				)
			);
		}
		// phpcs:enable
	}

	/**
	 * Conversion stats for the weekly digest.
	 *
	 * @return array { campaigns: int, sent: int, converted: int }
	 */
	public function stats_last_week() {
		global $wpdb;

		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';
		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$cutoff           = gmdate( 'Y-m-d H:i:s', time() - WEEK_IN_SECONDS );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		return array(
			'campaigns' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$campaigns_table} WHERE created_at >= %s", $cutoff ) ),
			'sent'      => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(sent),0) FROM {$campaigns_table} WHERE created_at >= %s", $cutoff ) ),
			'converted' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$recipients_table} WHERE converted = 1 AND converted_at >= %s", $cutoff ) ),
		);
		// phpcs:enable
	}

	/**
	 * All user IDs of a segment with the report filters applied.
	 *
	 * @param string $segment  Segment key.
	 * @param string $search   Search term.
	 * @param string $reg_from Registration date from (Y-m-d).
	 * @param string $reg_to   Registration date to (Y-m-d).
	 * @param array  $context  Extra segment parameters (product IDs).
	 * @param string $followup Follow-up filter key (segment-independent).
	 * @return int[]
	 */
	private function query_segment_user_ids( $segment, $search, $reg_from, $reg_to, $context = array(), $followup = '' ) {
		if ( '' !== $followup && $this->segments->is_valid_followup_filter( $followup ) ) {
			$args = array(
				'role__not_in' => $this->segments->excluded_roles(),
				'meta_query'   => $this->segments->get_followup_meta_query( $followup ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			);
		} else {
			$args = $this->segments->get_user_query_args( $segment, $context );
		}

		$args['fields'] = 'ID';
		$args['number'] = -1;

		if ( '' !== $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'user_nicename', 'display_name' );
		}

		$date_query = array();
		if ( $reg_from && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $reg_from ) ) {
			$date_query[] = array(
				'after'     => $reg_from,
				'inclusive' => true,
			);
		}
		if ( $reg_to && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $reg_to ) ) {
			$date_query[] = array(
				'before'    => $reg_to . ' 23:59:59',
				'inclusive' => true,
			);
		}
		if ( $date_query ) {
			$args['date_query'] = $date_query;
		}

		$query = new WP_User_Query( $args );

		return array_map( 'intval', (array) $query->get_results() );
	}

	/**
	 * A/B test analysis: compares the two variants sharing the same ab_group
	 * with a two-proportion z-test at 95% confidence.
	 *
	 * @param object $campaign Campaign row.
	 * @return array|null Stats + verdict, or null when not part of an A/B pair.
	 */
	public function ab_analysis( $campaign ) {
		if ( empty( $campaign->ab_group ) ) {
			return null;
		}

		global $wpdb;

		$table = $wpdb->prefix . 'advanced_reports_campaigns';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$variants = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, name, sent, converted FROM {$table} WHERE ab_group = %s ORDER BY id ASC LIMIT 2", $campaign->ab_group )
		);
		// phpcs:enable

		if ( count( (array) $variants ) < 2 ) {
			return null;
		}

		list( $variant_a, $variant_b ) = $variants;

		$n1 = max( 0, (int) $variant_a->sent );
		$n2 = max( 0, (int) $variant_b->sent );
		$x1 = min( (int) $variant_a->converted, max( $n1, 1 ) );
		$x2 = min( (int) $variant_b->converted, max( $n2, 1 ) );

		$out = array(
			'a'       => array(
				'id'        => (int) $variant_a->id,
				'name'      => $variant_a->name,
				'sent'      => $n1,
				'converted' => $x1,
				'rate'      => $n1 ? $x1 / $n1 : 0,
			),
			'b'       => array(
				'id'        => (int) $variant_b->id,
				'name'      => $variant_b->name,
				'sent'      => $n2,
				'converted' => $x2,
				'rate'      => $n2 ? $x2 / $n2 : 0,
			),
			'verdict' => 'insufficient',
			'winner'  => '',
		);

		// The normal approximation needs a minimum amount of data to mean anything.
		if ( $n1 < 10 || $n2 < 10 || ( $x1 + $x2 ) < 5 ) {
			return $out;
		}

		$pooled = ( $x1 + $x2 ) / ( $n1 + $n2 );
		$se     = sqrt( $pooled * ( 1 - $pooled ) * ( 1 / $n1 + 1 / $n2 ) );

		if ( $se <= 0 ) {
			return $out;
		}

		$z = ( $out['a']['rate'] - $out['b']['rate'] ) / $se;

		if ( abs( $z ) >= 1.96 ) {
			$out['verdict'] = 'significant';
			$out['winner']  = $z > 0 ? 'A' : 'B';
		} else {
			$out['verdict'] = 'not_significant';
		}

		return $out;
	}

	/**
	 * Translated label of a segment.
	 *
	 * @param string $segment Segment key.
	 * @return string
	 */
	private function segment_label( $segment ) {
		$segments = $this->segments->get_segments();
		return isset( $segments[ $segment ] ) ? $segments[ $segment ] : $segment;
	}
}
