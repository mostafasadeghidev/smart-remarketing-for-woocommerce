<?php
/**
 * RFM analysis tab template.
 *
 * $rfm (filters/pagination), $rfm_rows and $rfm_users are prepared by
 * Advanced_Reports_Page::render_rfm_tab().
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

	<?php Advanced_Reports_Page::render_tabs( 'rfm' ); ?>

	<div class="advanced-reports-header">
		<p class="description"><?php esc_html_e( 'Top customers by total spend (paid orders).', 'smart-remarketing-for-woocommerce' ); ?></p>
	</div>

	<div class="advanced-reports-actions">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="actions-search">
			<input type="hidden" name="page" value="advanced-reports">
			<input type="hidden" name="tab" value="rfm">

			<label class="screen-reader-text" for="ar-rfm-search"><?php esc_html_e( 'Search users', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="search" id="ar-rfm-search" name="s" class="ar-live-search" data-target="#ar-rfm-table"
				value="<?php echo esc_attr( $rfm['search'] ); ?>"
				placeholder="<?php esc_attr_e( 'Search by name or e-mail…', 'smart-remarketing-for-woocommerce' ); ?>">

			<label class="screen-reader-text" for="ar-rfm-label"><?php esc_html_e( 'RFM segment', 'smart-remarketing-for-woocommerce' ); ?></label>
			<select id="ar-rfm-label" name="rfm_label">
				<option value=""><?php esc_html_e( 'All RFM segments', 'smart-remarketing-for-woocommerce' ); ?></option>
				<?php foreach ( $rfm['labels'] as $ar_label_key => $ar_label_name ) : ?>
					<option value="<?php echo esc_attr( $ar_label_key ); ?>" <?php selected( $rfm['label'], $ar_label_key ); ?>>
						<?php echo esc_html( $ar_label_name ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<label class="screen-reader-text" for="ar-rfm-min-orders"><?php esc_html_e( 'Minimum orders', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="number" id="ar-rfm-min-orders" name="min_orders" min="0" class="small-text"
				value="<?php echo esc_attr( $rfm['min_orders'] ? $rfm['min_orders'] : '' ); ?>"
				placeholder="<?php esc_attr_e( 'Minimum orders', 'smart-remarketing-for-woocommerce' ); ?>"
				title="<?php esc_attr_e( 'Minimum orders', 'smart-remarketing-for-woocommerce' ); ?>">

			<label class="screen-reader-text" for="ar-rfm-orderby"><?php esc_html_e( 'Sort by', 'smart-remarketing-for-woocommerce' ); ?></label>
			<select id="ar-rfm-orderby" name="orderby">
				<option value="total" <?php selected( $rfm['orderby'], 'total' ); ?>><?php esc_html_e( 'Highest spend', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="orders" <?php selected( $rfm['orderby'], 'orders' ); ?>><?php esc_html_e( 'Most orders', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="last_order" <?php selected( $rfm['orderby'], 'last_order' ); ?>><?php esc_html_e( 'Most recent', 'smart-remarketing-for-woocommerce' ); ?></option>
			</select>

			<label class="screen-reader-text" for="ar-rfm-from"><?php esc_html_e( 'Last order from', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="date" id="ar-rfm-from" name="rfm_from" value="<?php echo esc_attr( $rfm['date_from'] ); ?>"
				title="<?php esc_attr_e( 'Last order from', 'smart-remarketing-for-woocommerce' ); ?>">

			<label class="screen-reader-text" for="ar-rfm-to"><?php esc_html_e( 'Last order until', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="date" id="ar-rfm-to" name="rfm_to" value="<?php echo esc_attr( $rfm['date_to'] ); ?>"
				title="<?php esc_attr_e( 'Last order until', 'smart-remarketing-for-woocommerce' ); ?>">

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'smart-remarketing-for-woocommerce' ); ?></button>

			<?php if ( '' !== $rfm['search'] || '' !== $rfm['label'] || $rfm['min_orders'] > 0 || 'total' !== $rfm['orderby'] || '' !== $rfm['date_from'] || '' !== $rfm['date_to'] ) : ?>
				<a href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'tab' => 'rfm' ) ) ); ?>" class="button button-link">
					<?php esc_html_e( 'Reset filters', 'smart-remarketing-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
		</form>

		<div class="actions-buttons">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="advanced_reports_export_rfm">
				<input type="hidden" name="s" value="<?php echo esc_attr( $rfm['search'] ); ?>">
				<input type="hidden" name="rfm_label" value="<?php echo esc_attr( $rfm['label'] ); ?>">
				<input type="hidden" name="min_orders" value="<?php echo esc_attr( $rfm['min_orders'] ); ?>">
				<input type="hidden" name="orderby" value="<?php echo esc_attr( $rfm['orderby'] ); ?>">
				<input type="hidden" name="rfm_from" value="<?php echo esc_attr( $rfm['date_from'] ); ?>">
				<input type="hidden" name="rfm_to" value="<?php echo esc_attr( $rfm['date_to'] ); ?>">
				<?php wp_nonce_field( 'advanced_reports_export' ); ?>
				<button type="submit" class="button">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Export CSV', 'smart-remarketing-for-woocommerce' ); ?>
				</button>
			</form>
		</div>
	</div>

	<?php if ( ! empty( $rfm_rows ) ) : ?>
		<div class="advanced-reports-table-container" id="ar-rfm-table">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Name', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'E-mail', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Last order', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Orders', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Total spent', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'RFM segment', 'smart-remarketing-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rfm_rows as $ar_row ) : ?>
						<?php
						$ar_user = isset( $rfm_users[ $ar_row->user_id ] ) ? $rfm_users[ $ar_row->user_id ] : null;
						if ( ! $ar_user ) {
							continue;
						}
						?>
						<tr>
							<td><strong><?php echo esc_html( $ar_user->display_name ); ?></strong></td>
							<td><a href="mailto:<?php echo esc_attr( $ar_user->user_email ); ?>"><?php echo esc_html( $ar_user->user_email ); ?></a></td>
							<td>
								<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( get_date_from_gmt( $ar_row->last_order ) ) ) ); ?>
								(<?php
								printf(
									/* translators: %s: human readable time difference. */
									esc_html__( '%s ago', 'smart-remarketing-for-woocommerce' ),
									esc_html( human_time_diff( strtotime( $ar_row->last_order . ' UTC' ) ) )
								);
								?>)
							</td>
							<td><?php echo esc_html( number_format_i18n( $ar_row->orders ) ); ?></td>
							<td>
								<?php
								if ( function_exists( 'wc_price' ) ) {
									echo wp_kses_post( wc_price( (float) $ar_row->total ) );
								} else {
									echo esc_html( number_format_i18n( (float) $ar_row->total, 2 ) );
								}
								?>
							</td>
							<td><span class="ar-badge ar-badge-success"><?php echo esc_html( $ar_row->label ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="advanced-reports-pagination">
			<p class="description">
				<?php
				printf(
					/* translators: 1: first row number, 2: last row number, 3: total rows. */
					esc_html__( 'Showing %1$s–%2$s of %3$s users', 'smart-remarketing-for-woocommerce' ),
					esc_html( number_format_i18n( ( $rfm['paged'] - 1 ) * 20 + 1 ) ),
					esc_html( number_format_i18n( min( $rfm['paged'] * 20, $rfm['total'] ) ) ),
					esc_html( number_format_i18n( $rfm['total'] ) )
				);
				?>
			</p>

			<?php if ( $rfm['total_pages'] > 1 ) : ?>
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $rfm['paged'],
								'total'     => $rfm['total_pages'],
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
				<span class="dashicons dashicons-chart-pie"></span>
				<h3><?php esc_html_e( 'No users found', 'smart-remarketing-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'RFM data requires WooCommerce analytics lookup tables and at least one paid order.', 'smart-remarketing-for-woocommerce' ); ?></p>
			</div>
		</div>
	<?php endif; ?>
</div>
