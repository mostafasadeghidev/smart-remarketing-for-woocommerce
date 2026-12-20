<?php
/**
 * Messaging channels: e-mail and SMS with pluggable providers.
 *
 * Built-in SMS providers: Twilio (global), a generic webhook that works with
 * any SMS panel worldwide, plus Kavenegar, MeliPayamak and Faraz SMS. More
 * providers can be added with the advanced_reports_sms_providers filter.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends messages and processes the campaign queue.
 */
class Advanced_Reports_Messaging {

	/**
	 * Segments data source.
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
	 * Available SMS providers, including auto-detected adapters for SMS
	 * plugins that are already installed and active on the site.
	 *
	 * @return array id => array( label, callback, detected? )
	 */
	public function get_providers() {
		$providers = array(
			'webhook'     => array(
				'label'    => __( 'Custom webhook (works with any SMS panel)', 'smart-remarketing-for-woocommerce' ),
				'callback' => array( $this, 'send_webhook' ),
			),
			'twilio'      => array(
				'label'    => 'Twilio',
				'callback' => array( $this, 'send_twilio' ),
			),
			'kavenegar'   => array(
				'label'    => 'Kavenegar',
				'callback' => array( $this, 'send_kavenegar' ),
			),
			'melipayamak' => array(
				'label'    => 'MeliPayamak',
				'callback' => array( $this, 'send_melipayamak' ),
			),
			'ippanel'     => array(
				'label'    => 'IPPanel',
				'callback' => array( $this, 'send_ippanel' ),
			),
			'whatsapp'    => array(
				'label'    => 'WhatsApp Cloud API',
				'callback' => array( $this, 'send_whatsapp' ),
			),
			'farazsms'    => array(
				'label'    => 'Faraz SMS',
				'callback' => array( $this, 'send_farazsms' ),
			),
		);

		// WP SMS (200+ gateways worldwide) exposes a documented public API.
		if ( function_exists( 'wp_sms_send' ) ) {
			$providers['wp_sms'] = array(
				'label'    => __( 'WP SMS plugin (installed)', 'smart-remarketing-for-woocommerce' ),
				'callback' => array( $this, 'send_via_wp_sms' ),
				'detected' => true,
			);
		}

		// PersianWooCommerce SMS (dozens of Iranian gateways).
		if ( function_exists( 'PWSMS' ) && is_callable( array( PWSMS(), 'send_sms' ) ) ) {
			$providers['pwsms'] = array(
				'label'    => __( 'PersianWooCommerce SMS plugin (installed)', 'smart-remarketing-for-woocommerce' ),
				'callback' => array( $this, 'send_via_pwsms' ),
				'detected' => true,
			);
		}

		// Digits: best-effort — only offered when a known send function exists.
		if ( '' !== $this->detect_digits_send_function() ) {
			$providers['digits'] = array(
				'label'    => __( 'Digits plugin (installed)', 'smart-remarketing-for-woocommerce' ),
				'callback' => array( $this, 'send_via_digits' ),
				'detected' => true,
			);
		}

		/**
		 * Filter the available SMS providers.
		 *
		 * Each entry: id => array( 'label' => string, 'callback' => callable( $phone, $message ) ).
		 *
		 * @param array $providers Providers.
		 */
		return apply_filters( 'advanced_reports_sms_providers', $providers );
	}

	/**
	 * The provider used when no routing rule matches.
	 *
	 * Falls back to the first auto-detected SMS plugin when nothing is
	 * configured, so most sites work with zero configuration.
	 *
	 * @param array|null $providers Provider list (optional).
	 * @return string Provider ID or empty string.
	 */
	public function get_default_provider_id( $providers = null ) {
		if ( null === $providers ) {
			$providers = $this->get_providers();
		}

		$configured = Advanced_Reports_Settings::get( 'sms_provider' );
		if ( '' !== $configured && isset( $providers[ $configured ] ) ) {
			return $configured;
		}

		foreach ( $providers as $id => $provider ) {
			if ( ! empty( $provider['detected'] ) ) {
				return $id;
			}
		}

		return '';
	}

	/**
	 * Country-based routing rules from the settings.
	 *
	 * One rule per line as "country code = provider ID" (e.g. 98=kavenegar).
	 * Longer prefixes win.
	 *
	 * @return array prefix => provider ID
	 */
	public function get_routing_rules() {
		$raw   = (string) Advanced_Reports_Settings::get( 'routing_rules' );
		$rules = array();

		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			if ( preg_match( '/^\s*\+?(\d{1,4})\s*=\s*([a-z0-9_\-]+)\s*$/i', $line, $matches ) ) {
				$rules[ $matches[1] ] = strtolower( $matches[2] );
			}
		}

		uksort(
			$rules,
			static function ( $a, $b ) {
				return strlen( (string) $b ) - strlen( (string) $a );
			}
		);

		return $rules;
	}

	/**
	 * Pick the provider for a phone number: routing rules first, then the
	 * default provider.
	 *
	 * @param string     $phone     Normalized phone number.
	 * @param array|null $providers Provider list (optional).
	 * @return string Provider ID or empty string.
	 */
	public function resolve_provider( $phone, $providers = null ) {
		if ( null === $providers ) {
			$providers = $this->get_providers();
		}

		$digits = ltrim( (string) $phone, '+' );

		foreach ( $this->get_routing_rules() as $prefix => $provider_id ) {
			if ( isset( $providers[ $provider_id ] ) && 0 === strpos( $digits, (string) $prefix ) ) {
				return $provider_id;
			}
		}

		return $this->get_default_provider_id( $providers );
	}

	/**
	 * Whether SMS sending is possible (configured, auto-detected or routed).
	 *
	 * @return bool
	 */
	public function sms_is_configured() {
		$providers = $this->get_providers();

		if ( '' !== $this->get_default_provider_id( $providers ) ) {
			return true;
		}

		foreach ( $this->get_routing_rules() as $provider_id ) {
			if ( isset( $providers[ $provider_id ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Send one SMS through the resolved provider.
	 *
	 * @param string $phone   Recipient phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_sms( $phone, $message ) {
		$phone = $this->normalize_phone( $phone );
		if ( '' === $phone ) {
			return new WP_Error( 'no_phone', __( 'The user has no phone number.', 'smart-remarketing-for-woocommerce' ) );
		}

		$providers = $this->get_providers();
		$provider  = $this->resolve_provider( $phone, $providers );

		if ( '' === $provider || ! isset( $providers[ $provider ] ) ) {
			return new WP_Error( 'no_provider', __( 'No SMS provider is configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		return call_user_func( $providers[ $provider ]['callback'], $phone, $message );
	}

	/**
	 * Adapter: WP SMS plugin (wp_sms_send public API).
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_via_wp_sms( $phone, $message ) {
		if ( ! function_exists( 'wp_sms_send' ) ) {
			return new WP_Error( 'wp_sms_missing', __( 'The WP SMS plugin is not active.', 'smart-remarketing-for-woocommerce' ) );
		}

		$result = wp_sms_send( array( $phone ), $message );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( false === $result || null === $result ) {
			return new WP_Error( 'wp_sms_failed', __( 'The installed SMS plugin could not send the message.', 'smart-remarketing-for-woocommerce' ) );
		}

		return true;
	}

	/**
	 * Adapter: PersianWooCommerce SMS plugin.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_via_pwsms( $phone, $message ) {
		if ( ! function_exists( 'PWSMS' ) || ! is_callable( array( PWSMS(), 'send_sms' ) ) ) {
			return new WP_Error( 'pwsms_missing', __( 'The installed SMS plugin does not expose a compatible sending function.', 'smart-remarketing-for-woocommerce' ) );
		}

		$result = PWSMS()->send_sms(
			array(
				'mobile'  => $phone,
				'message' => $message,
			)
		);

		if ( true === $result || 1 === $result ) {
			return true;
		}

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_Error(
			'pwsms_failed',
			is_string( $result ) && '' !== $result
				? sanitize_text_field( $result )
				: __( 'The installed SMS plugin could not send the message.', 'smart-remarketing-for-woocommerce' )
		);
	}

	/**
	 * Adapter: Digits plugin (best-effort).
	 *
	 * Digits has no stable public send API, so this adapter only activates
	 * when a known send function exists. Additional function names can be
	 * registered with the advanced_reports_digits_send_functions filter.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_via_digits( $phone, $message ) {
		$function = $this->detect_digits_send_function();

		if ( '' === $function ) {
			return new WP_Error( 'digits_missing', __( 'The installed SMS plugin does not expose a compatible sending function.', 'smart-remarketing-for-woocommerce' ) );
		}

		$result = call_user_func( $function, $phone, $message );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( false === $result || null === $result ) {
			return new WP_Error( 'digits_failed', __( 'The installed SMS plugin could not send the message.', 'smart-remarketing-for-woocommerce' ) );
		}

		return true;
	}

	/**
	 * First available Digits send function, if any.
	 *
	 * @return string Function name or empty string.
	 */
	private function detect_digits_send_function() {
		/**
		 * Filter the candidate Digits send-function names.
		 *
		 * @param string[] $functions Function names checked in order.
		 */
		$candidates = apply_filters(
			'advanced_reports_digits_send_functions',
			array( 'digits_send_sms', 'digit_send_sms', 'digits_sms_send' )
		);

		foreach ( (array) $candidates as $function ) {
			if ( is_string( $function ) && function_exists( $function ) ) {
				return $function;
			}
		}

		return '';
	}

	/**
	 * Send one e-mail, wrapped in the WooCommerce e-mail template (store
	 * header, colors and footer) with inlined styles when available.
	 *
	 * @param string $to      Recipient address.
	 * @param string $subject Subject line.
	 * @param string $body    Body (plain text or simple HTML).
	 * @return true|WP_Error
	 */
	public function send_email( $to, $subject, $body ) {
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'bad_email', __( 'Invalid e-mail address.', 'smart-remarketing-for-woocommerce' ) );
		}

		$subject = wp_strip_all_tags( $subject );
		$html    = wpautop( wp_kses_post( $body ) );

		if ( function_exists( 'WC' ) && is_callable( array( WC(), 'mailer' ) ) ) {
			$mailer  = WC()->mailer();
			$wrapped = $mailer->wrap_message( $subject, $html );
			$sent    = $mailer->send( $to, $subject, $wrapped, "Content-Type: text/html; charset=UTF-8\r\n" );
		} else {
			$sent = wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
		}

		return $sent ? true : new WP_Error( 'mail_failed', __( 'wp_mail() failed. Check your site e-mail configuration.', 'smart-remarketing-for-woocommerce' ) );
	}

	/**
	 * Whether marketing sends are currently paused by quiet hours.
	 *
	 * Order notifications are operational and ignore quiet hours on purpose.
	 *
	 * @return bool
	 */
	public function in_quiet_hours() {
		$start = Advanced_Reports_Settings::get( 'quiet_start' );
		$end   = Advanced_Reports_Settings::get( 'quiet_end' );

		if ( '' === $start || '' === $end || (int) $start === (int) $end ) {
			return false;
		}

		$start = (int) $start;
		$end   = (int) $end;
		$hour  = (int) current_time( 'G' );

		// Window may wrap past midnight (e.g. 22 → 8).
		if ( $start < $end ) {
			return $hour >= $start && $hour < $end;
		}

		return $hour >= $start || $hour < $end;
	}

	/**
	 * Timestamp of the next quiet-hours end (site timezone).
	 *
	 * @return int
	 */
	public function quiet_hours_end_timestamp() {
		$end  = (int) Advanced_Reports_Settings::get( 'quiet_end' );
		$now  = (int) current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		$next = strtotime( gmdate( 'Y-m-d ', $now ) . $end . ':00:00' );

		if ( $next <= $now ) {
			$next += DAY_IN_SECONDS;
		}

		// Convert the site-time delta back to a real UTC timestamp.
		return time() + ( $next - $now );
	}

	/**
	 * Normalize a phone number for sending and wa.me links.
	 *
	 * A leading 00 becomes +, and a leading 0 is replaced with the default
	 * country code from the settings (works for every country).
	 *
	 * @param string $raw Raw phone number.
	 * @return string
	 */
	public function normalize_phone( $raw ) {
		$phone = preg_replace( '/[^0-9+]/', '', (string) $raw );

		if ( '' === $phone ) {
			return '';
		}

		if ( 0 === strpos( $phone, '00' ) ) {
			$phone = '+' . substr( $phone, 2 );
		}

		$country_code = Advanced_Reports_Settings::get( 'phone_country_code' );

		if ( '' !== $country_code && 0 === strpos( $phone, '0' ) && strlen( $phone ) > 5 ) {
			$phone = '+' . $country_code . substr( $phone, 1 );
		}

		return $phone;
	}

	/**
	 * Replace message placeholders for a user.
	 *
	 * @param string  $text   Template text.
	 * @param WP_User $user   User object.
	 * @param string  $coupon Personal coupon code (optional).
	 * @return string
	 */
	public function replace_placeholders( $text, $user, $coupon = '' ) {
		list( $first, $last ) = $this->segments->get_user_names( $user->ID, $user->display_name );

		return str_replace(
			array( '{first_name}', '{last_name}', '{display_name}', '{email}', '{phone}', '{site_name}', '{coupon}' ),
			array( $first, $last, $user->display_name, $user->user_email, $this->segments->get_user_phone( $user->ID ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $coupon ),
			(string) $text
		);
	}

	/**
	 * Process pending campaign recipients.
	 *
	 * Runs inline right after a campaign is created and again from WP-Cron
	 * until the queue is empty.
	 *
	 * @param int $batch Batch size.
	 */
	public function process_queue( $batch = 25 ) {
		// Quiet hours: pause marketing sends and resume in the morning.
		if ( $this->in_quiet_hours() ) {
			if ( ! wp_next_scheduled( 'advanced_reports_process_queue' ) ) {
				wp_schedule_single_event( $this->quiet_hours_end_timestamp(), 'advanced_reports_process_queue' );
			}
			return;
		}

		global $wpdb;

		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';

		$now = current_time( 'mysql', true );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT r.id, r.campaign_id, r.user_id, r.recipient, r.coupon_code,
					c.channel, c.subject, c.message, c.coupon_enabled
				 FROM {$recipients_table} r
				 INNER JOIN {$campaigns_table} c ON c.id = r.campaign_id
				 WHERE r.status = 'pending'
				 AND ( c.scheduled_at IS NULL OR c.scheduled_at <= %s )
				 ORDER BY r.id ASC
				 LIMIT %d",
				$now,
				max( 1, (int) $batch )
			)
		);
		// phpcs:enable

		if ( empty( $rows ) ) {
			return;
		}

		$coupons      = advanced_reports()->coupons;
		$sent_count   = 0;
		$failed_count = 0;

		foreach ( $rows as $row ) {
			$user = get_userdata( $row->user_id );

			if ( ! $user ) {
				$this->finish_recipient( $row, 'failed', __( 'User no longer exists.', 'smart-remarketing-for-woocommerce' ) );
				++$failed_count;
				continue;
			}

			$coupon_code = $row->coupon_code;
			if ( $row->coupon_enabled && '' === $coupon_code ) {
				$coupon_code = $coupons->generate_for_user( $user->ID, $user->user_email, $row->campaign_id );
			}

			$message = $this->replace_placeholders( $row->message, $user, $coupon_code );

			if ( 'sms' === $row->channel ) {
				$result = $this->send_sms( $row->recipient, $message );
			} elseif ( 'telegram' === $row->channel ) {
				$result = $this->send_telegram( $row->recipient, $message );
			} else {
				$subject = $this->replace_placeholders( $row->subject, $user, $coupon_code );

				// Every marketing e-mail carries an unsubscribe link.
				$message .= "\n\n" . '<a href="' . esc_url( Advanced_Reports::unsubscribe_url( $user->ID ) ) . '">'
					. esc_html__( 'Unsubscribe from these e-mails', 'smart-remarketing-for-woocommerce' ) . '</a>';

				$result = $this->send_email( $row->recipient, $subject, $message );
			}

			if ( is_wp_error( $result ) ) {
				$this->finish_recipient( $row, 'failed', $result->get_error_message(), $coupon_code );
				++$failed_count;

				Advanced_Reports_Logger::log(
					'campaign',
					'error',
					sprintf(
						/* translators: 1: recipient address or number, 2: error message. */
						__( 'Send to %1$s failed: %2$s', 'smart-remarketing-for-woocommerce' ),
						$row->recipient,
						$result->get_error_message()
					),
					'#' . $row->campaign_id
				);
			} else {
				$this->finish_recipient( $row, 'sent', '', $coupon_code );
				++$sent_count;

				Advanced_Reports_Logger::debug(
					'campaign',
					sprintf(
						/* translators: %s: recipient address or number. */
						__( 'Message sent to %s.', 'smart-remarketing-for-woocommerce' ),
						$row->recipient
					),
					'#' . $row->campaign_id
				);
			}
		}

		Advanced_Reports_Logger::log(
			'campaign',
			$failed_count > 0 ? 'error' : 'ok',
			sprintf(
				/* translators: 1: processed count, 2: sent count, 3: failed count. */
				__( 'Queue run: %1$d processed, %2$d sent, %3$d failed.', 'smart-remarketing-for-woocommerce' ),
				count( $rows ),
				$sent_count,
				$failed_count
			)
		);

		// More due messages? Schedule the next batch.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff., WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin tables: names from $wpdb->prefix, values prepared; the queue needs a fresh count.
		$pending = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$recipients_table} r
				 INNER JOIN {$campaigns_table} c ON c.id = r.campaign_id
				 WHERE r.status = 'pending'
				 AND ( c.scheduled_at IS NULL OR c.scheduled_at <= %s )",
				$now
			)
		);
		// phpcs:enable

		if ( $pending > 0 && ! wp_next_scheduled( 'advanced_reports_process_queue' ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, 'advanced_reports_process_queue' );
		}
	}

	/**
	 * Whether the Telegram channel is configured.
	 *
	 * @return bool
	 */
	public function telegram_is_configured() {
		return '' !== Advanced_Reports_Settings::get( 'telegram_bot_token' );
	}

	/**
	 * Send one Telegram message via the Bot API.
	 *
	 * @param string $chat_id  Telegram chat ID or public @channelusername.
	 * @param string $message  Message text.
	 * @param bool   $blocking Wait for the response (false = fire and forget,
	 *                         used by order notifications so checkout never waits).
	 * @return true|WP_Error
	 */
	public function send_telegram( $chat_id, $message, $blocking = true ) {
		$token = Advanced_Reports_Settings::get( 'telegram_bot_token' );

		if ( '' === $token ) {
			return new WP_Error( 'telegram_config', __( 'Telegram is not configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		if ( '' === trim( (string) $chat_id ) ) {
			return new WP_Error( 'telegram_chat', __( 'The user has no Telegram chat ID.', 'smart-remarketing-for-woocommerce' ) );
		}

		$response = wp_remote_post(
			$this->telegram_api_base() . '/bot' . rawurlencode( $token ) . '/sendMessage',
			array(
				'timeout'  => $blocking ? 15 : 3,
				'blocking' => $blocking,
				'body'     => array(
					'chat_id' => $chat_id,
					'text'    => $message,
				),
			)
		);

		if ( ! $blocking ) {
			return is_wp_error( $response ) ? $response : true;
		}

		return $this->interpret_response( $response, array( 200 ) );
	}

	/**
	 * Send a test message to the current admin or a custom recipient.
	 *
	 * @param string $channel   'email', 'sms' or 'telegram'.
	 * @param string $subject   E-mail subject.
	 * @param string $message   Message text.
	 * @param string $recipient Optional custom recipient (e-mail / phone / chat ID).
	 * @return true|WP_Error
	 */
	public function send_test( $channel, $subject, $message, $recipient = '' ) {
		$user = wp_get_current_user();

		if ( ! $user || ! $user->exists() ) {
			return new WP_Error( 'no_user', __( 'User no longer exists.', 'smart-remarketing-for-woocommerce' ) );
		}

		$message = $this->replace_placeholders( $message, $user, 'TEST-1234' );
		$subject = $this->replace_placeholders( '' !== $subject ? $subject : 'Test', $user, 'TEST-1234' );

		if ( 'sms' === $channel ) {
			$to = ( '' !== $recipient ) ? $recipient : $this->segments->get_user_phone( $user->ID );
			return $this->send_sms( $to, $message );
		}

		if ( 'telegram' === $channel ) {
			$chat_key = apply_filters( 'advanced_reports_telegram_chat_id_key', 'telegram_chat_id' );
			$to       = ( '' !== $recipient ) ? $recipient : get_user_meta( $user->ID, $chat_key, true );
			return $this->send_telegram( $to, $message );
		}

		$to = ( '' !== $recipient ) ? $recipient : $user->user_email;
		return $this->send_email( $to, $subject, $message );
	}

	/**
	 * Store the result for one recipient and update campaign counters.
	 *
	 * @param object $row         Recipient row.
	 * @param string $status      'sent' or 'failed'.
	 * @param string $error       Error message when failed.
	 * @param string $coupon_code Generated coupon code.
	 */
	private function finish_recipient( $row, $status, $error = '', $coupon_code = '' ) {
		global $wpdb;

		$recipients_table = $wpdb->prefix . 'advanced_reports_recipients';
		$campaigns_table  = $wpdb->prefix . 'advanced_reports_campaigns';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- custom plugin table: the name is built from $wpdb->prefix and every value goes through $wpdb->prepare(); passing the replacements as an array confuses the sniff.
		$wpdb->update(
			$recipients_table,
			array(
				'status'      => $status,
				'error'       => $error,
				'coupon_code' => $coupon_code,
			),
			array( 'id' => $row->id ),
			array( '%s', '%s', '%s' ),
			array( '%d' )
		);

		$column = ( 'sent' === $status ) ? 'sent' : 'failed';
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- column name is a fixed internal value.
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$campaigns_table} SET {$column} = {$column} + 1 WHERE id = %d",
				$row->campaign_id
			)
		);
		// phpcs:enable
	}

	/**
	 * Twilio provider.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_twilio( $phone, $message ) {
		$sid   = Advanced_Reports_Settings::get( 'twilio_sid' );
		$token = Advanced_Reports_Settings::get( 'twilio_token' );
		$from  = Advanced_Reports_Settings::get( 'twilio_from' );

		if ( '' === $sid || '' === $token || '' === $from ) {
			return new WP_Error( 'twilio_config', __( 'Twilio is not fully configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$response = wp_remote_post(
			'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode( $sid ) . '/Messages.json',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( $sid . ':' . $token ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				),
				'body'    => array(
					'From' => $from,
					'To'   => $phone,
					'Body' => $message,
				),
			)
		);

		return $this->interpret_response( $response, array( 200, 201 ) );
	}

	/**
	 * Kavenegar provider.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_kavenegar( $phone, $message ) {
		$key    = Advanced_Reports_Settings::get( 'kavenegar_key' );
		$sender = Advanced_Reports_Settings::get( 'kavenegar_sender' );

		if ( '' === $key ) {
			return new WP_Error( 'kavenegar_config', __( 'Kavenegar is not fully configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$response = wp_remote_post(
			'https://api.kavenegar.com/v1/' . rawurlencode( $key ) . '/sms/send.json',
			array(
				'timeout' => 15,
				'body'    => array(
					'receptor' => $phone,
					'sender'   => $sender,
					'message'  => $message,
				),
			)
		);

		return $this->interpret_response( $response, array( 200 ) );
	}

	/**
	 * MeliPayamak provider.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_melipayamak( $phone, $message ) {
		$username = Advanced_Reports_Settings::get( 'melipayamak_user' );
		$password = Advanced_Reports_Settings::get( 'melipayamak_pass' );
		$from     = Advanced_Reports_Settings::get( 'melipayamak_from' );

		if ( '' === $username || '' === $password || '' === $from ) {
			return new WP_Error( 'melipayamak_config', __( 'MeliPayamak is not fully configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$response = wp_remote_post(
			'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'username' => $username,
						'password' => $password,
						'to'       => $phone,
						'from'     => $from,
						'text'     => $message,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === wp_remote_retrieve_response_code( $response ) && isset( $body['RetStatus'] ) && 1 === (int) $body['RetStatus'] ) {
			return true;
		}

		return new WP_Error(
			'melipayamak_failed',
			isset( $body['StrRetStatus'] ) ? sanitize_text_field( $body['StrRetStatus'] ) : __( 'The SMS provider rejected the message.', 'smart-remarketing-for-woocommerce' )
		);
	}

	/**
	 * IPPanel provider (api2.ippanel.com webservice).
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_ippanel( $phone, $message ) {
		$key    = Advanced_Reports_Settings::get( 'ippanel_key' );
		$sender = Advanced_Reports_Settings::get( 'ippanel_sender' );

		if ( '' === $key || '' === $sender ) {
			return new WP_Error( 'ippanel_config', __( 'IPPanel is not fully configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$response = wp_remote_post(
			'https://api2.ippanel.com/api/v1/sms/send/webservice/single',
			array(
				'timeout' => 15,
				'headers' => array(
					'apikey'       => $key,
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'recipient' => array( $phone ),
						'sender'    => $sender,
						'message'   => $message,
					)
				),
			)
		);

		return $this->interpret_response( $response, array( 200, 201 ) );
	}

	/**
	 * Faraz SMS provider (official api.iranpayamak.com web service).
	 *
	 * Uses simple SMS by default. When a pattern code is saved, the same
	 * campaign text is sent through the pattern endpoint instead.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_farazsms( $phone, $message ) {
		$key  = Advanced_Reports_Settings::get( 'farazsms_key' );
		$line = Advanced_Reports_Settings::get( 'farazsms_line' );

		if ( '' === $key || '' === $line ) {
			return new WP_Error( 'farazsms_config', __( 'Faraz SMS is not fully configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$recipient = $this->farazsms_recipient( $phone );
		$pattern   = Advanced_Reports_Settings::get( 'farazsms_pattern' );

		if ( '' !== $pattern ) {
			$attribute = Advanced_Reports_Settings::get( 'farazsms_pattern_attr' );
			if ( '' === $attribute ) {
				$attribute = 'message';
			}

			return $this->send_farazsms_pattern(
				$recipient,
				$pattern,
				array( $attribute => (string) $message )
			);
		}

		return $this->farazsms_request(
			'/ws/v1/sms/simple',
			array(
				'text'          => $message,
				'recipients'    => array( $recipient ),
				'line_number'   => $line,
				'number_format' => 'english',
			)
		);
	}

	/**
	 * Send one Faraz SMS pattern / verify message.
	 *
	 * @param string $phone      Recipient phone number.
	 * @param string $code       Pattern code from the Faraz SMS panel.
	 * @param array  $attributes Pattern attribute map (name => value).
	 * @return true|WP_Error
	 */
	public function send_farazsms_pattern( $phone, $code, $attributes = array() ) {
		$key  = Advanced_Reports_Settings::get( 'farazsms_key' );
		$line = Advanced_Reports_Settings::get( 'farazsms_line' );

		if ( '' === $key || '' === $line ) {
			return new WP_Error( 'farazsms_config', __( 'Faraz SMS is not fully configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		if ( '' === trim( (string) $code ) ) {
			return new WP_Error( 'farazsms_pattern', __( 'The Faraz SMS pattern code is missing.', 'smart-remarketing-for-woocommerce' ) );
		}

		$payload_attributes = array();
		foreach ( (array) $attributes as $name => $value ) {
			$payload_attributes[ (string) $name ] = (string) $value;
		}

		return $this->farazsms_request(
			'/ws/v1/sms/pattern',
			array(
				'code'          => (string) $code,
				'recipient'     => $this->farazsms_recipient( $phone ),
				'attributes'    => empty( $payload_attributes ) ? new stdClass() : $payload_attributes,
				'line_number'   => $line,
				'number_format' => 'english',
			)
		);
	}

	/**
	 * POST a JSON payload to the official Faraz SMS web service.
	 *
	 * @param string $path    API path beginning with /ws/.
	 * @param array  $payload Request body.
	 * @return true|WP_Error
	 */
	private function farazsms_request( $path, $payload ) {
		$key = Advanced_Reports_Settings::get( 'farazsms_key' );

		$response = wp_remote_post(
			'https://api.iranpayamak.com' . $path,
			array(
				'timeout' => 15,
				'headers' => array(
					'Api-Key'      => $key,
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		return $this->interpret_farazsms_response( $response );
	}

	/**
	 * Convert a normalized phone number to the 09xxxxxxxxx format Faraz SMS expects.
	 *
	 * @param string $phone Phone number.
	 * @return string
	 */
	private function farazsms_recipient( $phone ) {
		$digits = preg_replace( '/\D/', '', (string) $phone );

		if ( 0 === strpos( $digits, '0098' ) ) {
			$digits = substr( $digits, 4 );
		} elseif ( 0 === strpos( $digits, '98' ) && strlen( $digits ) >= 12 ) {
			$digits = substr( $digits, 2 );
		}

		if ( 10 === strlen( $digits ) && '9' === $digits[0] ) {
			$digits = '0' . $digits;
		}

		return $digits;
	}

	/**
	 * Turn a Faraz SMS HTTP response into true|WP_Error.
	 *
	 * @param array|WP_Error $response wp_remote_* response.
	 * @return true|WP_Error
	 */
	private function interpret_farazsms_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( in_array( $code, array( 200, 201 ), true ) && is_array( $body ) && isset( $body['status'] ) && 'success' === $body['status'] ) {
			return true;
		}

		if ( in_array( $code, array( 200, 201 ), true ) && ( ! is_array( $body ) || ! isset( $body['status'] ) ) ) {
			return true;
		}

		$message = '';
		if ( is_array( $body ) ) {
			if ( ! empty( $body['message'] ) && is_string( $body['message'] ) ) {
				$message = $body['message'];
			} elseif ( ! empty( $body['messages'] ) && is_string( $body['messages'] ) ) {
				$message = $body['messages'];
			}
		}

		return new WP_Error(
			'farazsms_failed',
			'' !== $message
				? sanitize_text_field( $message )
				: sprintf(
					/* translators: %d: HTTP status code returned by the SMS provider. */
					__( 'The SMS provider returned HTTP %d.', 'smart-remarketing-for-woocommerce' ),
					$code
				)
		);
	}

	/**
	 * WhatsApp Cloud API provider (Meta Graph API).
	 *
	 * Note: business-initiated messages outside the 24-hour customer window
	 * require a pre-approved template on Meta's side.
	 *
	 * @param string $phone   E.164 phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_whatsapp( $phone, $message ) {
		$token    = Advanced_Reports_Settings::get( 'whatsapp_token' );
		$phone_id = Advanced_Reports_Settings::get( 'whatsapp_phone_id' );

		if ( '' === $token || '' === $phone_id ) {
			return new WP_Error( 'whatsapp_config', __( 'WhatsApp Cloud API is not fully configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$response = wp_remote_post(
			'https://graph.facebook.com/v19.0/' . rawurlencode( $phone_id ) . '/messages',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'messaging_product' => 'whatsapp',
						'to'                => ltrim( $phone, '+' ),
						'type'              => 'text',
						'text'              => array( 'body' => $message ),
					)
				),
			)
		);

		return $this->interpret_response( $response, array( 200, 201 ) );
	}

	/**
	 * Base URL of the Telegram Bot API.
	 *
	 * Configurable so hosts where api.telegram.org is blocked can point the
	 * plugin at a relay (e.g. a Cloudflare Worker) that forwards requests.
	 *
	 * @return string
	 */
	public function telegram_api_base() {
		$base = trim( (string) Advanced_Reports_Settings::get( 'telegram_api_base' ) );
		return '' !== $base ? untrailingslashit( $base ) : 'https://api.telegram.org';
	}

	/**
	 * Verify the bot token by calling getMe.
	 *
	 * @param string $token Token to check (empty = saved token).
	 * @return string|WP_Error Bot username on success.
	 */
	public function check_telegram( $token = '' ) {
		$token = '' !== trim( (string) $token ) ? trim( (string) $token ) : Advanced_Reports_Settings::get( 'telegram_bot_token' );

		if ( '' === $token ) {
			return new WP_Error( 'telegram_config', __( 'Telegram is not configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$response = wp_remote_get(
			$this->telegram_api_base() . '/bot' . rawurlencode( $token ) . '/getMe',
			array( 'timeout' => 15 )
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 === wp_remote_retrieve_response_code( $response ) && ! empty( $body['ok'] ) && ! empty( $body['result']['username'] ) ) {
			return (string) $body['result']['username'];
		}

		return new WP_Error(
			'telegram_check_failed',
			sprintf(
				/* translators: %d: HTTP status code returned by the Telegram API. */
				__( 'Could not connect to the Telegram API (HTTP %d). Check the token — and if Telegram is blocked on this server, set a relay URL below.', 'smart-remarketing-for-woocommerce' ),
				(int) wp_remote_retrieve_response_code( $response )
			)
		);
	}

	/**
	 * Generic webhook provider — works with any SMS panel in the world.
	 *
	 * The request body template supports the {phone} and {message}
	 * placeholders; custom headers can be set one per line as "Name: value".
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message text.
	 * @return true|WP_Error
	 */
	public function send_webhook( $phone, $message ) {
		$url = Advanced_Reports_Settings::get( 'webhook_url' );

		if ( '' === $url ) {
			return new WP_Error( 'webhook_config', __( 'The webhook URL is not configured.', 'smart-remarketing-for-woocommerce' ) );
		}

		$headers = array( 'Content-Type' => 'application/json' );
		$raw     = (string) Advanced_Reports_Settings::get( 'webhook_headers' );

		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			if ( false !== strpos( $line, ':' ) ) {
				list( $name, $value )              = array_map( 'trim', explode( ':', $line, 2 ) );
				$headers[ sanitize_text_field( $name ) ] = sanitize_text_field( $value );
			}
		}

		$body_template = (string) Advanced_Reports_Settings::get( 'webhook_body' );

		$body = str_replace(
			array( '{phone}', '{message}' ),
			array( $phone, $message ),
			$body_template
		);

		// When the template looks like JSON, re-encode the values safely.
		$decoded_template = json_decode( $body_template, true );
		if ( is_array( $decoded_template ) ) {
			array_walk_recursive(
				$decoded_template,
				static function ( &$value ) use ( $phone, $message ) {
					$value = str_replace( array( '{phone}', '{message}' ), array( $phone, $message ), (string) $value );
				}
			);
			$body = wp_json_encode( $decoded_template );
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 15,
				'headers' => $headers,
				'body'    => $body,
			)
		);

		return $this->interpret_response( $response, array( 200, 201, 202 ) );
	}

	/**
	 * Turn an HTTP response into true|WP_Error.
	 *
	 * @param array|WP_Error $response      wp_remote_* response.
	 * @param int[]          $success_codes Acceptable status codes.
	 * @return true|WP_Error
	 */
	private function interpret_response( $response, $success_codes ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( in_array( $code, $success_codes, true ) ) {
			return true;
		}

		return new WP_Error(
			'sms_failed',
			sprintf(
				/* translators: %d: HTTP status code returned by the SMS provider. */
				__( 'The SMS provider returned HTTP %d.', 'smart-remarketing-for-woocommerce' ),
				$code
			)
		);
	}
}
