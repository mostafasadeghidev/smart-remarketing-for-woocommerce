<?php
/**
 * Customer segment queries.
 *
 * Every segment works with both WooCommerce order storages:
 * - HPOS custom tables (wp_wc_orders)
 * - Legacy post tables (wp_posts / wp_postmeta, customer in _customer_user meta)
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Segment data source.
 */
class Advanced_Reports_Segments {

	const CACHE_PREFIX = 'advanced_reports_seg_';

	/**
	 * Available segments with translated labels.
	 *
	 * @return array
	 */
	public function get_segments() {
		return array(
			'never'     => __( 'Never purchased', 'smart-remarketing-for-woocommerce' ),
			'abandoned' => __( 'Abandoned carts', 'smart-remarketing-for-woocommerce' ),
			'one_time'  => __( 'One-time buyers', 'smart-remarketing-for-woocommerce' ),
			'at_risk'   => __( 'At-risk customers', 'smart-remarketing-for-woocommerce' ),
			'product'   => __( 'Product targeting', 'smart-remarketing-for-woocommerce' ),
			'all'       => __( 'All members', 'smart-remarketing-for-woocommerce' ),
		);
	}

	/**
	 * Whether a segment key is valid.
	 *
	 * @param string $segment Segment key.
	 * @return bool
	 */
	public function is_valid_segment( $segment ) {
		return array_key_exists( $segment, $this->get_segments() );
	}

	/**
	 * Build WP_User_Query args for a segment (before pagination/search).
	 *
	 * The "all" segment is every registered user (minus excluded roles); the
	 * "never" segment is expressed as an exclude list (all users minus
	 * buyers); the other segments are include lists.
	 *
	 * @param string $segment Segment key.
	 * @return array
	 */
	public function get_user_query_args( $segment, $context = array() ) {
		if ( 'all' === $segment ) {
			return array(
				'role__not_in' => $this->excluded_roles(),
			);
		}

		if ( 'never' === $segment ) {
			return array(
				'exclude'      => $this->get_buyer_user_ids(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- "never purchased" is inherently an exclusion list; the buyer IDs are cached in a transient.
				'role__not_in' => $this->excluded_roles(),
			);
		}

		$ids = array_keys( $this->get_segment_map( $segment, $context ) );

		return array(
			'include'      => empty( $ids ) ? array( 0 ) : $ids,
			'role__not_in' => $this->excluded_roles(),
		);
	}

	/**
	 * Roles hidden from every segment, campaign and automation rule.
	 *
	 * Configurable in the settings so custom roles added by other plugins
	 * can be excluded too. Administrators and shop managers by default.
	 *
	 * @return string[]
	 */
	public function excluded_roles() {
		$roles = Advanced_Reports_Settings::get( 'excluded_roles' );
		$roles = is_array( $roles ) ? array_values( array_map( 'sanitize_key', $roles ) ) : array();

		/**
		 * Filter the roles excluded from all reports and messaging.
		 *
		 * @param string[] $roles Role slugs.
		 */
		return (array) apply_filters( 'advanced_reports_excluded_roles', $roles );
	}

	/**
	 * Segment map: user_id => extra data (last order date or cart flag).
	 *
	 * @param string $segment Segment key.
	 * @param array  $context Extra parameters (product IDs for 'product').
	 * @return array
	 */
	public function get_segment_map( $segment, $context = array() ) {
		switch ( $segment ) {
			case 'abandoned':
				return $this->get_abandoned_cart_map();
			case 'one_time':
				return $this->get_order_count_map( 'one_time' );
			case 'at_risk':
				return $this->get_order_count_map( 'at_risk' );
			case 'product':
				return $this->get_product_buyer_map(
					isset( $context['bought'] ) ? (int) $context['bought'] : 0,
					isset( $context['not_bought'] ) ? (int) $context['not_bought'] : 0
				);
		}

		return array();
	}

	/**
	 * Count users in a segment (used for tab badges and the dashboard widget).
	 *
	 * @param string $segment Segment key.
	 * @param array  $context Extra parameters.
	 * @return int
	 */
	public function count_segment( $segment, $context = array() ) {
		if ( 'never' === $segment || 'all' === $segment ) {
			$args                = $this->get_user_query_args( $segment );
			$args['number']      = 1;
			$args['fields']      = 'ID';
			$args['count_total'] = true;

			$query = new WP_User_Query( $args );
			return (int) $query->get_total();
		}

		// Include-based segments: count through WP_User_Query so the role
		// exclusion applies to badges too.
		$ids = array_keys( $this->get_segment_map( $segment, $context ) );

		if ( empty( $ids ) ) {
			return 0;
		}

		$query = new WP_User_Query(
			array(
				'include'      => $ids,
				'role__not_in' => $this->excluded_roles(),
				'number'       => 1,
				'fields'       => 'ID',
				'count_total'  => true,
			)
		);

		return (int) $query->get_total();
	}

	/**
	 * Users who bought one product (optionally excluding buyers of another).
	 *
	 * Uses the WooCommerce analytics lookup tables, which are populated in
	 * every storage mode (HPOS and legacy) since WooCommerce 3.6.
	 *
	 * @param int $bought_id     Product ID that must have been bought.
	 * @param int $exclude_id    Product ID whose buyers are excluded.
	 * @return array user_id => 1
	 */
	public function get_product_buyer_map( $bought_id, $exclude_id = 0 ) {
		if ( $bought_id <= 0 || ! $this->lookup_tables_exist() ) {
			return array();
		}

		global $wpdb;

		$cache_key = self::CACHE_PREFIX . 'product_' . $bought_id . '_' . $exclude_id;
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$product_lookup  = $wpdb->prefix . 'wc_order_product_lookup';
		$customer_lookup = $wpdb->prefix . 'wc_customer_lookup';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$buyers = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT cl.user_id
				 FROM {$product_lookup} pl
				 INNER JOIN {$customer_lookup} cl ON cl.customer_id = pl.customer_id
				 WHERE ( pl.product_id = %d OR pl.variation_id = %d )
				 AND cl.user_id > 0",
				$bought_id,
				$bought_id
			)
		);

		if ( $exclude_id > 0 && ! empty( $buyers ) ) {
			$excluded = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT cl.user_id
					 FROM {$product_lookup} pl
					 INNER JOIN {$customer_lookup} cl ON cl.customer_id = pl.customer_id
					 WHERE ( pl.product_id = %d OR pl.variation_id = %d )
					 AND cl.user_id > 0",
					$exclude_id,
					$exclude_id
				)
			);
			$buyers   = array_diff( $buyers, $excluded );
		}
		// phpcs:enable

		$map = array();
		foreach ( $buyers as $id ) {
			$map[ (int) $id ] = 1;
		}

		set_transient( $cache_key, $map, $this->cache_ttl() );

		return $map;
	}

	/**
	 * RFM label keys and translated names.
	 *
	 * @return array key => label
	 */
	public function get_rfm_labels() {
		return array(
			'champions'   => __( 'Champions', 'smart-remarketing-for-woocommerce' ),
			'loyal'       => __( 'Loyal customers', 'smart-remarketing-for-woocommerce' ),
			'promising'   => __( 'Promising', 'smart-remarketing-for-woocommerce' ),
			'at_risk'     => __( 'At risk', 'smart-remarketing-for-woocommerce' ),
			'hibernating' => __( 'Hibernating', 'smart-remarketing-for-woocommerce' ),
			'regular'     => __( 'Regular', 'smart-remarketing-for-woocommerce' ),
		);
	}

	/**
	 * RFM rows: recency / frequency / monetary per customer, filtered and sorted.
	 *
	 * @param array $args { search, label, min_orders, orderby (total|orders|last_order) }.
	 * @return array[] { user_id, last_order, orders, total, days, label_key, label }
	 */
	public function get_rfm_rows( $args = array() ) {
		if ( ! $this->lookup_tables_exist() ) {
			return array();
		}

		$defaults = array(
			'search'     => '',
			'label'      => '',
			'min_orders' => 0,
			'orderby'    => 'total',
			'date_from'  => '',
			'date_to'    => '',
		);
		$args     = array_merge( $defaults, (array) $args );

		global $wpdb;

		$stats           = $wpdb->prefix . 'wc_order_stats';
		$customer_lookup = $wpdb->prefix . 'wc_customer_lookup';
		$statuses        = $this->get_purchase_statuses();
		$placeholders    = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$values          = $statuses;

		$search_sql = '';
		if ( '' !== $args['search'] ) {
			$like       = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$search_sql = ' AND ( u.user_email LIKE %s OR u.display_name LIKE %s OR u.user_login LIKE %s )';
			array_push( $values, $like, $like, $like );
		}

		// Optional order-date window (site timezone → GMT).
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $args['date_from'] ) ) {
			$search_sql .= ' AND os.date_created_gmt >= %s';
			$values[]    = get_gmt_from_date( $args['date_from'] . ' 00:00:00' );
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $args['date_to'] ) ) {
			$search_sql .= ' AND os.date_created_gmt <= %s';
			$values[]    = get_gmt_from_date( $args['date_to'] . ' 23:59:59' );
		}

		$having_sql = '';
		if ( (int) $args['min_orders'] > 0 ) {
			$having_sql = ' HAVING COUNT(os.order_id) >= %d';
			$values[]   = (int) $args['min_orders'];
		}

		$orderby_map = array(
			'total'      => 'total DESC',
			'orders'     => 'orders DESC',
			'last_order' => 'last_order DESC',
		);
		$orderby_sql = isset( $orderby_map[ $args['orderby'] ] ) ? $orderby_map[ $args['orderby'] ] : $orderby_map['total'];

		/**
		 * Filter the maximum number of customers analyzed in the RFM tab.
		 *
		 * @param int $limit Row cap.
		 */
		$values[] = max( 100, (int) apply_filters( 'advanced_reports_rfm_limit', 1000 ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- WooCommerce analytics lookup tables: names from $wpdb->prefix; status placeholders are built above and all values go through $wpdb->prepare().
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT cl.user_id, MAX(os.date_created_gmt) AS last_order,
					COUNT(os.order_id) AS orders, SUM(os.net_total) AS total
				 FROM {$stats} os
				 INNER JOIN {$customer_lookup} cl ON cl.customer_id = os.customer_id
				 INNER JOIN {$wpdb->users} u ON u.ID = cl.user_id
				 WHERE os.status IN ({$placeholders})
				 AND cl.user_id > 0
				 {$search_sql}
				 GROUP BY cl.user_id
				 {$having_sql}
				 ORDER BY {$orderby_sql}
				 LIMIT %d",
				$values
			)
		);
		// phpcs:enable

		$labels = $this->get_rfm_labels();
		$now    = time();
		$out    = array();

		foreach ( (array) $rows as $row ) {
			$days           = (int) floor( ( $now - strtotime( $row->last_order . ' UTC' ) ) / DAY_IN_SECONDS );
			$row->days      = $days;
			$row->label_key = $this->rfm_label_key( $days, (int) $row->orders );
			$row->label     = $labels[ $row->label_key ];

			if ( '' !== $args['label'] && $args['label'] !== $row->label_key ) {
				continue;
			}

			$out[] = $row;
		}

		return $out;
	}

	/**
	 * RFM segment key for a customer.
	 *
	 * @param int $days   Days since last order.
	 * @param int $orders Order count.
	 * @return string
	 */
	private function rfm_label_key( $days, $orders ) {
		if ( $days <= 60 && $orders >= 4 ) {
			return 'champions';
		}
		if ( $days <= 60 && $orders >= 2 ) {
			return 'loyal';
		}
		if ( $days <= 60 ) {
			return 'promising';
		}
		if ( $days > 180 && $orders >= 3 ) {
			return 'at_risk';
		}
		if ( $days > 180 ) {
			return 'hibernating';
		}
		return 'regular';
	}

	/**
	 * Record today's segment counts for the trends chart (daily cron).
	 */
	public function record_snapshot() {
		$history = get_option( 'advanced_reports_trends', array() );
		if ( ! is_array( $history ) ) {
			$history = array();
		}

		$counts = array();
		foreach ( array( 'never', 'abandoned', 'one_time', 'at_risk', 'all' ) as $key ) {
			$counts[ $key ] = $this->count_segment( $key );
		}

		$history[ gmdate( 'Y-m-d' ) ] = $counts;
		ksort( $history );
		$history = array_slice( $history, -90, null, true );

		update_option( 'advanced_reports_trends', $history, false );
	}

	/**
	 * Daily trend history.
	 *
	 * @return array date => counts
	 */
	public function get_trends() {
		$history = get_option( 'advanced_reports_trends', array() );
		return is_array( $history ) ? $history : array();
	}

	/**
	 * Whether the user opted out of marketing messages.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public function is_opted_out( $user_id ) {
		return (bool) get_user_meta( $user_id, '_advanced_reports_optout', true );
	}

	/**
	 * Valid follow-up filter keys.
	 *
	 * @param string $filter Filter key.
	 * @return bool
	 */
	public function is_valid_followup_filter( $filter ) {
		return in_array( $filter, array( 'contacted', 'responded', 'no_answer', 'any', 'due' ), true );
	}

	/**
	 * Meta query for a follow-up filter.
	 *
	 * Follow-up filters are segment-independent: a user you contacted stays
	 * findable even after buying (and leaving their original segment).
	 *
	 * @param string $filter Filter key.
	 * @return array
	 */
	public function get_followup_meta_query( $filter ) {
		switch ( $filter ) {
			case 'any':
				return array(
					array(
						'key'     => '_advanced_reports_status',
						'compare' => 'EXISTS',
					),
				);

			case 'due':
				return array(
					array(
						'key'     => '_advanced_reports_followup_date',
						'value'   => current_time( 'Y-m-d' ),
						'compare' => '<=',
						'type'    => 'DATE',
					),
				);

			case 'contacted':
			case 'responded':
			case 'no_answer':
				return array(
					array(
						'key'   => '_advanced_reports_status',
						'value' => $filter,
					),
				);
		}

		return array();
	}

	/**
	 * Count users whose follow-up date is today or overdue.
	 *
	 * @return int
	 */
	public function count_due_followups() {
		$query = new WP_User_Query(
			array(
				'number'       => 1,
				'fields'       => 'ID',
				'count_total'  => true,
				'role__not_in' => $this->excluded_roles(),
				'meta_query'   => $this->get_followup_meta_query( 'due' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);

		return (int) $query->get_total();
	}

	/**
	 * Whether the WooCommerce analytics lookup tables exist.
	 *
	 * @return bool
	 */
	private function lookup_tables_exist() {
		static $exists = null;

		if ( null === $exists ) {
			global $wpdb;
			$table  = $wpdb->prefix . 'wc_customer_lookup';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time SHOW TABLES capability check, memoized in a static.
			$exists = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		}

		return $exists;
	}

	/**
	 * IDs of users who have made at least one purchase.
	 *
	 * Both storages are checked and merged, so the result is correct in every
	 * WooCommerce configuration including compatibility mode. Guest purchases
	 * made with a registered user's billing email also count.
	 *
	 * @return int[]
	 */
	public function get_buyer_user_ids() {
		$cached = get_transient( self::CACHE_PREFIX . 'buyers' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$ids = array_merge( $this->query_legacy_buyer_ids(), $this->query_hpos_buyer_ids() );
		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );

		set_transient( self::CACHE_PREFIX . 'buyers', $ids, $this->cache_ttl() );

		return $ids;
	}

	/**
	 * Users with a non-empty persistent cart.
	 *
	 * WooCommerce stores the cart of logged-in users in user meta but never
	 * reports on it — this surfaces those abandoned carts.
	 *
	 * @return array user_id => 1
	 */
	private function get_abandoned_cart_map() {
		$cached = get_transient( self::CACHE_PREFIX . 'abandoned' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;

		$meta_key = '_woocommerce_persistent_cart_' . get_current_blog_id();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- usermeta scan for persistent carts; the resulting segment map is cached in a transient.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT user_id
				 FROM {$wpdb->usermeta}
				 WHERE meta_key = %s
				 AND meta_value LIKE %s
				 AND meta_value NOT LIKE %s",
				$meta_key,
				'%' . $wpdb->esc_like( '"cart";a:' ) . '%',
				'%' . $wpdb->esc_like( '"cart";a:0:' ) . '%'
			)
		);

		$map = array();
		foreach ( $ids as $id ) {
			$map[ (int) $id ] = 1;
		}

		set_transient( self::CACHE_PREFIX . 'abandoned', $map, $this->cache_ttl() );

		return $map;
	}

	/**
	 * One-time buyers or at-risk customers, based on order counts and dates.
	 *
	 * Uses the storage WooCommerce is actually writing to, so counts are
	 * never doubled in compatibility mode.
	 *
	 * @param string $type 'one_time' or 'at_risk'.
	 * @return array user_id => last order date (GMT)
	 */
	private function get_order_count_map( $type ) {
		$days   = (int) Advanced_Reports_Settings::get( 'at_risk_days' );
		$cached = get_transient( self::CACHE_PREFIX . $type . '_' . $days );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;

		$statuses     = $this->get_purchase_statuses();
		$placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$cutoff       = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );

		if ( $this->hpos_is_authoritative() ) {
			$table  = $wpdb->prefix . 'wc_orders';
			$having = ( 'one_time' === $type )
				? 'HAVING COUNT(*) = 1'
				: 'HAVING MAX(date_created_gmt) < %s';

			$sql  = "SELECT customer_id AS uid, MAX(date_created_gmt) AS last_order
				 FROM {$table}
				 WHERE customer_id > 0
				 AND status IN ({$placeholders})
				 GROUP BY customer_id
				 {$having}";
			$args = ( 'one_time' === $type ) ? $statuses : array_merge( $statuses, array( $cutoff ) );
		} else {
			$having = ( 'one_time' === $type )
				? 'HAVING COUNT(*) = 1'
				: 'HAVING MAX(p.post_date_gmt) < %s';

			$sql  = "SELECT pm.meta_value AS uid, MAX(p.post_date_gmt) AS last_order
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = '_customer_user'
				 AND pm.meta_value NOT IN ('', '0')
				 AND p.post_type = 'shop_order'
				 AND p.post_status IN ({$placeholders})
				 GROUP BY pm.meta_value
				 {$having}";
			$args = ( 'one_time' === $type ) ? $statuses : array_merge( $statuses, array( $cutoff ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- placeholders are built above, all values are passed to prepare(); order-table name from $wpdb->prefix.
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );

		$map = array();
		foreach ( (array) $rows as $row ) {
			$map[ (int) $row->uid ] = $row->last_order;
		}

		set_transient( self::CACHE_PREFIX . $type . '_' . $days, $map, $this->cache_ttl() );

		return $map;
	}

	/**
	 * Buyer IDs from the HPOS tables (if present).
	 *
	 * @return array
	 */
	private function query_hpos_buyer_ids() {
		global $wpdb;

		if ( ! $this->hpos_table_exists() ) {
			return array();
		}

		$table        = $wpdb->prefix . 'wc_orders';
		$statuses     = $this->get_purchase_statuses();
		$placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$by_customer = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT customer_id FROM {$table}
				 WHERE customer_id > 0 AND status IN ({$placeholders})",
				$statuses
			)
		);

		$by_email = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT u.ID FROM {$wpdb->users} u
				 INNER JOIN {$table} o ON o.billing_email = u.user_email
				 WHERE o.billing_email <> '' AND o.status IN ({$placeholders})",
				$statuses
			)
		);
		// phpcs:enable

		return array_merge( (array) $by_customer, (array) $by_email );
	}

	/**
	 * Buyer IDs from the legacy post tables.
	 *
	 * The customer ID lives in the _customer_user meta (never post_author).
	 *
	 * @return array
	 */
	private function query_legacy_buyer_ids() {
		global $wpdb;

		$statuses     = $this->get_purchase_statuses();
		$placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$by_customer = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = '_customer_user'
				 AND pm.meta_value NOT IN ('', '0')
				 AND p.post_type = 'shop_order'
				 AND p.post_status IN ({$placeholders})",
				$statuses
			)
		);

		$by_email = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT u.ID
				 FROM {$wpdb->users} u
				 INNER JOIN {$wpdb->postmeta} pm ON pm.meta_key = '_billing_email' AND pm.meta_value = u.user_email
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE p.post_type = 'shop_order'
				 AND p.post_status IN ({$placeholders})",
				$statuses
			)
		);
		// phpcs:enable

		return array_merge( (array) $by_customer, (array) $by_email );
	}

	/**
	 * Order statuses that count as a purchase (with wc- prefix).
	 *
	 * @return string[]
	 */
	public function get_purchase_statuses() {
		/**
		 * Filter the order statuses that count as a purchase.
		 *
		 * @param string[] $statuses Status slugs without the wc- prefix.
		 */
		$statuses = apply_filters( 'advanced_reports_order_statuses', array( 'completed', 'processing', 'on-hold' ) );

		$statuses = array_map(
			static function ( $status ) {
				return 0 === strpos( $status, 'wc-' ) ? $status : 'wc-' . $status;
			},
			(array) $statuses
		);

		return array_values( array_unique( $statuses ) );
	}

	/**
	 * Summary of a user's persistent cart.
	 *
	 * @param int $user_id User ID.
	 * @return array|null { items: int, total: float } or null when empty.
	 */
	public function get_cart_summary( $user_id ) {
		$meta = get_user_meta( $user_id, '_woocommerce_persistent_cart_' . get_current_blog_id(), true );

		if ( empty( $meta['cart'] ) || ! is_array( $meta['cart'] ) ) {
			return null;
		}

		$items = 0;
		$total = 0.0;

		foreach ( $meta['cart'] as $item ) {
			$qty    = isset( $item['quantity'] ) ? (float) $item['quantity'] : 1;
			$items += (int) $qty;

			if ( isset( $item['line_total'] ) && '' !== $item['line_total'] ) {
				$total += (float) $item['line_total'];
			} elseif ( ! empty( $item['product_id'] ) && function_exists( 'wc_get_product' ) ) {
				$product_id = ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'];
				$product    = wc_get_product( $product_id );
				if ( $product ) {
					$total += (float) $product->get_price() * $qty;
				}
			}
		}

		return array(
			'items' => $items,
			'total' => $total,
		);
	}

	/**
	 * Best available phone number for a user.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	public function get_user_phone( $user_id ) {
		/**
		 * Filter the meta keys checked (in order) for a phone number.
		 *
		 * @param string[] $fields Meta keys.
		 */
		$fields = apply_filters(
			'advanced_reports_phone_meta_keys',
			array(
				'billing_phone',
				'digits_phone',
				'digits_phone_no',
				'phone',
				'mobile',
				'phone_number',
				'user_phone',
				'contact_phone',
			)
		);

		foreach ( $fields as $field ) {
			$phone = get_user_meta( $user_id, $field, true );
			if ( ! empty( $phone ) && is_string( $phone ) ) {
				return $phone;
			}
		}

		return '';
	}

	/**
	 * First / last name with display-name fallback.
	 *
	 * @param int    $user_id      User ID.
	 * @param string $display_name Display name fallback.
	 * @return array
	 */
	public function get_user_names( $user_id, $display_name ) {
		$first = get_user_meta( $user_id, 'first_name', true );
		$last  = get_user_meta( $user_id, 'last_name', true );

		if ( '' === $first && '' === $last ) {
			$first = $display_name;
		}

		return array( $first, $last );
	}

	/**
	 * Delete every cached segment.
	 */
	public function clear_cache() {
		global $wpdb;

		// Segment cache keys include the configurable at-risk window, so
		// clear by prefix instead of listing keys.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . self::CACHE_PREFIX ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::CACHE_PREFIX ) . '%'
			)
		);

		wp_cache_delete( 'alloptions', 'options' );
	}

	/**
	 * Cache lifetime in seconds.
	 *
	 * @return int
	 */
	private function cache_ttl() {
		/**
		 * Filter the segment cache lifetime.
		 *
		 * @param int $ttl Seconds.
		 */
		return (int) apply_filters( 'advanced_reports_cache_ttl', 15 * MINUTE_IN_SECONDS );
	}

	/**
	 * Whether WooCommerce is actively using the HPOS tables.
	 *
	 * @return bool
	 */
	private function hpos_is_authoritative() {
		return class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * Whether the HPOS table exists at all.
	 *
	 * @return bool
	 */
	private function hpos_table_exists() {
		static $exists = null;

		if ( null === $exists ) {
			global $wpdb;
			$table  = $wpdb->prefix . 'wc_orders';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time SHOW TABLES capability check, memoized in a static.
			$exists = (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		}

		return $exists;
	}
}
