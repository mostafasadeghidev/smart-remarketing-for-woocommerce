<?php
/**
 * Campaign detail template: per-recipient list with retry.
 *
 * $campaign, $recipients, $recipient_users, $total, $total_pages, $paged,
 * $retry_url and $retried are prepared by Advanced_Reports_Page.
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

	<?php if ( $retried >= 0 ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: %s: number of recipients queued again. */
					esc_html__( '%s failed recipients were queued again and are being resent.', 'smart-remarketing-for-woocommerce' ),
					esc_html( number_format_i18n( $retried ) )
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<div class="advanced-reports-header">
		<h2 style="margin-top:0;"><?php echo esc_html( $campaign->name ); ?></h2>
		<p class="description">
			<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( get_date_from_gmt( $campaign->created_at ) ) ) ); ?>
			—
			<?php
			printf(
				/* translators: 1: sent count, 2: failed count, 3: converted count. */
				esc_html__( 'Sent: %1$s · Failed: %2$s · Conversions: %3$s', 'smart-remarketing-for-woocommerce' ),
				esc_html( number_format_i18n( $campaign->sent ) ),
				esc_html( number_format_i18n( $campaign->failed ) ),
				esc_html( number_format_i18n( $campaign->converted ) )
			);
			?>
		</p>
	</div>

	<?php if ( ! empty( $ab ) ) : ?>
		<div class="advanced-reports-header">
			<h3 style="margin-top:0;"><?php esc_html_e( 'A/B test results', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<table class="widefat striped" style="max-width:680px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Variant', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Sent', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Conversions', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Conversion rate', 'smart-remarketing-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array( 'A' => $ab['a'], 'B' => $ab['b'] ) as $ar_variant_key => $ar_variant ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $ar_variant_key ); ?></strong>
								— <?php echo esc_html( $ar_variant['name'] ); ?>
								<?php if ( $ab['winner'] === $ar_variant_key ) : ?>
									<span class="ar-badge ar-badge-success"><?php esc_html_e( 'Winner', 'smart-remarketing-for-woocommerce' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( $ar_variant['sent'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $ar_variant['converted'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $ar_variant['rate'] * 100, 1 ) ); ?>%</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php
				if ( 'significant' === $ab['verdict'] ) {
					printf(
						/* translators: %s: winning variant letter (A or B). */
						esc_html__( 'The difference is statistically reliable: variant %s is the winner.', 'smart-remarketing-for-woocommerce' ),
						'<strong>' . esc_html( $ab['winner'] ) . '</strong>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					);
				} elseif ( 'not_significant' === $ab['verdict'] ) {
					esc_html_e( 'No reliable difference yet — this gap could easily be pure chance.', 'smart-remarketing-for-woocommerce' );
				} else {
					esc_html_e( 'The sample is still too small for a reliable verdict — let both variants keep running.', 'smart-remarketing-for-woocommerce' );
				}
				?>
			</p>
		</div>
	<?php endif; ?>

	<div class="advanced-reports-actions">
		<div class="actions-buttons">
			<a href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'tab' => 'campaigns' ) ) ); ?>" class="button">
				&larr; <?php esc_html_e( 'Campaigns', 'smart-remarketing-for-woocommerce' ); ?>
			</a>

			<?php if ( (int) $campaign->failed > 0 ) : ?>
				<a href="<?php echo esc_url( $retry_url ); ?>" class="button button-primary">
					<span class="dashicons dashicons-update"></span>
					<?php esc_html_e( 'Retry failed recipients', 'smart-remarketing-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<div class="advanced-reports-table-container">
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Name', 'smart-remarketing-for-woocommerce' ); ?></th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Recipient', 'smart-remarketing-for-woocommerce' ); ?></th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Status', 'smart-remarketing-for-woocommerce' ); ?></th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Error', 'smart-remarketing-for-woocommerce' ); ?></th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Coupon', 'smart-remarketing-for-woocommerce' ); ?></th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Converted', 'smart-remarketing-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $recipients as $ar_row ) : ?>
					<?php $ar_user = isset( $recipient_users[ $ar_row->user_id ] ) ? $recipient_users[ $ar_row->user_id ] : null; ?>
					<tr>
						<td><strong><?php echo esc_html( $ar_user ? $ar_user->display_name : '#' . $ar_row->user_id ); ?></strong></td>
						<td><code><?php echo esc_html( '' !== $ar_row->recipient ? $ar_row->recipient : '—' ); ?></code></td>
						<td>
							<?php if ( 'sent' === $ar_row->status ) : ?>
								<span class="ar-badge ar-badge-success"><?php esc_html_e( 'Sent', 'smart-remarketing-for-woocommerce' ); ?></span>
							<?php elseif ( 'failed' === $ar_row->status ) : ?>
								<span class="ar-badge ar-badge-error"><?php esc_html_e( 'Failed', 'smart-remarketing-for-woocommerce' ); ?></span>
							<?php else : ?>
								<span class="ar-badge ar-badge-pending"><?php esc_html_e( 'Pending', 'smart-remarketing-for-woocommerce' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( '' !== (string) $ar_row->error ) : ?>
								<?php echo esc_html( $ar_row->error ); ?>
							<?php else : ?>
								<span class="no-data">&mdash;</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( '' !== (string) $ar_row->coupon_code ) : ?>
								<code><?php echo esc_html( $ar_row->coupon_code ); ?></code>
							<?php else : ?>
								<span class="no-data">&mdash;</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( $ar_row->converted ) : ?>
								<span class="ar-badge ar-badge-success">✓</span>
							<?php else : ?>
								<span class="no-data">&mdash;</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ( $total_pages > 1 ) : ?>
		<div class="advanced-reports-pagination">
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
		</div>
	<?php endif; ?>
</div>
