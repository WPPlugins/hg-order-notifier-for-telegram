<?php
/**
 * Notification log table: {prefix}hgwtn_logs.
 *
 * All queries run against this plugin's own custom table, so the
 * DirectDatabaseQuery / NoCaching notices are silenced per line.
 *
 * @package HGWTN
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HGWTN_DB {

	const VERSION = '1.0.0';

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$wpdb->prefix}hgwtn_logs (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			event varchar(60) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'sent',
			chat_id varchar(64) NOT NULL DEFAULT '',
			message longtext NULL,
			http_code smallint(5) unsigned NOT NULL DEFAULT 0,
			response text NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY status (status),
			KEY created_at (created_at)
		) {$charset};";

		dbDelta( $sql );

		// Never lower a version number that is already stored.
		$stored = get_option( 'hgwtn_db_version' );
		if ( ! $stored || version_compare( (string) $stored, self::VERSION, '<' ) ) {
			update_option( 'hgwtn_db_version', self::VERSION, false );
		}
		self::schedule_purge();
	}

	public static function maybe_upgrade() {
		$stored = get_option( 'hgwtn_db_version' );
		if ( ! $stored || version_compare( (string) $stored, self::VERSION, '<' ) ) {
			self::install();
			return;
		}
		self::schedule_purge();
	}

	private static function schedule_purge() {
		if ( ! wp_next_scheduled( 'hgwtn_purge_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'hgwtn_purge_logs' );
		}
	}

	public static function insert( $data ) {
		global $wpdb;
		$row = wp_parse_args(
			$data,
			array(
				'order_id'   => 0,
				'event'      => '',
				'status'     => 'sent',
				'chat_id'    => '',
				'message'    => '',
				'http_code'  => 0,
				'response'   => '',
				'created_at' => current_time( 'mysql', true ),
			)
		);
		$wpdb->insert( $wpdb->prefix . 'hgwtn_logs', $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		return (int) $wpdb->insert_id;
	}

	public static function update( $id, $data ) {
		global $wpdb;
		return $wpdb->update( $wpdb->prefix . 'hgwtn_logs', $data, array( 'id' => (int) $id ), null, array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
	}

	public static function get( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, fully prepared.
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}hgwtn_logs WHERE id = %d", (int) $id ) );
	}

	/**
	 * Returns one page of log rows.
	 *
	 * @param array $args status, search, orderby, order, per_page, paged, limit.
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args = wp_parse_args(
			$args,
			array(
				'status'   => '',
				'search'   => '',
				'orderby'  => 'id',
				'order'    => 'DESC',
				'per_page' => 20,
				'paged'    => 1,
				'limit'    => 0,
			)
		);

		$allowed = array( 'id', 'created_at', 'order_id', 'status', 'event' );
		$orderby = in_array( $args['orderby'], $allowed, true ) ? $args['orderby'] : 'id';
		$status  = (string) $args['status'];
		$search  = trim( (string) $args['search'] );
		$like    = '%' . $wpdb->esc_like( $search ) . '%';
		$order   = ctype_digit( $search ) ? (int) $search : -1;

		if ( $args['limit'] > 0 ) {
			$limit  = (int) $args['limit'];
			$offset = 0;
		} else {
			$limit  = max( 1, (int) $args['per_page'] );
			$offset = max( 0, ( (int) $args['paged'] - 1 ) * $limit );
		}

		if ( 'ASC' === strtoupper( (string) $args['order'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, fully prepared.
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}hgwtn_logs WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR order_id = %d OR message LIKE %s OR response LIKE %s ) ORDER BY %i ASC LIMIT %d OFFSET %d",
					$status,
					$status,
					$search,
					$order,
					$like,
					$like,
					$orderby,
					$limit,
					$offset
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, fully prepared.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}hgwtn_logs WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR order_id = %d OR message LIKE %s OR response LIKE %s ) ORDER BY %i DESC LIMIT %d OFFSET %d",
				$status,
				$status,
				$search,
				$order,
				$like,
				$like,
				$orderby,
				$limit,
				$offset
			)
		);
	}

	public static function count( $args = array() ) {
		global $wpdb;
		$status = isset( $args['status'] ) ? (string) $args['status'] : '';
		$search = isset( $args['search'] ) ? trim( (string) $args['search'] ) : '';
		$like   = '%' . $wpdb->esc_like( $search ) . '%';
		$order  = ctype_digit( $search ) ? (int) $search : -1;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, fully prepared.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}hgwtn_logs WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR order_id = %d OR message LIKE %s OR response LIKE %s )",
				$status,
				$status,
				$search,
				$order,
				$like,
				$like
			)
		);
	}

	public static function delete( $ids ) {
		global $wpdb;
		$deleted = 0;
		foreach ( array_filter( array_map( 'absint', (array) $ids ) ) as $id ) {
			$deleted += (int) $wpdb->delete( $wpdb->prefix . 'hgwtn_logs', array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
		}
		return $deleted;
	}

	public static function truncate() {
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}hgwtn_logs" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- custom table, no user input.
	}

	public static function purge( $days ) {
		global $wpdb;
		$days = absint( $days );
		if ( ! $days ) {
			return 0;
		}
		$cut = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, fully prepared.
		return (int) $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}hgwtn_logs WHERE created_at < %s", $cut ) );
	}

	public static function purge_cron() {
		self::purge( HGWTN_Settings::get( 'log_retention' ) );
	}

	public static function stats() {
		global $wpdb;
		$today = get_gmt_from_date( wp_date( 'Y-m-d' ) . ' 00:00:00' );
		$week  = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, fully prepared.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total, SUM(status = 'sent') AS sent, SUM(status = 'failed') AS failed, SUM(created_at >= %s) AS today, SUM(created_at >= %s) AS week FROM {$wpdb->prefix}hgwtn_logs",
				$today,
				$week
			),
			ARRAY_A
		);

		return wp_parse_args(
			array_map( 'intval', (array) $row ),
			array(
				'total'  => 0,
				'sent'   => 0,
				'failed' => 0,
				'today'  => 0,
				'week'   => 0,
			)
		);
	}
}
