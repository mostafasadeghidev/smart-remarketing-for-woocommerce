<?php
/**
 * Developer guide tab template.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the including controller method, not globals; the short ar_ prefix avoids collisions.

$ar_filters = array(
	'advanced_reports_order_statuses'          => __( 'Order statuses that count as a purchase.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_cache_ttl'               => __( 'Segment cache lifetime in seconds.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_phone_meta_keys'         => __( 'User meta keys checked for a phone number.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_sms_providers'           => __( 'Register custom SMS providers.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_digits_send_functions'   => __( 'Candidate Digits send-function names.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_telegram_chat_id_key'    => __( 'User meta key holding the Telegram chat ID.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_max_campaign_recipients' => __( 'Maximum recipients per campaign.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_automation_batch'        => __( 'Maximum users messaged per automation run.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_rfm_limit'               => __( 'Maximum customers analyzed in the RFM tab.', 'smart-remarketing-for-woocommerce' ),
);

$ar_crons = array(
	'advanced_reports_process_queue'   => __( 'Sends queued messages in batches.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_run_automations' => __( 'Runs automation rules every hour.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_daily_snapshot'  => __( 'Records daily segment counts.', 'smart-remarketing-for-woocommerce' ),
	'advanced_reports_weekly_digest'   => __( 'Sends the weekly digest.', 'smart-remarketing-for-woocommerce' ),
);

$ar_cli = array(
	'wp advanced-reports segments'        => __( 'Segment counts.', 'smart-remarketing-for-woocommerce' ),
	'wp advanced-reports run-queue'       => __( 'Process the send queue now.', 'smart-remarketing-for-woocommerce' ),
	'wp advanced-reports run-automations' => __( 'Run automation rules now.', 'smart-remarketing-for-woocommerce' ),
);
?>

<div class="wrap advanced-reports-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ); ?></h1>

	<?php Advanced_Reports_Page::render_tabs( 'guide' ); ?>

	<div class="advanced-reports-header">
		<h2 style="margin-top:0;"><?php esc_html_e( 'Developer guide', 'smart-remarketing-for-woocommerce' ); ?></h2>
	</div>

	<div class="ar-guide-grid">
		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'Message placeholders', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Message placeholders are replaced per recipient when sending.', 'smart-remarketing-for-woocommerce' ); ?></p>
			<code>{first_name} {last_name} {display_name} {email} {phone} {site_name} {coupon}</code>
		</div>

		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'REST API', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<p class="description"><?php esc_html_e( 'All endpoints require the manage_woocommerce capability. Use an Application Password for external access.', 'smart-remarketing-for-woocommerce' ); ?></p>
			<code>GET /wp-json/advanced-reports/v1/segments</code><br>
			<code>GET /wp-json/advanced-reports/v1/segments/{key}/users</code><br>
			<code>GET /wp-json/advanced-reports/v1/campaigns</code>
		</div>

		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'WP-CLI', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<?php foreach ( $ar_cli as $ar_cmd => $ar_desc ) : ?>
				<p><code><?php echo esc_html( $ar_cmd ); ?></code><br><span class="description"><?php echo esc_html( $ar_desc ); ?></span></p>
			<?php endforeach; ?>
		</div>

		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'Cron events', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<?php foreach ( $ar_crons as $ar_hook => $ar_desc ) : ?>
				<p><code><?php echo esc_html( $ar_hook ); ?></code><br><span class="description"><?php echo esc_html( $ar_desc ); ?></span></p>
			<?php endforeach; ?>
		</div>

		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'Telegram', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Telegram bots cannot start a conversation: the user must press Start on your bot first. Store each user\'s chat ID in the telegram_chat_id user meta.', 'smart-remarketing-for-woocommerce' ); ?></p>
			<p class="description"><?php esc_html_e( 'Create a bot with @BotFather and paste the token here. Users need a Telegram chat ID stored in the telegram_chat_id user meta (or use the advanced_reports_telegram_chat_id_key filter).', 'smart-remarketing-for-woocommerce' ); ?></p>
		</div>

		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'Database tables', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<code><?php echo esc_html( $GLOBALS['wpdb']->prefix ); ?>advanced_reports_campaigns</code><br>
			<code><?php echo esc_html( $GLOBALS['wpdb']->prefix ); ?>advanced_reports_recipients</code>
			<p class="description"><?php esc_html_e( 'Updates never delete data. Uninstall removes data only when enabled in the settings.', 'smart-remarketing-for-woocommerce' ); ?></p>
		</div>
	</div>

	<div class="ar-help-card">
		<h3><span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Security reminders', 'smart-remarketing-for-woocommerce' ); ?></h3>
		<ol>
			<li><?php esc_html_e( 'Bot tokens and SMS panel keys are stored unencrypted in the database — anyone with admin or database access can read them.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'The configuration export file contains these keys — treat it like a password and never share or upload it publicly.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'The relay simply forwards requests to Telegram — your bot token travels through it, so keep the Worker address private.', 'smart-remarketing-for-woocommerce' ); ?></li>
		</ol>
	</div>

	<div class="ar-help-card">
		<h3><span class="dashicons dashicons-info"></span> <?php esc_html_e( 'Good to know', 'smart-remarketing-for-woocommerce' ); ?></h3>
		<ol>
			<li><?php esc_html_e( 'Telegram order notifications are fire-and-forget: delivery failures are not logged, so checkout is never slowed down. Use the rule\'s test button to troubleshoot.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'The first run of a new automation rule may match many users at once; the hourly batch cap drains the queue gradually over a few hours — this is expected.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'The "New order note" event without a keyword also fires for WooCommerce\'s automatic status notes — set a keyword to avoid noise.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Order placeholders such as {coupon_line} belong to notification rules; campaigns use the user placeholders such as {first_name} and {coupon} — the two sets are separate.', 'smart-remarketing-for-woocommerce' ); ?></li>
		</ol>
	</div>

	<div class="ar-help-card">
		<h3><span class="dashicons dashicons-shield"></span> <?php esc_html_e( 'Telegram relay setup (for blocked hosts)', 'smart-remarketing-for-woocommerce' ); ?></h3>
		<p class="description"><?php esc_html_e( 'If your server cannot reach api.telegram.org (the connection test fails with a network error), route the plugin through a free relay you control. It takes about five minutes:', 'smart-remarketing-for-woocommerce' ); ?></p>

		<ol>
			<li><?php esc_html_e( 'Create a free account at workers.cloudflare.com and add a new Worker.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Replace the Worker code with the snippet below and click Deploy.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Copy the Worker address (it looks like https://my-relay.your-name.workers.dev).', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Paste that address into "Telegram API relay URL" in the Settings tab and click "Test connection".', 'smart-remarketing-for-woocommerce' ); ?></li>
		</ol>

		<pre class="ar-code-block"><code>export default {
  async fetch(request) {
    const url = new URL(request.url);
    return fetch('https://api.telegram.org' + url.pathname, request);
  }
}</code></pre>

		<p class="description"><?php esc_html_e( 'The relay simply forwards requests to Telegram — your bot token travels through it, so keep the Worker address private.', 'smart-remarketing-for-woocommerce' ); ?></p>
	</div>

	<div class="ar-guide-card" style="margin: 16px 0;">
		<h3><?php esc_html_e( 'Registering a custom SMS provider', 'smart-remarketing-for-woocommerce' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Add your own gateway with a few lines in a small plugin or your theme functions.php — the new provider ID then appears in the settings and can be used in country-routing rules:', 'smart-remarketing-for-woocommerce' ); ?></p>

		<pre class="ar-code-block"><code>add_filter( 'advanced_reports_sms_providers', function ( $providers ) {
    $providers['my_gateway'] = array(
        'label'    => 'My Gateway',
        'callback' => function ( $phone, $message ) {
            $response = wp_remote_post( 'https://gateway.example/send', array(
                'body' => array( 'to' => $phone, 'text' => $message ),
            ) );
            if ( is_wp_error( $response ) ) {
                return $response;
            }
            return 200 === wp_remote_retrieve_response_code( $response )
                ? true
                : new WP_Error( 'failed', 'Gateway rejected the message.' );
        },
    );
    return $providers;
} );</code></pre>
	</div>

	<?php
	$ar_architecture = array(
		'class-advanced-reports.php'               => __( 'Main class: hook wiring, dashboard widget, digest, unsubscribe.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-segments.php'      => __( 'Segment queries for both order storages, RFM, trends.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-campaigns.php'     => __( 'Campaigns, A/B split, scheduling, conversion and revenue tracking.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-messaging.php'     => __( 'Channels (e-mail / SMS / Telegram), providers, routing, send queue.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-automation.php'    => __( 'Automation rules and the hourly runner.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-notifications.php' => __( 'Instant Telegram order notifications.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-coupons.php'       => __( 'Personal single-use coupon generation.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-export.php'        => __( 'Batched CSV exports.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-api.php'           => __( 'REST routes and WP-CLI commands.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-settings.php'      => __( 'Settings storage and sanitization.', 'smart-remarketing-for-woocommerce' ),
		'class-advanced-reports-page.php'          => __( 'Admin page controller (all tabs).', 'smart-remarketing-for-woocommerce' ),
	);
	?>
	<div class="advanced-reports-table-container">
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Architecture', 'smart-remarketing-for-woocommerce' ); ?></th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Responsibility', 'smart-remarketing-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $ar_architecture as $ar_file => $ar_role ) : ?>
					<tr>
						<td><code><?php echo esc_html( $ar_file ); ?></code></td>
						<td><?php echo esc_html( $ar_role ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="ar-guide-grid">
		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'Data storage', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Two custom tables hold campaigns and their recipients. Options store settings, automation rules, notification rules and trend history. Follow-up data lives in user meta.', 'smart-remarketing-for-woocommerce' ); ?></p>
			<code>advanced_reports_settings</code><br>
			<code>advanced_reports_automations</code><br>
			<code>advanced_reports_notifications</code><br>
			<code>_advanced_reports_status</code> <code>_advanced_reports_note</code><br>
			<code>_advanced_reports_followup_date</code> <code>_advanced_reports_optout</code>
		</div>

		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'Unsubscribe links', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Every campaign e-mail carries a tokenized unsubscribe link. A valid click sets the _advanced_reports_optout user meta, and opted-out users are excluded from all campaigns and automation rules.', 'smart-remarketing-for-woocommerce' ); ?></p>
		</div>

		<div class="ar-guide-card">
			<h3><?php esc_html_e( 'Translations', 'smart-remarketing-for-woocommerce' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Shipped locales: Persian (fa_IR), Kurdish Sorani (ckb) and Kurdish Kurmanji (kmr). Edit the .po files in the languages folder and rebuild the binary catalogs with the build-mo.ps1 script.', 'smart-remarketing-for-woocommerce' ); ?></p>
			<code>pwsh ./build-mo.ps1</code>
		</div>
	</div>

	<div class="advanced-reports-table-container">
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Filter', 'smart-remarketing-for-woocommerce' ); ?></th>
					<th scope="col" class="manage-column"><?php esc_html_e( 'Available filters for developers:', 'smart-remarketing-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $ar_filters as $ar_filter => $ar_desc ) : ?>
					<tr>
						<td><code><?php echo esc_html( $ar_filter ); ?></code></td>
						<td><?php echo esc_html( $ar_desc ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
