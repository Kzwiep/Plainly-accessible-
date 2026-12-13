<?php
/**
 * A polite, one-time review request.
 *
 * After someone has run three checks, a small note on the plugin's own screen
 * asks whether they would leave a review. It never appears anywhere else in
 * the admin, and it goes away for good once they answer or dismiss it.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Counts checks per user and shows the review note.
 */
class Plainly_A11y_Review {

	const COUNT_META   = '_plainly_a11y_scan_count';
	const DONE_META    = '_plainly_a11y_review_done';
	const AJAX_COUNT   = 'plainly_a11y_count_scan';
	const ACTION_DONE  = 'plainly_a11y_review_done';
	const SHOW_AFTER   = 3;
	const REVIEW_URL   = 'https://wordpress.org/support/plugin/plainly-accessible/reviews/#new-post';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp_ajax_' . self::AJAX_COUNT, array( __CLASS__, 'count_scan' ) );
		add_action( 'admin_post_' . self::ACTION_DONE, array( __CLASS__, 'mark_done' ) );
		add_action( 'plainly_a11y_after_header', array( __CLASS__, 'render_note' ) );
		add_filter( 'plainly_a11y_scanner_config', array( __CLASS__, 'add_config' ) );
	}

	/**
	 * Settings the scanner needs to report finished checks.
	 *
	 * @param array $config Scanner settings.
	 * @return array
	 */
	public static function add_config( $config ) {
		if ( self::is_done() ) {
			return $config;
		}
		$config['review'] = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'action'  => self::AJAX_COUNT,
			'nonce'   => wp_create_nonce( self::AJAX_COUNT ),
		);
		return $config;
	}

	/**
	 * Whether this user has already answered or dismissed the note.
	 *
	 * @return bool
	 */
	private static function is_done() {
		return (bool) get_user_meta( get_current_user_id(), self::DONE_META, true );
	}

	/**
	 * Add one to this user's count of finished checks.
	 */
	public static function count_scan() {
		check_ajax_referer( self::AJAX_COUNT );
		if ( ! current_user_can( Plainly_A11y_Admin::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}
		$user  = get_current_user_id();
		$count = (int) get_user_meta( $user, self::COUNT_META, true );
		update_user_meta( $user, self::COUNT_META, $count + 1 );
		wp_send_json_success( array( 'count' => $count + 1 ) );
	}

	/**
	 * Remember that this user answered or dismissed the note.
	 */
	public static function mark_done() {
		check_admin_referer( self::ACTION_DONE );
		if ( ! current_user_can( Plainly_A11y_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'plainly-accessible' ), 403 );
		}
		update_user_meta( get_current_user_id(), self::DONE_META, 1 );

		// Called in the background when the review link is opened.
		if ( wp_doing_ajax() || ! empty( $_GET['quiet'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked above.
			wp_die( '', '', array( 'response' => 204 ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . Plainly_A11y_Admin::SLUG ) );
		exit;
	}

	/**
	 * Address that marks the note as answered.
	 *
	 * @param bool $quiet True for the background request.
	 * @return string
	 */
	private static function done_url( $quiet = false ) {
		$args = array(
			'action'   => self::ACTION_DONE,
			'_wpnonce' => wp_create_nonce( self::ACTION_DONE ),
		);
		if ( $quiet ) {
			$args['quiet'] = 1;
		}
		return add_query_arg( $args, admin_url( 'admin-post.php' ) );
	}

	/**
	 * Show the note on the plugin's own screen.
	 */
	public static function render_note() {
		if ( self::is_done() ) {
			return;
		}
		$count = (int) get_user_meta( get_current_user_id(), self::COUNT_META, true );
		if ( $count < self::SHOW_AFTER ) {
			return;
		}
		?>
		<div class="plainly-a11y-review-note plainly-a11y-panel" id="plainly-a11y-review-note">
			<p>
				<?php esc_html_e( 'Is Plainly Accessible helping? A short review on WordPress.org helps other site owners find it.', 'plainly-accessible' ); ?>
			</p>
			<p class="plainly-a11y-review-actions">
				<a class="button button-primary" id="plainly-a11y-review-yes" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener noreferrer" data-done="<?php echo esc_url( self::done_url( true ) ); ?>">
					<?php esc_html_e( 'Leave a review', 'plainly-accessible' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'plainly-accessible' ); ?></span>
				</a>
				<a class="button-link" href="<?php echo esc_url( self::done_url() ); ?>">
					<?php esc_html_e( 'No thanks, don\'t ask again', 'plainly-accessible' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
