<?php
/**
 * Detects the separate Pro plugin and keeps this plugin out of its way.
 *
 * @package HGWTN
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HGWTN_Conflict {

	const PRO_FILE = 'hg-woo-telegram-notifier-pro/hg-woo-telegram-notifier-pro.php';

	/**
	 * True while the Pro plugin is loaded in this request.
	 */
	public static function pro_running() {
		return defined( 'HG_WOO_TELEGRAM_NOTIFIER_PRO_VERSION' ) || class_exists( 'WTN_Sender', false );
	}

	/**
	 * True when the Pro plugin files exist on disk (active or not).
	 */
	public static function pro_installed() {
		return file_exists( WP_PLUGIN_DIR . '/' . self::PRO_FILE );
	}

	public static function init() {
		if ( ! is_admin() ) {
			return;
		}
		if ( self::pro_running() ) {
			add_action( 'admin_notices', array( __CLASS__, 'running_notice' ) );
			add_action( 'admin_post_hgwtn_deactivate_free', array( __CLASS__, 'deactivate_free' ) );
		} elseif ( self::pro_installed() ) {
			add_action( 'admin_notices', array( __CLASS__, 'installed_notice' ) );
		}
	}

	private static function on_plugins_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'plugins' === $screen->id;
	}

	public static function running_notice() {
		if ( ! current_user_can( 'activate_plugins' ) || ! self::on_plugins_screen() ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p>
				<?php esc_html_e( 'HG Order Notifier for Telegram is inactive because the Pro version is running. Please keep only one of the two plugins active.', 'hg-order-notifier-for-telegram' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="hgwtn_deactivate_free">
				<?php wp_nonce_field( 'hgwtn_deactivate_free' ); ?>
				<p><button type="submit" class="button button-secondary"><?php esc_html_e( 'Deactivate the free version', 'hg-order-notifier-for-telegram' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	public static function installed_notice() {
		if ( ! current_user_can( 'activate_plugins' ) || ! self::on_plugins_screen() ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<p><?php esc_html_e( 'The Pro version of this plugin is installed but not active. Do not activate both versions at the same time.', 'hg-order-notifier-for-telegram' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Deactivates ONLY this (free) plugin.
	 */
	public static function deactivate_free() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'hg-order-notifier-for-telegram' ) );
		}
		check_admin_referer( 'hgwtn_deactivate_free' );

		deactivate_plugins( plugin_basename( HGWTN_FILE ) );
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}
}
