<?php
/**
 * Log list table.
 *
 * @package HGWTN
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HGWTN_Logs_Table extends WP_List_Table {

	const PER_PAGE = 20;

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'log',
				'plural'   => 'logs',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox">',
			'created_at' => __( 'Date', 'hg-order-notifier-for-telegram' ),
			'order_id'   => __( 'Order', 'hg-order-notifier-for-telegram' ),
			'event'      => __( 'Event', 'hg-order-notifier-for-telegram' ),
			'chat_id'    => __( 'Chat', 'hg-order-notifier-for-telegram' ),
			'status'     => __( 'Status', 'hg-order-notifier-for-telegram' ),
			'message'    => __( 'Message', 'hg-order-notifier-for-telegram' ),
			'result'     => __( 'Result', 'hg-order-notifier-for-telegram' ),
		);
	}

	protected function get_sortable_columns() {
		return array(
			'created_at' => array( 'created_at', true ),
			'order_id'   => array( 'order_id', false ),
			'event'      => array( 'event', false ),
			'status'     => array( 'status', false ),
		);
	}

	protected function column_cb( $item ) {
		return '<input type="checkbox" name="log[]" value="' . (int) $item->id . '">';
	}

	protected function column_created_at( $item ) {
		$delete_url = wp_nonce_url( admin_url( 'admin-post.php?action=hgwtn_delete_log&log=' . (int) $item->id ), 'hgwtn_delete_log' );
		$resend_url = wp_nonce_url( admin_url( 'admin-post.php?action=hgwtn_resend_log&log=' . (int) $item->id ), 'hgwtn_resend_log' );
		$actions    = array(
			'resend' => '<a href="' . esc_url( $resend_url ) . '">' . esc_html__( 'Re-send', 'hg-order-notifier-for-telegram' ) . '</a>',
			'delete' => '<a href="' . esc_url( $delete_url ) . '" data-hgwtn-confirm="' . esc_attr__( 'Delete this entry?', 'hg-order-notifier-for-telegram' ) . '">' . esc_html__( 'Delete', 'hg-order-notifier-for-telegram' ) . '</a>',
		);

		return esc_html( get_date_from_gmt( $item->created_at, 'Y-m-d H:i:s' ) ) . $this->row_actions( $actions );
	}

	protected function column_order_id( $item ) {
		if ( ! $item->order_id ) {
			return '—';
		}
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $item->order_id ) : false;
		if ( $order ) {
			return '<a href="' . esc_url( $order->get_edit_order_url() ) . '">#' . esc_html( $order->get_order_number() ) . '</a>';
		}
		return esc_html( '#' . (int) $item->order_id );
	}

	protected function column_event( $item ) {
		return esc_html( HGWTN_Admin::event_label( $item->event ) );
	}

	protected function column_chat_id( $item ) {
		return $item->chat_id ? esc_html( $item->chat_id ) : '—';
	}

	protected function column_status( $item ) {
		return '<span class="hgwtn-badge ' . esc_attr( sanitize_html_class( $item->status ) ) . '">' . esc_html( ucfirst( $item->status ) ) . '</span>';
	}

	protected function column_message( $item ) {
		$plain = wp_strip_all_tags( (string) $item->message );
		return '<span title="' . esc_attr( $plain ) . '">' . esc_html( wp_trim_words( $plain, 14 ) ) . '</span>';
	}

	protected function column_result( $item ) {
		$code = $item->http_code ? 'HTTP ' . (int) $item->http_code . ' — ' : '';
		return esc_html( $code . $item->response );
	}

	protected function column_default( $item, $column_name ) {
		return isset( $item->$column_name ) ? esc_html( $item->$column_name ) : '';
	}

	public function no_items() {
		esc_html_e( 'No log entries found.', 'hg-order-notifier-for-telegram' );
	}

	public function prepare_items() {
		$args             = HGWTN_Admin::filter_args();
		$args['per_page'] = self::PER_PAGE;
		$args['paged']    = $this->get_pagenum();

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->items           = HGWTN_DB::query( $args );
		$total                 = HGWTN_DB::count( $args );

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => self::PER_PAGE,
				'total_pages' => (int) ceil( $total / self::PER_PAGE ),
			)
		);
	}
}
