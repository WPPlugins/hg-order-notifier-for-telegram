<?php
/**
 * Plugin settings stored in a single option.
 *
 * @package HGWTN
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HGWTN_Settings {

	const OPTION = 'hgwtn_settings';

	/**
	 * Every setting this plugin implements. Any other key found in the stored
	 * option is left exactly as it is and is never read here.
	 */
	public static function defaults() {
		return array(
			'enabled'             => 1,
			'bot_token'           => '',
			'chat_ids'            => '',
			'notify_new_order'    => 1,
			'status_events'       => array(),
			'min_total'           => 0,
			'silent'              => 0,
			'disable_preview'     => 1,
			'add_order_note'      => 0,
			'template_new'        => "🛒 <b>New order #{order_number}</b>\n\n💰 Total: <b>{total}</b>\n👤 {customer_name}\n📧 {customer_email}\n📞 {customer_phone}\n💳 {payment_method}\n\n{items}\n\n🔗 {order_link}",
			'template_status'     => "🔔 <b>Order #{order_number}</b>\n{old_status} → <b>{status}</b>\n💰 {total}\n👤 {customer_name}\n\n🔗 {order_link}",
			'log_enabled'         => 1,
			'log_retention'       => 30,
			'delete_on_uninstall' => 0,
		);
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Returns one of this plugin's own settings (null for any other key).
	 */
	public static function get( $key ) {
		$defaults = self::defaults();
		if ( ! isset( $defaults[ $key ] ) ) {
			return null;
		}
		$all = self::all();
		return $all[ $key ];
	}

	/**
	 * Saves this plugin's own fields on top of whatever is already stored.
	 * Unknown keys in $fields are dropped; unknown keys already stored are kept.
	 */
	public static function update( $fields ) {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		$own = array_intersect_key( (array) $fields, self::defaults() );
		update_option( self::OPTION, array_merge( $stored, $own ), false );
	}

	/**
	 * Parses "123, -100456, @mychannel" into a clean array.
	 */
	public static function chat_ids( $raw = null ) {
		if ( null === $raw ) {
			$raw = self::get( 'chat_ids' );
		}
		$parts = preg_split( '/[\s,;]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY );
		$out   = array();
		foreach ( $parts as $part ) {
			if ( preg_match( '/^(-?\d+|@[A-Za-z0-9_]{5,})$/', $part ) ) {
				$out[] = $part;
			}
		}
		return array_values( array_unique( $out ) );
	}

	public static function is_configured() {
		return '' !== (string) self::get( 'bot_token' ) && ! empty( self::chat_ids() );
	}

	public static function mask_token( $token ) {
		$token = (string) $token;
		if ( strlen( $token ) < 12 ) {
			return $token ? '••••••' : '';
		}
		return substr( $token, 0, 4 ) . '••••••••' . substr( $token, -4 );
	}

	public static function placeholders() {
		return array(
			'{order_id}'        => __( 'Internal order ID', 'hg-order-notifier-for-telegram' ),
			'{order_number}'    => __( 'Order number shown to the customer', 'hg-order-notifier-for-telegram' ),
			'{status}'          => __( 'Current order status', 'hg-order-notifier-for-telegram' ),
			'{old_status}'      => __( 'Previous status (status-change messages only)', 'hg-order-notifier-for-telegram' ),
			'{total}'           => __( 'Order total with currency', 'hg-order-notifier-for-telegram' ),
			'{payment_method}'  => __( 'Payment method title', 'hg-order-notifier-for-telegram' ),
			'{shipping_method}' => __( 'Shipping method', 'hg-order-notifier-for-telegram' ),
			'{customer_name}'   => __( 'Billing first + last name', 'hg-order-notifier-for-telegram' ),
			'{customer_email}'  => __( 'Billing email', 'hg-order-notifier-for-telegram' ),
			'{customer_phone}'  => __( 'Billing phone', 'hg-order-notifier-for-telegram' ),
			'{billing_address}' => __( 'Formatted billing address', 'hg-order-notifier-for-telegram' ),
			'{items}'           => __( 'List of ordered items (quantity × name)', 'hg-order-notifier-for-telegram' ),
			'{customer_note}'   => __( 'Note left by the customer', 'hg-order-notifier-for-telegram' ),
			'{order_link}'      => __( 'Clickable "View order" link to the order in WP admin', 'hg-order-notifier-for-telegram' ),
			'{order_url}'       => __( 'Plain URL of the order in WP admin (Telegram may not make it clickable)', 'hg-order-notifier-for-telegram' ),
			'{date}'            => __( 'Order date', 'hg-order-notifier-for-telegram' ),
			'{site_name}'       => __( 'Your site name', 'hg-order-notifier-for-telegram' ),
		);
	}

	/**
	 * Tags Telegram supports in HTML parse mode.
	 */
	public static function allowed_html() {
		return array(
			'b'      => array(),
			'strong' => array(),
			'i'      => array(),
			'em'     => array(),
			'u'      => array(),
			's'      => array(),
			'code'   => array(),
			'pre'    => array(),
			'a'      => array( 'href' => true ),
		);
	}
}
