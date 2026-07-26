<?php
/**
 * CSV export.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Streams segment users as a CSV file.
 */
class Advanced_Reports_Export {

	/**
	 * Segments service.
	 *
	 * @var Advanced_Reports_Segments
	 */
	private $segments;

	/**
	 * Constructor.
	 *
	 * @param Advanced_Reports_Segments $segments Segments service.
	 */
	public function __construct( Advanced_Reports_Segments $segments ) {
		$this->segments = $segments;
	}

	/**
	 * Handle the export request (admin-post endpoint, runs before any output).
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_export' );

		$segment = isset( $_POST['segment'] ) ? sanitize_key( $_POST['segment'] ) : 'never';
		if ( ! $this->segments->is_valid_segment( $segment ) ) {
			$segment = 'never';
		}

		$search   = isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '';
		$reg_from = isset( $_POST['reg_from'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_from'] ) ) : '';
		$reg_to   = isset( $_POST['reg_to'] ) ? sanitize_text_field( wp_unslash( $_POST['reg_to'] ) ) : '';
		$context  = array(
			'bought'     => isset( $_POST['bought'] ) ? absint( $_POST['bought'] ) : 0,
			'not_bought' => isset( $_POST['not_bought'] ) ? absint( $_POST['not_bought'] ) : 0,
		);

		$followup = isset( $_POST['followup'] ) ? sanitize_key( $_POST['followup'] ) : '';
		if ( ! $this->segments->is_valid_followup_filter( $followup ) ) {
			$followup = '';
		}

		$this->stream( $segment, $search, $reg_from, $reg_to, $context, $followup );
	}

	/**
	 * Stream the CSV in batches to keep memory usage low.
	 *
	 * @param string $segment  Segment key.
	 * @param string $search   Search term.
	 * @param string $reg_from Registration date from (Y-m-d).
	 * @param string $reg_to   Registration date to (Y-m-d).
	 * @param array  $context  Extra segment parameters.
	 * @param string $followup Follow-up filter key.
	 */
	private function stream( $segment, $search, $reg_from, $reg_to, $context = array(), $followup = '' ) {
		$segment_map = $this->segments->get_segment_map( $segment, $context );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="advanced-reports-' . sanitize_key( $segment ) . '-' . gmdate( 'Y-m-d-His' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen

		// UTF-8 BOM so Excel renders non-Latin scripts correctly.
		fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		$headers = array(
			__( 'ID', 'smart-remarketing-for-woocommerce' ),
			__( 'First name', 'smart-remarketing-for-woocommerce' ),
			__( 'Last name', 'smart-remarketing-for-woocommerce' ),
			__( 'E-mail', 'smart-remarketing-for-woocommerce' ),
			__( 'Phone', 'smart-remarketing-for-woocommerce' ),
			__( 'Registered', 'smart-remarketing-for-woocommerce' ),
			__( 'Last login', 'smart-remarketing-for-woocommerce' ),
			__( 'Follow-up status', 'smart-remarketing-for-woocommerce' ),
			__( 'Note', 'smart-remarketing-for-woocommerce' ),
			__( 'Next follow-up', 'smart-remarketing-for-woocommerce' ),
		);

		if ( 'abandoned' === $segment ) {
			$headers[] = __( 'Cart items', 'smart-remarketing-for-woocommerce' );
			$headers[] = __( 'Cart total', 'smart-remarketing-for-woocommerce' );
		} elseif ( in_array( $segment, array( 'one_time', 'at_risk' ), true ) ) {
			$headers[] = __( 'Last order (GMT)', 'smart-remarketing-for-woocommerce' );
		}

		fputcsv( $output, $headers );

		$batch  = 500;
		$offset = 0;

		do {
			if ( '' !== $followup ) {
				$args = array(
					'role__not_in' => $this->segments->excluded_roles(),
					'meta_query'   => $this->segments->get_followup_meta_query( $followup ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				);
			} else {
				$args = $this->segments->get_user_query_args( $segment, $context );
			}
			$args['number']      = $batch;
			$args['offset']      = $offset;
			$args['orderby']     = 'registered';
			$args['order']       = 'DESC';
			$args['count_total'] = false;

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

			$users = get_users( $args );

			if ( empty( $users ) ) {
				break;
			}

			update_meta_cache( 'user', wp_list_pluck( $users, 'ID' ) );

			foreach ( $users as $user ) {
				list( $first, $last ) = $this->segments->get_user_names( $user->ID, $user->display_name );

				$last_login = get_user_meta( $user->ID, '_advanced_reports_last_login', true );

				$row = array(
					$user->ID,
					$first,
					$last,
					$user->user_email,
					$this->segments->get_user_phone( $user->ID ),
					$user->user_registered,
					$last_login ? gmdate( 'Y-m-d H:i:s', (int) $last_login ) : '',
					get_user_meta( $user->ID, '_advanced_reports_status', true ),
					get_user_meta( $user->ID, '_advanced_reports_note', true ),
					get_user_meta( $user->ID, '_advanced_reports_followup_date', true ),
				);

				if ( 'abandoned' === $segment ) {
					$cart  = $this->segments->get_cart_summary( $user->ID );
					$row[] = $cart ? $cart['items'] : 0;
					$row[] = $cart ? $cart['total'] : 0;
				} elseif ( in_array( $segment, array( 'one_time', 'at_risk' ), true ) ) {
					$row[] = isset( $segment_map[ $user->ID ] ) ? $segment_map[ $user->ID ] : '';
				}

				fputcsv( $output, array_map( array( $this, 'sanitize_csv_field' ), $row ) );
			}

			$offset += $batch;
		} while ( count( $users ) === $batch );

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Export the RFM analysis as CSV (admin-post endpoint).
	 */
	public function handle_rfm() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_export' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$rfm_args = array(
			'search'     => isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '',
			'label'      => isset( $_POST['rfm_label'] ) ? sanitize_key( $_POST['rfm_label'] ) : '',
			'min_orders' => isset( $_POST['min_orders'] ) ? absint( $_POST['min_orders'] ) : 0,
			'orderby'    => isset( $_POST['orderby'] ) ? sanitize_key( $_POST['orderby'] ) : 'total',
			'date_from'  => isset( $_POST['rfm_from'] ) ? sanitize_text_field( wp_unslash( $_POST['rfm_from'] ) ) : '',
			'date_to'    => isset( $_POST['rfm_to'] ) ? sanitize_text_field( wp_unslash( $_POST['rfm_to'] ) ) : '',
		);
		// phpcs:enable

		$rows = $this->segments->get_rfm_rows( $rfm_args );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="advanced-reports-rfm-' . gmdate( 'Y-m-d-His' ) . '.csv"' );

		$output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		fputcsv(
			$output,
			array(
				__( 'ID', 'smart-remarketing-for-woocommerce' ),
				__( 'Name', 'smart-remarketing-for-woocommerce' ),
				__( 'E-mail', 'smart-remarketing-for-woocommerce' ),
				__( 'Last order (GMT)', 'smart-remarketing-for-woocommerce' ),
				__( 'Orders', 'smart-remarketing-for-woocommerce' ),
				__( 'Total spent', 'smart-remarketing-for-woocommerce' ),
				__( 'RFM segment', 'smart-remarketing-for-woocommerce' ),
			)
		);

		// Resolve user names/e-mails in chunks to keep memory flat.
		foreach ( array_chunk( $rows, 200 ) as $chunk ) {
			$users = array();
			foreach ( get_users( array( 'include' => wp_list_pluck( $chunk, 'user_id' ) ) ) as $user ) {
				$users[ $user->ID ] = $user;
			}

			foreach ( $chunk as $row ) {
				$user = isset( $users[ $row->user_id ] ) ? $users[ $row->user_id ] : null;
				if ( ! $user ) {
					continue;
				}

				fputcsv(
					$output,
					array_map(
						array( $this, 'sanitize_csv_field' ),
						array(
							$row->user_id,
							$user->display_name,
							$user->user_email,
							$row->last_order,
							$row->orders,
							$row->total,
							$row->label,
						)
					)
				);
			}
		}

		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Protect against CSV injection (formula execution in spreadsheet apps).
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	private function sanitize_csv_field( $value ) {
		$value = (string) $value;

		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}

		return $value;
	}
}
