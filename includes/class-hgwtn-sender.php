<?php
/**
 * Hooks into WooCommerce, builds the message and talks to the Telegram Bot API.
 *
 * @package HGWTN
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HGWTN_Sender {

	const API_BASE = 'https://api.telegram.org/bot';

	private static $queue    = array();
	private static $notified = array();
	private static $queued   = false;
	private static $draft    = array( 'checkout-draft', 'auto-draft', 'draft' );

	public static function init() {
		add_action( 'hgwtn_purge_logs', array( 'HGWTN_DB', 'purge_cron' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		// Covers classic checkout, block checkout, REST API and admin-created orders.
		add_action( 'woocommerce_new_order', array( __CLASS__, 'queue_new_order' ), 10, 1 );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'on_checkout_processed' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'on_store_api' ), 20, 1 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_changed' ), 20, 4 );
	}

	/* ---------------------------------------------------------------- hooks */

	public static function queue_new_order( $order_id ) {
		// Items are saved after this hook fires, so wait until the end of the request.
		self::$queue[ (int) $order_id ] = true;
		if ( ! self::$queued ) {
			self::$queued = true;
			add_action( 'shutdown', array( __CLASS__, 'flush_queue' ) );
		}
	}

	public static function flush_queue() {
		foreach ( array_keys( self::$queue ) as $order_id ) {
			self::maybe_notify_new( $order_id );
		}
		self::$queue = array();
	}

	public static function on_checkout_processed( $order_id ) {
		self::maybe_notify_new( (int) $order_id );
	}

	public static function on_store_api( $order ) {
		if ( is_object( $order ) && method_exists( $order, 'get_id' ) ) {
			self::maybe_notify_new( $order->get_id() );
		}
	}

	/**
	 * Status changes: an order leaving a draft status is a new order; any other
	 * change sends a message when the new status is one the admin selected.
	 */
	public static function on_status_changed( $order_id, $from, $to, $order ) {
		if ( in_array( $from, self::$draft, true ) ) {
			self::maybe_notify_new( (int) $order_id );
			return;
		}
		if ( isset( self::$notified[ $order_id ] ) || ! HGWTN_Settings::get( 'enabled' ) ) {
			return;
		}
		$events = (array) HGWTN_Settings::get( 'status_events' );
		if ( ! in_array( $to, $events, true ) || ! $order instanceof WC_Order ) {
			return;
		}
		self::dispatch( $order, 'status_' . $to, wc_get_order_status_name( $from ) );
	}

	/* -------------------------------------------------------------- dispatch */

	private static function maybe_notify_new( $order_id ) {
		if ( ! $order_id || isset( self::$notified[ $order_id ] ) ) {
			return;
		}
		if ( ! HGWTN_Settings::get( 'enabled' ) || ! HGWTN_Settings::get( 'notify_new_order' ) ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		if ( in_array( $order->get_status(), array_merge( self::$draft, array( 'trash' ) ), true ) ) {
			return;
		}
		if ( $order->get_meta( '_hgwtn_new_notified' ) ) {
			return;
		}
		$min = (float) HGWTN_Settings::get( 'min_total' );
		if ( $min > 0 && (float) $order->get_total() < $min ) {
			return;
		}
		// Nothing is sent (and nothing is logged) until a bot token and chat ID are saved.
		if ( ! HGWTN_Settings::is_configured() ) {
			return;
		}

		self::$notified[ $order_id ] = true;
		$order->update_meta_data( '_hgwtn_new_notified', time() );
		$order->save_meta_data();

		self::dispatch( $order, 'new_order' );
	}

	/**
	 * Builds the message for an order event and sends it to every configured chat.
	 */
	private static function dispatch( $order, $event, $old_status = '' ) {
		if ( ! HGWTN_Settings::is_configured() ) {
			return;
		}
		$template = ( 'new_order' === $event ) ? HGWTN_Settings::get( 'template_new' ) : HGWTN_Settings::get( 'template_status' );
		$text     = self::build_message( $template, $order, $old_status );

		$any_ok = false;
		foreach ( HGWTN_Settings::chat_ids() as $chat ) {
			$res    = self::send( $chat, $text, $order->get_id(), $event );
			$any_ok = $any_ok || $res['ok'];
		}

		if ( $any_ok && HGWTN_Settings::get( 'add_order_note' ) ) {
			$order->add_order_note( __( 'Telegram notification sent.', 'hg-order-notifier-for-telegram' ) );
		}
	}

	/* --------------------------------------------------------------- message */

	public static function build_message( $template, $order, $old_status = '' ) {
		$esc = function ( $value ) {
			return htmlspecialchars( (string) $value, ENT_COMPAT, 'UTF-8' );
		};

		$items = array();
		$count = 0;
		foreach ( $order->get_items() as $item ) {
			if ( ++$count > 15 ) {
				$items[] = '… +' . ( count( $order->get_items() ) - 15 ) . ' more';
				break;
			}
			$items[] = '• ' . (int) $item->get_quantity() . ' × ' . $esc( $item->get_name() );
		}

		$addr  = preg_replace( '#<br\s*/?>#i', ', ', (string) $order->get_formatted_billing_address() );
		$total = html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ), ENT_QUOTES, 'UTF-8' );
		$name  = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$date  = $order->get_date_created() ? wc_format_datetime( $order->get_date_created() ) : '';

		$tokens = array(
			'{order_id}'        => (int) $order->get_id(),
			'{order_number}'    => $esc( $order->get_order_number() ),
			'{status}'          => $esc( wc_get_order_status_name( $order->get_status() ) ),
			'{old_status}'      => $esc( $old_status ),
			'{total}'           => $esc( $total ),
			'{payment_method}'  => $esc( $order->get_payment_method_title() ),
			'{shipping_method}' => $esc( $order->get_shipping_method() ),
			'{customer_name}'   => $esc( '' !== $name ? $name : __( 'Guest', 'hg-order-notifier-for-telegram' ) ),
			'{customer_email}'  => $esc( $order->get_billing_email() ),
			'{customer_phone}'  => $esc( $order->get_billing_phone() ),
			'{billing_address}' => $esc( wp_strip_all_tags( $addr ) ),
			'{items}'           => implode( "\n", $items ),
			'{customer_note}'   => $esc( $order->get_customer_note() ),
			'{order_url}'       => $esc( $order->get_edit_order_url() ),
			'{order_link}'      => '<a href="' . $esc( $order->get_edit_order_url() ) . '">' . $esc(
				/* translators: %s: order number. */
				sprintf( __( 'View order #%s', 'hg-order-notifier-for-telegram' ), $order->get_order_number() )
			) . '</a>',
			'{date}'            => $esc( $date ),
			'{site_name}'       => $esc( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		);

		$text = strtr( (string) $template, $tokens );

		// Telegram limit is 4096 characters; fall back to safe plain text if exceeded.
		if ( mb_strlen( $text ) > 4096 ) {
			$text = htmlspecialchars( mb_substr( wp_strip_all_tags( $text ), 0, 4000 ), ENT_COMPAT, 'UTF-8' ) . '…';
		}
		return $text;
	}

	/* ------------------------------------------------------------------- API */

	/**
	 * Calls a Telegram Bot API method.
	 *
	 * @param string $method Bot API method name (sendMessage, getMe).
	 * @param array  $params Request body.
	 * @return array { ok:bool, code:int, message:string, result:mixed }
	 */
	public static function api( $method, $params = array() ) {
		$token = (string) HGWTN_Settings::get( 'bot_token' );
		if ( '' === $token ) {
			return array(
				'ok'      => false,
				'code'    => 0,
				'message' => 'Bot token is not set.',
				'result'  => null,
			);
		}

		$response = wp_remote_post(
			self::API_BASE . $token . '/' . $method,
			array(
				'timeout' => 10,
				'body'    => $params,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'      => false,
				'code'    => 0,
				'message' => str_replace( $token, '[token]', $response->get_error_message() ),
				'result'  => null,
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$json = json_decode( wp_remote_retrieve_body( $response ), true );
		$ok   = ( 200 === $code && ! empty( $json['ok'] ) );

		return array(
			'ok'      => $ok,
			'code'    => $code,
			'message' => $ok ? 'OK' : ( ! empty( $json['description'] ) ? str_replace( $token, '[token]', (string) $json['description'] ) : 'HTTP ' . $code ),
			'result'  => isset( $json['result'] ) ? $json['result'] : null,
		);
	}

	/**
	 * Sends one message to one chat and records it in the log table.
	 * Pass $log_id to update an existing log row (used by "re-send").
	 */
	public static function send( $chat, $text, $order_id = 0, $event = '', $log_id = 0 ) {
		$params = array(
			'chat_id'              => $chat,
			'text'                 => $text,
			'parse_mode'           => 'HTML',
			'disable_notification' => HGWTN_Settings::get( 'silent' ) ? 'true' : 'false',
		);
		if ( HGWTN_Settings::get( 'disable_preview' ) ) {
			$params['link_preview_options'] = wp_json_encode( array( 'is_disabled' => true ) );
		}

		$res = self::api( 'sendMessage', $params );

		if ( $log_id ) {
			HGWTN_DB::update(
				$log_id,
				array(
					'status'    => $res['ok'] ? 'sent' : 'failed',
					'http_code' => $res['code'],
					'response'  => $res['message'],
				)
			);
		} elseif ( HGWTN_Settings::get( 'log_enabled' ) ) {
			HGWTN_DB::insert(
				array(
					'order_id'  => $order_id,
					'event'     => $event,
					'status'    => $res['ok'] ? 'sent' : 'failed',
					'chat_id'   => $chat,
					'message'   => $text,
					'http_code' => $res['code'],
					'response'  => $res['message'],
				)
			);
		}

		return $res;
	}
}
