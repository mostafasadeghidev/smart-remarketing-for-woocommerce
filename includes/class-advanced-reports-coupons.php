<?php
/**
 * Personal coupon generation.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates one restricted, single-use coupon per user.
 */
class Advanced_Reports_Coupons {

	/**
	 * Generate a personal coupon for a user.
	 *
	 * The coupon is limited to one use, restricted to the user's e-mail
	 * address, and expires after the configured number of days.
	 *
	 * @param int    $user_id     User ID.
	 * @param string $email       User e-mail (used for the restriction).
	 * @param int    $campaign_id Campaign the coupon belongs to.
	 * @return string Coupon code, or empty string on failure.
	 */
	public function generate_for_user( $user_id, $email, $campaign_id ) {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			return '';
		}

		$prefix = Advanced_Reports_Settings::get( 'coupon_prefix' );
		$type   = Advanced_Reports_Settings::get( 'coupon_type' );
		$amount = (float) Advanced_Reports_Settings::get( 'coupon_amount' );
		$days   = (int) Advanced_Reports_Settings::get( 'coupon_expiry_days' );

		// Find a unique code.
		$attempts = 0;
		do {
			$code = strtoupper( $prefix . '-' . $user_id . '-' . wp_generate_password( 4, false, false ) );
			$attempts++;
		} while ( wc_get_coupon_id_by_code( $code ) && $attempts < 5 );

		if ( wc_get_coupon_id_by_code( $code ) ) {
			return '';
		}

		try {
			$coupon = new WC_Coupon();
			$coupon->set_code( $code );
			$coupon->set_discount_type( 'fixed_cart' === $type ? 'fixed_cart' : 'percent' );
			$coupon->set_amount( $amount );
			$coupon->set_date_expires( time() + ( $days * DAY_IN_SECONDS ) );
			$coupon->set_usage_limit( 1 );
			$coupon->set_usage_limit_per_user( 1 );
			$coupon->set_individual_use( true );

			if ( is_email( $email ) ) {
				$coupon->set_email_restrictions( array( $email ) );
			}

			$coupon->set_description(
				sprintf(
					/* translators: %d: campaign ID. */
					__( 'Personal coupon created by Smart Remarketing for WooCommerce (campaign #%d).', 'smart-remarketing-for-woocommerce' ),
					(int) $campaign_id
				)
			);

			$coupon->save();
		} catch ( Exception $e ) {
			return '';
		}

		return $code;
	}
}
