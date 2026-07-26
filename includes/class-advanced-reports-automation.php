<?php
/**
 * Automation rules: recurring, rule-based campaigns.
 *
 * A rule targets a segment and runs hourly via WP-Cron. Users entering the
 * segment automatically receive the rule's message once, and never again
 * within the rule's cooldown window. Opted-out users are always skipped.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Automation service.
 */
class Advanced_Reports_Automation {

	const OPTION = 'advanced_reports_automations';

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
	 * All saved rules.
	 *
	 * @return array id => rule
	 */
	public static function get_rules() {
		$rules = get_option( self::OPTION, array() );
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Per-rule campaign statistics (runs, sent, conversions).
	 *
	 * @return array rule_id => { runs, sent, converted, revenue }
	 */
	public function get_rule_stats() {
		global $wpdb;

		$campaigns_table = $wpdb->prefix . 'advanced_reports_campaigns';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix; per-rule stats for the admin screen.
		$rows = $wpdb->get_results(
			"SELECT rule_id, COUNT(*) AS runs, SUM(sent) AS sent, SUM(converted) AS converted, SUM(revenue) AS revenue
			 FROM {$campaigns_table}
			 WHERE rule_id <> ''
			 GROUP BY rule_id"
		);
		// phpcs:enable

		$stats = array();
		foreach ( (array) $rows as $row ) {
			$stats[ $row->rule_id ] = $row;
		}

		return $stats;
	}

	/**
	 * Save (create or update) a rule from the automation form.
	 */
	public function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_automation' );

		$rules = self::get_rules();

		$rule_id = isset( $_POST['ar_rule_id'] ) ? sanitize_key( $_POST['ar_rule_id'] ) : '';
		if ( '' === $rule_id || ! isset( $rules[ $rule_id ] ) ) {
			$rule_id = uniqid( 'rule' );
		}

		$segment = isset( $_POST['ar_segment'] ) ? sanitize_key( $_POST['ar_segment'] ) : 'never';
		if ( ! in_array( $segment, array( 'never', 'abandoned', 'one_time', 'at_risk', 'no_login' ), true ) ) {
			$segment = 'never';
		}

		$channel = isset( $_POST['ar_channel'] ) ? sanitize_key( $_POST['ar_channel'] ) : 'email';
		if ( ! in_array( $channel, array( 'email', 'sms', 'telegram' ), true ) ) {
			$channel = 'email';
		}

		$rules[ $rule_id ] = array(
			'id'            => $rule_id,
			'enabled'       => empty( $_POST['ar_enabled'] ) ? 0 : 1,
			'name'          => isset( $_POST['ar_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_name'] ) ) : '',
			'segment'       => $segment,
			'min_days'      => isset( $_POST['ar_min_days'] ) ? min( 3650, absint( $_POST['ar_min_days'] ) ) : 0,
			'min_hours'     => isset( $_POST['ar_min_hours'] ) ? min( 720, absint( $_POST['ar_min_hours'] ) ) : 0,
			'cooldown_days' => isset( $_POST['ar_cooldown'] ) ? min( 3650, max( 1, absint( $_POST['ar_cooldown'] ) ) ) : 90,
			'channel'       => $channel,
			'subject'       => isset( $_POST['ar_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_subject'] ) ) : '',
			'message'       => isset( $_POST['ar_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ar_message'] ) ) : '',
			'coupon'        => empty( $_POST['ar_coupon'] ) ? 0 : 1,
		);

		update_option( self::OPTION, $rules, false );

		wp_safe_redirect( Advanced_Reports_Page::url( array( 'tab' => 'automation', 'ar_saved' => 1 ) ) );
		exit;
	}

	/**
	 * Delete a rule.
	 */
	public function handle_delete() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_automation_delete' );

		$rule_id = isset( $_GET['rule'] ) ? sanitize_key( $_GET['rule'] ) : '';
		$rules   = self::get_rules();
		unset( $rules[ $rule_id ] );

		update_option( self::OPTION, $rules, false );

		wp_safe_redirect( Advanced_Reports_Page::url( array( 'tab' => 'automation', 'ar_deleted' => 1 ) ) );
		exit;
	}

	/**
	 * Hourly cron: run every enabled rule.
	 */
	public function run() {
		// Quiet hours: skip this run — the next hourly run after the window
		// ends will pick the same users up.
		if ( $this->messaging->in_quiet_hours() ) {
			Advanced_Reports_Logger::debug( 'automation', __( 'Automation run skipped — quiet hours.', 'smart-remarketing-for-woocommerce' ) );
			return;
		}

		foreach ( self::get_rules() as $rule ) {
			if ( ! empty( $rule['enabled'] ) && '' !== trim( (string) $rule['message'] ) ) {
				$this->run_rule( $rule );
			}
		}
	}

	/**
	 * Run one rule: find newly matching users and message them.
	 *
	 * @param array $rule Rule definition.
	 */
	private function run_rule( $rule ) {
		// Channel must actually be usable.
		if ( 'sms' === $rule['channel'] && ! $this->messaging->sms_is_configured() ) {
			return;
		}
		if ( 'telegram' === $rule['channel'] && ! $this->messaging->telegram_is_configured() ) {
			return;
		}

		if ( 'no_login' === $rule['segment'] ) {
			// Inactive users: no login for at least min_days (tracked by this plugin).
			$args = array(
				'fields'       => 'ID',
				'number'       => 1000,
				'role__not_in' => $this->segments->excluded_roles(),
				'meta_query'   => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_advanced_reports_last_login',
						'value'   => time() - ( max( 1, (int) $rule['min_days'] ) * DAY_IN_SECONDS ),
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => '_advanced_reports_optout',
						'compare' => 'NOT EXISTS',
					),
				),
			);
		} else {
			$args           = $this->segments->get_user_query_args( $rule['segment'] );
			$args['fields'] = 'ID';
			$args['number'] = 1000;

			// Users who opted out never receive automated messages.
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_advanced_reports_optout',
					'compare' => 'NOT EXISTS',
				),
			);

			// "Never purchased" rules wait until the account is old enough.
			if ( 'never' === $rule['segment'] && $rule['min_days'] > 0 ) {
				$args['date_query'] = array(
					array(
						'before'    => gmdate( 'Y-m-d H:i:s', time() - ( $rule['min_days'] * DAY_IN_SECONDS ) ),
						'inclusive' => true,
					),
				);
			}

			// Abandoned-cart rules can wait until the cart has been untouched
			// for N hours (cart activity is tracked by this plugin).
			$min_hours = isset( $rule['min_hours'] ) ? (int) $rule['min_hours'] : 0;
			if ( 'abandoned' === $rule['segment'] && $min_hours > 0 ) {
				$args['meta_query'][] = array(
					'relation' => 'OR',
					array(
						'key'     => '_advanced_reports_cart_updated',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_advanced_reports_cart_updated',
						'value'   => time() - ( $min_hours * HOUR_IN_SECONDS ),
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				);
			}
		}

		$query    = new WP_User_Query( $args );
		$user_ids = array_map( 'intval', (array) $query->get_results() );

		if ( empty( $user_ids ) ) {
			return;
		}

		// Cooldown: skip users this rule already messaged recently.
		global $wpdb;

		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';
		$cutoff           = gmdate( 'Y-m-d H:i:s', time() - ( $rule['cooldown_days'] * DAY_IN_SECONDS ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin tables: names are built from $wpdb->prefix, values prepared; cooldown check needs fresh data.
		$already = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT r.user_id
				 FROM {$recipients_table} r
				 INNER JOIN {$campaigns_table} c ON c.id = r.campaign_id
				 WHERE c.rule_id = %s AND c.created_at >= %s",
				$rule['id'],
				$cutoff
			)
		);
		// phpcs:enable

		$user_ids = array_values( array_diff( $user_ids, array_map( 'intval', (array) $already ) ) );

		if ( empty( $user_ids ) ) {
			return;
		}

		/**
		 * Filter the maximum users messaged per automation run.
		 *
		 * @param int $batch Batch size.
		 */
		$batch    = (int) apply_filters( 'advanced_reports_automation_batch', 200 );
		$user_ids = array_slice( $user_ids, 0, max( 1, $batch ) );

		$campaign_id = $this->campaigns->create(
			array(
				/* translators: %s: automation rule name. */
				'name'         => sprintf( __( 'Auto: %s', 'smart-remarketing-for-woocommerce' ), $rule['name'] ),
				'segment'      => $rule['segment'],
				'channel'      => $rule['channel'],
				'subject'      => $rule['subject'],
				'message'      => $rule['message'],
				'coupon'       => (int) $rule['coupon'],
				'scheduled_at' => '',
				'ab_group'     => '',
				'rule_id'      => $rule['id'],
			),
			$user_ids
		);

		if ( $campaign_id ) {
			Advanced_Reports_Logger::log(
				'automation',
				'ok',
				sprintf(
					/* translators: 1: rule name, 2: number of matched users. */
					__( 'Rule "%1$s" matched %2$d users and created a campaign.', 'smart-remarketing-for-woocommerce' ),
					$rule['name'],
					count( $user_ids )
				),
				$rule['name']
			);
		} else {
			Advanced_Reports_Logger::log(
				'automation',
				'error',
				sprintf(
					/* translators: %s: rule name. */
					__( 'Rule "%s" matched users but the campaign could not be created.', 'smart-remarketing-for-woocommerce' ),
					$rule['name']
				),
				$rule['name']
			);
		}

		$this->messaging->process_queue( 10 );
	}
}
