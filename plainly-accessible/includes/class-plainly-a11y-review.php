<?php
/**
 * A polite review request, shown at a good moment.
 *
 * The note appears on the plugin's own screen right after a check goes well:
 * a page comes back with no problems, or with fewer problems than the last
 * time it was checked. If that never happens, it appears once after a few
 * more checks instead. "Maybe later" asks again in two weeks (once); "No
 * thanks" or opening the review link hides it for good. It never appears
 * anywhere else in the admin.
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
	const LATER_META   = '_plainly_a11y_review_later';
	const LAST_META    = '_plainly_a11y_last_counts';
	const AJAX_COUNT   = 'plainly_a11y_count_scan';
	const AJAX_RESULT  = 'plainly_a11y_review_result';
	const ACTION_DONE  = 'plainly_a11y_review_done';
	const ACTION_LATER = 'plainly_a11y_review_later';
	const HAPPY_AFTER  = 1;
	const SHOW_AFTER   = 6;
	const LATER_DAYS   = 14;
	const MAX_LATER    = 1;
	const KEEP_PAGES   = 100;
	const REVIEW_URL   = 'https://wordpress.org/support/plugin/plainly-accessible/reviews/#new-post';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'wp_ajax_' . self::AJAX_COUNT, array( __CLASS__, 'count_scan' ) );
		add_action( 'wp_ajax_' . self::AJAX_RESULT, array( __CLASS__, 'check_result' ) );
		add_action( 'admin_post_' . self::ACTION_DONE, array( __CLASS__, 'mark_done' ) );
		add_action( 'admin_post_' . self::ACTION_LATER, array( __CLASS__, 'mark_later' ) );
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
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'action'       => self::AJAX_COUNT,
			'nonce'        => wp_create_nonce( self::AJAX_COUNT ),
			'resultAction' => self::AJAX_RESULT,
			'resultNonce'  => wp_create_nonce( self::AJAX_RESULT ),
			'reviewUrl'    => self::REVIEW_URL,
			'doneUrl'      => self::done_url( true ),
			'laterUrl'     => self::later_url( true ),
			'strings'      => array(
				'clear'     => __( 'Nice work: this page passed the automatic check.', 'plainly-accessible' ),
				/* translators: %s: number of problems fixed */
				'betterOne' => __( 'Nice work: that is %s fewer problem than last time you checked this page.', 'plainly-accessible' ),
				/* translators: %s: number of problems fixed */
				'betterMany' => __( 'Nice work: that is %s fewer problems than last time you checked this page.', 'plainly-accessible' ),
				'ask'       => __( 'If Plainly Accessible is helping, would you leave a short review on WordPress.org? It helps other site owners find it.', 'plainly-accessible' ),
				'yes'       => __( 'Leave a review', 'plainly-accessible' ),
				'newTab'    => __( '(opens in a new tab)', 'plainly-accessible' ),
				'later'     => __( 'Maybe later', 'plainly-accessible' ),
				'no'        => __( 'No thanks, don\'t ask again', 'plainly-accessible' ),
				'thanks'    => __( 'Thank you!', 'plainly-accessible' ),
			),
		);
		return $config;
	}

	/**
	 * Whether the note is paused by "Maybe later".
	 *
	 * @return bool
	 */
	private static function is_snoozed() {
		$later = get_user_meta( get_current_user_id(), self::LATER_META, true );
		return is_array( $later ) && ! empty( $later['until'] ) && time() < (int) $later['until'];
	}

	/**
	 * A finished single-page check: remember its problem count and say
	 * whether this is a good moment to ask for a review.
	 */
	public static function check_result() {
		check_ajax_referer( self::AJAX_RESULT );
		if ( ! current_user_can( Plainly_A11y_Admin::CAPABILITY ) ) {
			wp_send_json_error( null, 403 );
		}
		$url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$problems = isset( $_POST['problems'] ) ? absint( $_POST['problems'] ) : 0;
		if ( '' === $url ) {
			wp_send_json_error( null, 400 );
		}
		$user = get_current_user_id();
		$key  = md5( strtok( $url, '#' ) );
		$last = get_user_meta( $user, self::LAST_META, true );
		$last = is_array( $last ) ? $last : array();
		$prev = isset( $last[ $key ] ) ? (int) $last[ $key ] : null;

		unset( $last[ $key ] );
		$last[ $key ] = $problems;
		if ( count( $last ) > self::KEEP_PAGES ) {
			$last = array_slice( $last, -self::KEEP_PAGES, null, true );
		}
		update_user_meta( $user, self::LAST_META, $last );

		$kind = '';
		if ( 0 === $problems ) {
			$kind = 'clear';
		} elseif ( null !== $prev && $problems < $prev ) {
			$kind = 'better';
		}
		$checks = (int) get_user_meta( $user, self::COUNT_META, true );
		$show   = '' !== $kind && ! self::is_done() && ! self::is_snoozed() && $checks >= self::HAPPY_AFTER;

		wp_send_json_success(
			array(
				'show'  => $show,
				'kind'  => $kind,
				'fewer' => null !== $prev ? max( 0, $prev - $problems ) : 0,
			)
		);
	}

	/**
	 * "Maybe later": pause the note for two weeks, once. A second "later"
	 * counts as "no thanks".
	 */
	public static function mark_later() {
		check_admin_referer( self::ACTION_LATER );
		if ( ! current_user_can( Plainly_A11y_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'plainly-accessible' ), 403 );
		}
		$user  = get_current_user_id();
		$later = get_user_meta( $user, self::LATER_META, true );
		$times = is_array( $later ) && isset( $later['times'] ) ? (int) $later['times'] : 0;
		if ( $times >= self::MAX_LATER ) {
			update_user_meta( $user, self::DONE_META, 1 );
		} else {
			update_user_meta(
				$user,
				self::LATER_META,
				array(
					'times' => $times + 1,
					'until' => time() + self::LATER_DAYS * DAY_IN_SECONDS,
				)
			);
		}
		if ( wp_doing_ajax() || ! empty( $_GET['quiet'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce checked above.
			wp_die( '', '', array( 'response' => 204 ) );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . Plainly_A11y_Admin::SLUG ) );
		exit;
	}

	/**
	 * Address for "Maybe later".
	 *
	 * @param bool $quiet True for the background request.
	 * @return string
	 */
	private static function later_url( $quiet = false ) {
		$args = array(
			'action'   => self::ACTION_LATER,
			'_wpnonce' => wp_create_nonce( self::ACTION_LATER ),
		);
		if ( $quiet ) {
			$args['quiet'] = 1;
		}
		return add_query_arg( $args, admin_url( 'admin-post.php' ) );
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
		if ( self::is_done() || self::is_snoozed() ) {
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
				<a class="button-link" href="<?php echo esc_url( self::later_url() ); ?>">
					<?php esc_html_e( 'Maybe later', 'plainly-accessible' ); ?>
				</a>
				<a class="button-link" href="<?php echo esc_url( self::done_url() ); ?>">
					<?php esc_html_e( 'No thanks, don\'t ask again', 'plainly-accessible' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
