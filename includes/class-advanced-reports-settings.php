<?php
/**
 * Plugin settings (WordPress Settings API).
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings storage and sanitization.
 */
class Advanced_Reports_Settings {

	const OPTION = 'advanced_reports_settings';

	/**
	 * Default values for every setting.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'at_risk_days'       => 90,
			'excluded_roles'     => array( 'administrator', 'shop_manager' ),
			'delete_data_on_uninstall' => 0,
			'debug_mode'         => 0,
			'digest_enabled'     => 0,
			'digest_recipient'   => '',
			'digest_telegram'    => '',
			'quiet_start'        => '',
			'quiet_end'          => '',
			'whatsapp_token'     => '',
			'whatsapp_phone_id'  => '',
			'phone_country_code' => '',
			'sms_provider'       => '',
			'routing_rules'      => '',
			'telegram_bot_token' => '',
			'twilio_sid'         => '',
			'twilio_token'       => '',
			'twilio_from'        => '',
			'kavenegar_key'      => '',
			'kavenegar_sender'   => '',
			'melipayamak_user'   => '',
			'melipayamak_pass'   => '',
			'melipayamak_from'   => '',
			'ippanel_key'        => '',
			'ippanel_sender'     => '',
			'farazsms_key'       => '',
			'farazsms_line'      => '',
			'farazsms_pattern'   => '',
			'farazsms_pattern_attr' => 'message',
			'telegram_api_base'  => '',
			'webhook_url'        => '',
			'webhook_headers'    => '',
			'webhook_body'       => '{"to":"{phone}","message":"{message}"}',
			'sms_template'       => __( 'Hi {first_name}! We miss you at {site_name}. Use code {coupon} for a special discount.', 'smart-remarketing-for-woocommerce' ),
			'email_subject'      => __( 'A special offer from {site_name}', 'smart-remarketing-for-woocommerce' ),
			'email_body'         => __( "Hi {first_name},\n\nWe noticed you have not completed a purchase yet. Use the code {coupon} at checkout for a special discount.\n\nSee you soon,\n{site_name}", 'smart-remarketing-for-woocommerce' ),
			'coupon_prefix'      => 'WELCOME',
			'coupon_type'        => 'percent',
			'coupon_amount'      => 10,
			'coupon_expiry_days' => 14,
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return array_merge( self::defaults(), $saved );
	}

	/**
	 * Single setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : '';
	}

	/**
	 * Register the setting with the Settings API.
	 */
	public function register() {
		register_setting(
			'advanced_reports_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	/**
	 * Sanitize all submitted settings.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$output = self::all();

		$output['at_risk_days']             = isset( $input['at_risk_days'] ) ? min( 1000, max( 7, absint( $input['at_risk_days'] ) ) ) : 90;
		$output['excluded_roles']           = isset( $input['excluded_roles'] ) ? array_values( array_map( 'sanitize_key', (array) $input['excluded_roles'] ) ) : array();
		$output['delete_data_on_uninstall'] = empty( $input['delete_data_on_uninstall'] ) ? 0 : 1;
		$output['debug_mode']               = empty( $input['debug_mode'] ) ? 0 : 1;
		$output['digest_enabled']           = empty( $input['digest_enabled'] ) ? 0 : 1;
		$output['digest_recipient']   = isset( $input['digest_recipient'] ) ? sanitize_email( $input['digest_recipient'] ) : '';
		$output['digest_telegram']    = isset( $input['digest_telegram'] ) ? preg_replace( '/[^0-9@A-Za-z_\-]/', '', (string) $input['digest_telegram'] ) : '';
		$output['quiet_start']        = ( isset( $input['quiet_start'] ) && '' !== $input['quiet_start'] ) ? (string) min( 23, absint( $input['quiet_start'] ) ) : '';
		$output['quiet_end']          = ( isset( $input['quiet_end'] ) && '' !== $input['quiet_end'] ) ? (string) min( 23, absint( $input['quiet_end'] ) ) : '';
		$output['whatsapp_token']     = isset( $input['whatsapp_token'] ) ? sanitize_text_field( $input['whatsapp_token'] ) : '';
		$output['whatsapp_phone_id']  = isset( $input['whatsapp_phone_id'] ) ? sanitize_text_field( $input['whatsapp_phone_id'] ) : '';
		$output['phone_country_code'] = isset( $input['phone_country_code'] ) ? preg_replace( '/\D/', '', (string) $input['phone_country_code'] ) : '';

		// The provider list is dynamic (detected plugins + filter), so only
		// sanitize the key here; it is validated against the live list on send.
		$output['sms_provider']       = isset( $input['sms_provider'] ) ? sanitize_key( $input['sms_provider'] ) : '';
		$output['routing_rules']      = isset( $input['routing_rules'] ) ? sanitize_textarea_field( $input['routing_rules'] ) : '';
		$output['telegram_bot_token'] = isset( $input['telegram_bot_token'] ) ? sanitize_text_field( $input['telegram_bot_token'] ) : '';

		foreach ( array( 'twilio_sid', 'twilio_token', 'twilio_from', 'kavenegar_key', 'kavenegar_sender', 'melipayamak_user', 'melipayamak_pass', 'melipayamak_from', 'ippanel_key', 'ippanel_sender' ) as $key ) {
			$output[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : '';
		}

		$output['farazsms_key']          = isset( $input['farazsms_key'] ) ? sanitize_text_field( $input['farazsms_key'] ) : '';
		$output['farazsms_line']         = isset( $input['farazsms_line'] ) ? preg_replace( '/\D/', '', (string) $input['farazsms_line'] ) : '';
		$output['farazsms_pattern']      = isset( $input['farazsms_pattern'] ) ? sanitize_text_field( $input['farazsms_pattern'] ) : '';
		$farazsms_attr                   = isset( $input['farazsms_pattern_attr'] ) ? preg_replace( '/[^A-Za-z0-9_]/', '', (string) $input['farazsms_pattern_attr'] ) : 'message';
		$output['farazsms_pattern_attr'] = '' !== $farazsms_attr ? $farazsms_attr : 'message';

		$output['telegram_api_base'] = isset( $input['telegram_api_base'] ) ? esc_url_raw( trim( (string) $input['telegram_api_base'] ) ) : '';

		$output['webhook_url']     = isset( $input['webhook_url'] ) ? esc_url_raw( trim( (string) $input['webhook_url'] ) ) : '';
		$output['webhook_headers'] = isset( $input['webhook_headers'] ) ? sanitize_textarea_field( $input['webhook_headers'] ) : '';
		$output['webhook_body']    = isset( $input['webhook_body'] ) ? trim( wp_kses( (string) $input['webhook_body'], array() ) ) : '';

		$output['sms_template']  = isset( $input['sms_template'] ) ? sanitize_textarea_field( $input['sms_template'] ) : '';
		$output['email_subject'] = isset( $input['email_subject'] ) ? sanitize_text_field( $input['email_subject'] ) : '';
		$output['email_body']    = isset( $input['email_body'] ) ? wp_kses_post( $input['email_body'] ) : '';

		$output['coupon_prefix']      = isset( $input['coupon_prefix'] ) ? strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $input['coupon_prefix'] ) ) : 'WELCOME';
		$coupon_type                  = isset( $input['coupon_type'] ) ? sanitize_key( $input['coupon_type'] ) : 'percent';
		$output['coupon_type']        = in_array( $coupon_type, array( 'percent', 'fixed_cart' ), true ) ? $coupon_type : 'percent';
		$output['coupon_amount']      = isset( $input['coupon_amount'] ) ? max( 0, floatval( $input['coupon_amount'] ) ) : 10;
		$output['coupon_expiry_days'] = isset( $input['coupon_expiry_days'] ) ? min( 365, max( 1, absint( $input['coupon_expiry_days'] ) ) ) : 14;

		if ( '' === $output['coupon_prefix'] ) {
			$output['coupon_prefix'] = 'WELCOME';
		}

		// Keep the weekly digest schedule in sync with the setting.
		if ( $output['digest_enabled'] && ! wp_next_scheduled( 'advanced_reports_weekly_digest' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'advanced_reports_weekly_digest' );
		} elseif ( ! $output['digest_enabled'] ) {
			wp_clear_scheduled_hook( 'advanced_reports_weekly_digest' );
		}

		return $output;
	}
}
