<?php
/**
 * Settings tab template.
 *
 * $settings and $providers are prepared by Advanced_Reports_Page.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the including controller method, not globals; the short ar_ prefix avoids collisions.

$ar_opt = Advanced_Reports_Settings::OPTION;
?>

<div class="wrap advanced-reports-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ); ?></h1>

	<?php Advanced_Reports_Page::render_tabs( 'settings' ); ?>

	<?php settings_errors(); ?>

	<?php $ar_import_notice = isset( $_GET['ar_import'] ) ? sanitize_key( $_GET['ar_import'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
	<?php if ( 'ok' === $ar_import_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Configuration imported successfully.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php elseif ( '' !== $ar_import_notice ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Import failed — please upload a valid Smart Remarketing for WooCommerce configuration file.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'advanced_reports_settings_group' ); ?>

		<div class="ar-settings-card">
		<h2><?php esc_html_e( 'General', 'smart-remarketing-for-woocommerce' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="ar-at-risk-days"><?php esc_html_e( 'At-risk window (days)', 'smart-remarketing-for-woocommerce' ); ?></label>
				</th>
				<td>
					<input type="number" id="ar-at-risk-days" name="<?php echo esc_attr( $ar_opt ); ?>[at_risk_days]"
						value="<?php echo esc_attr( $settings['at_risk_days'] ); ?>" min="7" max="1000" class="small-text">
					<p class="description"><?php esc_html_e( 'Customers whose last purchase is older than this many days are shown as at-risk.', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ar-country-code"><?php esc_html_e( 'Default country calling code', 'smart-remarketing-for-woocommerce' ); ?></label>
				</th>
				<td>
					<input type="text" id="ar-country-code" name="<?php echo esc_attr( $ar_opt ); ?>[phone_country_code]"
						value="<?php echo esc_attr( $settings['phone_country_code'] ); ?>" class="small-text" placeholder="98">
					<p class="description"><?php esc_html_e( 'Digits only, without +. Used to convert local numbers starting with 0 into international format for SMS and WhatsApp (e.g. 98, 1, 44, 964).', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Weekly e-mail digest', 'smart-remarketing-for-woocommerce' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $ar_opt ); ?>[digest_enabled]" value="1" <?php checked( $settings['digest_enabled'] ); ?>>
						<?php esc_html_e( 'Send a weekly summary of all segments and campaign results.', 'smart-remarketing-for-woocommerce' ); ?>
					</label>
					<p>
						<input type="email" name="<?php echo esc_attr( $ar_opt ); ?>[digest_recipient]"
							value="<?php echo esc_attr( $settings['digest_recipient'] ); ?>" class="regular-text"
							placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
					</p>
					<p class="description"><?php esc_html_e( 'Leave empty to use the site admin e-mail.', 'smart-remarketing-for-woocommerce' ); ?></p>
					<p>
						<input type="text" name="<?php echo esc_attr( $ar_opt ); ?>[digest_telegram]"
							value="<?php echo esc_attr( $settings['digest_telegram'] ); ?>" class="regular-text" dir="ltr"
							placeholder="-1001234567890">
					</p>
					<p class="description"><?php esc_html_e( 'Optional: also send the weekly digest to this Telegram chat ID.', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Quiet hours', 'smart-remarketing-for-woocommerce' ); ?></th>
				<td>
					<label for="ar-quiet-start"><?php esc_html_e( 'Start hour', 'smart-remarketing-for-woocommerce' ); ?></label>
					<input type="number" id="ar-quiet-start" name="<?php echo esc_attr( $ar_opt ); ?>[quiet_start]" min="0" max="23" class="small-text"
						value="<?php echo esc_attr( $settings['quiet_start'] ); ?>" placeholder="22">
					—
					<label for="ar-quiet-end"><?php esc_html_e( 'End hour', 'smart-remarketing-for-woocommerce' ); ?></label>
					<input type="number" id="ar-quiet-end" name="<?php echo esc_attr( $ar_opt ); ?>[quiet_end]" min="0" max="23" class="small-text"
						value="<?php echo esc_attr( $settings['quiet_end'] ); ?>" placeholder="8">
					<?php
					/* translators: 1: quiet-hours start (e.g. 22:00), 2: quiet-hours end (e.g. 08:00). */
					$ar_quiet_active_tpl = __( 'Quiet from %1$s until %2$s — campaign and automation messages are held during this window and sent after %2$s.', 'smart-remarketing-for-woocommerce' );
					$ar_quiet_off_text   = __( 'Quiet hours are off — fill in both hours to enable them.', 'smart-remarketing-for-woocommerce' );

					$ar_quiet_start = (string) $settings['quiet_start'];
					$ar_quiet_end   = (string) $settings['quiet_end'];
					$ar_quiet_on    = '' !== $ar_quiet_start && '' !== $ar_quiet_end && (int) $ar_quiet_start !== (int) $ar_quiet_end;
					$ar_quiet_text  = $ar_quiet_on
						? sprintf( $ar_quiet_active_tpl, sprintf( '%02d:00', (int) $ar_quiet_start ), sprintf( '%02d:00', (int) $ar_quiet_end ) )
						: $ar_quiet_off_text;
					?>
					<p class="description ar-quiet-summary" id="ar-quiet-summary"
						data-active="<?php echo esc_attr( $ar_quiet_active_tpl ); ?>"
						data-off="<?php echo esc_attr( $ar_quiet_off_text ); ?>"><strong><?php echo esc_html( $ar_quiet_text ); ?></strong></p>
					<p class="description"><?php esc_html_e( 'Campaign and automation messages are paused between these hours (site time) and resume automatically afterwards. Order notifications are operational and are always sent instantly. Leave empty to disable.', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Excluded roles', 'smart-remarketing-for-woocommerce' ); ?></th>
				<td>
					<?php $ar_excluded_roles = (array) $settings['excluded_roles']; ?>
					<div class="ar-events-grid ar-roles-grid">
						<?php foreach ( wp_roles()->get_names() as $ar_role_slug => $ar_role_name ) : ?>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $ar_opt ); ?>[excluded_roles][]"
									value="<?php echo esc_attr( $ar_role_slug ); ?>"
									<?php checked( in_array( $ar_role_slug, $ar_excluded_roles, true ) ); ?>>
								<?php echo esc_html( translate_user_role( $ar_role_name ) ); ?>
							</label>
						<?php endforeach; ?>
					</div>
					<p class="description"><?php esc_html_e( 'Users with these roles are hidden from all segments, campaigns and automation rules. Site administrators and shop managers are excluded by default.', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Debug mode', 'smart-remarketing-for-woocommerce' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $ar_opt ); ?>[debug_mode]" value="1" <?php checked( ! empty( $settings['debug_mode'] ) ); ?>>
						<?php esc_html_e( 'Also record successful sends and skipped runs in the Logs tab.', 'smart-remarketing-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Useful while diagnosing delivery problems. Leave off during normal use — failures are always logged either way.', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Data removal', 'smart-remarketing-for-woocommerce' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $ar_opt ); ?>[delete_data_on_uninstall]" value="1" <?php checked( $settings['delete_data_on_uninstall'] ); ?>>
						<?php esc_html_e( 'Remove all plugin data (campaigns, logs, settings and tables) when the plugin is deleted.', 'smart-remarketing-for-woocommerce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Leave disabled to keep your data safe across reinstalls and updates. Updates never remove data either way.', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		</div>

		<div class="ar-settings-card">
		<h2><?php esc_html_e( 'SMS provider', 'smart-remarketing-for-woocommerce' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row">
					<label for="ar-sms-provider"><?php esc_html_e( 'Provider', 'smart-remarketing-for-woocommerce' ); ?></label>
				</th>
				<td>
					<select id="ar-sms-provider" name="<?php echo esc_attr( $ar_opt ); ?>[sms_provider]">
						<option value=""><?php esc_html_e( 'Automatic — use an installed SMS plugin when available', 'smart-remarketing-for-woocommerce' ); ?></option>
						<?php foreach ( $providers as $ar_provider_id => $ar_provider ) : ?>
							<option value="<?php echo esc_attr( $ar_provider_id ); ?>" <?php selected( $settings['sms_provider'], $ar_provider_id ); ?>>
								<?php echo esc_html( $ar_provider['label'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'If no provider is selected, the first detected SMS plugin is used automatically.', 'smart-remarketing-for-woocommerce' ); ?></p>
					<p class="description"><?php esc_html_e( 'The custom webhook works with any SMS panel in any country — set the URL and request body your panel expects. Panels such as IranPayamak connect this way too.', 'smart-remarketing-for-woocommerce' ); ?></p>
					<p class="description"><?php esc_html_e( 'Install a WooCommerce SMS plugin (such as WP SMS or PersianWooCommerce SMS) and it will appear in this list automatically — its existing gateway settings are reused with no extra setup.', 'smart-remarketing-for-woocommerce' ); ?></p>
					<?php
					$ar_detected = array();
					foreach ( $providers as $ar_p ) {
						if ( ! empty( $ar_p['detected'] ) ) {
							$ar_detected[] = $ar_p['label'];
						}
					}
					?>
					<?php if ( ! empty( $ar_detected ) ) : ?>
						<p>
							<?php foreach ( $ar_detected as $ar_d ) : ?>
								<span class="ar-badge ar-badge-success"><?php echo esc_html( $ar_d ); ?></span>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="ar-routing-rules"><?php esc_html_e( 'Country-based routing', 'smart-remarketing-for-woocommerce' ); ?></label>
				</th>
				<td>
					<textarea id="ar-routing-rules" name="<?php echo esc_attr( $ar_opt ); ?>[routing_rules]" rows="3" class="large-text code"
						placeholder="98=kavenegar&#10;1=twilio"><?php echo esc_textarea( $settings['routing_rules'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Send different countries through different providers — for example Iranian numbers through a local panel and everything else through Twilio.', 'smart-remarketing-for-woocommerce' ); ?></p>
					<p class="description"><?php esc_html_e( 'One rule per line as "country code = provider ID", e.g. 98=kavenegar or 1=twilio. Longer prefixes win. Numbers that match no rule use the default provider above.', 'smart-remarketing-for-woocommerce' ); ?></p>
					<p class="description">
						<?php
						printf(
							/* translators: %s: comma-separated list of provider IDs. */
							esc_html__( 'Available provider IDs: %s', 'smart-remarketing-for-woocommerce' ),
							esc_html( implode( ', ', array_keys( $providers ) ) )
						);
						?>
					</p>
				</td>
			</tr>
		</table>

		<div class="ar-provider-fields" data-provider="webhook">
			<h3><?php esc_html_e( 'Custom webhook', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ar-webhook-url"><?php esc_html_e( 'Webhook URL', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="url" id="ar-webhook-url" name="<?php echo esc_attr( $ar_opt ); ?>[webhook_url]" value="<?php echo esc_attr( $settings['webhook_url'] ); ?>" class="large-text" placeholder="https://api.example.com/sms/send"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-webhook-headers"><?php esc_html_e( 'Extra headers', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td>
						<textarea id="ar-webhook-headers" name="<?php echo esc_attr( $ar_opt ); ?>[webhook_headers]" rows="3" class="large-text code" placeholder="Authorization: Bearer YOUR-TOKEN"><?php echo esc_textarea( $settings['webhook_headers'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One header per line as "Name: value".', 'smart-remarketing-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-webhook-body"><?php esc_html_e( 'Request body', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td>
						<textarea id="ar-webhook-body" name="<?php echo esc_attr( $ar_opt ); ?>[webhook_body]" rows="3" class="large-text code"><?php echo esc_textarea( $settings['webhook_body'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Placeholders: {phone}, {message}. JSON is detected and encoded safely.', 'smart-remarketing-for-woocommerce' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="ar-provider-fields" data-provider="twilio">
			<h3>Twilio</h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ar-twilio-sid"><?php esc_html_e( 'Account SID', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="ar-twilio-sid" name="<?php echo esc_attr( $ar_opt ); ?>[twilio_sid]" value="<?php echo esc_attr( $settings['twilio_sid'] ); ?>" class="regular-text" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-twilio-token"><?php esc_html_e( 'Auth token', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="password" id="ar-twilio-token" name="<?php echo esc_attr( $ar_opt ); ?>[twilio_token]" value="<?php echo esc_attr( $settings['twilio_token'] ); ?>" class="regular-text" autocomplete="new-password"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-twilio-from"><?php esc_html_e( 'From number', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="ar-twilio-from" name="<?php echo esc_attr( $ar_opt ); ?>[twilio_from]" value="<?php echo esc_attr( $settings['twilio_from'] ); ?>" class="regular-text" placeholder="+15551234567"></td>
				</tr>
			</table>
		</div>

		<div class="ar-provider-fields" data-provider="kavenegar">
			<h3>Kavenegar</h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ar-kavenegar-key"><?php esc_html_e( 'API key', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="password" id="ar-kavenegar-key" name="<?php echo esc_attr( $ar_opt ); ?>[kavenegar_key]" value="<?php echo esc_attr( $settings['kavenegar_key'] ); ?>" class="regular-text" autocomplete="new-password"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-kavenegar-sender"><?php esc_html_e( 'Sender number', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="ar-kavenegar-sender" name="<?php echo esc_attr( $ar_opt ); ?>[kavenegar_sender]" value="<?php echo esc_attr( $settings['kavenegar_sender'] ); ?>" class="regular-text"></td>
				</tr>
			</table>
		</div>

		<div class="ar-provider-fields" data-provider="melipayamak">
			<h3>MeliPayamak</h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ar-melipayamak-user"><?php esc_html_e( 'Username', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="ar-melipayamak-user" name="<?php echo esc_attr( $ar_opt ); ?>[melipayamak_user]" value="<?php echo esc_attr( $settings['melipayamak_user'] ); ?>" class="regular-text" autocomplete="off"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-melipayamak-pass"><?php esc_html_e( 'Password', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="password" id="ar-melipayamak-pass" name="<?php echo esc_attr( $ar_opt ); ?>[melipayamak_pass]" value="<?php echo esc_attr( $settings['melipayamak_pass'] ); ?>" class="regular-text" autocomplete="new-password"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-melipayamak-from"><?php esc_html_e( 'Sender number', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="ar-melipayamak-from" name="<?php echo esc_attr( $ar_opt ); ?>[melipayamak_from]" value="<?php echo esc_attr( $settings['melipayamak_from'] ); ?>" class="regular-text"></td>
				</tr>
			</table>
		</div>

		<div class="ar-provider-fields" data-provider="ippanel">
			<h3>IPPanel</h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ar-ippanel-key"><?php esc_html_e( 'API key', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="password" id="ar-ippanel-key" name="<?php echo esc_attr( $ar_opt ); ?>[ippanel_key]" value="<?php echo esc_attr( $settings['ippanel_key'] ); ?>" class="regular-text" autocomplete="new-password"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-ippanel-sender"><?php esc_html_e( 'Sender number', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="ar-ippanel-sender" name="<?php echo esc_attr( $ar_opt ); ?>[ippanel_sender]" value="<?php echo esc_attr( $settings['ippanel_sender'] ); ?>" class="regular-text" dir="ltr" placeholder="+983000505"></td>
				</tr>
			</table>
		</div>

		<div class="ar-provider-fields" data-provider="farazsms">
			<h3>Faraz SMS</h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ar-farazsms-key"><?php esc_html_e( 'API key', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td>
						<input type="password" id="ar-farazsms-key" name="<?php echo esc_attr( $ar_opt ); ?>[farazsms_key]" value="<?php echo esc_attr( $settings['farazsms_key'] ); ?>" class="regular-text" autocomplete="new-password">
						<p class="description"><?php esc_html_e( 'Create the key in the Faraz SMS panel. Requests authenticate with the Api-Key header.', 'smart-remarketing-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-farazsms-line"><?php esc_html_e( 'Line number', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="text" id="ar-farazsms-line" name="<?php echo esc_attr( $ar_opt ); ?>[farazsms_line]" value="<?php echo esc_attr( $settings['farazsms_line'] ); ?>" class="regular-text" dir="ltr" placeholder="90008361"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-farazsms-pattern"><?php esc_html_e( 'Pattern code', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td>
						<input type="text" id="ar-farazsms-pattern" name="<?php echo esc_attr( $ar_opt ); ?>[farazsms_pattern]" value="<?php echo esc_attr( $settings['farazsms_pattern'] ); ?>" class="regular-text" dir="ltr">
						<p class="description"><?php esc_html_e( 'Optional. Leave empty to send a simple SMS with the full message text. When a pattern code is set, the campaign text is sent through the Faraz SMS pattern endpoint.', 'smart-remarketing-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-farazsms-pattern-attr"><?php esc_html_e( 'Pattern attribute', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td>
						<input type="text" id="ar-farazsms-pattern-attr" name="<?php echo esc_attr( $ar_opt ); ?>[farazsms_pattern_attr]" value="<?php echo esc_attr( $settings['farazsms_pattern_attr'] ); ?>" class="regular-text" dir="ltr" placeholder="message">
						<p class="description"><?php esc_html_e( 'Pattern variable that receives the campaign text. The pattern in the Faraz SMS panel must define this attribute.', 'smart-remarketing-for-woocommerce' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="ar-provider-fields" data-provider="whatsapp">
			<h3>WhatsApp Cloud API</h3>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ar-whatsapp-token"><?php esc_html_e( 'Auth token', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td><input type="password" id="ar-whatsapp-token" name="<?php echo esc_attr( $ar_opt ); ?>[whatsapp_token]" value="<?php echo esc_attr( $settings['whatsapp_token'] ); ?>" class="regular-text" autocomplete="new-password"></td>
				</tr>
				<tr>
					<th scope="row"><label for="ar-whatsapp-phone"><?php esc_html_e( 'Phone number ID', 'smart-remarketing-for-woocommerce' ); ?></label></th>
					<td>
						<input type="text" id="ar-whatsapp-phone" name="<?php echo esc_attr( $ar_opt ); ?>[whatsapp_phone_id]" value="<?php echo esc_attr( $settings['whatsapp_phone_id'] ); ?>" class="regular-text" dir="ltr">
						<p class="description"><?php esc_html_e( 'From your Meta WhatsApp Business app. Note: messaging users outside the 24-hour window requires a pre-approved template on Meta\'s side.', 'smart-remarketing-for-woocommerce' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		</div>

		<div class="ar-settings-card">
		<h2><?php esc_html_e( 'Telegram', 'smart-remarketing-for-woocommerce' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ar-telegram-token"><?php esc_html_e( 'Telegram bot token', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td>
					<input type="password" id="ar-telegram-token" name="<?php echo esc_attr( $ar_opt ); ?>[telegram_bot_token]"
						value="<?php echo esc_attr( $settings['telegram_bot_token'] ); ?>" class="regular-text" autocomplete="new-password">
					<button type="button" class="button" id="ar-telegram-check"><?php esc_html_e( 'Test connection', 'smart-remarketing-for-woocommerce' ); ?></button>
					<p class="description"><?php esc_html_e( 'Create a bot with @BotFather and paste the token here. Users need a Telegram chat ID stored in the telegram_chat_id user meta (or use the advanced_reports_telegram_chat_id_key filter).', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ar-telegram-base"><?php esc_html_e( 'Telegram API relay URL', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td>
					<input type="url" id="ar-telegram-base" name="<?php echo esc_attr( $ar_opt ); ?>[telegram_api_base]"
						value="<?php echo esc_attr( $settings['telegram_api_base'] ); ?>" class="regular-text" dir="ltr"
						placeholder="https://api.telegram.org">
					<p class="description"><?php esc_html_e( 'Leave empty to use the official API. If api.telegram.org is blocked on your server, enter the address of a relay you control (for example a Cloudflare Worker) that forwards requests to it.', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		</div>

		<div class="ar-settings-card">
		<h2><?php esc_html_e( 'Default message templates', 'smart-remarketing-for-woocommerce' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ar-sms-template"><?php esc_html_e( 'SMS template', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td>
					<textarea id="ar-sms-template" name="<?php echo esc_attr( $ar_opt ); ?>[sms_template]" rows="3" class="large-text"><?php echo esc_textarea( $settings['sms_template'] ); ?></textarea>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ar-email-subject"><?php esc_html_e( 'E-mail subject', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="ar-email-subject" name="<?php echo esc_attr( $ar_opt ); ?>[email_subject]" value="<?php echo esc_attr( $settings['email_subject'] ); ?>" class="large-text"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ar-email-body"><?php esc_html_e( 'E-mail body', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td>
					<textarea id="ar-email-body" name="<?php echo esc_attr( $ar_opt ); ?>[email_body]" rows="6" class="large-text"><?php echo esc_textarea( $settings['email_body'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Placeholders: {first_name}, {last_name}, {display_name}, {email}, {phone}, {site_name}, {coupon}', 'smart-remarketing-for-woocommerce' ); ?></p>
				</td>
			</tr>
		</table>

		</div>

		<div class="ar-settings-card">
		<h2><?php esc_html_e( 'Personal coupons', 'smart-remarketing-for-woocommerce' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="ar-coupon-prefix"><?php esc_html_e( 'Code prefix', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td><input type="text" id="ar-coupon-prefix" name="<?php echo esc_attr( $ar_opt ); ?>[coupon_prefix]" value="<?php echo esc_attr( $settings['coupon_prefix'] ); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ar-coupon-type"><?php esc_html_e( 'Discount type', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td>
					<select id="ar-coupon-type" name="<?php echo esc_attr( $ar_opt ); ?>[coupon_type]">
						<option value="percent" <?php selected( $settings['coupon_type'], 'percent' ); ?>><?php esc_html_e( 'Percentage discount', 'smart-remarketing-for-woocommerce' ); ?></option>
						<option value="fixed_cart" <?php selected( $settings['coupon_type'], 'fixed_cart' ); ?>><?php esc_html_e( 'Fixed cart discount', 'smart-remarketing-for-woocommerce' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="ar-coupon-amount"><?php esc_html_e( 'Amount', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td><input type="number" step="0.01" min="0" id="ar-coupon-amount" name="<?php echo esc_attr( $ar_opt ); ?>[coupon_amount]" value="<?php echo esc_attr( $settings['coupon_amount'] ); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th scope="row"><label for="ar-coupon-expiry"><?php esc_html_e( 'Expires after (days)', 'smart-remarketing-for-woocommerce' ); ?></label></th>
				<td><input type="number" min="1" max="365" id="ar-coupon-expiry" name="<?php echo esc_attr( $ar_opt ); ?>[coupon_expiry_days]" value="<?php echo esc_attr( $settings['coupon_expiry_days'] ); ?>" class="small-text"></td>
			</tr>
		</table>

		</div>

		<?php submit_button(); ?>
	</form>

	<div class="ar-settings-card">
		<h2><?php esc_html_e( 'Backup and restore', 'smart-remarketing-for-woocommerce' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Download all settings, automation rules and notification rules as one JSON file — restore it on this or any other site. Campaign history is not included.', 'smart-remarketing-for-woocommerce' ); ?></p>

		<p>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'action', 'advanced_reports_export_config', admin_url( 'admin-post.php' ) ), 'advanced_reports_config' ) ); ?>">
				<span class="dashicons dashicons-download"></span>
				<?php esc_html_e( 'Export configuration', 'smart-remarketing-for-woocommerce' ); ?>
			</a>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="advanced_reports_import_config">
			<?php wp_nonce_field( 'advanced_reports_config' ); ?>
			<p>
				<input type="file" name="ar_config" accept=".json,application/json" required>
				<button type="submit" class="button"><?php esc_html_e( 'Import configuration', 'smart-remarketing-for-woocommerce' ); ?></button>
			</p>
		</form>
	</div>

	<div class="advanced-reports-compose" style="display:block;" id="ar-test-panel">
		<h2><?php esc_html_e( 'Send a test message', 'smart-remarketing-for-woocommerce' ); ?></h2>

		<div class="compose-grid">
			<p>
				<label for="ar-test-channel"><strong><?php esc_html_e( 'Channel', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
				<select id="ar-test-channel">
					<option value="email"><?php esc_html_e( 'E-mail', 'smart-remarketing-for-woocommerce' ); ?></option>
					<option value="sms"><?php esc_html_e( 'SMS', 'smart-remarketing-for-woocommerce' ); ?></option>
					<option value="telegram"><?php esc_html_e( 'Telegram', 'smart-remarketing-for-woocommerce' ); ?></option>
				</select>
			</p>

			<p>
				<label for="ar-test-recipient"><strong><?php esc_html_e( 'Recipient', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
				<input type="text" id="ar-test-recipient" class="regular-text"
					placeholder="<?php esc_attr_e( 'Leave empty to send it to yourself.', 'smart-remarketing-for-woocommerce' ); ?>">
				<span class="description"><?php esc_html_e( 'E-mail address, phone number, or Telegram chat ID.', 'smart-remarketing-for-woocommerce' ); ?></span>
			</p>
		</div>

		<p>
			<label for="ar-test-message"><strong><?php esc_html_e( 'Message', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
			<textarea id="ar-test-message" rows="3" class="large-text"><?php echo esc_textarea( $settings['sms_template'] ); ?></textarea>
		</p>

		<p>
			<button type="button" class="button button-primary" id="ar-test-send-settings">
				<span class="dashicons dashicons-airplane"></span>
				<?php esc_html_e( 'Send a test to me', 'smart-remarketing-for-woocommerce' ); ?>
			</button>
		</p>
	</div>
</div>
