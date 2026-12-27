<?php
/**
 * Admin area: Dashboard, Settings, Logs and Help.
 *
 * @package HGWTN
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HGWTN_Admin {

	const CAP = 'manage_woocommerce';

	private static $hooks = array();

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_content' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ), 99 );
		add_filter( 'update_footer', array( __CLASS__, 'footer_version' ), 99 );
		add_action( 'admin_post_hgwtn_save_settings', array( __CLASS__, 'save_settings' ) );
		add_action( 'admin_post_hgwtn_test_connection', array( __CLASS__, 'test_connection' ) );
		add_action( 'admin_post_hgwtn_test_message', array( __CLASS__, 'test_message' ) );
		add_action( 'admin_post_hgwtn_delete_log', array( __CLASS__, 'delete_log' ) );
		add_action( 'admin_post_hgwtn_resend_log', array( __CLASS__, 'resend_log' ) );
		add_action( 'admin_post_hgwtn_bulk_logs', array( __CLASS__, 'bulk_logs' ) );
		add_action( 'admin_post_hgwtn_export_logs', array( __CLASS__, 'export_logs' ) );
		add_action( 'admin_post_hgwtn_clear_logs', array( __CLASS__, 'clear_logs' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( HGWTN_FILE ), array( __CLASS__, 'action_links' ) );
	}


	public static function action_links( $links ) {
		$extra = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=hgwtn-settings' ) ) . '">' . esc_html__( 'Settings', 'hg-order-notifier-for-telegram' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=hgwtn-help' ) ) . '">' . esc_html__( 'Help', 'hg-order-notifier-for-telegram' ) . '</a>',
		);
		return array_merge( $extra, $links );
	}

	/* ------------------------------------------------------------------ menu */

	public static function menu() {
		$h = array();

		$h['dashboard'] = add_menu_page( __( 'Telegram Notifier', 'hg-order-notifier-for-telegram' ), __( 'Telegram Notifier', 'hg-order-notifier-for-telegram' ), self::CAP, 'hgwtn', array( __CLASS__, 'page_dashboard' ), 'dashicons-megaphone', 56 );
		add_submenu_page( 'hgwtn', __( 'Dashboard', 'hg-order-notifier-for-telegram' ), __( 'Dashboard', 'hg-order-notifier-for-telegram' ), self::CAP, 'hgwtn', array( __CLASS__, 'page_dashboard' ) );
		$h['settings'] = add_submenu_page( 'hgwtn', __( 'Settings', 'hg-order-notifier-for-telegram' ), __( 'Settings', 'hg-order-notifier-for-telegram' ), self::CAP, 'hgwtn-settings', array( __CLASS__, 'page_settings' ) );
		$h['logs']     = add_submenu_page( 'hgwtn', __( 'Notification Logs', 'hg-order-notifier-for-telegram' ), __( 'Logs', 'hg-order-notifier-for-telegram' ), self::CAP, 'hgwtn-logs', array( __CLASS__, 'page_logs' ) );
		$h['help']     = add_submenu_page( 'hgwtn', __( 'Help', 'hg-order-notifier-for-telegram' ), __( 'Help', 'hg-order-notifier-for-telegram' ), self::CAP, 'hgwtn-help', array( __CLASS__, 'page_help' ) );

		self::$hooks = $h;
	}

	private static function is_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->id, self::$hooks, true );
	}

	public static function assets( $hook ) {
		if ( ! in_array( $hook, self::$hooks, true ) ) {
			return;
		}
		wp_enqueue_style( 'hgwtn-admin', HGWTN_URL . 'assets/css/admin.css', array(), HGWTN_VERSION );
		wp_enqueue_script( 'hgwtn-admin', HGWTN_URL . 'assets/js/admin.js', array(), HGWTN_VERSION, true );
	}

	/* ------------------------------------------------------- shared layout */

	/**
	 * Page header with navigation.
	 *
	 * @param string $active  Active page slug.
	 * @param string $title   Heading.
	 * @param string $sub     Sub heading.
	 * @param array  $buttons List of array( label, url, class, confirm, new_tab ).
	 */
	private static function header( $active, $title, $sub, $buttons = array() ) {
		$tabs = array(
			'hgwtn'          => __( 'Dashboard', 'hg-order-notifier-for-telegram' ),
			'hgwtn-settings' => __( 'Settings', 'hg-order-notifier-for-telegram' ),
			'hgwtn-logs'     => __( 'Logs', 'hg-order-notifier-for-telegram' ),
			'hgwtn-help'     => __( 'Help', 'hg-order-notifier-for-telegram' ),
		);
		?>
		<div class="hgwtn-hero">
			<div class="hgwtn-brand">
				<div class="hgwtn-logo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.9 3.6 2.7 11c-1.3.5-1.3 1.3-.2 1.6l4.9 1.5 1.9 5.8c.2.6.1.8.7.8.5 0 .7-.2 1-.5l2.4-2.3 4.9 3.6c.9.5 1.5.2 1.8-.8L23.4 5c.3-1.3-.5-1.9-1.5-1.4Zm-3.7 3.9-8.1 7.3-.3 3.4-1.4-4.6 9.8-6.1c.5-.3.9-.1.5.2Z"/></svg></div>
				<div>
					<h1><?php echo esc_html( $title ); ?> <span class="hgwtn-ver">v<?php echo esc_html( HGWTN_VERSION ); ?></span></h1>
					<p><?php echo esc_html( $sub ); ?></p>
				</div>
			</div>
			<?php if ( $buttons ) : ?>
				<div class="hgwtn-actions">
					<?php foreach ( $buttons as $button ) : ?>
						<a class="button <?php echo esc_attr( isset( $button['class'] ) ? $button['class'] : '' ); ?>" href="<?php echo esc_url( $button['url'] ); ?>" <?php echo ! empty( $button['confirm'] ) ? 'data-hgwtn-confirm="' . esc_attr( $button['confirm'] ) . '"' : ''; ?> <?php echo ! empty( $button['new_tab'] ) ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>><?php echo esc_html( $button['label'] ); ?></a>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<nav class="hgwtn-nav">
			<?php foreach ( $tabs as $page => $label ) : ?>
				<a class="<?php echo $page === $active ? 'on' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $page ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<hr class="wp-header-end">
		<?php
	}

	public static function footer_text( $text ) {
		if ( ! self::is_our_screen() ) {
			return $text;
		}
		return '<span class="hgwtn-footer">' . esc_html__( 'Developed by', 'hg-order-notifier-for-telegram' ) . ' <a href="' . esc_url( 'https://hgcode.dev' ) . '" target="_blank" rel="noopener noreferrer">HG</a></span>';
	}

	public static function footer_version( $text ) {
		return self::is_our_screen() ? '' : $text;
	}

	/* --------------------------------------------------------------- notices */

	private static function flash( $type, $msg ) {
		set_transient( 'hgwtn_notice_' . get_current_user_id(), array( $type, $msg ), 60 );
	}

	public static function notices() {
		if ( ! self::is_our_screen() ) {
			return;
		}
		$key    = 'hgwtn_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( $notice ) {
			delete_transient( $key );
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
		}
	}

	private static function back( $page ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
		exit;
	}

	/**
	 * Suggested text for Settings > Privacy > Policy Guide.
	 */
	public static function privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content = '<p>' . esc_html__( 'When a new order is placed, this plugin sends a message to the Telegram chat(s) configured by the site administrator. The message is built from the order and can include the customer name, email address, phone number, billing address, ordered items, order total and a link to the order in the admin area. The message is sent to Telegram (api.telegram.org) and is subject to Telegram\'s privacy policy. A copy of each message is stored in this site\'s database for the number of days set in the plugin settings (30 by default), unless logging is turned off.', 'hg-order-notifier-for-telegram' ) . '</p>';
		wp_add_privacy_policy_content( __( 'HG Order Notifier for Telegram', 'hg-order-notifier-for-telegram' ), $content );
	}

	/* ----------------------------------------------------------- admin-post */

	public static function save_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_save_settings' );

		$fields = array(
			'enabled'             => isset( $_POST['enabled'] ) ? 1 : 0,
			'notify_new_order'    => isset( $_POST['notify_new_order'] ) ? 1 : 0,
			'silent'              => isset( $_POST['silent'] ) ? 1 : 0,
			'disable_preview'     => isset( $_POST['disable_preview'] ) ? 1 : 0,
			'add_order_note'      => isset( $_POST['add_order_note'] ) ? 1 : 0,
			'log_enabled'         => isset( $_POST['log_enabled'] ) ? 1 : 0,
			'delete_on_uninstall' => isset( $_POST['delete_on_uninstall'] ) ? 1 : 0,
			'min_total'           => isset( $_POST['min_total'] ) ? max( 0, floatval( wp_unslash( $_POST['min_total'] ) ) ) : 0,
			'log_retention'       => isset( $_POST['log_retention'] ) ? absint( wp_unslash( $_POST['log_retention'] ) ) : 30,
			'chat_ids'            => isset( $_POST['chat_ids'] ) ? implode( ', ', HGWTN_Settings::chat_ids( sanitize_text_field( wp_unslash( $_POST['chat_ids'] ) ) ) ) : '',
		);

		if ( isset( $_POST['clear_token'] ) ) {
			$fields['bot_token'] = '';
		} elseif ( ! empty( $_POST['bot_token'] ) ) {
			$fields['bot_token'] = preg_replace( '/[^0-9A-Za-z:_\-]/', '', sanitize_text_field( wp_unslash( $_POST['bot_token'] ) ) );
		}

		// Order statuses can only be validated while WooCommerce is active; otherwise keep what is stored.
		if ( function_exists( 'wc_get_order_statuses' ) ) {
			$valid = array();
			foreach ( array_keys( wc_get_order_statuses() ) as $status_key ) {
				$valid[] = preg_replace( '/^wc-/', '', $status_key );
			}
			$chosen                  = ( isset( $_POST['status_events'] ) && is_array( $_POST['status_events'] ) ) ? array_map( 'sanitize_key', wp_unslash( $_POST['status_events'] ) ) : array();
			$fields['status_events'] = array_values( array_intersect( $valid, $chosen ) );
		}

		$defaults = HGWTN_Settings::defaults();
		foreach ( array( 'template_new', 'template_status' ) as $key ) {
			$template       = isset( $_POST[ $key ] ) ? wp_kses( wp_unslash( $_POST[ $key ] ), HGWTN_Settings::allowed_html() ) : '';
			$template       = str_replace( "\r\n", "\n", $template );
			$fields[ $key ] = '' !== trim( $template ) ? $template : $defaults[ $key ];
		}

		HGWTN_Settings::update( $fields );
		self::flash( 'success', __( 'Settings saved.', 'hg-order-notifier-for-telegram' ) );
		self::back( 'hgwtn-settings' );
	}

	public static function test_connection() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_test_connection' );

		$res = HGWTN_Sender::api( 'getMe' );
		if ( $res['ok'] && ! empty( $res['result']['username'] ) ) {
			/* translators: %s: Telegram bot username. */
			self::flash( 'success', sprintf( __( 'Connected to bot @%s.', 'hg-order-notifier-for-telegram' ), $res['result']['username'] ) );
		} else {
			/* translators: %s: error message returned by Telegram. */
			self::flash( 'error', sprintf( __( 'Connection failed: %s', 'hg-order-notifier-for-telegram' ), $res['message'] ) );
		}
		self::back( 'hgwtn' );
	}

	public static function test_message() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_test_message' );

		if ( ! HGWTN_Settings::is_configured() ) {
			self::flash( 'error', __( 'Set a bot token and at least one valid chat ID first.', 'hg-order-notifier-for-telegram' ) );
			self::back( 'hgwtn' );
		}

		$site = htmlspecialchars( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), ENT_COMPAT, 'UTF-8' );
		/* translators: %s: site name. */
		$text = '✅ <b>' . esc_html__( 'Test message', 'hg-order-notifier-for-telegram' ) . '</b>' . "\n" . sprintf( __( 'Telegram notifications from %s are working.', 'hg-order-notifier-for-telegram' ), $site );
		$ok   = 0;
		$err  = '';
		foreach ( HGWTN_Settings::chat_ids() as $chat ) {
			$res = HGWTN_Sender::send( $chat, $text, 0, 'test' );
			if ( $res['ok'] ) {
				++$ok;
			} else {
				$err = $res['message'];
			}
		}
		if ( $err ) {
			/* translators: %s: error message returned by Telegram. */
			self::flash( 'error', sprintf( __( 'Test message failed for some chats: %s', 'hg-order-notifier-for-telegram' ), $err ) );
		} else {
			/* translators: %d: number of chats. */
			self::flash( 'success', sprintf( __( 'Test message sent to %d chat(s).', 'hg-order-notifier-for-telegram' ), $ok ) );
		}
		self::back( 'hgwtn' );
	}

	public static function delete_log() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_delete_log' );

		$id = isset( $_GET['log'] ) ? absint( wp_unslash( $_GET['log'] ) ) : 0;
		if ( $id ) {
			HGWTN_DB::delete( $id );
			self::flash( 'success', __( 'Log entry deleted.', 'hg-order-notifier-for-telegram' ) );
		}
		self::back( 'hgwtn-logs' );
	}


	public static function resend_log() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_resend_log' );

		$id = isset( $_GET['log'] ) ? absint( wp_unslash( $_GET['log'] ) ) : 0;
		if ( $id ) {
			self::resend( $id );
		}
		self::back( 'hgwtn-logs' );
	}

	public static function bulk_logs() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'bulk-logs' );

		$ids = ( isset( $_POST['log'] ) && is_array( $_POST['log'] ) ) ? array_filter( array_map( 'absint', wp_unslash( $_POST['log'] ) ) ) : array();
		$do  = isset( $_POST['hgwtn_bulk'] ) ? sanitize_key( wp_unslash( $_POST['hgwtn_bulk'] ) ) : '';

		if ( $ids && 'delete' === $do ) {
			$deleted = HGWTN_DB::delete( $ids );
			/* translators: %d: number of deleted log entries. */
			self::flash( 'success', sprintf( __( '%d log entries deleted.', 'hg-order-notifier-for-telegram' ), $deleted ) );
		} elseif ( $ids && 'resend' === $do ) {
			$sent = 0;
			foreach ( $ids as $id ) {
				$sent += self::resend( $id, true ) ? 1 : 0;
			}
			/* translators: 1: number of messages re-sent, 2: number of selected entries. */
			self::flash( 'success', sprintf( __( '%1$d of %2$d messages re-sent.', 'hg-order-notifier-for-telegram' ), $sent, count( $ids ) ) );
		}
		self::back( 'hgwtn-logs' );
	}

	/**
	 * Sends a stored log message again and updates the same log row.
	 */
	private static function resend( $id, $quiet = false ) {
		$row = HGWTN_DB::get( $id );
		if ( ! $row || '' === (string) $row->message || '' === (string) $row->chat_id ) {
			if ( ! $quiet ) {
				self::flash( 'error', __( 'This entry cannot be re-sent (no message or chat stored).', 'hg-order-notifier-for-telegram' ) );
			}
			return false;
		}
		$res = HGWTN_Sender::send( $row->chat_id, $row->message, $row->order_id, $row->event, $row->id );
		if ( ! $quiet ) {
			if ( $res['ok'] ) {
				self::flash( 'success', __( 'Message re-sent.', 'hg-order-notifier-for-telegram' ) );
			} else {
				/* translators: %s: error message returned by Telegram. */
				self::flash( 'error', sprintf( __( 'Re-send failed: %s', 'hg-order-notifier-for-telegram' ), $res['message'] ) );
			}
		}
		return $res['ok'];
	}

	/**
	 * Prevents spreadsheet formula injection in CSV cells.
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		return ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@' ), true ) ) ? "'" . $value : $value;
	}

	public static function export_logs() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_export_logs' );

		$rows = HGWTN_DB::query(
			array(
				'orderby' => 'id',
				'order'   => 'ASC',
				'limit'   => 50000,
			)
		);
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=hgwtn-logs-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- php://output stream for a CSV download, not the filesystem.
		fputcsv( $out, array( 'ID', 'Date (UTC)', 'Order', 'Event', 'Chat', 'Status', 'HTTP', 'Response', 'Message' ) );
		foreach ( $rows as $row ) {
			fputcsv( $out, array( $row->id, $row->created_at, $row->order_id, $row->event, $row->chat_id, $row->status, $row->http_code, self::csv_safe( $row->response ), self::csv_safe( wp_strip_all_tags( $row->message ) ) ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes the php://output stream.
		exit;
	}

	public static function clear_logs() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_clear_logs' );

		HGWTN_DB::truncate();
		self::flash( 'success', __( 'All logs cleared.', 'hg-order-notifier-for-telegram' ) );
		self::back( 'hgwtn-logs' );
	}

	/* ------------------------------------------------------------ Dashboard */

	public static function page_dashboard() {
		$stats  = HGWTN_DB::stats();
		$set    = HGWTN_Settings::all();
		$recent = HGWTN_DB::query( array( 'limit' => 5 ) );
		?>
		<div class="wrap hgwtn-app">
			<?php self::header( 'hgwtn', __( 'Telegram Order Notifier', 'hg-order-notifier-for-telegram' ), __( 'Instant WooCommerce order alerts, straight to Telegram.', 'hg-order-notifier-for-telegram' ) ); ?>

			<div class="hgwtn-box">
				<h2><?php esc_html_e( 'Status', 'hg-order-notifier-for-telegram' ); ?></h2>
				<div class="hgwtn-pills">
					<span class="hgwtn-pill"><i class="hgwtn-dot <?php echo $set['enabled'] ? 'on' : ''; ?>"></i> <?php esc_html_e( 'Notifications', 'hg-order-notifier-for-telegram' ); ?> <strong><?php echo $set['enabled'] ? esc_html__( 'Enabled', 'hg-order-notifier-for-telegram' ) : esc_html__( 'Disabled', 'hg-order-notifier-for-telegram' ); ?></strong></span>
					<span class="hgwtn-pill"><?php esc_html_e( 'Bot token', 'hg-order-notifier-for-telegram' ); ?> <strong><?php echo $set['bot_token'] ? esc_html( HGWTN_Settings::mask_token( $set['bot_token'] ) ) : esc_html__( 'Not set', 'hg-order-notifier-for-telegram' ); ?></strong></span>
					<span class="hgwtn-pill"><?php esc_html_e( 'Chats', 'hg-order-notifier-for-telegram' ); ?> <strong><?php echo (int) count( HGWTN_Settings::chat_ids() ); ?></strong></span>
				</div>
				<?php if ( ! HGWTN_Settings::is_configured() ) : ?>
					<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=hgwtn-settings' ) ); ?>"><?php esc_html_e( 'Complete setup', 'hg-order-notifier-for-telegram' ); ?></a>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=hgwtn-help' ) ); ?>"><?php esc_html_e( 'How do I get a token and chat ID?', 'hg-order-notifier-for-telegram' ); ?></a></p>
				<?php else : ?>
					<form class="hgwtn-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="hgwtn_test_connection">
						<?php wp_nonce_field( 'hgwtn_test_connection' ); ?>
						<button class="button"><?php esc_html_e( 'Test connection', 'hg-order-notifier-for-telegram' ); ?></button>
					</form>
					<form class="hgwtn-inline" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="hgwtn_test_message">
						<?php wp_nonce_field( 'hgwtn_test_message' ); ?>
						<button class="button button-primary"><?php esc_html_e( 'Send test message', 'hg-order-notifier-for-telegram' ); ?></button>
					</form>
				<?php endif; ?>
			</div>

			<div class="hgwtn-cards">
				<div class="hgwtn-card"><b><?php echo (int) $stats['today']; ?></b><span><?php esc_html_e( 'Today', 'hg-order-notifier-for-telegram' ); ?></span></div>
				<div class="hgwtn-card"><b><?php echo (int) $stats['week']; ?></b><span><?php esc_html_e( 'Last 7 days', 'hg-order-notifier-for-telegram' ); ?></span></div>
				<div class="hgwtn-card"><b><?php echo (int) $stats['sent']; ?></b><span><?php esc_html_e( 'Sent (all time)', 'hg-order-notifier-for-telegram' ); ?></span></div>
				<div class="hgwtn-card bad"><b><?php echo (int) $stats['failed']; ?></b><span><?php esc_html_e( 'Failed', 'hg-order-notifier-for-telegram' ); ?></span></div>
			</div>

			<div class="hgwtn-box">
				<h2><?php esc_html_e( 'Recent activity', 'hg-order-notifier-for-telegram' ); ?></h2>
				<?php if ( ! $recent ) : ?>
					<p><?php esc_html_e( 'No notifications yet.', 'hg-order-notifier-for-telegram' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead><tr><th><?php esc_html_e( 'Date', 'hg-order-notifier-for-telegram' ); ?></th><th><?php esc_html_e( 'Order', 'hg-order-notifier-for-telegram' ); ?></th><th><?php esc_html_e( 'Event', 'hg-order-notifier-for-telegram' ); ?></th><th><?php esc_html_e( 'Status', 'hg-order-notifier-for-telegram' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $recent as $row ) : ?>
							<tr>
								<td><?php echo esc_html( get_date_from_gmt( $row->created_at, 'Y-m-d H:i' ) ); ?></td>
								<td><?php echo $row->order_id ? esc_html( '#' . (int) $row->order_id ) : '—'; ?></td>
								<td><?php echo esc_html( self::event_label( $row->event ) ); ?></td>
								<td><span class="hgwtn-badge <?php echo esc_attr( sanitize_html_class( $row->status ) ); ?>"><?php echo esc_html( ucfirst( $row->status ) ); ?></span></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p><a class="hgwtn-link" href="<?php echo esc_url( admin_url( 'admin.php?page=hgwtn-logs' ) ); ?>"><?php esc_html_e( 'View all logs →', 'hg-order-notifier-for-telegram' ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/* -------------------------------------------------------------- Settings */

	public static function page_settings() {
		$s = HGWTN_Settings::all();
		?>
		<div class="wrap hgwtn-app">
			<?php self::header( 'hgwtn-settings', __( 'Settings', 'hg-order-notifier-for-telegram' ), __( 'Connect your bot and choose what gets sent.', 'hg-order-notifier-for-telegram' ) ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hgwtn_save_settings">
				<?php wp_nonce_field( 'hgwtn_save_settings' ); ?>

				<div class="hgwtn-box">
					<h2><?php esc_html_e( 'Connection', 'hg-order-notifier-for-telegram' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th><?php esc_html_e( 'Enable notifications', 'hg-order-notifier-for-telegram' ); ?></th>
							<td><label class="hgwtn-switch"><input type="checkbox" name="enabled" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Send Telegram messages', 'hg-order-notifier-for-telegram' ); ?></label></td>
						</tr>
						<tr>
							<th><label for="bot_token"><?php esc_html_e( 'Bot token', 'hg-order-notifier-for-telegram' ); ?></label></th>
							<td>
								<input type="password" id="bot_token" name="bot_token" class="regular-text" autocomplete="new-password"
										placeholder="<?php echo $s['bot_token'] ? esc_attr( HGWTN_Settings::mask_token( $s['bot_token'] ) ) : '123456:ABC-DEF…'; ?>">
								<p class="description"><?php echo wp_kses_post( __( 'Leave blank to keep the saved token. Get one from <strong>@BotFather</strong>.', 'hg-order-notifier-for-telegram' ) ); ?></p>
								<?php if ( $s['bot_token'] ) : ?>
									<label class="hgwtn-switch"><input type="checkbox" name="clear_token" value="1"> <?php esc_html_e( 'Remove saved token', 'hg-order-notifier-for-telegram' ); ?></label>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th><label for="chat_ids"><?php esc_html_e( 'Chat ID(s)', 'hg-order-notifier-for-telegram' ); ?></label></th>
							<td>
								<input type="text" id="chat_ids" name="chat_ids" class="regular-text" value="<?php echo esc_attr( $s['chat_ids'] ); ?>" placeholder="123456789, -1001234567890">
								<p class="description"><?php echo wp_kses_post( __( 'Separate multiple chats with commas. Groups/channels use negative IDs; public channels can use <code>@channelname</code>.', 'hg-order-notifier-for-telegram' ) ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="hgwtn-box">
					<h2><?php esc_html_e( 'Message', 'hg-order-notifier-for-telegram' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th><?php esc_html_e( 'New orders', 'hg-order-notifier-for-telegram' ); ?></th>
							<td><label class="hgwtn-switch"><input type="checkbox" name="notify_new_order" value="1" <?php checked( $s['notify_new_order'] ); ?>> <?php esc_html_e( 'Notify when a new order is placed', 'hg-order-notifier-for-telegram' ); ?></label></td>
						</tr>
						<tr>
							<th><label for="min_total"><?php esc_html_e( 'Minimum order total', 'hg-order-notifier-for-telegram' ); ?></label></th>
							<td>
								<input type="number" min="0" step="0.01" id="min_total" name="min_total" value="<?php echo esc_attr( $s['min_total'] ); ?>" class="small-text">
								<p class="description"><?php esc_html_e( 'Only notify for orders at or above this amount (0 = every order).', 'hg-order-notifier-for-telegram' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><label for="template_new"><?php esc_html_e( 'New order template', 'hg-order-notifier-for-telegram' ); ?></label></th>
							<td>
								<textarea id="template_new" name="template_new" rows="9" class="hgwtn-tpl"><?php echo esc_textarea( $s['template_new'] ); ?></textarea>
								<p class="description">
									<?php echo wp_kses_post( __( 'Allowed HTML: <code>&lt;b&gt; &lt;i&gt; &lt;u&gt; &lt;s&gt; &lt;code&gt; &lt;pre&gt; &lt;a href&gt;</code>. Leave empty to restore the default.', 'hg-order-notifier-for-telegram' ) ); ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=hgwtn-help' ) ); ?>"><?php esc_html_e( 'See all placeholders', 'hg-order-notifier-for-telegram' ); ?></a>
								</p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Status changes', 'hg-order-notifier-for-telegram' ); ?></th>
							<td>
								<?php
								$statuses = function_exists( 'wc_get_order_statuses' ) ? wc_get_order_statuses() : array();
								if ( $statuses ) :
									foreach ( $statuses as $key => $label ) :
										$slug = preg_replace( '/^wc-/', '', $key );
										?>
										<label class="hgwtn-chip"><input type="checkbox" name="status_events[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, (array) $s['status_events'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
										<?php
									endforeach;
								else :
									?>
									<p class="description"><?php esc_html_e( 'WooCommerce must be active to choose order statuses.', 'hg-order-notifier-for-telegram' ); ?></p>
								<?php endif; ?>
								<p class="description"><?php esc_html_e( 'Send a message when an order moves to any of the selected statuses.', 'hg-order-notifier-for-telegram' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><label for="template_status"><?php esc_html_e( 'Status change template', 'hg-order-notifier-for-telegram' ); ?></label></th>
							<td>
								<textarea id="template_status" name="template_status" rows="7" class="hgwtn-tpl"><?php echo esc_textarea( $s['template_status'] ); ?></textarea>
								<p class="description"><?php echo wp_kses_post( __( 'Same placeholders as above, plus <code>{old_status}</code>.', 'hg-order-notifier-for-telegram' ) ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Delivery', 'hg-order-notifier-for-telegram' ); ?></th>
							<td>
								<label class="hgwtn-switch"><input type="checkbox" name="silent" value="1" <?php checked( $s['silent'] ); ?>> <?php esc_html_e( 'Silent (no sound/vibration on the phone)', 'hg-order-notifier-for-telegram' ); ?></label><br>
								<label class="hgwtn-switch"><input type="checkbox" name="disable_preview" value="1" <?php checked( $s['disable_preview'] ); ?>> <?php esc_html_e( 'Disable link previews', 'hg-order-notifier-for-telegram' ); ?></label><br>
								<label class="hgwtn-switch"><input type="checkbox" name="add_order_note" value="1" <?php checked( $s['add_order_note'] ); ?>> <?php esc_html_e( 'Add a private order note when a message is sent', 'hg-order-notifier-for-telegram' ); ?></label>
							</td>
						</tr>
					</table>
				</div>

				<div class="hgwtn-box">
					<h2><?php esc_html_e( 'Logs & data', 'hg-order-notifier-for-telegram' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th><?php esc_html_e( 'Logging', 'hg-order-notifier-for-telegram' ); ?></th>
							<td><label class="hgwtn-switch"><input type="checkbox" name="log_enabled" value="1" <?php checked( $s['log_enabled'] ); ?>> <?php esc_html_e( 'Save every notification in the database', 'hg-order-notifier-for-telegram' ); ?></label></td>
						</tr>
						<tr>
							<th><label for="log_retention"><?php esc_html_e( 'Keep logs for', 'hg-order-notifier-for-telegram' ); ?></label></th>
							<td><input type="number" min="0" id="log_retention" name="log_retention" value="<?php echo esc_attr( $s['log_retention'] ); ?>" class="small-text"> <?php esc_html_e( 'days', 'hg-order-notifier-for-telegram' ); ?> <span class="description"><?php esc_html_e( '(0 = keep forever)', 'hg-order-notifier-for-telegram' ); ?></span></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Uninstall', 'hg-order-notifier-for-telegram' ); ?></th>
							<td><label class="hgwtn-switch"><input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> <?php esc_html_e( 'Delete settings and the log table when the plugin is deleted', 'hg-order-notifier-for-telegram' ); ?></label></td>
						</tr>
					</table>
				</div>

				<?php submit_button( __( 'Save settings', 'hg-order-notifier-for-telegram' ) ); ?>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ Logs */

	/**
	 * Read-only list filters from the address bar. They change nothing on
	 * the site, so no nonce is involved; every value is sanitized here.
	 */
	public static function filter_args() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters, no state change.
		$status  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'id';
		$order   = isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'desc';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return array(
			'status'  => in_array( $status, array( 'sent', 'failed' ), true ) ? $status : '',
			'search'  => $search,
			'orderby' => $orderby,
			'order'   => 'asc' === $order ? 'ASC' : 'DESC',
		);
	}

	public static function page_logs() {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		require_once HGWTN_DIR . 'includes/class-hgwtn-logs-table.php';

		$table = new HGWTN_Logs_Table();
		$table->prepare_items();
		$filters = self::filter_args();

		$buttons = array(
			array(
				'label'   => __( 'Export CSV', 'hg-order-notifier-for-telegram' ),
				'url'     => wp_nonce_url( admin_url( 'admin-post.php?action=hgwtn_export_logs' ), 'hgwtn_export_logs' ),
				'class'   => '',
				'confirm' => '',
			),
			array(
				'label'   => __( 'Clear all', 'hg-order-notifier-for-telegram' ),
				'url'     => wp_nonce_url( admin_url( 'admin-post.php?action=hgwtn_clear_logs' ), 'hgwtn_clear_logs' ),
				'class'   => '',
				'confirm' => __( 'Delete ALL log entries?', 'hg-order-notifier-for-telegram' ),
			),
		);
		?>
		<div class="wrap hgwtn-app">
			<?php self::header( 'hgwtn-logs', __( 'Notification Logs', 'hg-order-notifier-for-telegram' ), __( 'Every message sent or failed.', 'hg-order-notifier-for-telegram' ), $buttons ); ?>
			<form method="get" class="hgwtn-box" style="padding:14px 20px">
				<input type="hidden" name="page" value="hgwtn-logs">
				<p class="search-box" style="margin:0;position:static;float:none">
					<select name="status">
						<option value=""><?php esc_html_e( 'All statuses', 'hg-order-notifier-for-telegram' ); ?></option>
						<option value="sent" <?php selected( $filters['status'], 'sent' ); ?>><?php esc_html_e( 'Sent', 'hg-order-notifier-for-telegram' ); ?></option>
						<option value="failed" <?php selected( $filters['status'], 'failed' ); ?>><?php esc_html_e( 'Failed', 'hg-order-notifier-for-telegram' ); ?></option>
					</select>
					<input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Order # or text', 'hg-order-notifier-for-telegram' ); ?>">
					<button class="button"><?php esc_html_e( 'Filter', 'hg-order-notifier-for-telegram' ); ?></button>
				</p>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hgwtn_bulk_logs">
				<?php wp_nonce_field( 'bulk-logs' ); ?>
				<?php $table->display(); ?>
				<p>
					<button type="submit" name="hgwtn_bulk" value="resend" class="button"><?php esc_html_e( 'Re-send selected', 'hg-order-notifier-for-telegram' ); ?></button>
					<button type="submit" name="hgwtn_bulk" value="delete" class="button" data-hgwtn-confirm="<?php esc_attr_e( 'Delete the selected entries?', 'hg-order-notifier-for-telegram' ); ?>"><?php esc_html_e( 'Delete selected', 'hg-order-notifier-for-telegram' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ Help */

	public static function page_help() {
		?>
		<div class="wrap hgwtn-app">
			<?php self::header( 'hgwtn-help', __( 'Help', 'hg-order-notifier-for-telegram' ), __( 'Setup guide, placeholders and troubleshooting.', 'hg-order-notifier-for-telegram' ) ); ?>

			<div class="hgwtn-box">
				<h2><?php esc_html_e( 'Getting started', 'hg-order-notifier-for-telegram' ); ?></h2>
				<ol>
					<li><?php echo wp_kses_post( __( 'In Telegram, open <strong>@BotFather</strong>, send <code>/newbot</code> and follow the steps. Copy the <strong>bot token</strong> it gives you.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Open your new bot and press <strong>Start</strong> (or add it to your group/channel; for channels make it an admin).', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Find your <strong>chat ID</strong>: message <strong>@userinfobot</strong> for your personal ID, or open <code>https://api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code> after sending a message to the bot/group and read <code>chat → id</code>. Groups and channels have negative IDs.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( 'Paste both in <em>Telegram Notifier → Settings</em>, save, then use <em>Dashboard → Send test message</em>.', 'hg-order-notifier-for-telegram' ) ); ?></li>
				</ol>
			</div>

			<div class="hgwtn-box">
				<h2><?php esc_html_e( 'Events & options', 'hg-order-notifier-for-telegram' ); ?></h2>
				<ul>
					<li><?php echo wp_kses_post( __( '<strong>New orders</strong> – sent once per order, for checkout, block checkout, REST API and admin-created orders.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>Status changes</strong> – pick the order statuses that should trigger a message, with their own template and the <code>{old_status}</code> placeholder.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>Minimum total</strong> – skip small orders. <strong>Order notes</strong> – optionally record each sent message on the order.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>Re-send / export</strong> – in Logs you can re-send one or many messages and export the log as CSV.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>Silent</strong> – delivers without sound; <strong>link previews</strong> can be turned off.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>Multiple chats</strong> – separate IDs with commas; each chat gets its own log entry.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>Logs</strong> – every attempt is stored in the <code>hgwtn_logs</code> database table and purged automatically after the retention period.', 'hg-order-notifier-for-telegram' ) ); ?></li>
				</ul>
			</div>

			<div class="hgwtn-box">
				<h2><?php esc_html_e( 'Placeholders', 'hg-order-notifier-for-telegram' ); ?></h2>
				<table class="widefat striped hgwtn-ph"><tbody>
					<?php foreach ( HGWTN_Settings::placeholders() as $tag => $desc ) : ?>
						<tr><td><?php echo esc_html( $tag ); ?></td><td><?php echo esc_html( $desc ); ?></td></tr>
					<?php endforeach; ?>
				</tbody></table>
			</div>

			<div class="hgwtn-box">
				<h2><?php esc_html_e( 'Troubleshooting', 'hg-order-notifier-for-telegram' ); ?></h2>
				<ul>
					<li><?php echo wp_kses_post( __( '<strong>“Unauthorized”</strong> – the bot token is wrong or was revoked in @BotFather.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>“Bad Request: chat not found”</strong> – wrong chat ID, or you have not pressed Start / added the bot to the group.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>“Forbidden: bot was blocked / kicked”</strong> – unblock the bot or re-add it to the chat.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>“can\'t parse entities”</strong> – your template has unbalanced or unsupported HTML tags.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>Timeouts / cURL errors</strong> – your server cannot reach <code>api.telegram.org</code>; ask your host to allow outgoing HTTPS to it.', 'hg-order-notifier-for-telegram' ) ); ?></li>
					<li><?php echo wp_kses_post( __( '<strong>No log entries</strong> – check that notifications and logging are enabled in Settings.', 'hg-order-notifier-for-telegram' ) ); ?></li>
				</ul>
			</div>

			<div class="hgwtn-box">
				<h2><?php esc_html_e( 'About', 'hg-order-notifier-for-telegram' ); ?></h2>
				<p>
					<?php
					/* translators: %s: plugin version. */
					echo esc_html( sprintf( __( 'HG Order Notifier for Telegram v%s.', 'hg-order-notifier-for-telegram' ), HGWTN_VERSION ) );
					?>
				</p>
			</div>
		</div>
		<?php
	}


	/* --------------------------------------------------------------- helpers */

	public static function event_label( $event ) {
		if ( 'new_order' === $event ) {
			return __( 'New order', 'hg-order-notifier-for-telegram' );
		}
		if ( 'test' === $event ) {
			return __( 'Test message', 'hg-order-notifier-for-telegram' );
		}
		if ( 0 === strpos( $event, 'status_' ) ) {
			$slug = substr( $event, 7 );
			$name = function_exists( 'wc_get_order_status_name' ) ? wc_get_order_status_name( $slug ) : $slug;
			/* translators: %s: order status name. */
			return sprintf( __( 'Status → %s', 'hg-order-notifier-for-telegram' ), $name );
		}
		return $event ? $event : '—';
	}
}
