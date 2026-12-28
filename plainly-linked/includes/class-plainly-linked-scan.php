<?php
/**
 * Runs a full check in small steps, in the browser or in the background.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps track of where a check has got to.
 */
class Plainly_Linked_Scan {

	const STATE = 'plainly_linked_scan';
	const LOCK  = 'plainly_linked_lock';

	/**
	 * The order sources are read in.
	 */
	const TYPES = array( 'post', 'comment', 'menu', 'widget' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'plainly_linked_weekly', array( __CLASS__, 'weekly' ) );
		add_action( 'plainly_linked_continue', array( __CLASS__, 'background' ) );
		add_action( 'wp_after_insert_post', array( __CLASS__, 'post_saved' ), 10, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'post_deleted' ) );
	}

	/**
	 * Where things stand.
	 *
	 * @return array
	 */
	public static function state() {
		$state = get_option( self::STATE, array() );
		return array_merge(
			array(
				'number'   => 0,
				'phase'    => 'none',
				'type'     => 0,
				'after'    => 0,
				'by'       => '',
				'started'  => 0,
				'finished' => 0,
			),
			is_array( $state ) ? $state : array()
		);
	}

	/**
	 * Save where things stand.
	 *
	 * @param array $state State.
	 */
	private static function set( $state ) {
		update_option( self::STATE, $state, false );
	}

	/**
	 * Is a check going on?
	 *
	 * @return bool
	 */
	public static function running() {
		return in_array( self::state()['phase'], array( 'collect', 'check' ), true );
	}

	/**
	 * Start a full check.
	 *
	 * @param string $by "person" or "weekly".
	 */
	public static function start( $by ) {
		if ( self::running() ) {
			return;
		}
		$state = self::state();
		self::set(
			array(
				'number'  => $state['number'] + 1,
				'phase'   => 'collect',
				'type'    => 0,
				'after'   => 0,
				'by'      => $by,
				'started' => time(),
			) + $state
		);
		self::queue_background( 90 );
	}

	/**
	 * Stop a check. What was found so far is kept.
	 */
	public static function stop() {
		$state             = self::state();
		$state['phase']    = 'done';
		$state['finished'] = time();
		self::set( $state );
		wp_clear_scheduled_hook( 'plainly_linked_continue' );
	}

	/**
	 * Do a little work.
	 *
	 * @param int $seconds Roughly how long to spend.
	 * @return array{phase:string,done:int,total:int,busy:bool}
	 */
	public static function step( $seconds ) {
		if ( ! self::lock() ) {
			return self::report( true );
		}
		$end   = microtime( true ) + $seconds;
		$busy  = false;
		$state = self::state();

		while ( 'collect' === $state['phase'] && microtime( true ) < $end ) {
			$type = self::TYPES[ $state['type'] ];
			$next = Plainly_Linked_Sources::ids( $type, $state['after'], 25 );
			foreach ( $next['ids'] as $id ) {
				Plainly_Linked_Sources::collect( $type, $id, $state['number'] );
			}
			$state['after'] = $next['next'];
			if ( $next['done'] ) {
				++$state['type'];
				$state['after'] = 0;
			}
			if ( $state['type'] >= count( self::TYPES ) ) {
				Plainly_Linked_Store::prune( $state['number'] );
				$state['phase'] = 'check';
			}
			if ( ! self::save_progress( $state ) ) {
				self::unlock();
				return self::report( false );
			}
		}

		if ( 'check' === $state['phase'] ) {
			$busy = self::check_some( $state['number'], $end );
			// Someone may have pressed Stop while we were waiting for a website.
			if ( 'check' === self::fresh_phase() && 0 === Plainly_Linked_Store::progress( $state['number'] )['left'] ) {
				self::finish( $state );
			}
		}

		self::unlock();
		return self::report( $busy );
	}

	/**
	 * Save collecting progress, unless someone pressed Stop in the meantime.
	 *
	 * @param array $state State.
	 * @return bool
	 */
	private static function save_progress( $state ) {
		if ( 'collect' !== self::fresh_phase() ) {
			return false;
		}
		self::set( $state );
		return true;
	}

	/**
	 * The phase as saved right now, not as remembered by this request.
	 *
	 * @return string
	 */
	private static function fresh_phase() {
		wp_cache_delete( self::STATE, 'options' );
		return self::state()['phase'];
	}

	/**
	 * Check addresses until time runs out.
	 *
	 * @param int   $number Scan number.
	 * @param float $end    When to stop.
	 * @return bool True if there is nothing to do but wait for a second try.
	 */
	private static function check_some( $number, $end ) {
		$gentle = 'gentle' === Plainly_Linked_Settings::get( 'speed' );
		$last   = '';
		do {
			$rows = Plainly_Linked_Store::queue( $number, 10 );
			if ( ! $rows ) {
				return true;
			}
			foreach ( $rows as $row ) {
				$host = (string) wp_parse_url( $row->url, PHP_URL_HOST );
				if ( $gentle || ( $host === $last && ! Plainly_Linked_Checker::is_internal( $row->url ) ) ) {
					// Be polite: leave a gap between visits to the same website.
					usleep( $gentle ? 1000000 : 400000 );
				}
				$last = $host;
				Plainly_Linked_Checker::check_row( $row, $number );
				if ( microtime( true ) >= $end ) {
					return false;
				}
			}
		} while ( true );
	}

	/**
	 * Wrap up, and send the email if it was asked for.
	 *
	 * @param array $state State.
	 */
	private static function finish( $state ) {
		$state['phase']    = 'done';
		$state['finished'] = time();
		self::set( $state );
		wp_clear_scheduled_hook( 'plainly_linked_continue' );

		$new = Plainly_Linked_Store::new_breaks();
		if ( 'weekly' === $state['by'] && $new && Plainly_Linked_Settings::get( 'notify' ) ) {
			if ( ! self::send_email( $new ) ) {
				// Leave them unreported, so next week's email includes them.
				return;
			}
		}
		Plainly_Linked_Store::mark_reported();

		/**
		 * Fires when a full check has finished.
		 *
		 * @param array $state Details of the check.
		 * @param array $new   Newly broken links, one row for each address.
		 */
		do_action( 'plainly_linked_finished', $state, $new );
	}

	/**
	 * Tell the owner about newly broken links.
	 *
	 * @param array $rows Rows, one per address.
	 * @return bool
	 */
	private static function send_email( $rows ) {
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$count = count( $rows );
		/* translators: 1: number of links. 2: site name. */
		$subject = sprintf( _n( '%1$s link needs fixing on %2$s', '%1$s links need fixing on %2$s', $count, 'plainly-linked' ), number_format_i18n( $count ), $site );
		$lines   = array( __( 'Hello,', 'plainly-linked' ), '' );
		/* translators: %s: site name. */
		$lines[] = sprintf( _n( 'The latest check of %s found a link that has stopped working.', 'The latest check of %s found links that have stopped working.', $count, 'plainly-linked' ), $site );
		$lines[] = '';
		foreach ( array_slice( $rows, 0, 20 ) as $row ) {
			$says    = plainly_linked_explain( $row->result, $row->kind );
			$where   = Plainly_Linked_Sources::describe( $row );
			$lines[] = $says['title'];
			$lines[] = $row->url;
			/* translators: %s: page title. */
			$lines[] = sprintf( __( 'Where: %s', 'plainly-linked' ), wp_specialchars_decode( $where['title'], ENT_QUOTES ) );
			$lines[] = '';
		}
		if ( $count > 20 ) {
			/* translators: %s: number of links. */
			$lines[] = sprintf( __( 'And %s more.', 'plainly-linked' ), number_format_i18n( $count - 20 ) );
			$lines[] = '';
		}
		$lines[] = __( 'See and fix them here:', 'plainly-linked' );
		$lines[] = Plainly_Linked_Admin::url();
		$lines[] = '';
		$lines[] = __( 'You get this email because automatic checks are turned on in Plainly Linked. Turn them off here:', 'plainly-linked' );
		$lines[] = Plainly_Linked_Admin::url( 'settings' );
		/**
		 * Who gets the email about newly broken links.
		 *
		 * @param string|string[] $to Email address, or several.
		 */
		$to = apply_filters( 'plainly_linked_recipients', Plainly_Linked_Settings::get( 'email' ) );
		return wp_mail( $to, $subject, implode( "\n", $lines ) );
	}

	/**
	 * Numbers for the progress bar.
	 *
	 * @param bool $busy Waiting for something?
	 * @return array
	 */
	public static function report( $busy = false ) {
		$phase    = self::fresh_phase();
		$progress = Plainly_Linked_Store::progress( self::state()['number'] );
		return array(
			'phase' => $phase,
			'done'  => $progress['total'] - $progress['left'],
			'total' => $progress['total'],
			'busy'  => $busy,
		);
	}

	/**
	 * Make sure two steps never run at once.
	 *
	 * @return bool
	 */
	private static function lock() {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Has to be one uncached step to be safe.
		$got = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO %i ( option_name, option_value, autoload ) VALUES ( %s, %s, 'off' )", $wpdb->options, self::LOCK, time() ) );
		if ( ! $got ) {
			// Left behind by a step that was cut off? Take it over.
			$got = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET option_value = %s WHERE option_name = %s AND option_value < %s', $wpdb->options, time(), self::LOCK, time() - 120 ) );
		}
		// phpcs:enable
		return (bool) $got;
	}

	/**
	 * Let the next step run.
	 */
	private static function unlock() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::LOCK ) );
	}

	/**
	 * Start the weekly check.
	 */
	public static function weekly() {
		if ( ! Plainly_Linked_Settings::get( 'weekly' ) ) {
			return;
		}
		self::start( 'weekly' );
		self::background();
	}

	/**
	 * Carry on in the background: a check the owner started, for example after
	 * the browser tab was closed, or automatic checks the owner turned on.
	 */
	public static function background() {
		$state = self::state();
		if ( self::running() ) {
			if ( 'weekly' === $state['by'] && ! Plainly_Linked_Settings::get( 'weekly' ) ) {
				self::stop();
				return;
			}
			self::step( 20 );
			if ( self::running() ) {
				self::queue_background( 30 );
			}
		} elseif ( $state['number'] && Plainly_Linked_Settings::get( 'new_links' ) ) {
			// Links added since the last check. Only if the owner turned this on.
			self::check_some( $state['number'], microtime( true ) + 20 );
			if ( Plainly_Linked_Store::progress( $state['number'] )['left'] ) {
				self::queue_background( 45 );
			}
		}
	}

	/**
	 * Schedule the next bit of background work.
	 *
	 * @param int $seconds From now.
	 */
	private static function queue_background( $seconds ) {
		if ( ! wp_next_scheduled( 'plainly_linked_continue' ) ) {
			wp_schedule_single_event( time() + $seconds, 'plainly_linked_continue' );
		}
	}

	/**
	 * Match what is scheduled to what the owner has turned on.
	 */
	public static function sync_automatic() {
		$next = wp_next_scheduled( 'plainly_linked_weekly' );
		if ( Plainly_Linked_Settings::get( 'weekly' ) ) {
			/**
			 * How often the automatic check runs, as a WordPress schedule name, and when it runs first.
			 *
			 * @param array $plan Schedule name and first time.
			 */
			list( $often, $first ) = apply_filters( 'plainly_linked_schedule', array( 'weekly', time() + WEEK_IN_SECONDS ) );
			if ( $next && wp_get_schedule( 'plainly_linked_weekly' ) !== $often ) {
				wp_clear_scheduled_hook( 'plainly_linked_weekly' );
				$next = false;
			}
			if ( ! $next ) {
				wp_schedule_event( $first, $often, 'plainly_linked_weekly' );
			}
		} elseif ( $next ) {
			wp_clear_scheduled_hook( 'plainly_linked_weekly' );
		}

		if ( self::running() ) {
			if ( 'weekly' === self::state()['by'] && ! Plainly_Linked_Settings::get( 'weekly' ) ) {
				self::stop();
			}
		} elseif ( ! Plainly_Linked_Settings::get( 'new_links' ) ) {
			wp_clear_scheduled_hook( 'plainly_linked_continue' );
		}
	}

	/**
	 * Earlier name for sync_automatic(), kept for add-ons that use it.
	 */
	public static function sync_weekly() {
		self::sync_automatic();
	}

	/**
	 * Clear the schedule when the plugin is turned off.
	 */
	public static function clear_events() {
		wp_clear_scheduled_hook( 'plainly_linked_weekly' );
		wp_clear_scheduled_hook( 'plainly_linked_continue' );
	}

	/**
	 * Keep the list up to date with edits between checks. This only reads the
	 * post. New links are visited only if the owner turned that on.
	 *
	 * @param int     $id   Post ID.
	 * @param WP_Post $post Post.
	 */
	public static function post_saved( $id, $post ) {
		if ( ! wp_is_post_revision( $id ) && ! wp_is_post_autosave( $id ) ) {
			self::read_post( $id, $post );
		}
	}

	/**
	 * Read one post again. Anything new in it is checked soon after, if the
	 * owner turned that on.
	 *
	 * @param int          $id   Post ID.
	 * @param WP_Post|null $post Post, if already loaded.
	 */
	public static function read_post( $id, $post = null ) {
		$state = self::state();
		$post  = $post ? $post : get_post( $id );
		if ( ! $state['number'] || ! $post ) {
			return;
		}
		if ( ! in_array( $post->post_type, Plainly_Linked_Sources::post_types(), true ) ) {
			return;
		}
		if ( ! in_array( $post->post_status, Plainly_Linked_Sources::post_statuses(), true ) ) {
			Plainly_Linked_Store::delete_source( 'post', $id );
			return;
		}
		Plainly_Linked_Sources::collect( 'post', $id, $state['number'] );
		if ( Plainly_Linked_Settings::get( 'new_links' ) && Plainly_Linked_Store::progress( $state['number'] )['left'] ) {
			self::queue_background( 30 );
		}
	}

	/**
	 * Forget a deleted post.
	 *
	 * @param int $id Post ID.
	 */
	public static function post_deleted( $id ) {
		Plainly_Linked_Store::delete_source( 'post', $id );
	}
}
