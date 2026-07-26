<?php
/**
 * Order notifications: instant Telegram messages to groups, channels or
 * private chats when orders are placed or change status.
 *
 * Each rule targets exactly one chat ID, so a message can never reach any
 * destination other than the one configured on its rule.
 *
 * @package Advanced_Reports
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notification rules service.
 */
class Advanced_Reports_Notifications {

	const OPTION = 'advanced_reports_notifications';

	/**
	 * Messaging service.
	 *
	 * @var Advanced_Reports_Messaging
	 */
	private $messaging;

	/**
	 * Constructor.
	 *
	 * @param Advanced_Reports_Messaging $messaging Messaging service.
	 */
	public function __construct( Advanced_Reports_Messaging $messaging ) {
		$this->messaging = $messaging;
	}

	/**
	 * All saved notification rules.
	 *
	 * @return array id => rule
	 */
	public static function get_rules() {
		$rules = get_option( self::OPTION, array() );
		return is_array( $rules ) ? $rules : array();
	}

	/**
	 * Selectable order events: "new" plus every WooCommerce order status
	 * (including custom statuses registered by other plugins).
	 *
	 * @return array slug => label
	 */
	public function get_event_choices() {
		$choices = array(
			'new'  => __( 'New order placed (any payment state)', 'smart-remarketing-for-woocommerce' ),
			'note' => __( 'New order note added (by any plugin or admin)', 'smart-remarketing-for-woocommerce' ),
		);

		if ( function_exists( 'wc_get_order_statuses' ) ) {
			foreach ( wc_get_order_statuses() as $key => $label ) {
				$slug = preg_replace( '/^wc-/', '', $key );
				if ( 'checkout-draft' === $slug ) {
					continue;
				}
				$choices[ $slug ] = $label;
			}
		}

		return $choices;
	}

	/**
	 * Delivery channels for notification rules.
	 *
	 * @return array slug => label
	 */
	public function get_channel_choices() {
		return array(
			'telegram' => __( 'Telegram', 'smart-remarketing-for-woocommerce' ),
			'email'    => __( 'E-mail', 'smart-remarketing-for-woocommerce' ),
			'sms'      => __( 'SMS', 'smart-remarketing-for-woocommerce' ),
		);
	}

	/**
	 * Selectable order-source conditions.
	 *
	 * @return array slug => label
	 */
	public function get_source_choices() {
		return array(
			''      => __( 'Any source', 'smart-remarketing-for-woocommerce' ),
			'site'  => __( 'Placed by the customer on the website', 'smart-remarketing-for-woocommerce' ),
			'admin' => __( 'Created manually by an administrator', 'smart-remarketing-for-woocommerce' ),
		);
	}

	/**
	 * Selectable coupon conditions.
	 *
	 * @return array slug => label
	 */
	public function get_coupon_choices() {
		return array(
			''        => __( 'Any orders', 'smart-remarketing-for-woocommerce' ),
			'with'    => __( 'Only orders with a coupon', 'smart-remarketing-for-woocommerce' ),
			'without' => __( 'Only orders without a coupon', 'smart-remarketing-for-woocommerce' ),
		);
	}

	/**
	 * Default message template for new rules.
	 *
	 * @return string
	 */
	public function get_default_template() {
		return __( "🛒 {status} — order #{order_number}\n⏰ {order_date} {order_time}\n👤 {customer_name} — {customer_phone}\n📦 Items:\n{products}\n💰 {total} — {payment_method}\n🔗 {order_url}", 'smart-remarketing-for-woocommerce' );
	}

	/**
	 * Save (create or update) a rule from the notifications form.
	 */
	public function handle_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_notification' );

		$rules = self::get_rules();

		$rule_id = isset( $_POST['ar_rule_id'] ) ? sanitize_key( $_POST['ar_rule_id'] ) : '';
		if ( '' === $rule_id || ! isset( $rules[ $rule_id ] ) ) {
			$rule_id = uniqid( 'notify' );
		}

		$choices = $this->get_event_choices();
		$events  = isset( $_POST['ar_events'] ) ? array_map( 'sanitize_key', (array) $_POST['ar_events'] ) : array();
		$events  = array_values( array_intersect( $events, array_keys( $choices ) ) );

		$back = Advanced_Reports_Page::url( array( 'tab' => 'notifications' ) );

		if ( empty( $events ) ) {
			wp_safe_redirect( add_query_arg( 'ar_error', 'no_events', $back ) );
			exit;
		}

		$channel = isset( $_POST['ar_channel'] ) ? sanitize_key( $_POST['ar_channel'] ) : 'telegram';
		if ( ! array_key_exists( $channel, $this->get_channel_choices() ) ) {
			$channel = 'telegram';
		}

		// Destination: chat ID / @channelusername, e-mail address, or phone.
		$chat_id = isset( $_POST['ar_chat_id'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_chat_id'] ) ) : '';
		$chat_id = preg_replace( '/[^0-9@A-Za-z_\-+.]/', '', $chat_id );

		$template = isset( $_POST['ar_template'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ar_template'] ) ) : '';
		if ( '' === trim( $template ) ) {
			$template = $this->get_default_template();
		}

		$source = isset( $_POST['ar_source'] ) ? sanitize_key( $_POST['ar_source'] ) : '';
		if ( ! array_key_exists( $source, $this->get_source_choices() ) ) {
			$source = '';
		}

		$coupon_filter = isset( $_POST['ar_coupon_filter'] ) ? sanitize_key( $_POST['ar_coupon_filter'] ) : '';
		if ( ! array_key_exists( $coupon_filter, $this->get_coupon_choices() ) ) {
			$coupon_filter = '';
		}

		$rules[ $rule_id ] = array(
			'id'            => $rule_id,
			'enabled'       => empty( $_POST['ar_enabled'] ) ? 0 : 1,
			'name'          => isset( $_POST['ar_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_name'] ) ) : '',
			'events'        => $events,
			'channel'       => $channel,
			'chat_id'       => $chat_id,
			'template'      => $template,
			'source'        => $source,
			'coupon_filter' => $coupon_filter,
			'note_keyword'  => isset( $_POST['ar_note_keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['ar_note_keyword'] ) ) : '',
		);

		update_option( self::OPTION, $rules, false );

		wp_safe_redirect( add_query_arg( 'ar_saved', 1, $back ) );
		exit;
	}

	/**
	 * Delete a rule.
	 */
	public function handle_delete() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'smart-remarketing-for-woocommerce' ) );
		}

		check_admin_referer( 'advanced_reports_notification_delete' );

		$rule_id = isset( $_GET['rule'] ) ? sanitize_key( $_GET['rule'] ) : '';
		$rules   = self::get_rules();
		unset( $rules[ $rule_id ] );

		update_option( self::OPTION, $rules, false );

		wp_safe_redirect( Advanced_Reports_Page::url( array( 'tab' => 'notifications', 'ar_deleted' => 1 ) ) );
		exit;
	}

	/**
	 * A brand-new order was created (any payment state).
	 *
	 * @param int $order_id Order ID.
	 */
	public function handle_new_order( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Block-checkout drafts are not real orders yet; their first status
		// transition is treated as the placement moment instead.
		if ( in_array( $order->get_status(), array( 'checkout-draft', 'auto-draft' ), true ) ) {
			return;
		}

		$this->dispatch( array( 'new' ), $order );
	}

	/**
	 * An order changed status.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $from     Previous status.
	 * @param string $to       New status.
	 */
	public function handle_status_changed( $order_id, $from, $to ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		$events = array( $to );

		// Leaving the checkout draft is the real "order placed" moment for
		// the block checkout.
		if ( 'checkout-draft' === $from ) {
			$events[] = 'new';
		}

		$this->dispatch( $events, $order );
	}

	/**
	 * A note was added to an order (by WooCommerce, any plugin, or an admin).
	 *
	 * @param int      $note_id Comment ID of the note.
	 * @param WC_Order $order   Order object.
	 */
	public function handle_note_added( $note_id, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$note    = get_comment( $note_id );
		$content = $note ? trim( wp_strip_all_tags( (string) $note->comment_content ) ) : '';

		if ( '' === $content ) {
			return;
		}

		$this->dispatch( array( 'note' ), $order, $content );
	}

	/**
	 * Send every matching rule for a set of events. Each rule fires at most
	 * once per order event, only to its own chat ID.
	 *
	 * @param string[] $events       Event slugs.
	 * @param WC_Order $order        Order object.
	 * @param string   $note_content Content of the triggering note (note event only).
	 */
	private function dispatch( $events, $order, $note_content = '' ) {
		$is_note_event = in_array( 'note', $events, true );

		foreach ( self::get_rules() as $rule ) {
			if ( empty( $rule['enabled'] ) || '' === $rule['chat_id'] ) {
				continue;
			}

			if ( ! array_intersect( $events, (array) $rule['events'] ) ) {
				continue;
			}

			if ( ! $this->rule_matches_order( $rule, $order ) ) {
				continue;
			}

			// Optional keyword filter for the note event, so plugin-specific
			// notes (e.g. license messages) can be routed precisely.
			if ( $is_note_event ) {
				$keyword = isset( $rule['note_keyword'] ) ? trim( (string) $rule['note_keyword'] ) : '';
				if ( '' !== $keyword && false === stripos( $note_content, $keyword ) ) {
					continue;
				}
			}

			$message  = $this->replace_order_placeholders( $rule['template'], $order, $note_content );
			$channel  = isset( $rule['channel'] ) ? $rule['channel'] : 'telegram';
			$order_no = $order->get_order_number();

			if ( 'email' === $channel ) {
				// wp_mail is local and fast; subject = rule name.
				$result = $this->messaging->send_email( $rule['chat_id'], $rule['name'], $message );

				if ( is_wp_error( $result ) ) {
					Advanced_Reports_Logger::log(
						'notification',
						'error',
						sprintf(
							/* translators: 1: rule name, 2: order number, 3: error message. */
							__( 'Rule "%1$s": e-mail for order #%2$s failed: %3$s', 'smart-remarketing-for-woocommerce' ),
							$rule['name'],
							$order_no,
							$result->get_error_message()
						),
						$rule['name']
					);
				} else {
					Advanced_Reports_Logger::debug(
						'notification',
						sprintf(
							/* translators: 1: rule name, 2: order number. */
							__( 'Rule "%1$s" sent an e-mail for order #%2$s.', 'smart-remarketing-for-woocommerce' ),
							$rule['name'],
							$order_no
						),
						$rule['name']
					);
				}
			} elseif ( 'sms' === $channel ) {
				// SMS gateways can be slow — defer so checkout never waits.
				wp_schedule_single_event( time() + 5, 'advanced_reports_notify_sms', array( $rule['chat_id'], $message ) );

				Advanced_Reports_Logger::debug(
					'notification',
					sprintf(
						/* translators: 1: rule name, 2: order number. */
						__( 'Rule "%1$s": SMS for order #%2$s queued.', 'smart-remarketing-for-woocommerce' ),
						$rule['name'],
						$order_no
					),
					$rule['name']
				);
			} elseif ( $this->messaging->telegram_is_configured() ) {
				// Non-blocking: notifying Telegram must never slow the checkout down.
				$this->messaging->send_telegram( $rule['chat_id'], $message, false );

				Advanced_Reports_Logger::debug(
					'notification',
					sprintf(
						/* translators: 1: rule name, 2: order number. */
						__( 'Rule "%1$s": Telegram message for order #%2$s dispatched.', 'smart-remarketing-for-woocommerce' ),
						$rule['name'],
						$order_no
					),
					$rule['name']
				);
			}
		}
	}

	/**
	 * Whether an order matches a rule's source and coupon conditions.
	 *
	 * @param array    $rule  Rule definition.
	 * @param WC_Order $order Order object.
	 * @return bool
	 */
	private function rule_matches_order( $rule, $order ) {
		$source = isset( $rule['source'] ) ? $rule['source'] : '';

		if ( 'site' === $source && ! in_array( $order->get_created_via(), array( 'checkout', 'store-api' ), true ) ) {
			return false;
		}

		if ( 'admin' === $source && 'admin' !== $order->get_created_via() ) {
			return false;
		}

		$coupon_filter = isset( $rule['coupon_filter'] ) ? $rule['coupon_filter'] : '';

		if ( '' !== $coupon_filter ) {
			$has_coupon = count( $this->get_order_coupons( $order ) ) > 0;

			if ( 'with' === $coupon_filter && ! $has_coupon ) {
				return false;
			}
			if ( 'without' === $coupon_filter && $has_coupon ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether an order matches a source and coupon condition pair — used by
	 * the real-order test button to report targeting alongside rendering.
	 *
	 * @param WC_Order $order         Order object.
	 * @param string   $source        Source condition ('', 'site', 'admin').
	 * @param string   $coupon_filter Coupon condition ('', 'with', 'without').
	 * @return bool
	 */
	public function order_matches_conditions( $order, $source, $coupon_filter ) {
		return $this->rule_matches_order(
			array(
				'source'        => $source,
				'coupon_filter' => $coupon_filter,
			),
			$order
		);
	}

	/**
	 * Content of the latest note on an order (used as the {note_content}
	 * stand-in when testing with a real order).
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	public function get_latest_note_content( $order ) {
		if ( ! function_exists( 'wc_get_order_notes' ) ) {
			return '';
		}

		$notes = wc_get_order_notes(
			array(
				'order_id' => $order->get_id(),
				'limit'    => 1,
			)
		);

		return empty( $notes ) ? '' : trim( wp_strip_all_tags( (string) $notes[0]->content ) );
	}

	/**
	 * Coupon codes used on an order (version-safe).
	 *
	 * @param WC_Order $order Order object.
	 * @return string[]
	 */
	private function get_order_coupons( $order ) {
		if ( is_callable( array( $order, 'get_coupon_codes' ) ) ) {
			return (array) $order->get_coupon_codes();
		}

		return (array) $order->get_used_coupons();
	}

	/**
	 * Format an amount with the order currency as plain text.
	 *
	 * @param float    $amount Amount.
	 * @param WC_Order $order  Order object.
	 * @return string
	 */
	private function format_amount( $amount, $order ) {
		return html_entity_decode(
			wp_strip_all_tags( wc_price( (float) $amount, array( 'currency' => $order->get_currency() ) ) ),
			ENT_QUOTES,
			'UTF-8'
		);
	}

	/**
	 * Human label for how the order was created.
	 *
	 * @param WC_Order $order Order object.
	 * @return string
	 */
	private function created_via_label( $order ) {
		switch ( $order->get_created_via() ) {
			case 'checkout':
			case 'store-api':
				return __( 'Website checkout', 'smart-remarketing-for-woocommerce' );
			case 'admin':
				return __( 'Manual (administrator)', 'smart-remarketing-for-woocommerce' );
			case 'rest-api':
				return __( 'API', 'smart-remarketing-for-woocommerce' );
		}

		return (string) $order->get_created_via();
	}

	/**
	 * Replace WooCommerce order placeholders in a template.
	 *
	 * @param string   $text         Template text.
	 * @param WC_Order $order        Order object.
	 * @param string   $note_content Content of the triggering note (note event only).
	 * @return string
	 */
	public function replace_order_placeholders( $text, $order, $note_content = '' ) {
		$text    = (string) $text;
		$created = $order->get_date_created();

		// Order notes are only queried when the template actually uses them.
		if ( false !== strpos( $text, '{last_note}' ) || false !== strpos( $text, '{note_line}' ) ) {
			$last_note = '';

			if ( function_exists( 'wc_get_order_notes' ) ) {
				$notes = wc_get_order_notes(
					array(
						'order_id' => $order->get_id(),
						'limit'    => 1,
					)
				);
				if ( ! empty( $notes ) ) {
					$last_note = trim( wp_strip_all_tags( (string) $notes[0]->content ) );
				}
			}

			// Smart line: rendered only when the order has a note, otherwise
			// the whole line (including its newline) disappears.
			if ( '' !== $last_note ) {
				$note_line = sprintf(
					/* translators: %s: content of the latest order note. */
					__( '📝 Last note: %s', 'smart-remarketing-for-woocommerce' ),
					$last_note
				);
				$text = str_replace( '{note_line}', $note_line, $text );
			} else {
				$text = preg_replace( '/[ \t]*\{note_line\}\r?\n?/', '', $text );
			}

			$text = str_replace( '{last_note}', $last_note, $text );
		}

		$products = array();
		foreach ( $order->get_items() as $item ) {
			$products[] = sprintf( '• %s × %d', $item->get_name(), $item->get_quantity() );
		}

		$customer = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		if ( '' === $customer ) {
			$customer = $order->get_formatted_billing_full_name();
		}

		$total   = $this->format_amount( $order->get_total(), $order );
		$coupons = $this->get_order_coupons( $order );

		// Smart line: rendered only when a coupon was used, otherwise the
		// whole line (including its newline) disappears from the message.
		if ( ! empty( $coupons ) ) {
			$coupon_line = sprintf(
				/* translators: 1: coupon codes, 2: discount amount. */
				__( '💸 Coupon: %1$s — discount: %2$s', 'smart-remarketing-for-woocommerce' ),
				implode( ', ', $coupons ),
				$this->format_amount( $order->get_total_discount(), $order )
			);
			$text = str_replace( '{coupon_line}', $coupon_line, (string) $text );
		} else {
			$text = preg_replace( '/[ \t]*\{coupon_line\}\r?\n?/', '', (string) $text );
		}

		return str_replace(
			array(
				'{order_id}',
				'{order_number}',
				'{order_date}',
				'{order_time}',
				'{status}',
				'{customer_name}',
				'{customer_phone}',
				'{customer_email}',
				'{products}',
				'{total}',
				'{subtotal}',
				'{discount}',
				'{coupon_codes}',
				'{created_via}',
				'{payment_method}',
				'{shipping_method}',
				'{order_url}',
				'{customer_note}',
				'{note_content}',
			),
			array(
				$order->get_id(),
				$order->get_order_number(),
				$created ? wc_format_datetime( $created, get_option( 'date_format' ) ) : '',
				$created ? wc_format_datetime( $created, get_option( 'time_format' ) ) : '',
				wc_get_order_status_name( $order->get_status() ),
				$customer,
				$order->get_billing_phone(),
				$order->get_billing_email(),
				implode( "\n", $products ),
				$total,
				$this->format_amount( $order->get_subtotal(), $order ),
				$this->format_amount( $order->get_total_discount(), $order ),
				implode( ', ', $coupons ),
				$this->created_via_label( $order ),
				$order->get_payment_method_title(),
				$order->get_shipping_method(),
				$order->get_edit_order_url(),
				$order->get_customer_note(),
				$note_content,
			),
			$text
		);
	}
}
