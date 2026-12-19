<?php
/**
 * A short note about Plainly Accessible Pro and its free trial.
 *
 * The note appears only on the plugin's own screen, under the results, after a
 * check has finished. Its wording follows what the check found (for example,
 * a page with several images that have no description). It never appears when
 * Pro is installed, never appears anywhere else in the admin, and "Not now"
 * hides it for 30 days. The plugin also adds a "Try Pro free" link on the
 * Plugins screen.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upgrade note and links.
 */
class Plainly_A11y_Upgrade {

	const HIDE_META  = '_plainly_a11y_upgrade_hidden';
	const ACTION     = 'plainly_a11y_upgrade_hide';
	const HIDE_DAYS  = 30;
	const TRIAL_DAYS = 14;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'plainly_a11y_scanner_config', array( __CLASS__, 'add_config' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'hide' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLAINLY_A11Y_FILE ), array( __CLASS__, 'action_link' ) );
	}

	/**
	 * Address of the free trial checkout (Pro, one site).
	 *
	 * @return string
	 */
	public static function trial_url() {
		/**
		 * Address that starts the free Pro trial.
		 *
		 * @param string $url Trial checkout address.
		 */
		return (string) apply_filters( 'plainly_a11y_trial_url', PLAINLY_A11Y_TRIAL_URL );
	}

	/**
	 * Whether the current user chose "Not now" recently.
	 *
	 * @return bool
	 */
	private static function is_hidden() {
		$until = (int) get_user_meta( get_current_user_id(), self::HIDE_META, true );
		return $until > time();
	}

	/**
	 * Settings the scanner needs to show the note.
	 *
	 * @param array $config Scanner settings.
	 * @return array
	 */
	public static function add_config( $config ) {
		if ( Plainly_A11y_Admin::pro_active() || self::is_hidden() ) {
			return $config;
		}
		$config['upgrade'] = array(
			'trialUrl' => self::trial_url(),
			'proUrl'   => PLAINLY_A11Y_PRO_URL,
			'hideUrl'  => add_query_arg(
				array(
					'action'   => self::ACTION,
					'_wpnonce' => wp_create_nonce( self::ACTION ),
				),
				admin_url( 'admin-post.php' )
			),
			'strings'  => array(
				'title'    => __( 'Check your whole site with Pro', 'plainly-accessible' ),
				'general'  => __( 'This check looked at one page. Pro checks every page of your site in one click, keeps a history so you can see your progress, and makes a PDF report you can share.', 'plainly-accessible' ),
				/* translators: %s: number of images with no description */
				'images'   => __( 'This page has %s images with no description. Pro lists every image on your site with its description, so you can fill in the gaps in one place instead of page by page.', 'plainly-accessible' ),
				'clear'    => __( 'This page passed. To find out about the rest of your site, Pro checks every page in one click and keeps a history so you can see your progress.', 'plainly-accessible' ),
				/* translators: %d: number of days */
				'trial'    => sprintf( __( 'Try Pro free for %d days', 'plainly-accessible' ), self::TRIAL_DAYS ),
				'noCard'   => __( 'No card needed.', 'plainly-accessible' ),
				'more'     => __( 'See what is in Pro', 'plainly-accessible' ),
				'newTab'   => __( '(opens in a new tab)', 'plainly-accessible' ),
				'later'    => __( 'Not now', 'plainly-accessible' ),
			),
		);
		return $config;
	}

	/**
	 * "Not now": hide the note for this user for a while.
	 */
	public static function hide() {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( Plainly_A11y_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'plainly-accessible' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::HIDE_META, time() + self::HIDE_DAYS * DAY_IN_SECONDS );
		if ( ! empty( $_GET['quiet'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked above.
			wp_send_json_success();
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . Plainly_A11y_Admin::SLUG ) );
		exit;
	}

	/**
	 * "Try Pro free" link on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function action_link( $links ) {
		if ( Plainly_A11y_Admin::pro_active() ) {
			return $links;
		}
		$links['plainly_a11y_pro'] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( PLAINLY_A11Y_PRO_URL ),
			esc_html__( 'Try Pro free', 'plainly-accessible' ),
			esc_html__( '(opens in a new tab)', 'plainly-accessible' )
		);
		return $links;
	}
}
