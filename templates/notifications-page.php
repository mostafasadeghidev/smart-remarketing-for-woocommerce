<?php
/**
 * Order notifications tab template.
 *
 * $rules, $event_choices, $edit_rule, $notices, $telegram_ok and
 * $notifications are prepared by Advanced_Reports_Page::render_notifications_tab().
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the including controller method, not globals; the short ar_ prefix avoids collisions.

$ar_form_rule = $edit_rule ? array_merge(
	array(
		'source'        => '',
		'coupon_filter' => '',
		'channel'       => 'telegram',
	),
	$edit_rule
) : array(
	'id'            => '',
	'enabled'       => 1,
	'name'          => '',
	'events'        => array( 'new' ),
	'chat_id'       => '',
	'template'      => $notifications->get_default_template(),
	'source'        => '',
	'coupon_filter' => '',
	'note_keyword'  => '',
	'channel'       => 'telegram',
);

if ( ! isset( $ar_form_rule['note_keyword'] ) ) {
	$ar_form_rule['note_keyword'] = '';
}
?>

<div class="wrap advanced-reports-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ); ?></h1>

	<?php Advanced_Reports_Page::render_tabs( 'notifications' ); ?>

	<?php if ( $notices['saved'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Notification saved.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<?php if ( $notices['deleted'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Notification deleted.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<?php if ( 'no_events' === $notices['error'] ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Please select at least one order event.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $telegram_ok ) : ?>
		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'Telegram is not configured yet — set the bot token in the Settings tab first.', 'smart-remarketing-for-woocommerce' ); ?></p>
		</div>
	<?php endif; ?>

	<div class="advanced-reports-header">
		<p class="description"><?php esc_html_e( 'Send Telegram messages to any group, channel or private chat the moment orders are placed or change status.', 'smart-remarketing-for-woocommerce' ); ?></p>
	</div>

	<?php if ( ! empty( $rules ) ) : ?>
		<div class="advanced-reports-table-container">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Rule name', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Events', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Destination', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Enabled', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Actions', 'smart-remarketing-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rules as $ar_rule ) : ?>
						<?php
						$ar_event_names = array();
						foreach ( (array) $ar_rule['events'] as $ar_event_slug ) {
							$ar_event_names[] = isset( $event_choices[ $ar_event_slug ] ) ? $event_choices[ $ar_event_slug ] : $ar_event_slug;
						}

						$ar_delete_url = wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'advanced_reports_delete_notification',
									'rule'   => $ar_rule['id'],
								),
								admin_url( 'admin-post.php' )
							),
							'advanced_reports_notification_delete'
						);
						?>
						<tr>
							<td><strong><?php echo esc_html( $ar_rule['name'] ); ?></strong></td>
							<td><?php echo esc_html( implode( '، ', $ar_event_names ) ); ?></td>
							<td><code><?php echo esc_html( $ar_rule['chat_id'] ); ?></code></td>
							<td>
								<?php if ( ! empty( $ar_rule['enabled'] ) ) : ?>
									<span class="ar-badge ar-badge-success">✓</span>
								<?php else : ?>
									<span class="ar-badge ar-badge-error">—</span>
								<?php endif; ?>
							</td>
							<td>
								<a class="button button-small" href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'tab' => 'notifications', 'edit' => $ar_rule['id'] ) ) ); ?>">
									<?php esc_html_e( 'Edit notification', 'smart-remarketing-for-woocommerce' ); ?>
								</a>
								<a class="button button-small button-link-delete" href="<?php echo esc_url( $ar_delete_url ); ?>">
									<?php esc_html_e( 'Delete', 'smart-remarketing-for-woocommerce' ); ?>
								</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php else : ?>
		<div class="advanced-reports-empty">
			<div class="empty-state">
				<span class="dashicons dashicons-bell"></span>
				<h3><?php esc_html_e( 'No notification rules yet', 'smart-remarketing-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Add a rule below — messages are sent the moment a matching order event happens.', 'smart-remarketing-for-woocommerce' ); ?></p>
			</div>
		</div>
	<?php endif; ?>

	<?php
	$ar_presets = array(
		array(
			'icon'     => '🛒',
			'title'    => __( 'New order alert', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Full details the moment any order is placed, before payment.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'new' ),
			'keyword'  => '',
			'source'   => '',
			'coupon'   => '',
			'template' => $notifications->get_default_template(),
		),
		array(
			'icon'     => '✅',
			'title'    => __( 'Completed order (smart)', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Completion message with automatic coupon and note lines.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'completed' ),
			'keyword'  => '',
			'source'   => '',
			'coupon'   => '',
			'template' => __( "✅ Order #{order_number} completed\n👤 {customer_name} — 💰 {total}\n{coupon_line}\n{note_line}", 'smart-remarketing-for-woocommerce' ),
		),
		array(
			'icon'     => '🚨',
			'title'    => __( 'Cancelled / failed alert', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Instant warning when an order is cancelled or its payment fails.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'cancelled', 'failed' ),
			'keyword'  => '',
			'source'   => '',
			'coupon'   => '',
			'template' => __( "🚨 Problem: order #{order_number} is now {status}\n👤 {customer_name} — {customer_phone}\n💰 {total} — {payment_method}\n🔗 {order_url}", 'smart-remarketing-for-woocommerce' ),
		),
		array(
			'icon'     => '🔑',
			'title'    => __( 'License / access issued', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Fires when a plugin adds a success note containing the keyword.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'note' ),
			'keyword'  => __( 'license created', 'smart-remarketing-for-woocommerce' ),
			'source'   => '',
			'coupon'   => '',
			'template' => __( "🔑 {note_content}\nOrder #{order_number} — {customer_name}\n{products}", 'smart-remarketing-for-woocommerce' ),
		),
		array(
			'icon'     => '⚠️',
			'title'    => __( 'License error alert', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Routes failure notes straight to your private chat.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'note' ),
			'keyword'  => __( 'license was not issued', 'smart-remarketing-for-woocommerce' ),
			'source'   => '',
			'coupon'   => '',
			'template' => __( "⚠️ License problem!\n{note_content}\nOrder #{order_number} — {customer_name} — {customer_phone}\n🔗 {order_url}", 'smart-remarketing-for-woocommerce' ),
		),
		array(
			'icon'     => '👤',
			'title'    => __( 'Manual order by admin', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Only orders created manually in the admin.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'new' ),
			'keyword'  => '',
			'source'   => 'admin',
			'coupon'   => '',
			'template' => __( "👤 Manual order created by an administrator\nOrder #{order_number} — {customer_name}\n{products}\n💰 {total}", 'smart-remarketing-for-woocommerce' ),
		),
		array(
			'icon'     => '💸',
			'title'    => __( 'Order with a coupon', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Shows the coupon code and the amount paid after discount.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'new' ),
			'keyword'  => '',
			'source'   => '',
			'coupon'   => 'with',
			'template' => __( "💸 Order with coupon {coupon_codes}\nOrder #{order_number} — {customer_name}\nSubtotal: {subtotal} — discount: {discount}\n💰 Paid: {total}", 'smart-remarketing-for-woocommerce' ),
		),
		array(
			'icon'     => '↩️',
			'title'    => __( 'Refund issued', 'smart-remarketing-for-woocommerce' ),
			'desc'     => __( 'Notifies when an order is refunded.', 'smart-remarketing-for-woocommerce' ),
			'events'   => array( 'refunded' ),
			'keyword'  => '',
			'source'   => '',
			'coupon'   => '',
			'template' => __( "↩️ Refund: order #{order_number}\n👤 {customer_name} — 💰 {total}\n🔗 {order_url}", 'smart-remarketing-for-woocommerce' ),
		),
	);
	?>

	<p>
		<button type="button" class="button" id="ar-presets-toggle">
			<span class="dashicons dashicons-portfolio"></span>
			<?php esc_html_e( 'Ready-made templates', 'smart-remarketing-for-woocommerce' ); ?>
		</button>

		<button type="button" class="button button-primary" id="ar-add-notify-toggle">
			<span class="dashicons dashicons-plus-alt2"></span>
			<?php esc_html_e( 'Add notification', 'smart-remarketing-for-woocommerce' ); ?>
		</button>
	</p>

	<div class="advanced-reports-compose" id="ar-presets-panel" style="display:none;">
		<h2><?php esc_html_e( 'Ready-made templates', 'smart-remarketing-for-woocommerce' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Open a template, click Use, set the destination chat ID and save — ready in under a minute. Everything stays editable before and after saving.', 'smart-remarketing-for-woocommerce' ); ?></p>

		<div class="ar-recipes ar-presets">
			<?php foreach ( $ar_presets as $ar_preset ) : ?>
				<div class="ar-recipe ar-preset"
					data-name="<?php echo esc_attr( $ar_preset['title'] ); ?>"
					data-events="<?php echo esc_attr( wp_json_encode( $ar_preset['events'] ) ); ?>"
					data-keyword="<?php echo esc_attr( $ar_preset['keyword'] ); ?>"
					data-source="<?php echo esc_attr( $ar_preset['source'] ); ?>"
					data-coupon="<?php echo esc_attr( $ar_preset['coupon'] ); ?>"
					data-template="<?php echo str_replace( array( "\r\n", "\n" ), '&#10;', esc_attr( $ar_preset['template'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr applied before newline encoding. ?>">
					<strong><?php echo esc_html( $ar_preset['icon'] . ' ' . $ar_preset['title'] ); ?></strong>
					<span><?php echo esc_html( $ar_preset['desc'] ); ?></span>
					<button type="button" class="button button-small ar-preset-use"><?php esc_html_e( 'Use this template', 'smart-remarketing-for-woocommerce' ); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="advanced-reports-compose<?php echo $edit_rule ? ' ar-open' : ''; ?>" id="ar-notify-form-panel" style="display:<?php echo $edit_rule ? 'block' : 'none'; ?>;">
		<h2><?php echo $edit_rule ? esc_html__( 'Edit notification', 'smart-remarketing-for-woocommerce' ) : esc_html__( 'Add notification', 'smart-remarketing-for-woocommerce' ); ?></h2>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="advanced_reports_save_notification">
			<input type="hidden" name="ar_rule_id" value="<?php echo esc_attr( $ar_form_rule['id'] ); ?>">
			<?php wp_nonce_field( 'advanced_reports_notification' ); ?>

			<div class="ar-step">
				<h3><span class="ar-step-num">1</span> <?php esc_html_e( 'Destination', 'smart-remarketing-for-woocommerce' ); ?></h3>

				<div class="compose-grid">
					<p>
						<label for="ar-notify-name"><strong><?php esc_html_e( 'Rule name', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<input type="text" id="ar-notify-name" name="ar_name" class="regular-text" required
							value="<?php echo esc_attr( $ar_form_rule['name'] ); ?>">
					</p>

					<p>
						<label for="ar-notify-channel"><strong><?php esc_html_e( 'Channel', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<select id="ar-notify-channel" name="ar_channel">
							<?php foreach ( $notifications->get_channel_choices() as $ar_ch_key => $ar_ch_label ) : ?>
								<option value="<?php echo esc_attr( $ar_ch_key ); ?>" <?php selected( $ar_form_rule['channel'], $ar_ch_key ); ?>>
									<?php echo esc_html( $ar_ch_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</p>

					<p>
						<label for="ar-notify-chat"><strong><?php esc_html_e( 'Destination (chat ID, e-mail, or phone)', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<input type="text" id="ar-notify-chat" name="ar_chat_id" class="regular-text" required dir="ltr"
							value="<?php echo esc_attr( $ar_form_rule['chat_id'] ); ?>" placeholder="-1001234567890">
					</p>

					<p>
						<label for="ar-notify-test-order"><strong><?php esc_html_e( 'Test order ID (optional)', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<input type="number" id="ar-notify-test-order" class="small-text" min="1" placeholder="200">
						<button type="button" class="button" id="ar-notify-test"><?php esc_html_e( 'Send test to this chat', 'smart-remarketing-for-woocommerce' ); ?></button>
						<span class="description"><?php esc_html_e( 'Enter a real order number to render the template with its actual data.', 'smart-remarketing-for-woocommerce' ); ?></span>
					</p>
				</div>

				<p class="ar-trigger-hint"><?php esc_html_e( 'Numeric Telegram chat ID (groups and channels start with -100) or a public channel @username.', 'smart-remarketing-for-woocommerce' ); ?></p>
				<p class="description"><?php esc_html_e( 'Add the bot to your group (as a member) or channel (as an administrator), then get the chat ID with a helper bot such as @RawDataBot — or just send a test below.', 'smart-remarketing-for-woocommerce' ); ?></p>
			</div>

			<div class="ar-step">
				<h3><span class="ar-step-num">2</span> <?php esc_html_e( 'Order events', 'smart-remarketing-for-woocommerce' ); ?></h3>

				<div class="ar-events-grid">
					<?php foreach ( $event_choices as $ar_event_slug => $ar_event_label ) : ?>
						<label>
							<input type="checkbox" name="ar_events[]" value="<?php echo esc_attr( $ar_event_slug ); ?>"
								<?php checked( in_array( $ar_event_slug, (array) $ar_form_rule['events'], true ) ); ?>>
							<?php echo esc_html( $ar_event_label ); ?>
						</label>
					<?php endforeach; ?>
				</div>

				<div class="compose-grid" style="margin-top: 12px;">
					<p>
						<label for="ar-notify-source"><strong><?php esc_html_e( 'Order source', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<select id="ar-notify-source" name="ar_source">
							<?php foreach ( $notifications->get_source_choices() as $ar_src_key => $ar_src_label ) : ?>
								<option value="<?php echo esc_attr( $ar_src_key ); ?>" <?php selected( $ar_form_rule['source'], $ar_src_key ); ?>>
									<?php echo esc_html( $ar_src_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</p>

					<p>
						<label for="ar-notify-coupon"><strong><?php esc_html_e( 'Coupon condition', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<select id="ar-notify-coupon" name="ar_coupon_filter">
							<?php foreach ( $notifications->get_coupon_choices() as $ar_cp_key => $ar_cp_label ) : ?>
								<option value="<?php echo esc_attr( $ar_cp_key ); ?>" <?php selected( $ar_form_rule['coupon_filter'], $ar_cp_key ); ?>>
									<?php echo esc_html( $ar_cp_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</p>

					<p>
						<label for="ar-notify-keyword"><strong><?php esc_html_e( 'Note keyword filter', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<input type="text" id="ar-notify-keyword" name="ar_note_keyword" class="regular-text"
							value="<?php echo esc_attr( $ar_form_rule['note_keyword'] ); ?>">
						<span class="description"><?php esc_html_e( 'Only send when the added note contains this phrase. Strongly recommended for the note event — otherwise WooCommerce\'s automatic status notes will also trigger messages. Leave empty to match every note.', 'smart-remarketing-for-woocommerce' ); ?></span>
					</p>
				</div>
			</div>

			<div class="ar-step">
				<h3><span class="ar-step-num">3</span> <?php esc_html_e( 'Message template', 'smart-remarketing-for-woocommerce' ); ?></h3>

				<p>
					<textarea id="ar-notify-template" name="ar_template" rows="7" class="large-text"><?php echo esc_textarea( $ar_form_rule['template'] ); ?></textarea>
					<span class="description"><?php esc_html_e( 'Order placeholders: {order_number}, {order_id}, {order_date}, {order_time}, {status}, {customer_name}, {customer_phone}, {customer_email}, {products}, {total}, {subtotal}, {discount}, {coupon_codes}, {coupon_line}, {created_via}, {payment_method}, {shipping_method}, {order_url}, {customer_note}, {note_content}, {last_note}, {note_line}', 'smart-remarketing-for-woocommerce' ); ?></span>
				</p>
			</div>

			<p class="ar-form-footer">
				<label class="ar-enabled-toggle">
					<input type="checkbox" name="ar_enabled" value="1" <?php checked( ! empty( $ar_form_rule['enabled'] ) ); ?>>
					<strong><?php esc_html_e( 'Enabled', 'smart-remarketing-for-woocommerce' ); ?></strong>
				</label>

				<button type="submit" class="button button-primary button-large">
					<?php esc_html_e( 'Save notification', 'smart-remarketing-for-woocommerce' ); ?>
				</button>
			</p>
		</form>
	</div>

	<div class="ar-help-card">
		<h3><span class="dashicons dashicons-editor-code"></span> <?php esc_html_e( 'Placeholder guide', 'smart-remarketing-for-woocommerce' ); ?></h3>

		<?php
		$ar_placeholder_guide = array(
			'{order_number}'    => __( 'Order number as shown to the customer.', 'smart-remarketing-for-woocommerce' ),
			'{order_id}'        => __( 'Internal database ID of the order.', 'smart-remarketing-for-woocommerce' ),
			'{order_date}'      => __( 'Date the order was placed (site date format).', 'smart-remarketing-for-woocommerce' ),
			'{order_time}'      => __( 'Time the order was placed (site time format).', 'smart-remarketing-for-woocommerce' ),
			'{status}'          => __( 'Current order status name.', 'smart-remarketing-for-woocommerce' ),
			'{customer_name}'   => __( 'Billing first and last name of the customer.', 'smart-remarketing-for-woocommerce' ),
			'{customer_phone}'  => __( 'Billing phone number.', 'smart-remarketing-for-woocommerce' ),
			'{customer_email}'  => __( 'Billing e-mail address.', 'smart-remarketing-for-woocommerce' ),
			'{products}'        => __( 'List of ordered items with quantities, one per line.', 'smart-remarketing-for-woocommerce' ),
			'{total}'           => __( 'Order total including the currency symbol.', 'smart-remarketing-for-woocommerce' ),
			'{subtotal}'        => __( 'Order subtotal before discounts.', 'smart-remarketing-for-woocommerce' ),
			'{discount}'        => __( 'Total discount amount.', 'smart-remarketing-for-woocommerce' ),
			'{coupon_codes}'    => __( 'Coupon codes used on the order.', 'smart-remarketing-for-woocommerce' ),
			'{coupon_line}'     => __( 'Ready-made discount line — appears only when a coupon was used, otherwise the whole line is removed.', 'smart-remarketing-for-woocommerce' ),
			'{created_via}'     => __( 'How the order was created (website, manual, API).', 'smart-remarketing-for-woocommerce' ),
			'{payment_method}'  => __( 'Payment gateway title.', 'smart-remarketing-for-woocommerce' ),
			'{shipping_method}' => __( 'Shipping method title.', 'smart-remarketing-for-woocommerce' ),
			'{order_url}'       => __( 'Direct link to the order edit screen in the admin.', 'smart-remarketing-for-woocommerce' ),
			'{customer_note}'   => __( 'Note the customer left at checkout.', 'smart-remarketing-for-woocommerce' ),
			'{note_content}'    => __( 'Text of the note that triggered the notification (note event only).', 'smart-remarketing-for-woocommerce' ),
			'{last_note}'       => __( 'Content of the most recent order note.', 'smart-remarketing-for-woocommerce' ),
			'{note_line}'       => __( 'Ready-made line with the latest note — appears only when the order has notes, otherwise the whole line is removed.', 'smart-remarketing-for-woocommerce' ),
		);
		?>
		<table class="ar-placeholder-table">
			<tbody>
				<?php foreach ( $ar_placeholder_guide as $ar_code => $ar_desc ) : ?>
					<tr>
						<td><code><?php echo esc_html( $ar_code ); ?></code></td>
						<td><?php echo esc_html( $ar_desc ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="ar-help-card">
		<h3><span class="dashicons dashicons-lightbulb"></span> <?php esc_html_e( 'How do order notifications work?', 'smart-remarketing-for-woocommerce' ); ?></h3>

		<ol>
			<li><?php esc_html_e( 'Messages are sent instantly on the order event — "New order placed" fires the moment the order is created, before any payment.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Each rule sends only to its own chat ID — nothing is ever broadcast anywhere else.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'The bot must be an administrator of a channel to post in it; for groups, being a member is enough.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Sending is non-blocking, so the customer checkout is never slowed down.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Use two rules with opposite conditions to phrase messages differently — for example one rule only for orders with a coupon and another only for orders without.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Example: the "New order note" event with a keyword such as "license" routes success notes from license or membership plugins to a support chat.', 'smart-remarketing-for-woocommerce' ); ?></li>
		</ol>
	</div>
</div>
