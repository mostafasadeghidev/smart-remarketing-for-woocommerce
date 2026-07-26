<?php
/**
 * Background event log: campaign sends, automation runs, order notifications.
 *
 * Failures are always recorded; verbose entries (successful sends, skipped
 * runs) only when debug mode is enabled in the settings. Old entries are
 * purged daily.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes and reads the event log table.
 */
class Advanced_Reports_Logger {

	/**
	 * Log table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'advanced_reports_logs';
	}

	/**
	 * Whether verbose debug logging is enabled in the settings.
	 *
	 * @return bool
	 */
	public static function debug_enabled() {
		return 1 === (int) Advanced_Reports_Settings::get( 'debug_mode' );
	}

	/**
	 * Write one log entry.
	 *
	 * @param string $type    Entry type: campaign / automation / notification / system.
	 * @param string $status  ok / error / debug.
	 * @param string $message Human-readable details.
	 * @param string $context Short context label (campaign ID, rule name, order number).
	 */
	public static function log( $type, $status, $message, $context = '' ) {
		global $wpdb;

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			self::table(),
			array(
				'created_at' => current_time( 'mysql', true ),
				'type'       => substr( sanitize_key( $type ), 0, 32 ),
				'status'     => substr( sanitize_key( $status ), 0, 20 ),
				'context'    => mb_substr( sanitize_text_field( (string) $context ), 0, 190 ),
				'message'    => sanitize_textarea_field( (string) $message ),
			),
			array( '%s', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Write a verbose entry, only when debug mode is on.
	 *
	 * @param string $type    Entry type.
	 * @param string $message Details.
	 * @param string $context Context label.
	 */
	public static function debug( $type, $message, $context = '' ) {
		if ( self::debug_enabled() ) {
			self::log( $type, 'debug', $message, $context );
		}
	}

	/**
	 * Read log entries with filters and pagination.
	 *
	 * @param array $args type, status, search, paged, per_page.
	 * @return array { rows: object[], total: int }
	 */
	public static function get_logs( $args = array() ) {
		global $wpdb;

		$type   = isset( $args['type'] ) ? sanitize_key( $args['type'] ) : '';
		$status = isset( $args['status'] ) ? sanitize_key( $args['status'] ) : '';
		$search = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$paged  = isset( $args['paged'] ) ? max( 1, (int) $args['paged'] ) : 1;
		$per    = isset( $args['per_page'] ) ? max( 1, (int) $args['per_page'] ) : 30;

		$table = self::table();
		$where = array();
		$vals  = array();

		if ( '' !== $type ) {
			$where[] = 'type = %s';
			$vals[]  = $type;
		}
		if ( '' !== $status ) {
			$where[] = 'status = %s';
			$vals[]  = $status;
		}
		if ( '' !== $search ) {
			$where[] = '(message LIKE %s OR context LIKE %s)';
			$like    = '%' . $wpdb->esc_like( $search ) . '%';
			$vals[]  = $like;
			$vals[]  = $like;
		}

		$where_sql = $where ? ' WHERE ' . implode( ' AND ', $where ) : '';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$total = $vals
			? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table}{$where_sql}", $vals ) )
			: (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );

		$vals[] = $per;
		$vals[] = ( $paged - 1 ) * $per;

		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table}{$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", $vals )
		);
		// phpcs:enable

		return array(
			'rows'  => is_array( $rows ) ? $rows : array(),
			'total' => $total,
		);
	}

	/**
	 * Daily cleanup: drop old entries and cap the table size.
	 */
	public static function purge() {
		global $wpdb;

		$table = self::table();

		/**
		 * Filter how many days log entries are kept.
		 *
		 * @param int $days Retention in days.
		 */
		$days   = max( 1, (int) apply_filters( 'advanced_reports_log_retention_days', 30 ) );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );

		// Hard cap as a safety net against runaway growth between purges.
		$max   = max( 1000, (int) apply_filters( 'advanced_reports_log_max_rows', 20000 ) );
		$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
		if ( $count > $max ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} ORDER BY id ASC LIMIT %d", $count - $max ) );
		}
		// phpcs:enable
	}

	/**
	 * Remove every log entry (Clear log button).
	 */
	public static function clear_all() {
		global $wpdb;
		$table = self::table();
		$wpdb->query( "DELETE FROM {$table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the plugin's own log table.
	}

	/**
	 * Translated labels for entry types.
	 *
	 * @return array
	 */
	public static function get_type_labels() {
		return array(
			'campaign'     => __( 'Campaign sending', 'smart-remarketing-for-woocommerce' ),
			'automation'   => __( 'Automation', 'smart-remarketing-for-woocommerce' ),
			'notification' => __( 'Order notification', 'smart-remarketing-for-woocommerce' ),
			'system'       => __( 'System', 'smart-remarketing-for-woocommerce' ),
		);
	}
}
