<?php
/**
 * Campaigns tab template.
 *
 * $campaigns and $segments are prepared by Advanced_Reports_Page.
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

	<?php Advanced_Reports_Page::render_tabs( 'campaigns' ); ?>

	<div class="advanced-reports-actions">
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="actions-search">
			<input type="hidden" name="page" value="advanced-reports">
			<input type="hidden" name="tab" value="campaigns">

			<label class="screen-reader-text" for="ar-campaign-search"><?php esc_html_e( 'Campaign', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="search" id="ar-campaign-search" name="s" class="ar-live-search" data-target="#ar-campaigns-table"
				value="<?php echo esc_attr( $search ); ?>"
				placeholder="<?php esc_attr_e( 'Search campaigns…', 'smart-remarketing-for-woocommerce' ); ?>">

			<label class="screen-reader-text" for="ar-campaign-channel"><?php esc_html_e( 'Channel', 'smart-remarketing-for-woocommerce' ); ?></label>
			<select id="ar-campaign-channel" name="channel">
				<option value=""><?php esc_html_e( 'All channels', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="email" <?php selected( $channel, 'email' ); ?>><?php esc_html_e( 'E-mail', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="sms" <?php selected( $channel, 'sms' ); ?>><?php esc_html_e( 'SMS', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="telegram" <?php selected( $channel, 'telegram' ); ?>><?php esc_html_e( 'Telegram', 'smart-remarketing-for-woocommerce' ); ?></option>
			</select>

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'smart-remarketing-for-woocommerce' ); ?></button>

			<?php if ( '' !== $search || '' !== $channel ) : ?>
				<a href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'tab' => 'campaigns' ) ) ); ?>" class="button button-link">
					<?php esc_html_e( 'Reset filters', 'smart-remarketing-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
		</form>
	</div>

	<?php if ( ! empty( $campaigns ) ) : ?>
		<div class="advanced-reports-table-container" id="ar-campaigns-table">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Campaign', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Date', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Channel', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Segment', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Recipients', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Sent', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Failed', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Pending', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Conversions', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Conversion rate', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Revenue', 'smart-remarketing-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $campaigns as $ar_campaign ) : ?>
						<?php
						$ar_pending = max( 0, (int) $ar_campaign->total - (int) $ar_campaign->sent - (int) $ar_campaign->failed );
						$ar_rate    = ( (int) $ar_campaign->sent > 0 )
							? round( ( (int) $ar_campaign->converted / (int) $ar_campaign->sent ) * 100, 1 )
							: 0;
						?>
						<tr>
							<td>
								<a href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'tab' => 'campaigns', 'view' => $ar_campaign->id ) ) ); ?>">
									<strong><?php echo esc_html( $ar_campaign->name ); ?></strong>
								</a>
							</td>
							<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( get_date_from_gmt( $ar_campaign->created_at ) ) ) ); ?></td>
							<td>
								<?php echo ( 'sms' === $ar_campaign->channel ) ? esc_html__( 'SMS', 'smart-remarketing-for-woocommerce' ) : esc_html__( 'E-mail', 'smart-remarketing-for-woocommerce' ); ?>
								<?php if ( $ar_campaign->coupon_enabled ) : ?>
									<span class="dashicons dashicons-tickets-alt" title="<?php esc_attr_e( 'With personal coupons', 'smart-remarketing-for-woocommerce' ); ?>"></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( isset( $segments[ $ar_campaign->segment ] ) ? $segments[ $ar_campaign->segment ] : $ar_campaign->segment ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $ar_campaign->total ) ); ?></td>
							<td><span class="ar-badge ar-badge-success"><?php echo esc_html( number_format_i18n( $ar_campaign->sent ) ); ?></span></td>
							<td>
								<?php if ( (int) $ar_campaign->failed > 0 ) : ?>
									<span class="ar-badge ar-badge-error"><?php echo esc_html( number_format_i18n( $ar_campaign->failed ) ); ?></span>
								<?php else : ?>
									0
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $ar_pending > 0 ) : ?>
									<span class="ar-badge ar-badge-pending"><?php echo esc_html( number_format_i18n( $ar_pending ) ); ?></span>
								<?php else : ?>
									0
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( $ar_campaign->converted ) ); ?></td>
							<td><strong><?php echo esc_html( $ar_rate ); ?>%</strong></td>
							<td>
								<?php
								if ( function_exists( 'wc_price' ) ) {
									echo wp_kses_post( wc_price( (float) $ar_campaign->revenue ) );
								} else {
									echo esc_html( number_format_i18n( (float) $ar_campaign->revenue, 2 ) );
								}
								?>
							</td>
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
					esc_html( number_format_i18n( ( $paged - 1 ) * 20 + 1 ) ),
					esc_html( number_format_i18n( min( $paged * 20, $total ) ) ),
					esc_html( number_format_i18n( $total ) )
				);
				?>
			</p>

			<?php if ( $total_pages > 1 ) : ?>
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post(
						paginate_links(
							array(
								'base'      => add_query_arg( 'paged', '%#%' ),
								'format'    => '',
								'current'   => $paged,
								'total'     => $total_pages,
								'prev_text' => __( '&laquo; Previous', 'smart-remarketing-for-woocommerce' ),
								'next_text' => __( 'Next &raquo;', 'smart-remarketing-for-woocommerce' ),
							)
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>

		<div class="advanced-reports-footer">
			<p class="description">
				<?php esc_html_e( 'A conversion is counted when a campaign recipient later places a paid order. Pending messages are sent automatically in the background.', 'smart-remarketing-for-woocommerce' ); ?>
			</p>
		</div>
	<?php else : ?>
		<div class="advanced-reports-empty">
			<div class="empty-state">
				<span class="dashicons dashicons-megaphone"></span>
				<h3><?php esc_html_e( 'No campaigns yet', 'smart-remarketing-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Create your first campaign from the Report tab: select users and click "Send message".', 'smart-remarketing-for-woocommerce' ); ?></p>
			</div>
		</div>
	<?php endif; ?>
</div>
