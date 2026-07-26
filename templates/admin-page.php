<?php
/**
 * Report tab template.
 *
 * The $report array is prepared by Advanced_Reports_Page::render_report_tab().
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the including controller method, not globals; the short ar_ prefix avoids collisions.

$ar_segments_obj = $report['segments_obj'];
$ar_messaging    = $report['messaging'];
?>

<div class="wrap advanced-reports-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ); ?></h1>

	<?php Advanced_Reports_Page::render_tabs( 'report' ); ?>

	<?php if ( $report['notice']['created'] ) : ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php esc_html_e( 'Campaign created. Messages are being sent in the background.', 'smart-remarketing-for-woocommerce' ); ?>
				<a href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'tab' => 'campaigns' ) ) ); ?>"><?php esc_html_e( 'View campaigns', 'smart-remarketing-for-woocommerce' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

	<?php if ( $report['notice']['error'] ) : ?>
		<div class="notice notice-error is-dismissible">
			<p>
				<?php
				$ar_errors = array(
					'no_message'    => __( 'Please write a message before creating a campaign.', 'smart-remarketing-for-woocommerce' ),
					'no_provider'   => __( 'No SMS provider is configured. Configure one in the Settings tab first.', 'smart-remarketing-for-woocommerce' ),
					'no_users'      => __( 'Please select at least one user first.', 'smart-remarketing-for-woocommerce' ),
					'create_failed' => __( 'The campaign could not be created. Please try again.', 'smart-remarketing-for-woocommerce' ),
				);
				$ar_error_key = $report['notice']['error'];
				echo esc_html( isset( $ar_errors[ $ar_error_key ] ) ? $ar_errors[ $ar_error_key ] : $ar_error_key );
				?>
			</p>
		</div>
	<?php endif; ?>

	<ul class="subsubsub advanced-reports-segments">
		<?php
		$ar_seg_index = 0;
		$ar_seg_count = count( $report['segments'] );
		foreach ( $report['segments'] as $ar_seg_key => $ar_seg_label ) :
			$ar_seg_index++;
			?>
			<li>
				<a href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'segment' => $ar_seg_key ) ) ); ?>"
					class="<?php echo esc_attr( $report['segment'] === $ar_seg_key ? 'current' : '' ); ?>">
					<?php echo esc_html( $ar_seg_label ); ?>
					<span class="count">(<?php echo esc_html( number_format_i18n( $report['counts'][ $ar_seg_key ] ) ); ?>)</span>
				</a>
				<?php echo esc_html( $ar_seg_index < $ar_seg_count ? ' |' : '' ); ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<div class="clear"></div>

	<?php if ( 'all' === $report['segment'] ) : ?>
		<div class="advanced-reports-header">
			<p class="description"><?php esc_html_e( 'Every registered member of the site, excluding the roles hidden in the settings — ideal for store-wide announcements and discount campaigns. Unsubscribed users are skipped automatically, and buyers are marked with a badge.', 'smart-remarketing-for-woocommerce' ); ?></p>
		</div>
	<?php endif; ?>

	<div class="advanced-reports-actions">
		<div class="actions-buttons">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="advanced_reports_export">
				<input type="hidden" name="segment" value="<?php echo esc_attr( $report['segment'] ); ?>">
				<input type="hidden" name="s" value="<?php echo esc_attr( $report['search'] ); ?>">
				<input type="hidden" name="reg_from" value="<?php echo esc_attr( $report['reg_from'] ); ?>">
				<input type="hidden" name="reg_to" value="<?php echo esc_attr( $report['reg_to'] ); ?>">
				<input type="hidden" name="bought" value="<?php echo esc_attr( $report['context']['bought'] ); ?>">
				<input type="hidden" name="not_bought" value="<?php echo esc_attr( $report['context']['not_bought'] ); ?>">
				<input type="hidden" name="followup" value="<?php echo esc_attr( $report['followup'] ); ?>">
				<?php wp_nonce_field( 'advanced_reports_export' ); ?>
				<button type="submit" class="button" id="export-csv">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Export CSV', 'smart-remarketing-for-woocommerce' ); ?>
				</button>
			</form>

			<button type="button" class="button button-primary" id="toggle-compose">
				<span class="dashicons dashicons-email-alt"></span>
				<?php esc_html_e( 'Send message', 'smart-remarketing-for-woocommerce' ); ?>
			</button>

			<a href="<?php echo esc_url( $report['refresh_url'] ); ?>" id="refresh-data" class="button">
				<span class="dashicons dashicons-update"></span>
				<?php esc_html_e( 'Refresh', 'smart-remarketing-for-woocommerce' ); ?>
			</a>
		</div>

		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="actions-search">
			<input type="hidden" name="page" value="advanced-reports">
			<input type="hidden" name="segment" value="<?php echo esc_attr( $report['segment'] ); ?>">

			<?php if ( 'product' === $report['segment'] ) : ?>
				<label class="screen-reader-text" for="ar-bought"><?php esc_html_e( 'Bought product ID', 'smart-remarketing-for-woocommerce' ); ?></label>
				<input type="number" id="ar-bought" name="bought" min="0" class="small-text"
					value="<?php echo esc_attr( $report['context']['bought'] ? $report['context']['bought'] : '' ); ?>"
					placeholder="<?php esc_attr_e( 'Bought product ID', 'smart-remarketing-for-woocommerce' ); ?>"
					title="<?php esc_attr_e( 'Bought product ID', 'smart-remarketing-for-woocommerce' ); ?>">

				<label class="screen-reader-text" for="ar-not-bought"><?php esc_html_e( 'Exclude product ID', 'smart-remarketing-for-woocommerce' ); ?></label>
				<input type="number" id="ar-not-bought" name="not_bought" min="0" class="small-text"
					value="<?php echo esc_attr( $report['context']['not_bought'] ? $report['context']['not_bought'] : '' ); ?>"
					placeholder="<?php esc_attr_e( 'Exclude product ID', 'smart-remarketing-for-woocommerce' ); ?>"
					title="<?php esc_attr_e( 'Exclude product ID', 'smart-remarketing-for-woocommerce' ); ?>">
			<?php endif; ?>

			<label class="screen-reader-text" for="ar-followup-filter"><?php esc_html_e( 'Filter by follow-up', 'smart-remarketing-for-woocommerce' ); ?></label>
			<select id="ar-followup-filter" name="followup">
				<option value="" <?php selected( $report['followup'], '' ); ?>><?php esc_html_e( 'All users', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="contacted" <?php selected( $report['followup'], 'contacted' ); ?>><?php esc_html_e( 'Contacted', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="responded" <?php selected( $report['followup'], 'responded' ); ?>><?php esc_html_e( 'Responded', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="no_answer" <?php selected( $report['followup'], 'no_answer' ); ?>><?php esc_html_e( 'No answer', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="any" <?php selected( $report['followup'], 'any' ); ?>><?php esc_html_e( 'All follow-ups', 'smart-remarketing-for-woocommerce' ); ?></option>
				<option value="due" <?php selected( $report['followup'], 'due' ); ?>><?php esc_html_e( 'Due today', 'smart-remarketing-for-woocommerce' ); ?></option>
			</select>

			<label class="screen-reader-text" for="ar-search"><?php esc_html_e( 'Search users', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="search" id="ar-search" name="s" class="ar-live-search" data-target="#ar-report-table"
				value="<?php echo esc_attr( $report['search'] ); ?>"
				placeholder="<?php esc_attr_e( 'Search by name or e-mail…', 'smart-remarketing-for-woocommerce' ); ?>">

			<label class="screen-reader-text" for="ar-reg-from"><?php esc_html_e( 'Registered from', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="date" id="ar-reg-from" name="reg_from" value="<?php echo esc_attr( $report['reg_from'] ); ?>"
				title="<?php esc_attr_e( 'Registered from', 'smart-remarketing-for-woocommerce' ); ?>">

			<label class="screen-reader-text" for="ar-reg-to"><?php esc_html_e( 'Registered until', 'smart-remarketing-for-woocommerce' ); ?></label>
			<input type="date" id="ar-reg-to" name="reg_to" value="<?php echo esc_attr( $report['reg_to'] ); ?>"
				title="<?php esc_attr_e( 'Registered until', 'smart-remarketing-for-woocommerce' ); ?>">

			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'smart-remarketing-for-woocommerce' ); ?></button>

			<?php if ( '' !== $report['search'] || '' !== $report['reg_from'] || '' !== $report['reg_to'] || '' !== $report['followup'] ) : ?>
				<a href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'segment' => $report['segment'] ) ) ); ?>" class="button button-link">
					<?php esc_html_e( 'Reset filters', 'smart-remarketing-for-woocommerce' ); ?>
				</a>
			<?php endif; ?>
		</form>
	</div>

	<?php if ( '' !== $report['followup'] ) : ?>
		<div class="notice notice-info inline">
			<p><?php esc_html_e( 'Follow-up filter active — showing matching users from all segments.', 'smart-remarketing-for-woocommerce' ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="advanced-reports-campaign-form">
		<input type="hidden" name="action" value="advanced_reports_campaign">
		<input type="hidden" name="segment" value="<?php echo esc_attr( $report['segment'] ); ?>">
		<input type="hidden" name="s" value="<?php echo esc_attr( $report['search'] ); ?>">
		<input type="hidden" name="reg_from" value="<?php echo esc_attr( $report['reg_from'] ); ?>">
		<input type="hidden" name="reg_to" value="<?php echo esc_attr( $report['reg_to'] ); ?>">
		<input type="hidden" name="bought" value="<?php echo esc_attr( $report['context']['bought'] ); ?>">
		<input type="hidden" name="not_bought" value="<?php echo esc_attr( $report['context']['not_bought'] ); ?>">
		<input type="hidden" name="followup" value="<?php echo esc_attr( $report['followup'] ); ?>">
		<?php wp_nonce_field( 'advanced_reports_campaign' ); ?>

		<div class="advanced-reports-compose" id="advanced-reports-compose" style="display:none;">
			<h2><?php esc_html_e( 'New campaign', 'smart-remarketing-for-woocommerce' ); ?></h2>

			<div class="compose-grid">
				<p>
					<label for="ar-name"><strong><?php esc_html_e( 'Campaign name', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
					<input type="text" id="ar-name" name="ar_name" class="regular-text"
						placeholder="<?php esc_attr_e( 'Optional — used in the Campaigns tab', 'smart-remarketing-for-woocommerce' ); ?>">
				</p>

				<p>
					<strong><?php esc_html_e( 'Channel', 'smart-remarketing-for-woocommerce' ); ?></strong><br>
					<label><input type="radio" name="ar_channel" value="email" checked> <?php esc_html_e( 'E-mail', 'smart-remarketing-for-woocommerce' ); ?></label>
					&nbsp;&nbsp;
					<label>
						<input type="radio" name="ar_channel" value="sms" <?php disabled( ! $report['sms_configured'] ); ?>>
						<?php esc_html_e( 'SMS', 'smart-remarketing-for-woocommerce' ); ?>
						<?php if ( ! $report['sms_configured'] ) : ?>
							<em>(<?php esc_html_e( 'configure a provider in Settings first', 'smart-remarketing-for-woocommerce' ); ?>)</em>
						<?php endif; ?>
					</label>
					&nbsp;&nbsp;
					<label>
						<input type="radio" name="ar_channel" value="telegram" <?php disabled( ! $report['telegram_configured'] ); ?>>
						<?php esc_html_e( 'Telegram', 'smart-remarketing-for-woocommerce' ); ?>
					</label>
				</p>

				<p>
					<label for="ar-schedule"><strong><?php esc_html_e( 'Schedule (optional)', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
					<input type="datetime-local" id="ar-schedule" name="ar_schedule">
					<span class="description"><?php esc_html_e( 'Leave empty to send immediately.', 'smart-remarketing-for-woocommerce' ); ?></span>
				</p>

				<p>
					<strong><?php esc_html_e( 'Recipients', 'smart-remarketing-for-woocommerce' ); ?></strong><br>
					<label><input type="radio" name="ar_scope" value="selected" checked> <?php esc_html_e( 'Selected users only', 'smart-remarketing-for-woocommerce' ); ?></label>
					&nbsp;&nbsp;
					<label><input type="radio" name="ar_scope" value="all"> <?php esc_html_e( 'Everyone in this segment (with current filters)', 'smart-remarketing-for-woocommerce' ); ?></label>
				</p>
			</div>

			<p class="ar-email-only">
				<label for="ar-subject"><strong><?php esc_html_e( 'E-mail subject', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
				<input type="text" id="ar-subject" name="ar_subject" class="large-text"
					value="<?php echo esc_attr( Advanced_Reports_Settings::get( 'email_subject' ) ); ?>">
			</p>

			<p>
				<label for="ar-message"><strong><?php esc_html_e( 'Message', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
				<textarea id="ar-message" name="ar_message" rows="5" class="large-text"
					data-email-template="<?php echo esc_attr( Advanced_Reports_Settings::get( 'email_body' ) ); ?>"
					data-sms-template="<?php echo esc_attr( Advanced_Reports_Settings::get( 'sms_template' ) ); ?>"><?php echo esc_textarea( Advanced_Reports_Settings::get( 'email_body' ) ); ?></textarea>
				<span class="description">
					<?php esc_html_e( 'Placeholders: {first_name}, {last_name}, {display_name}, {email}, {phone}, {site_name}, {coupon}', 'smart-remarketing-for-woocommerce' ); ?>
				</span>
			</p>

			<p>
				<label>
					<input type="checkbox" name="ar_ab" value="1" id="ar-ab-toggle">
					<?php esc_html_e( 'A/B test — send a second variant to half of the recipients', 'smart-remarketing-for-woocommerce' ); ?>
				</label>
			</p>

			<p id="ar-message-b-wrap" style="display:none;">
				<label for="ar-message-b"><strong><?php esc_html_e( 'Message (variant B)', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
				<textarea id="ar-message-b" name="ar_message_b" rows="5" class="large-text"></textarea>
			</p>

			<p>
				<label>
					<input type="checkbox" name="ar_coupon" value="1">
					<?php esc_html_e( 'Create a personal single-use coupon for every recipient (used by the {coupon} placeholder)', 'smart-remarketing-for-woocommerce' ); ?>
				</label>
			</p>

			<p>
				<button type="submit" class="button button-primary button-large">
					<span class="dashicons dashicons-megaphone"></span>
					<?php esc_html_e( 'Create campaign and start sending', 'smart-remarketing-for-woocommerce' ); ?>
				</button>
				<button type="button" class="button button-large" id="ar-test-send">
					<span class="dashicons dashicons-airplane"></span>
					<?php esc_html_e( 'Send a test to me', 'smart-remarketing-for-woocommerce' ); ?>
				</button>
			</p>
		</div>

		<?php if ( ! empty( $report['users'] ) ) : ?>

			<div class="advanced-reports-table-container" id="ar-report-table">
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column"><input type="checkbox" class="ar-select-all"></td>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Name', 'smart-remarketing-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'E-mail', 'smart-remarketing-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Phone', 'smart-remarketing-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Registered', 'smart-remarketing-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Last login', 'smart-remarketing-for-woocommerce' ); ?></th>
							<?php if ( 'abandoned' === $report['segment'] ) : ?>
								<th scope="col" class="manage-column"><?php esc_html_e( 'Cart', 'smart-remarketing-for-woocommerce' ); ?></th>
							<?php elseif ( in_array( $report['segment'], array( 'one_time', 'at_risk' ), true ) ) : ?>
								<th scope="col" class="manage-column"><?php esc_html_e( 'Last order', 'smart-remarketing-for-woocommerce' ); ?></th>
							<?php endif; ?>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Messages', 'smart-remarketing-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column column-followup"><?php esc_html_e( 'Follow-up', 'smart-remarketing-for-woocommerce' ); ?></th>
							<th scope="col" class="manage-column"><?php esc_html_e( 'Actions', 'smart-remarketing-for-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $report['users'] as $ar_user ) : ?>
							<?php
							list( $ar_first, $ar_last ) = $ar_segments_obj->get_user_names( $ar_user->ID, $ar_user->display_name );

							$ar_phone      = $ar_segments_obj->get_user_phone( $ar_user->ID );
							$ar_phone_e164 = $ar_messaging->normalize_phone( $ar_phone );
							$ar_edit_link     = get_edit_user_link( $ar_user->ID );
							$ar_last_login    = (int) get_user_meta( $ar_user->ID, '_advanced_reports_last_login', true );
							$ar_status        = get_user_meta( $ar_user->ID, '_advanced_reports_status', true );
							$ar_note          = get_user_meta( $ar_user->ID, '_advanced_reports_note', true );
							$ar_status_date   = (int) get_user_meta( $ar_user->ID, '_advanced_reports_status_date', true );
							$ar_followup_date = get_user_meta( $ar_user->ID, '_advanced_reports_followup_date', true );
							$ar_overdue       = ( '' !== $ar_followup_date && $ar_followup_date <= current_time( 'Y-m-d' ) );
							$ar_is_buyer      = ( ( '' !== $report['followup'] || 'all' === $report['segment'] ) && isset( $report['buyers'][ $ar_user->ID ] ) );
							?>
							<tr>
								<th scope="row" class="check-column">
									<input type="checkbox" name="user_ids[]" value="<?php echo esc_attr( $ar_user->ID ); ?>" class="ar-user-checkbox">
								</th>
								<td>
									<strong><?php echo esc_html( trim( $ar_first . ' ' . $ar_last ) ); ?></strong>
									<?php if ( $ar_is_buyer ) : ?>
										<span class="ar-badge ar-badge-success" title="<?php esc_attr_e( 'Purchased', 'smart-remarketing-for-woocommerce' ); ?>">✓ <?php esc_html_e( 'Purchased', 'smart-remarketing-for-woocommerce' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<a href="mailto:<?php echo esc_attr( $ar_user->user_email ); ?>"><?php echo esc_html( $ar_user->user_email ); ?></a>
								</td>
								<td>
									<?php if ( '' !== $ar_phone ) : ?>
										<a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $ar_phone ) ); ?>"><?php echo esc_html( $ar_phone ); ?></a>
										<?php if ( '' !== $ar_phone_e164 ) : ?>
											<a href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/\D/', '', $ar_phone_e164 ) ); ?>"
												target="_blank" rel="noopener noreferrer" class="ar-brand-icon ar-whatsapp"
												title="<?php esc_attr_e( 'Chat on WhatsApp', 'smart-remarketing-for-woocommerce' ); ?>">
												<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static brand SVG. ?>
												<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="12" fill="#25D366"/><path fill="#fff" d="M12 5.3a6.6 6.6 0 0 0-5.7 9.9l-.9 3.4 3.5-.9A6.6 6.6 0 1 0 12 5.3zm0 12a5.4 5.4 0 0 1-2.8-.8l-.2-.1-2 .5.5-2-.1-.2A5.4 5.4 0 1 1 12 17.3zm3-4c-.2-.1-1-.5-1.1-.6-.2-.1-.3-.1-.4.1l-.5.6c-.1.1-.2.1-.4 0a4.4 4.4 0 0 1-2.2-1.9c-.2-.3 0-.4.1-.5l.3-.4c.1-.1.1-.2.2-.3v-.3l-.5-1.2c-.1-.3-.3-.3-.4-.3h-.3c-.1 0-.3 0-.5.2-.2.2-.6.6-.6 1.5s.7 1.8.8 1.9c.1.1 1.3 2 3.1 2.8.4.2.8.3 1 .4.4.1.8.1 1.1.1.4-.1 1-.4 1.2-.9.1-.4.1-.8.1-.9-.1-.1-.2-.1-.4-.2z"/></svg>
											</a>
											<a href="<?php echo esc_url( 'https://t.me/+' . preg_replace( '/\D/', '', $ar_phone_e164 ) ); ?>"
												target="_blank" rel="noopener noreferrer" class="ar-brand-icon ar-telegram-link"
												title="<?php esc_attr_e( 'Chat on Telegram', 'smart-remarketing-for-woocommerce' ); ?>">
												<?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static brand SVG. ?>
												<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="12" fill="#2AABEE"/><path fill="#fff" d="M17.4 7.1l-1.9 9.1c-.1.6-.5.8-1 .5l-2.9-2.2-1.4 1.4c-.2.2-.3.3-.6.3l.2-3 5.4-4.9c.2-.2-.1-.3-.4-.1l-6.6 4.2-2.9-.9c-.6-.2-.6-.6.1-.9l11.2-4.3c.5-.2 1 .1.8.8z"/></svg>
											</a>
										<?php endif; ?>
									<?php else : ?>
										<span class="no-data"><?php esc_html_e( 'Not available', 'smart-remarketing-for-woocommerce' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( get_date_from_gmt( $ar_user->user_registered ) ) ) ); ?>
								</td>
								<td>
									<?php if ( $ar_last_login ) : ?>
										<?php
										printf(
											/* translators: %s: human readable time difference. */
											esc_html__( '%s ago', 'smart-remarketing-for-woocommerce' ),
											esc_html( human_time_diff( $ar_last_login ) )
										);
										?>
									<?php else : ?>
										<span class="no-data">&mdash;</span>
									<?php endif; ?>
								</td>
								<?php if ( 'abandoned' === $report['segment'] ) : ?>
									<td>
										<?php
										$ar_cart = $ar_segments_obj->get_cart_summary( $ar_user->ID );
										if ( $ar_cart ) {
											printf(
												/* translators: 1: number of items, 2: cart total. */
												esc_html__( '%1$s items — %2$s', 'smart-remarketing-for-woocommerce' ),
												esc_html( number_format_i18n( $ar_cart['items'] ) ),
												wp_kses_post( function_exists( 'wc_price' ) ? wc_price( $ar_cart['total'] ) : number_format_i18n( $ar_cart['total'], 2 ) )
											);
										} else {
											echo '<span class="no-data">&mdash;</span>';
										}
										?>
									</td>
								<?php elseif ( in_array( $report['segment'], array( 'one_time', 'at_risk' ), true ) ) : ?>
									<td>
										<?php
										if ( isset( $report['segment_map'][ $ar_user->ID ] ) ) {
											echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( get_date_from_gmt( $report['segment_map'][ $ar_user->ID ] ) ) ) );
										} else {
											echo '<span class="no-data">&mdash;</span>';
										}
										?>
									</td>
								<?php endif; ?>
								<td>
									<?php if ( isset( $report['history'][ $ar_user->ID ] ) ) : ?>
										<?php
										$ar_hist = $report['history'][ $ar_user->ID ];
										printf(
											/* translators: 1: number of messages, 2: date of the last message. */
											esc_html__( '%1$s sent — last: %2$s', 'smart-remarketing-for-woocommerce' ),
											esc_html( number_format_i18n( $ar_hist->cnt ) ),
											esc_html( date_i18n( get_option( 'date_format' ), strtotime( get_date_from_gmt( $ar_hist->last_sent ) ) ) )
										);
										?>
									<?php else : ?>
										<span class="no-data">&mdash;</span>
									<?php endif; ?>
								</td>
								<td class="column-followup">
									<select class="ar-followup-status" data-user="<?php echo esc_attr( $ar_user->ID ); ?>">
										<option value="" <?php selected( $ar_status, '' ); ?>><?php esc_html_e( 'New', 'smart-remarketing-for-woocommerce' ); ?></option>
										<option value="contacted" <?php selected( $ar_status, 'contacted' ); ?>><?php esc_html_e( 'Contacted', 'smart-remarketing-for-woocommerce' ); ?></option>
										<option value="responded" <?php selected( $ar_status, 'responded' ); ?>><?php esc_html_e( 'Responded', 'smart-remarketing-for-woocommerce' ); ?></option>
										<option value="no_answer" <?php selected( $ar_status, 'no_answer' ); ?>><?php esc_html_e( 'No answer', 'smart-remarketing-for-woocommerce' ); ?></option>
									</select>
									<input type="text" class="ar-followup-note" value="<?php echo esc_attr( $ar_note ); ?>"
										placeholder="<?php esc_attr_e( 'Note…', 'smart-remarketing-for-woocommerce' ); ?>">
									<input type="date" class="ar-followup-date<?php echo $ar_overdue ? ' ar-overdue' : ''; ?>"
										value="<?php echo esc_attr( $ar_followup_date ); ?>"
										title="<?php esc_attr_e( 'Next follow-up', 'smart-remarketing-for-woocommerce' ); ?>">
									<button type="button" class="button button-small ar-followup-save"><?php esc_html_e( 'Save', 'smart-remarketing-for-woocommerce' ); ?></button>
									<?php if ( '' !== $ar_status && $ar_status_date ) : ?>
										<span class="ar-followup-meta">
											<?php
											printf(
												/* translators: %s: date the status was last changed. */
												esc_html__( 'Status since %s', 'smart-remarketing-for-woocommerce' ),
												esc_html( date_i18n( get_option( 'date_format' ), $ar_status_date ) )
											);
											?>
										</span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( $ar_edit_link ) : ?>
										<a href="<?php echo esc_url( $ar_edit_link ); ?>" class="button button-small"><?php esc_html_e( 'Edit user', 'smart-remarketing-for-woocommerce' ); ?></a>
									<?php else : ?>
										<span class="no-data">&mdash;</span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="advanced-reports-pagination">
				<?php
				$ar_from = ( $report['paged'] - 1 ) * $report['per_page'] + 1;
				$ar_to   = min( $report['paged'] * $report['per_page'], $report['total'] );
				?>
				<p class="description">
					<?php
					printf(
						/* translators: 1: first row number, 2: last row number, 3: total rows. */
						esc_html__( 'Showing %1$s–%2$s of %3$s users', 'smart-remarketing-for-woocommerce' ),
						esc_html( number_format_i18n( $ar_from ) ),
						esc_html( number_format_i18n( $ar_to ) ),
						esc_html( number_format_i18n( $report['total'] ) )
					);
					?>
				</p>

				<?php if ( $report['total_pages'] > 1 ) : ?>
					<div class="tablenav-pages">
						<?php
						echo wp_kses_post(
							paginate_links(
								array(
									'base'      => add_query_arg( 'paged', '%#%' ),
									'format'    => '',
									'current'   => $report['paged'],
									'total'     => $report['total_pages'],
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
					<span class="dashicons dashicons-groups"></span>
					<h3><?php esc_html_e( 'No users found', 'smart-remarketing-for-woocommerce' ); ?></h3>
					<p>
						<?php if ( '' !== $report['search'] || '' !== $report['reg_from'] || '' !== $report['reg_to'] ) : ?>
							<?php esc_html_e( 'No users in this segment match the current filters.', 'smart-remarketing-for-woocommerce' ); ?>
						<?php else : ?>
							<?php esc_html_e( 'This segment is currently empty.', 'smart-remarketing-for-woocommerce' ); ?>
						<?php endif; ?>
					</p>
				</div>
			</div>
		<?php endif; ?>
	</form>

	<div class="advanced-reports-footer">
		<p class="description">
			<?php esc_html_e( 'Purchases are counted from completed, processing and on-hold orders in both WooCommerce order storages. Guest purchases matching a registered e-mail also count. Data is cached for up to 15 minutes — use Refresh for the latest numbers.', 'smart-remarketing-for-woocommerce' ); ?>
		</p>
	</div>
</div>
