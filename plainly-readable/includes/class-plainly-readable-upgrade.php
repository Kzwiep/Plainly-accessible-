<?php
/**
 * A short note about Plainly Readable Pro and its free trial.
 *
 * The note appears only in the Plainly Readable sidebar, under the results, and
 * only for administrators. "Not now" hides it for 30 days. There is also a line
 * on the plugin's own settings page and a "Try Pro free" link on the Plugins
 * screen. None of it appears when Pro is active.
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upgrade note and links.
 */
class Plainly_Readable_Upgrade {

	const HIDE_META  = '_plainly_readable_upgrade_hidden';
	const ACTION     = 'plainly_readable_upgrade_hide';
	const HIDE_DAYS  = 30;
	const TRIAL_DAYS = 14;

	/**
	 * Hook in.
	 */
	public static function init() {
		add_filter( 'plainly_readable_editor_config', array( __CLASS__, 'add_config' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'hide' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLAINLY_READABLE_FILE ), array( __CLASS__, 'action_link' ), 20 );
	}

	/**
	 * Whether Plainly Readable Pro is active.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		return defined( 'PLAINLY_RPRO_VERSION' );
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
		return (string) apply_filters( 'plainly_readable_trial_url', PLAINLY_READABLE_TRIAL_URL );
	}

	/**
	 * Settings the sidebar needs to show the note.
	 *
	 * @param array $config Sidebar settings.
	 * @return array
	 */
	public static function add_config( $config ) {
		if ( self::pro_active() || ! current_user_can( 'manage_options' ) ) {
			return $config;
		}
		if ( (int) get_user_meta( get_current_user_id(), self::HIDE_META, true ) > time() ) {
			return $config;
		}
		$config['upgrade'] = array(
			'trialUrl'  => esc_url_raw( self::trial_url() ),
			'proUrl'    => PLAINLY_READABLE_PRO_URL,
			'hideUrl'   => add_query_arg(
				array(
					'action'   => self::ACTION,
					'_wpnonce' => wp_create_nonce( self::ACTION ),
				),
				admin_url( 'admin-post.php' )
			),
			'trialDays' => self::TRIAL_DAYS,
		);
		return $config;
	}

	/**
	 * "Not now": hide the note for this user for a while.
	 */
	public static function hide() {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'plainly-readable' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::HIDE_META, time() + self::HIDE_DAYS * DAY_IN_SECONDS );
		wp_send_json_success();
	}

	/**
	 * "Try Pro free" link on the Plugins screen.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public static function action_link( $links ) {
		if ( self::pro_active() ) {
			return $links;
		}
		$links['plainly_readable_pro'] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s<span class="screen-reader-text"> %3$s</span></a>',
			esc_url( PLAINLY_READABLE_PRO_URL ),
			esc_html__( 'Try Pro free', 'plainly-readable' ),
			esc_html__( '(opens in a new tab)', 'plainly-readable' )
		);
		return $links;
	}

	/**
	 * A short section at the bottom of the settings page.
	 */
	public static function settings_section() {
		if ( self::pro_active() ) {
			return;
		}
		$new_tab = '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'plainly-readable' ) . '</span>';
		?>
		<hr />
		<h2><?php esc_html_e( 'Check your whole site with Pro', 'plainly-readable' ); ?></h2>
		<p style="max-width: 640px;"><?php esc_html_e( 'Plainly Readable Pro checks every post and page in one click, shows which ones are hardest to read, and emails you a weekly summary. It also adds PDF reports, a check before publishing, about 600 plain-word swaps, and jargon and acronym checks.', 'plainly-readable' ); ?></p>
		<p>
			<a class="button button-secondary" href="<?php echo esc_url( self::trial_url() ); ?>" target="_blank" rel="noopener noreferrer">
				<?php
				/* translators: %d: number of days */
				echo esc_html( sprintf( __( 'Try Pro free for %d days', 'plainly-readable' ), self::TRIAL_DAYS ) );
				echo $new_tab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped text above.
				?>
			</a>
			<?php esc_html_e( 'No card needed.', 'plainly-readable' ); ?>
			<a href="<?php echo esc_url( PLAINLY_READABLE_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See what is in Pro', 'plainly-readable' ); ?><?php echo $new_tab; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped text above. ?></a>
		</p>
		<?php
	}
}
