<?php
/**
 * Logs tab template — background event log with filters.
 *
 * $logs is prepared by Advanced_Reports_Page::render_logs_tab().
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the including controller method, not globals; the short ar_ prefix avoids collisions.
?>

<div class="wrap advanced-reports-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ); ?></h1>

	<?php Advanced_Reports_Page::render_tabs( 'logs' ); ?>

	<?php if ( $logs['cleared'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Log cleared.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<div class="advanced-reports-header">
		<p class="description"><?php esc_html_e( 'What the plugin does in the background: campaign sends, automation runs and order notifications. Failures always show up here — check this tab first when a message does not arrive.', 'smart-remarketing-for-woocommerce' ); ?></p>
		<?php if ( ! $logs['debug_on'] ) : ?>
			<p class="description"><?php esc_html_e( 'Tip: enable debug mode in the Settings tab to also record successful sends and skipped runs.', 'smart-remarketing-for-woocommerce' ); ?></p>
		<?php endif; ?>
	</div>

	<div class="advanced-reports-actions">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="actions-search">
			<input type="hidden" name="page" value="advanced-reports">
			<input type="hidden" name="tab" value="logs">

			<label class="screen-reader-text" for="ar-log-search"><?php esc_html_e( 'Search log entries', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="search" id="ar-log-search" name="s" value="<?php echo esc_attr( $logs['search'] ); ?>"
				placeholder="<?php esc_attr_e( 'Search log entries…', 'smart-remarketing-for-woocommerce' ); ?>">

			<label class="screen-reader-text" for="ar-log-type"><?php esc_html_e( 'Entry type', 'smart-remarketing-for-woocommerce' ); ?></label>
			<select id="ar-log-type" name="log_type">
				<option value=""><?php esc_html_e( 'All types', 'smart-remarketing-for-woocommerce' ); ?></option>
				<?php foreach ( $logs['types'] as $ar_type_key => $ar_type_label ) : ?>
					<option value="<?php echo esc_attr( $ar_type_key ); ?>" <?php selected( $logs['type'], $ar_type_key ); ?>>
						<?php echo esc_html( $ar_type_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<label class="screen-reader-text" for="ar-log-status"><?php esc_html_e( 'Entry status', 'smart-remarketing-for-woocommerce' ); ?></label>
			<select id="ar-log-status" name="log_status">
				<option value=""><?php esc_html_e( 'All statuses', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="ok" <?php selected( $logs['status'], 'ok' ); ?>><?php esc_html_e( 'Success', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="error" <?php selected( $logs['status'], 'error' ); ?>><?php esc_html_e( 'Error', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="debug" <?php selected( $logs['status'], 'debug' ); ?>><?php esc_html_e( 'Debug', 'smart-remarketing-for-woocommerce' ); ?></option>
			</select>

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'smart-remarketing-for-woocommerce' ); ?></button>
		</form>

		<div class="actions-buttons">
			<?php if ( $logs['total'] > 0 ) : ?>
				<a href="<?php echo esc_url( $logs['clear_url'] ); ?>" class="button button-link-delete">
					<?php esc_html_e( 'Clear log', 'smart-remarketing-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $logs['rows'] ) ) : ?>
		<div class="advanced-reports-table-container">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col" class="manage-column" style="width:160px;"><?php esc_html_e( 'Time', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column" style="width:140px;"><?php esc_html_e( 'Type', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column" style="width:90px;"><?php esc_html_e( 'Status', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column" style="width:150px;"><?php esc_html_e( 'Context', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Details', 'smart-remarketing-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $logs['rows'] as $ar_log ) : ?>
						<tr>
							<td>
								<?php
								echo esc_html(
									date_i18n(
										get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
										strtotime( get_date_from_gmt( $ar_log->created_at ) )
									)
								);
								?>
							</td>
							<td><?php echo esc_html( isset( $logs['types'][ $ar_log->type ] ) ? $logs['types'][ $ar_log->type ] : $ar_log->type ); ?></td>
							<td>
								<?php if ( 'error' === $ar_log->status ) : ?>
									<span class="ar-badge ar-badge-error"><?php esc_html_e( 'Error', 'smart-remarketing-for-woocommerce' ); ?></span>
								<?php elseif ( 'debug' === $ar_log->status ) : ?>
									<span class="ar-badge ar-badge-pending"><?php esc_html_e( 'Debug', 'smart-remarketing-for-woocommerce' ); ?></span>
								<?php else : ?>
									<span class="ar-badge ar-badge-success"><?php esc_html_e( 'Success', 'smart-remarketing-for-woocommerce' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( '' !== (string) $ar_log->context ) : ?>
									<code><?php echo esc_html( $ar_log->context ); ?></code>
								<?php else : ?>
									<span class="no-data">&mdash;</span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $ar_log->message ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="advanced-reports-pagination">
			<p class="description"><?php esc_html_e( 'Entries older than 30 days are removed automatically.', 'smart-remarketing-for-woocommerce' ); ?></p>

			<?php if ( $logs['total_pages'] > 1 ) : ?>
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $logs['paged'],
								'total'     => $logs['total_pages'],
								'prev_text' => __( '&laquo; Previous', 'smart-remarketing-for-woocommerce' ),
								'next_text' => __( 'Next &raquo;', 'smart-remarketing-for-woocommerce' ),
							)
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<div class="advanced-reports-empty">
			<div class="empty-state">
				<span class="dashicons dashicons-list-view"></span>
				<h3><?php esc_html_e( 'No log entries yet', 'smart-remarketing-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Background activity will appear here as soon as campaigns, automation rules or notifications run.', 'smart-remarketing-for-woocommerce' ); ?></p>
			</div>
		</div>
	<?php endif; ?>
</div>
