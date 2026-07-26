<?php
/**
 * Automation tab template.
 *
 * $rules, $rule_stats, $edit_rule, $segments and $notices are prepared by
 * Advanced_Reports_Page::render_automation_tab().
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the including controller method, not globals; the short ar_ prefix avoids collisions.

$ar_form_rule = $edit_rule ? array_merge( array( 'min_hours' => 0 ), $edit_rule ) : array(
	'id'            => '',
	'enabled'       => 1,
	'name'          => '',
	'segment'       => 'never',
	'min_days'      => 7,
	'min_hours'     => 24,
	'cooldown_days' => 90,
	'channel'       => 'email',
	'subject'       => Advanced_Reports_Settings::get( 'email_subject' ),
	'message'       => Advanced_Reports_Settings::get( 'email_body' ),
	'coupon'        => 0,
);

/*
 * Per-trigger metadata: which timing field applies, its label, and a plain
 * explanation shown under the trigger select.
 */
$ar_trigger_meta = array(
	'never'     => array(
		'timing'     => 'days',
		'days_label' => __( 'Days after registration', 'smart-remarketing-for-woocommerce' ),
		'hint'       => __( 'Registered users who have never purchased. The message is sent once the account is older than the days below.', 'smart-remarketing-for-woocommerce' ),
	),
	'abandoned' => array(
		'timing'     => 'hours',
		'days_label' => '',
		'hint'       => __( 'Logged-in users with products left in their cart. The message is sent once the cart has been untouched for the hours below.', 'smart-remarketing-for-woocommerce' ),
	),
	'one_time'  => array(
		'timing'     => 'none',
		'days_label' => '',
		'hint'       => __( 'Customers who bought exactly once. Repetition is controlled only by the cooldown.', 'smart-remarketing-for-woocommerce' ),
	),
	'at_risk'   => array(
		'timing'     => 'none',
		'days_label' => '',
		'hint'       => __( 'Customers whose last purchase is older than the at-risk window in the Settings tab.', 'smart-remarketing-for-woocommerce' ),
	),
	'no_login'  => array(
		'timing'     => 'days',
		'days_label' => __( 'Days since last login', 'smart-remarketing-for-woocommerce' ),
		'hint'       => __( 'Users who have not logged in for the number of days below.', 'smart-remarketing-for-woocommerce' ),
	),
);

$ar_current_meta = isset( $ar_trigger_meta[ $ar_form_rule['segment'] ] ) ? $ar_trigger_meta[ $ar_form_rule['segment'] ] : $ar_trigger_meta['never'];
?>

<div class="wrap advanced-reports-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Smart Remarketing for WooCommerce', 'smart-remarketing-for-woocommerce' ); ?></h1>

	<?php Advanced_Reports_Page::render_tabs( 'automation' ); ?>

	<?php if ( $notices['saved'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule saved.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<?php if ( $notices['deleted'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule deleted.', 'smart-remarketing-for-woocommerce' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! empty( $rules ) ) : ?>
		<div class="advanced-reports-table-container">
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Rule name', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Segment', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Channel', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Enabled', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Runs', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Sent', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Conversions', 'smart-remarketing-for-woocommerce' ); ?></th>
						<th scope="col" class="manage-column"><?php esc_html_e( 'Actions', 'smart-remarketing-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rules as $ar_rule ) : ?>
						<?php
						$ar_stat       = isset( $rule_stats[ $ar_rule['id'] ] ) ? $rule_stats[ $ar_rule['id'] ] : null;
						$ar_delete_url = wp_nonce_url(
							add_query_arg(
								array(
									'action' => 'advanced_reports_delete_automation',
									'rule'   => $ar_rule['id'],
								),
								admin_url( 'admin-post.php' )
							),
							'advanced_reports_automation_delete'
						);
						?>
						<tr>
							<td><strong><?php echo esc_html( $ar_rule['name'] ); ?></strong></td>
							<td><?php echo esc_html( isset( $segments[ $ar_rule['segment'] ] ) ? $segments[ $ar_rule['segment'] ] : $ar_rule['segment'] ); ?></td>
							<td>
								<?php
								if ( 'sms' === $ar_rule['channel'] ) {
									esc_html_e( 'SMS', 'smart-remarketing-for-woocommerce' );
								} elseif ( 'telegram' === $ar_rule['channel'] ) {
									esc_html_e( 'Telegram', 'smart-remarketing-for-woocommerce' );
								} else {
									esc_html_e( 'E-mail', 'smart-remarketing-for-woocommerce' );
								}
								?>
							</td>
							<td>
								<?php if ( ! empty( $ar_rule['enabled'] ) ) : ?>
									<span class="ar-badge ar-badge-success">✓</span>
								<?php else : ?>
									<span class="ar-badge ar-badge-error">—</span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( $ar_stat ? $ar_stat->runs : 0 ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $ar_stat ? $ar_stat->sent : 0 ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $ar_stat ? $ar_stat->converted : 0 ) ); ?></td>
							<td>
								<a class="button button-small" href="<?php echo esc_url( Advanced_Reports_Page::url( array( 'tab' => 'automation', 'edit' => $ar_rule['id'] ) ) ); ?>">
									<?php esc_html_e( 'Edit rule', 'smart-remarketing-for-woocommerce' ); ?>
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
				<span class="dashicons dashicons-controls-repeat"></span>
				<h3><?php esc_html_e( 'No automation rules yet', 'smart-remarketing-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Add a rule below — it will run automatically every hour.', 'smart-remarketing-for-woocommerce' ); ?></p>
			</div>
		</div>
	<?php endif; ?>

	<p>
		<button type="button" class="button button-primary" id="ar-add-rule-toggle">
			<span class="dashicons dashicons-plus-alt2"></span>
			<?php esc_html_e( 'Add rule', 'smart-remarketing-for-woocommerce' ); ?>
		</button>
	</p>

	<div class="advanced-reports-compose<?php echo $edit_rule ? ' ar-open' : ''; ?>" id="ar-rule-form-panel" style="display:<?php echo $edit_rule ? 'block' : 'none'; ?>;">
		<h2><?php echo $edit_rule ? esc_html__( 'Edit rule', 'smart-remarketing-for-woocommerce' ) : esc_html__( 'Add rule', 'smart-remarketing-for-woocommerce' ); ?></h2>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="advanced_reports_save_automation">
			<input type="hidden" name="ar_rule_id" value="<?php echo esc_attr( $ar_form_rule['id'] ); ?>">
			<?php wp_nonce_field( 'advanced_reports_automation' ); ?>

			<div class="ar-step">
				<h3><span class="ar-step-num">1</span> <?php esc_html_e( 'Who receives it?', 'smart-remarketing-for-woocommerce' ); ?></h3>

				<div class="compose-grid">
					<p>
						<label for="ar-rule-name"><strong><?php esc_html_e( 'Rule name', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<input type="text" id="ar-rule-name" name="ar_name" class="regular-text" required
							value="<?php echo esc_attr( $ar_form_rule['name'] ); ?>">
					</p>

					<p>
						<label for="ar-rule-segment"><strong><?php esc_html_e( 'Trigger segment', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<select id="ar-rule-segment" name="ar_segment">
							<?php foreach ( $segments as $ar_seg_key => $ar_seg_label ) : ?>
								<?php $ar_meta = isset( $ar_trigger_meta[ $ar_seg_key ] ) ? $ar_trigger_meta[ $ar_seg_key ] : $ar_trigger_meta['never']; ?>
								<option value="<?php echo esc_attr( $ar_seg_key ); ?>"
									data-timing="<?php echo esc_attr( $ar_meta['timing'] ); ?>"
									data-days-label="<?php echo esc_attr( $ar_meta['days_label'] ); ?>"
									data-hint="<?php echo esc_attr( $ar_meta['hint'] ); ?>"
									<?php selected( $ar_form_rule['segment'], $ar_seg_key ); ?>>
									<?php echo esc_html( $ar_seg_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>

				<p class="ar-trigger-hint" id="ar-trigger-hint"><?php echo esc_html( $ar_current_meta['hint'] ); ?></p>

				<div class="compose-grid">
					<p id="ar-days-field" <?php echo 'days' !== $ar_current_meta['timing'] ? 'style="display:none;"' : ''; ?>>
						<label for="ar-rule-min-days"><strong id="ar-days-label"><?php echo esc_html( $ar_current_meta['days_label'] ? $ar_current_meta['days_label'] : __( 'Days after registration', 'smart-remarketing-for-woocommerce' ) ); ?></strong></label><br>
						<input type="number" id="ar-rule-min-days" name="ar_min_days" min="0" max="3650" class="small-text"
							value="<?php echo esc_attr( $ar_form_rule['min_days'] ); ?>">
					</p>

					<p id="ar-hours-field" <?php echo 'hours' !== $ar_current_meta['timing'] ? 'style="display:none;"' : ''; ?>>
						<label for="ar-rule-min-hours"><strong><?php esc_html_e( 'Cart untouched for (hours)', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
						<input type="number" id="ar-rule-min-hours" name="ar_min_hours" min="0" max="720" class="small-text"
							value="<?php echo esc_attr( $ar_form_rule['min_hours'] ); ?>">
					</p>
				</div>
			</div>

			<div class="ar-step">
				<h3><span class="ar-step-num">2</span> <?php esc_html_e( 'Timing and repetition', 'smart-remarketing-for-woocommerce' ); ?></h3>

				<p>
					<label for="ar-rule-cooldown"><strong><?php esc_html_e( 'Cooldown (days)', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
					<input type="number" id="ar-rule-cooldown" name="ar_cooldown" min="1" max="3650" class="small-text"
						value="<?php echo esc_attr( $ar_form_rule['cooldown_days'] ); ?>">
					<span class="description"><?php esc_html_e( 'A user will not receive this rule again within this many days.', 'smart-remarketing-for-woocommerce' ); ?></span>
				</p>
			</div>

			<div class="ar-step">
				<h3><span class="ar-step-num">3</span> <?php esc_html_e( 'The message', 'smart-remarketing-for-woocommerce' ); ?></h3>

				<p>
					<strong><?php esc_html_e( 'Channel', 'smart-remarketing-for-woocommerce' ); ?></strong><br>
					<label><input type="radio" name="ar_channel" value="email" <?php checked( $ar_form_rule['channel'], 'email' ); ?>> <?php esc_html_e( 'E-mail', 'smart-remarketing-for-woocommerce' ); ?></label>
					&nbsp;
					<label><input type="radio" name="ar_channel" value="sms" <?php checked( $ar_form_rule['channel'], 'sms' ); ?>> <?php esc_html_e( 'SMS', 'smart-remarketing-for-woocommerce' ); ?></label>
					&nbsp;
					<label><input type="radio" name="ar_channel" value="telegram" <?php checked( $ar_form_rule['channel'], 'telegram' ); ?>> <?php esc_html_e( 'Telegram', 'smart-remarketing-for-woocommerce' ); ?></label>
				</p>

				<p>
					<label for="ar-rule-subject"><strong><?php esc_html_e( 'E-mail subject', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
					<input type="text" id="ar-rule-subject" name="ar_subject" class="large-text"
						value="<?php echo esc_attr( $ar_form_rule['subject'] ); ?>">
				</p>

				<p>
					<label for="ar-rule-message"><strong><?php esc_html_e( 'Message', 'smart-remarketing-for-woocommerce' ); ?></strong></label><br>
					<textarea id="ar-rule-message" name="ar_message" rows="5" class="large-text" required><?php echo esc_textarea( $ar_form_rule['message'] ); ?></textarea>
					<span class="description"><?php esc_html_e( 'Placeholders: {first_name}, {last_name}, {display_name}, {email}, {phone}, {site_name}, {coupon}', 'smart-remarketing-for-woocommerce' ); ?></span>
				</p>

				<p>
					<label>
						<input type="checkbox" name="ar_coupon" value="1" <?php checked( ! empty( $ar_form_rule['coupon'] ) ); ?>>
						<?php esc_html_e( 'Create a personal single-use coupon for every recipient (used by the {coupon} placeholder)', 'smart-remarketing-for-woocommerce' ); ?>
					</label>
				</p>
			</div>

			<p class="ar-form-footer">
				<label class="ar-enabled-toggle">
					<input type="checkbox" name="ar_enabled" value="1" <?php checked( ! empty( $ar_form_rule['enabled'] ) ); ?>>
					<strong><?php esc_html_e( 'Enabled', 'smart-remarketing-for-woocommerce' ); ?></strong>
				</label>

				<button type="submit" class="button button-primary button-large">
					<?php esc_html_e( 'Save rule', 'smart-remarketing-for-woocommerce' ); ?>
				</button>
			</p>
		</form>
	</div>

	<div class="ar-help-card">
		<h3><span class="dashicons dashicons-lightbulb"></span> <?php esc_html_e( 'How do automation rules work?', 'smart-remarketing-for-woocommerce' ); ?></h3>

		<ol>
			<li><?php esc_html_e( 'Rules run automatically every hour and message the users who match the trigger at that moment.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Each user receives a rule at most once per cooldown window. Use a very large cooldown to send it only once ever.', 'smart-remarketing-for-woocommerce' ); ?></li>
			<li><?php esc_html_e( 'Unsubscribed users are always skipped. Results appear in the Campaigns tab with the "Auto:" prefix.', 'smart-remarketing-for-woocommerce' ); ?></li>
		</ol>

		<h4><?php esc_html_e( 'Quick recipes', 'smart-remarketing-for-woocommerce' ); ?></h4>

		<div class="ar-recipes">
			<div class="ar-recipe">
				<strong><?php esc_html_e( 'Welcome coupon', 'smart-remarketing-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Never purchased + 7 days + a personal coupon', 'smart-remarketing-for-woocommerce' ); ?></span>
			</div>
			<div class="ar-recipe">
				<strong><?php esc_html_e( 'Cart reminder', 'smart-remarketing-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'Abandoned cart + 24 hours untouched', 'smart-remarketing-for-woocommerce' ); ?></span>
			</div>
			<div class="ar-recipe">
				<strong><?php esc_html_e( 'Win-back', 'smart-remarketing-for-woocommerce' ); ?></strong>
				<span><?php esc_html_e( 'At-risk customers + a personal coupon', 'smart-remarketing-for-woocommerce' ); ?></span>
			</div>
		</div>

		<p class="description"><?php esc_html_e( 'Tip: to try it out, create a rule with "Never purchased", 0 days and cooldown 1 — then check the Campaigns tab after the next hourly run.', 'smart-remarketing-for-woocommerce' ); ?></p>
	</div>
</div>
