<?php
/**
 * The results and settings screens, and everything their buttons do.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin screens.
 */
class Plainly_Linked_Admin {

	const SLUG       = 'plainly-linked';
	const CAPABILITY = 'manage_options';
	const PER_PAGE   = 20;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_assets' ) );
		add_action( 'wp_ajax_plainly_linked', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_post_plainly_linked_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_plainly_linked_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_plainly_linked_restore', array( __CLASS__, 'restore' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PLAINLY_LINKED_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Address of one of our screens.
	 *
	 * @param string $screen "" for results or "settings".
	 * @return string
	 */
	public static function url( $screen = '' ) {
		return admin_url( 'admin.php?page=' . self::SLUG . ( $screen ? '-' . $screen : '' ) );
	}

	/**
	 * Menu entries.
	 */
	public static function menu() {
		$fix   = Plainly_Linked_Scan::state()['number'] ? Plainly_Linked_Store::counts()['fix'] : 0;
		$badge = $fix ? ' <span class="awaiting-mod"><span aria-hidden="true">' . number_format_i18n( $fix ) . '</span><span class="screen-reader-text">' . esc_html(
			/* translators: %s: number of links. */
			sprintf( _n( '%s link to fix', '%s links to fix', $fix, 'plainly-linked' ), number_format_i18n( $fix ) )
		) . '</span></span>' : '';
		add_menu_page( __( 'Plainly Linked', 'plainly-linked' ), __( 'Links', 'plainly-linked' ) . $badge, self::CAPABILITY, self::SLUG, array( __CLASS__, 'render_results' ), 'dashicons-admin-links', 81 );
		add_submenu_page( self::SLUG, __( 'Plainly Linked', 'plainly-linked' ), __( 'Check links', 'plainly-linked' ), self::CAPABILITY, self::SLUG, array( __CLASS__, 'render_results' ) );
		add_submenu_page( self::SLUG, __( 'Plainly Linked settings', 'plainly-linked' ), __( 'Settings', 'plainly-linked' ), self::CAPABILITY, self::SLUG . '-settings', array( __CLASS__, 'render_settings' ) );

		/**
		 * Add-ons add their own screens to the Links menu here.
		 *
		 * @param string $parent Menu slug.
		 */
		do_action( 'plainly_linked_menu', self::SLUG );
	}

	/**
	 * Link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Check links', 'plainly-linked' ) . '</a>' );
		return $links;
	}

	/**
	 * Styles and script for our own screens only.
	 */
	public static function assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads which screen this is.
		$page = isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : '';
		if ( 0 !== strpos( $page, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'plainly-linked', PLAINLY_LINKED_URL . 'assets/css/admin.css', array(), PLAINLY_LINKED_VERSION );
		wp_enqueue_script( 'plainly-linked', PLAINLY_LINKED_URL . 'assets/js/admin.js', array( 'wp-i18n', 'wp-a11y' ), PLAINLY_LINKED_VERSION, true );
		wp_set_script_translations( 'plainly-linked', 'plainly-linked' );
		wp_localize_script(
			'plainly-linked',
			'plainlyLinked',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'plainly_linked' ),
				'running' => Plainly_Linked_Scan::running(),
				'results' => self::url(),
			)
		);

		/**
		 * Fires after our own styles and script are added to one of our screens.
		 *
		 * @param string $page Screen slug.
		 */
		do_action( 'plainly_linked_assets', $page );
	}

	/**
	 * When the editor was opened from our results, jump to the right block.
	 */
	public static function editor_assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks which block to highlight.
		$id  = isset( $_GET['plainly_linked'] ) ? absint( $_GET['plainly_linked'] ) : 0;
		$row = $id ? Plainly_Linked_Store::row( $id ) : null;
		if ( ! $row || 'post' !== $row->source_type || ! current_user_can( 'edit_post', (int) $row->source_id ) ) {
			return;
		}
		wp_enqueue_script( 'plainly-linked-editor', PLAINLY_LINKED_URL . 'assets/js/editor.js', array( 'wp-data', 'wp-blocks', 'wp-block-editor', 'wp-dom-ready', 'wp-notices', 'wp-i18n' ), PLAINLY_LINKED_VERSION, true );
		wp_set_script_translations( 'plainly-linked-editor', 'plainly-linked' );
		wp_localize_script(
			'plainly-linked-editor',
			'plainlyLinkedSpot',
			array(
				'raw'  => $row->raw,
				'kind' => $row->kind,
				'nth'  => (int) $row->nth,
			)
		);
	}

	/**
	 * The line at the top of the results.
	 *
	 * @param int $fix Links that need fixing.
	 * @return string
	 */
	private static function headline( $fix ) {
		return $fix
			/* translators: %s: number of links. */
			? sprintf( _n( '%s link needs fixing', '%s links need fixing', $fix, 'plainly-linked' ), number_format_i18n( $fix ) )
			: __( 'No broken links found', 'plainly-linked' );
	}

	/**
	 * Fresh numbers, so the screen stays right without loading it again.
	 *
	 * @return array
	 */
	public static function numbers() {
		$counts = Plainly_Linked_Store::counts();
		return array(
			'headline' => self::headline( $counts['fix'] ),
			'counts'   => array_map( 'number_format_i18n', $counts ),
		);
	}

	/**
	 * Every button on the results screen comes through here.
	 */
	public static function ajax() {
		check_ajax_referer( 'plainly_linked' );
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error( array( 'message' => __( 'You don’t have permission to do this.', 'plainly-linked' ) ), 403 );
		}
		$do = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';

		if ( 'start' === $do ) {
			if ( isset( $_POST['first'] ) ) {
				$weekly = ! empty( $_POST['weekly'] );
				Plainly_Linked_Settings::update(
					array(
						'weekly' => $weekly ? 1 : 0,
						'notify' => $weekly ? 1 : 0,
					)
				);
			}
			Plainly_Linked_Scan::start( 'person' );
			wp_send_json_success( Plainly_Linked_Scan::report() );
		}
		if ( 'step' === $do ) {
			wp_send_json_success( Plainly_Linked_Scan::step( 6 ) );
		}
		if ( 'stop' === $do ) {
			Plainly_Linked_Scan::stop();
			wp_send_json_success( Plainly_Linked_Scan::report() );
		}
		if ( 'undo' === $do ) {
			$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
			$done  = Plainly_Linked_Fixer::undo( $token );
			if ( is_wp_error( $done ) ) {
				wp_send_json_error( array( 'message' => $done->get_error_message() ) );
			}
			wp_send_json_success( array( 'message' => __( 'Undone. The link is back as it was.', 'plainly-linked' ) ) );
		}

		$row = Plainly_Linked_Store::row( isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0 );
		if ( ! $row ) {
			wp_send_json_error( array( 'message' => __( 'This link isn’t in the list any more. Refresh the page to see the latest results.', 'plainly-linked' ) ) );
		}

		if ( 'ignore' === $do ) {
			Plainly_Linked_Settings::set_ignored( $row->url, true );
			wp_send_json_success( array( 'message' => __( 'Hidden. You can bring it back in Settings.', 'plainly-linked' ) ) + self::numbers() );
		}
		if ( 'unignore' === $do ) {
			Plainly_Linked_Settings::set_ignored( $row->url, false );
			wp_send_json_success( array( 'message' => __( 'It’s back in the list.', 'plainly-linked' ) ) + self::numbers() );
		}
		if ( 'suggest' === $do ) {
			wp_send_json_success( array( 'suggestion' => Plainly_Linked_Fixer::suggest( $row ) ) );
		}
		if ( 'recheck' === $do ) {
			self::check_now( $row );
			$now  = Plainly_Linked_Store::row( $row->id );
			$says = plainly_linked_explain( $now->result, $now->kind );
			wp_send_json_success(
				array(
					'group'   => $now->grp,
					'message' => $says['title'],
				) + self::numbers()
			);
		}
		if ( ( 'change' === $do || 'unlink' === $do ) && Plainly_Linked_Sources::can_change( $row ) ) {
			self::ajax_fix( $row, 'unlink' === $do );
		}
		wp_send_json_error( array( 'message' => __( 'Something went wrong. Refresh the page and try again.', 'plainly-linked' ) ), 400 );
	}

	/**
	 * Check one address right away. The person is waiting, so no second try.
	 *
	 * @param object $row Link row.
	 */
	public static function check_now( $row ) {
		Plainly_Linked_Checker::save( $row, Plainly_Linked_Checker::answer_for( $row ), max( 1, Plainly_Linked_Scan::state()['number'] ) );
	}

	/**
	 * Change or remove a link, then try the new address.
	 *
	 * @param object $row    Link row.
	 * @param bool   $remove Remove it?
	 */
	private static function ajax_fix( $row, $remove ) {
		if ( ! Plainly_Linked_Sources::can_edit( $row->source_type, $row->source_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You don’t have permission to change this.', 'plainly-linked' ) ), 403 );
		}
		$new = null;
		if ( ! $remove ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in ajax(). clean() only allows web, email and phone addresses.
			$new = Plainly_Linked_Fixer::clean( isset( $_POST['url'] ) ? wp_unslash( $_POST['url'] ) : '' );
			if ( '' === $new ) {
				wp_send_json_error( array( 'message' => __( 'That doesn’t look like a web address. It should start with https://', 'plainly-linked' ) ) );
			}
		}
		$token = Plainly_Linked_Fixer::apply( $row, $new );
		if ( is_wp_error( $token ) ) {
			wp_send_json_error( array( 'message' => $token->get_error_message() ) );
		}

		$group   = 'ok';
		$message = $remove ? __( 'Link removed. The words are still there.', 'plainly-linked' ) : __( 'Link changed.', 'plainly-linked' );
		if ( ! $remove ) {
			$url  = Plainly_Linked_Sources::absolute( $new, home_url( '/' ) );
			$rows = '' !== $url ? Plainly_Linked_Store::rows_by_hash( Plainly_Linked_Store::hash( $url ) ) : array();
			if ( $rows ) {
				self::check_now( $rows[0] );
				$group = Plainly_Linked_Store::row( $rows[0]->id )->grp;
				if ( 'ok' === $group ) {
					$message = __( 'Link changed, and the new address works.', 'plainly-linked' );
				} elseif ( 'fix' === $group ) {
					$message = __( 'Link changed, but the new address doesn’t work either. Please check it.', 'plainly-linked' );
				}
			}
		}
		wp_send_json_success(
			array(
				'message' => $message,
				'token'   => $token,
				'title'   => 'fix' === $group ? __( 'Changed, but still needs a look', 'plainly-linked' ) : __( 'Fixed', 'plainly-linked' ),
				'fixed'   => 'fix' !== $group,
			) + self::numbers()
		);
	}

	/**
	 * Download the results as a spreadsheet file.
	 */
	public static function export() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You don’t have permission to do this.', 'plainly-linked' ) );
		}
		check_admin_referer( 'plainly_linked_export' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="links-' . gmdate( 'Y-m-d' ) . '.csv"' );
		// phpcs:disable WordPress.WP.AlternativeFunctions -- Writing straight to the browser.
		$out  = fopen( 'php://output', 'w' );
		$safe = function ( $value ) {
			// Stops spreadsheet apps treating text as a formula.
			return preg_match( '/^[=+\-@\t\r]/', (string) $value ) ? "'" . $value : (string) $value;
		};
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( __( 'Result', 'plainly-linked' ), __( 'Address', 'plainly-linked' ), __( 'New address', 'plainly-linked' ), __( 'Words', 'plainly-linked' ), __( 'Where', 'plainly-linked' ), __( 'Spot', 'plainly-linked' ), __( 'Page', 'plainly-linked' ), __( 'Status code', 'plainly-linked' ), __( 'Checked', 'plainly-linked' ) ), ',', '"', '' );
		$after = 0;
		while ( true ) {
			$rows = Plainly_Linked_Store::export_batch( $after );
			if ( ! $rows ) {
				break;
			}
			foreach ( $rows as $row ) {
				$after = (int) $row->id;
				$where = Plainly_Linked_Sources::describe( $row );
				$says  = plainly_linked_explain( $row->result, $row->kind );
				fputcsv( $out, array_map( $safe, array( $says['title'], $row->url, $row->final_url, $row->label, wp_specialchars_decode( $where['title'], ENT_QUOTES ), $row->place, $where['view'], $row->code ? $row->code : '', wp_date( 'Y-m-d', $row->checked_at ) ) ), ',', '"', '' );
			}
		}
		fclose( $out );
		// phpcs:enable
		exit;
	}

	/**
	 * Bring settings over from Broken Link Checker.
	 */
	public static function import() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You don’t have permission to do this.', 'plainly-linked' ) );
		}
		check_admin_referer( 'plainly_linked_import' );
		$added = Plainly_Linked_Import::run();
		wp_safe_redirect(
			add_query_arg(
				array(
					'note' => 'imported',
					'n'    => $added,
				),
				self::url( 'settings' )
			)
		);
		exit;
	}

	/**
	 * Bring a hidden link back.
	 */
	public static function restore() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You don’t have permission to do this.', 'plainly-linked' ) );
		}
		check_admin_referer( 'plainly_linked_restore' );
		$hash = isset( $_POST['hash'] ) ? sanitize_key( $_POST['hash'] ) : '';
		$list = Plainly_Linked_Settings::ignored();
		if ( isset( $list[ $hash ] ) ) {
			Plainly_Linked_Settings::set_ignored( $list[ $hash ], false );
		}
		wp_safe_redirect( add_query_arg( 'note', 'restored', self::url( 'settings' ) ) );
		exit;
	}

	/**
	 * The small branded header.
	 */
	public static function header() {
		$tag = (string) apply_filters( 'plainly_linked_header_tag', '' );
		?>
		<div class="plainly-linked-brand">
			<div class="plainly-linked-brand-name">
				<svg width="32" height="32" viewBox="0 0 64 64" aria-hidden="true" focusable="false"><rect width="64" height="64" rx="14" fill="#1d2327"></rect><path d="M20 50V14h11a10 10 0 0 1 0 20H20" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"></path><g fill="none" stroke="#c4a5f5" stroke-width="4.5" stroke-linecap="round"><path d="M41 49l-2 2a5 5 0 0 1-7-7l3-3a5 5 0 0 1 7 0"></path><path d="M43 41l2-2a5 5 0 0 1 7 7l-3 3a5 5 0 0 1-7 0"></path></g></svg>
				<span><?php esc_html_e( 'Plainly Linked', 'plainly-linked' ); ?></span>
				<?php if ( '' !== $tag ) : ?>
					<span class="plainly-linked-tag"><?php echo esc_html( $tag ); ?></span>
				<?php endif; ?>
			</div>
			<nav class="plainly-linked-brand-links" aria-label="<?php esc_attr_e( 'Plainly Linked', 'plainly-linked' ); ?>">
				<a href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Check links', 'plainly-linked' ); ?></a>
				<?php
				/**
				 * Links in the header, between the results and the settings.
				 *
				 * @param array $links Address => label.
				 */
				foreach ( (array) apply_filters( 'plainly_linked_header_links', array() ) as $url => $label ) {
					echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
				}
				?>
				<a href="<?php echo esc_url( self::url( 'settings' ) ); ?>"><?php esc_html_e( 'Settings', 'plainly-linked' ); ?></a>
			</nav>
		</div>
		<?php
	}

	/**
	 * The results screen.
	 */
	public static function render_results() {
		$state = Plainly_Linked_Scan::state();
		?>
		<div class="wrap plainly-linked">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Plainly Linked', 'plainly-linked' ); ?></h1>
			<hr class="wp-header-end">
			<?php
			self::header();
			self::render_progress( $state );
			if ( ! $state['number'] || ( ! $state['finished'] && ! Plainly_Linked_Scan::running() ) ) {
				self::render_welcome();
			} else {
				self::render_list( $state );
			}
			?>
		</div>
		<?php
	}

	/**
	 * What other websites can see when a link is tested. Shown wherever a check
	 * can be started or turned on.
	 *
	 * @return string
	 */
	private static function visit_note() {
		return __( 'To test a link, your site visits it. The website it belongs to can see your server’s IP address and which address was visited. Nothing is sent to us.', 'plainly-linked' );
	}

	/**
	 * First visit.
	 */
	private static function render_welcome() {
		$found = get_option( 'plainly_linked_imported' ) ? array(
			'skip'   => array(),
			'hidden' => array(),
		) : Plainly_Linked_Import::found();
		?>
		<div class="plainly-linked-panel plainly-linked-welcome" id="plainly-linked-start-panel">
			<h2><?php esc_html_e( 'Find links that don’t work', 'plainly-linked' ); ?></h2>
			<p><?php esc_html_e( 'We’ll go through your pages, posts, comments, menus and widgets, try every link and picture, and tell you which ones need fixing. Nothing on your site changes until you press a button.', 'plainly-linked' ); ?></p>
			<p>
				<label><input type="checkbox" id="plainly-linked-weekly" <?php checked( (bool) Plainly_Linked_Settings::get( 'weekly' ) ); ?>>
				<?php
				/* translators: %s: email address. */
				echo esc_html( sprintf( __( 'Also check by itself every week, and email %s if something new breaks (optional)', 'plainly-linked' ), Plainly_Linked_Settings::get( 'email' ) ) );
				?>
				</label>
			</p>
			<p><button type="button" class="button button-primary" data-start="first"><?php esc_html_e( 'Check my site', 'plainly-linked' ); ?></button></p>
			<p class="description"><?php echo esc_html( self::visit_note() ); ?> <?php esc_html_e( 'No account is needed and your results stay on your site.', 'plainly-linked' ); ?></p>
		</div>
		<?php
		if ( $found['skip'] || $found['hidden'] ) {
			self::render_import( $found );
		}
	}

	/**
	 * Offer to bring settings over.
	 *
	 * @param array $found What was found.
	 */
	private static function render_import( $found ) {
		?>
		<div class="plainly-linked-panel">
			<h2><?php esc_html_e( 'Coming from Broken Link Checker?', 'plainly-linked' ); ?></h2>
			<p>
				<?php
				/* translators: 1: number of rules. 2: number of links. */
				echo esc_html( sprintf( __( 'We found your settings from that plugin: addresses you chose not to check (%1$s) and links you marked as fine (%2$s). Bring them over so you don’t have to do it again.', 'plainly-linked' ), number_format_i18n( count( $found['skip'] ) ), number_format_i18n( count( $found['hidden'] ) ) ) );
				?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="plainly_linked_import">
				<?php wp_nonce_field( 'plainly_linked_import' ); ?>
				<button class="button"><?php esc_html_e( 'Bring them over', 'plainly-linked' ); ?></button>
			</form>
		</div>
		<?php
	}

	/**
	 * Progress bar, shown while a check is going on.
	 *
	 * @param array $state State.
	 */
	private static function render_progress( $state ) {
		?>
		<div class="plainly-linked-panel plainly-linked-progress" id="plainly-linked-progress" <?php echo Plainly_Linked_Scan::running() ? '' : 'hidden'; ?>>
			<h2 id="plainly-linked-progress-title" tabindex="-1"><?php esc_html_e( 'Checking your links…', 'plainly-linked' ); ?></h2>
			<progress aria-labelledby="plainly-linked-progress-title" max="100" value="0"></progress>
			<p id="plainly-linked-progress-text"><?php esc_html_e( 'Looking for links in your content.', 'plainly-linked' ); ?></p>
			<p class="description"><?php esc_html_e( 'You can leave this page. The check carries on by itself, only a little slower.', 'plainly-linked' ); ?></p>
			<p><button type="button" class="button" data-stop><?php esc_html_e( 'Stop', 'plainly-linked' ); ?></button></p>
		</div>
		<?php
		unset( $state );
	}

	/**
	 * The tabs, with counts.
	 *
	 * @return array
	 */
	private static function tabs() {
		return array(
			'fix'    => array(
				'label' => __( 'Needs fixing', 'plainly-linked' ),
				'empty' => __( 'Nothing needs fixing. Every link we could check goes somewhere.', 'plainly-linked' ),
				'intro' => __( 'Visitors who click these don’t get what they expect. Start here.', 'plainly-linked' ),
			),
			'moved'  => array(
				'label' => __( 'Moved', 'plainly-linked' ),
				'empty' => __( 'No links have moved.', 'plainly-linked' ),
				'intro' => __( 'These still take visitors somewhere, but the address has changed. They’re not urgent.', 'plainly-linked' ),
			),
			'unsure' => array(
				'label' => __( 'Couldn’t confirm', 'plainly-linked' ),
				'empty' => __( 'We got a clear answer for every link.', 'plainly-linked' ),
				'intro' => __( 'Most of these are probably fine. The websites didn’t give us a clear answer, so have a quick look yourself.', 'plainly-linked' ),
			),
		);
	}

	/**
	 * Kinds of link the list can be narrowed to.
	 *
	 * @return array
	 */
	private static function kinds() {
		/**
		 * Kinds of link the list can be narrowed to.
		 *
		 * @param array $kinds Kind => label.
		 */
		return (array) apply_filters(
			'plainly_linked_kinds',
			array(
				''      => __( 'All', 'plainly-linked' ),
				'link'  => __( 'Links', 'plainly-linked' ),
				'image' => __( 'Pictures', 'plainly-linked' ),
			)
		);
	}

	/**
	 * The list of links.
	 *
	 * @param array $state State.
	 */
	private static function render_list( $state ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks what to show.
		$tabs = self::tabs();
		$tab  = isset( $_GET['show'] ) ? sanitize_key( $_GET['show'] ) : 'fix';
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'fix';
		$kind = isset( $_GET['kind'] ) ? sanitize_key( $_GET['kind'] ) : '';
		$kind   = isset( self::kinds()[ $kind ] ) ? $kind : '';
		$page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$counts = Plainly_Linked_Store::counts();
		$count  = Plainly_Linked_Store::progress( $state['number'] );
		$total  = $count['total'] - $count['left'];
		$list   = Plainly_Linked_Store::page( $tab, $kind, $page, self::PER_PAGE );
		$pages  = max( 1, (int) ceil( $list['total'] / self::PER_PAGE ) );
		if ( $page > $pages ) {
			$page = $pages;
			$list = Plainly_Linked_Store::page( $tab, $kind, $page, self::PER_PAGE );
		}
		?>
		<div class="plainly-linked-panel plainly-linked-summary" id="plainly-linked-start-panel" <?php echo Plainly_Linked_Scan::running() ? 'hidden' : ''; ?>>
			<div>
				<h2>
					<?php
					echo esc_html( self::headline( $counts['fix'] ) );
					?>
				</h2>
				<p>
					<?php
					if ( $state['finished'] ) {
						/* translators: 1: number of links. 2: date and time. */
						echo esc_html( sprintf( _n( '%1$s address checked. Last check: %2$s.', '%1$s different addresses checked. Last check: %2$s.', $total, 'plainly-linked' ), number_format_i18n( $total ), wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $state['finished'] ) ) );
						$next = wp_next_scheduled( 'plainly_linked_weekly' );
						if ( $next ) {
							/* translators: %s: date. */
							echo ' ' . esc_html( sprintf( __( 'Next check: %s.', 'plainly-linked' ), wp_date( get_option( 'date_format' ), $next ) ) );
						}
					}
					?>
				</p>
				<?php if ( $state['finished'] && $count['left'] ) : ?>
					<p>
						<?php
						/* translators: %s: number of links. */
						echo esc_html( sprintf( _n( '%s address hasn’t been checked yet. Press “Check my site” to include it.', '%s addresses haven’t been checked yet. Press “Check my site” to include them.', $count['left'], 'plainly-linked' ), number_format_i18n( $count['left'] ) ) );
						?>
					</p>
				<?php endif; ?>
				<p class="description"><?php echo esc_html( self::visit_note() ); ?></p>
			</div>
			<div class="plainly-linked-buttons">
				<button type="button" class="button button-primary" data-start="again"><?php esc_html_e( 'Check my site', 'plainly-linked' ); ?></button>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=plainly_linked_export' ), 'plainly_linked_export' ) ); ?>"><?php esc_html_e( 'Download list', 'plainly-linked' ); ?></a>
			</div>
		</div>

		<nav class="plainly-linked-tabs" aria-label="<?php esc_attr_e( 'Results', 'plainly-linked' ); ?>">
			<?php foreach ( $tabs as $name => $info ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'show', $name, self::url() ) ); ?>" <?php echo $name === $tab ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $info['label'] ); ?> <span class="plainly-linked-count" data-count="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( number_format_i18n( $counts[ $name ] ) ); ?></span></a>
			<?php endforeach; ?>
		</nav>

		<div class="plainly-linked-bar">
			<p><?php echo esc_html( $counts[ $tab ] ? $tabs[ $tab ]['intro'] : '' ); ?></p>
			<?php if ( $counts[ $tab ] ) : ?>
				<p class="plainly-linked-kinds">
					<?php
					foreach ( self::kinds() as $value => $label ) {
						printf(
							'<a href="%1$s" %2$s>%3$s</a> ',
							esc_url(
								add_query_arg(
									array_filter(
										array(
											'show' => $tab,
											'kind' => $value,
										)
									),
									self::url()
								)
							),
							$value === $kind ? 'aria-current="true"' : '',
							esc_html( $label )
						);
					}
					?>
				</p>
			<?php endif; ?>
		</div>

		<?php
		if ( $list['hashes'] ) {
			/**
			 * Fires above a list of links.
			 *
			 * @param string $tab fix, moved or unsure.
			 */
			do_action( 'plainly_linked_before_list', $tab );
		}
		?>
		<?php if ( ! $list['hashes'] && ! Plainly_Linked_Scan::running() ) : ?>
			<div class="plainly-linked-panel plainly-linked-empty">
				<p><?php echo esc_html( $counts[ $tab ] ? __( 'Nothing here. Choose “All” to see the rest.', 'plainly-linked' ) : $tabs[ $tab ]['empty'] ); ?></p>
			</div>
		<?php endif; ?>

		<ul class="plainly-linked-list">
			<?php
			foreach ( $list['hashes'] as $hash ) {
				self::render_link( Plainly_Linked_Store::rows_by_hash( $hash ) );
			}
			?>
		</ul>

		<?php if ( $pages > 1 ) : ?>
			<nav class="plainly-linked-pages" aria-label="<?php esc_attr_e( 'More results', 'plainly-linked' ); ?>">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'      => add_query_arg(
								'paged',
								'%#%',
								add_query_arg(
									array_filter(
										array(
											'show' => $tab,
											'kind' => $kind,
										)
									),
									self::url()
								)
							),
							'format'    => '',
							'current'   => $page,
							'total'     => $pages,
							'prev_text' => __( 'Previous', 'plainly-linked' ),
							'next_text' => __( 'Next', 'plainly-linked' ),
						)
					)
				);
				?>
			</nav>
		<?php endif; ?>
		<?php
	}

	/**
	 * One address and every place it is used.
	 *
	 * @param array $rows Rows for the address.
	 */
	private static function render_link( $rows ) {
		if ( ! $rows ) {
			return;
		}
		$first = $rows[0];
		$says  = plainly_linked_explain( $first->result, $first->kind );
		$id    = 'plainly-linked-' . (int) $first->id;
		?>
		<li class="plainly-linked-panel plainly-linked-item" data-places="<?php echo count( $rows ); ?>" data-id="<?php echo (int) $first->id; ?>" data-group="<?php echo esc_attr( $first->grp ); ?>">
			<h3 id="<?php echo esc_attr( $id ); ?>" tabindex="-1"><?php echo esc_html( $says['title'] ); ?></h3>
			<p class="plainly-linked-url">
				<a href="<?php echo esc_url( $first->url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( 'typo' === $first->result ? $first->raw : $first->url ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'plainly-linked' ); ?></span></a>
			</p>
			<p class="plainly-linked-advice"><?php echo esc_html( $says['what'] ); ?></p>
			<p class="plainly-linked-advice"><strong><?php esc_html_e( 'What to do:', 'plainly-linked' ); ?></strong> <?php echo esc_html( $says['todo'] ); ?></p>
			<?php if ( in_array( $first->grp, array( 'moved', 'unsure' ), true ) && $first->final_url && $first->final_url !== $first->url ) : ?>
				<p class="plainly-linked-url"><strong><?php esc_html_e( 'It now goes to:', 'plainly-linked' ); ?></strong> <?php echo esc_html( $first->final_url ); ?></p>
			<?php endif; ?>

			<h4><?php echo esc_html( _n( 'Where it is', 'Where it is used', count( $rows ), 'plainly-linked' ) ); ?></h4>
			<ul class="plainly-linked-places">
				<?php foreach ( array_slice( $rows, 0, 25 ) as $row ) : ?>
					<?php self::render_place( $row ); ?>
				<?php endforeach; ?>
			</ul>
			<?php if ( count( $rows ) > 25 ) : ?>
				<p>
					<?php
					/* translators: %s: number of places. */
					echo esc_html( sprintf( __( 'And %s more places. They’ll show up here as you fix these.', 'plainly-linked' ), number_format_i18n( count( $rows ) - 25 ) ) );
					?>
				</p>
			<?php endif; ?>

			<div class="plainly-linked-buttons plainly-linked-item-buttons">
				<button type="button" class="button" data-do="recheck" aria-describedby="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Check again', 'plainly-linked' ); ?></button>
				<button type="button" class="button" data-do="ignore" aria-describedby="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'It’s fine, hide this', 'plainly-linked' ); ?></button>
				<?php
				/**
				 * Fires after the buttons for an address.
				 *
				 * The list comes second because WordPress unwraps a first value that
				 * is a list of one object.
				 *
				 * @param string $id   ID of the heading, for aria-describedby.
				 * @param array  $rows Every place the address is used.
				 */
				do_action( 'plainly_linked_item_buttons', $id, $rows );
				?>
			</div>
			<?php
			/**
			 * Fires at the end of the box for an address.
			 *
			 * @param string $id   ID of the heading.
			 * @param array  $rows Every place the address is used.
			 */
			do_action( 'plainly_linked_item_end', $id, $rows );
			?>
			<?php if ( (int) $first->code ) : ?>
				<details>
					<summary><?php esc_html_e( 'Technical details', 'plainly-linked' ); ?></summary>
					<p>
						<?php
						/* translators: 1: status number, such as 404. 2: date. */
						echo esc_html( sprintf( __( 'The website answered with status code %1$s on %2$s.', 'plainly-linked' ), (int) $first->code, wp_date( get_option( 'date_format' ), $first->checked_at ) ) );
						?>
					</p>
				</details>
			<?php endif; ?>
		</li>
		<?php
	}

	/**
	 * One place a link is used, with its buttons.
	 *
	 * @param object $row Row.
	 */
	private static function render_place( $row ) {
		$where = Plainly_Linked_Sources::describe( $row );
		$can   = Plainly_Linked_Sources::can_edit( $row->source_type, $row->source_id );
		$fix   = $can && Plainly_Linked_Sources::can_change( $row );
		$name  = 'plainly-linked-place-' . (int) $row->id;
		?>
		<li class="plainly-linked-place" data-id="<?php echo (int) $row->id; ?>">
			<div class="plainly-linked-where">
				<p id="<?php echo esc_attr( $name ); ?>">
					<strong><?php echo esc_html( wp_specialchars_decode( $where['title'], ENT_QUOTES ) ); ?></strong>
					<?php if ( $where['type'] ) : ?>
						<span class="plainly-linked-tag"><?php echo esc_html( $where['type'] ); ?></span>
					<?php endif; ?>
				</p>
				<?php if ( $row->place || $row->label ) : ?>
					<p class="plainly-linked-spot">
						<?php
						echo esc_html( $row->place );
						if ( '' !== $row->label ) {
							echo $row->place ? '. ' : '';
							echo esc_html(
								'link' === $row->kind
									/* translators: %s: words that are linked. */
									? sprintf( __( 'Linked words: “%s”', 'plainly-linked' ), wp_html_excerpt( $row->label, 100, '…' ) )
									/* translators: %s: description of a picture. */
									: sprintf( __( 'Described as “%s”', 'plainly-linked' ), wp_html_excerpt( $row->label, 100, '…' ) )
							);
						}
						?>
					</p>
				<?php endif; ?>
			</div>
			<div class="plainly-linked-buttons">
				<?php if ( $fix ) : ?>
					<button type="button" class="button" data-do="form" aria-expanded="false" aria-describedby="<?php echo esc_attr( $name ); ?>"><?php esc_html_e( 'Change link', 'plainly-linked' ); ?></button>
					<?php if ( (int) $row->removable ) : ?>
						<button type="button" class="button" data-do="unlink" aria-describedby="<?php echo esc_attr( $name ); ?>"><?php esc_html_e( 'Remove link', 'plainly-linked' ); ?></button>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( $can && $where['edit'] ) : ?>
					<a class="button" href="<?php echo esc_url( $where['edit'] ); ?>" aria-describedby="<?php echo esc_attr( $name ); ?>"><?php esc_html_e( 'Open in editor', 'plainly-linked' ); ?></a>
				<?php endif; ?>
				<?php if ( $where['view'] ) : ?>
					<a class="plainly-linked-view" href="<?php echo esc_url( $where['view'] ); ?>" aria-describedby="<?php echo esc_attr( $name ); ?>"><?php esc_html_e( 'View page', 'plainly-linked' ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( $fix ) : ?>
				<form class="plainly-linked-form" hidden>
					<label for="<?php echo esc_attr( $name ); ?>-url"><?php esc_html_e( 'New address', 'plainly-linked' ); ?></label>
					<input type="text" inputmode="url" spellcheck="false" autocapitalize="off" id="<?php echo esc_attr( $name ); ?>-url" value="<?php echo esc_attr( $row->raw ); ?>">
					<p class="plainly-linked-suggestion" hidden></p>
					<div class="plainly-linked-buttons">
						<button class="button button-primary"><?php esc_html_e( 'Save link', 'plainly-linked' ); ?></button>
						<button type="button" class="button" data-do="cancel"><?php esc_html_e( 'Cancel', 'plainly-linked' ); ?></button>
					</div>
				</form>
			<?php endif; ?>
			<p class="plainly-linked-status" hidden></p>
		</li>
		<?php
	}

	/**
	 * Message after a settings change.
	 */
	private static function render_note() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only picks a message.
		$note  = isset( $_GET['note'] ) ? sanitize_key( $_GET['note'] ) : '';
		$count = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0;
		// phpcs:enable
		$notes = array(
			'saved'    => __( 'Settings saved. They’ll be used from the next check.', 'plainly-linked' ),
			'bademail' => __( 'Settings saved, but that email address doesn’t look right, so we kept the old one.', 'plainly-linked' ),
			'restored' => __( 'That link is back. It’ll show in the results if it needs attention.', 'plainly-linked' ),
			/* translators: %s: number of settings. */
			'imported' => sprintf( _n( 'Done. %s thing was brought over.', 'Done. %s things were brought over.', $count, 'plainly-linked' ), number_format_i18n( $count ) ),
		);
		if ( isset( $notes[ $note ] ) ) {
			wp_admin_notice(
				esc_html( $notes[ $note ] ),
				array(
					'type'        => 'bademail' === $note ? 'warning' : 'success',
					'dismissible' => true,
				)
			);
		}
	}

	/**
	 * One checkbox.
	 *
	 * @param string $name  Setting name.
	 * @param string $label Label.
	 * @param bool   $on    Ticked?
	 * @param string $help  ID of the text that explains it, if there is one.
	 */
	private static function checkbox( $name, $label, $on, $help = '' ) {
		printf( '<p><label><input type="checkbox" name="%1$s" value="1" %2$s%4$s> %3$s</label></p>', esc_attr( $name ), checked( $on, true, false ), esc_html( $label ), $help ? ' aria-describedby="' . esc_attr( $help ) . '"' : '' );
	}

	/**
	 * The settings screen.
	 */
	public static function render_settings() {
		$set     = Plainly_Linked_Settings::get();
		$ignored = Plainly_Linked_Settings::ignored();
		$found   = Plainly_Linked_Import::found();
		?>
		<div class="wrap plainly-linked">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Plainly Linked settings', 'plainly-linked' ); ?></h1>
			<hr class="wp-header-end">
			<?php
			self::header();
			self::render_note();
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="plainly_linked_save">
				<?php wp_nonce_field( 'plainly_linked_save' ); ?>

				<div class="plainly-linked-panel">
					<h2><?php esc_html_e( 'Automatic checks', 'plainly-linked' ); ?></h2>
					<p id="plainly-linked-automatic-help"><?php esc_html_e( 'These are off unless you turn them on. While they’re off, links are only tested when you press a button.', 'plainly-linked' ); ?> <?php echo esc_html( self::visit_note() ); ?></p>
					<?php
					/**
					 * Label of the box that turns automatic checks on.
					 *
					 * @param string $label Label.
					 */
					$label = apply_filters( 'plainly_linked_schedule_label', __( 'Check my site every week', 'plainly-linked' ) );
					self::checkbox( 'weekly', $label, (bool) $set['weekly'], 'plainly-linked-automatic-help' );
					self::checkbox( 'new_links', __( 'Check new links shortly after I save a page', 'plainly-linked' ), (bool) $set['new_links'], 'plainly-linked-automatic-help' );
					self::checkbox( 'notify', __( 'Email me when something new breaks', 'plainly-linked' ), (bool) $set['notify'] );
					?>
					<p>
						<label for="plainly-linked-email"><?php esc_html_e( 'Send the email to', 'plainly-linked' ); ?></label><br>
						<input type="email" class="regular-text" id="plainly-linked-email" name="email" value="<?php echo esc_attr( $set['email'] ); ?>">
					</p>
					<p class="description"><?php esc_html_e( 'You only get an email when a link has stopped working. Hidden links are never included.', 'plainly-linked' ); ?></p>
					<?php
					/**
					 * Fires at the end of the automatic checks settings.
					 */
					do_action( 'plainly_linked_schedule_settings' );
					?>
					<?php if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) : ?>
						<p><strong><?php esc_html_e( 'A quick note:', 'plainly-linked' ); ?></strong> <?php esc_html_e( 'WordPress’s built-in scheduler is turned off on this site. Many web hosts replace it with their own. If automatic checks don’t happen, ask your host whether “WP-Cron” is running.', 'plainly-linked' ); ?></p>
					<?php endif; ?>
				</div>

				<div class="plainly-linked-panel">
					<h2><?php esc_html_e( 'What to check', 'plainly-linked' ); ?></h2>
					<fieldset>
						<legend><?php esc_html_e( 'Content', 'plainly-linked' ); ?></legend>
						<?php foreach ( Plainly_Linked_Settings::content_types() as $name => $label ) : ?>
							<p><label><input type="checkbox" name="types[]" value="<?php echo esc_attr( $name ); ?>" <?php checked( in_array( $name, (array) $set['types'], true ) ); ?>> <?php echo esc_html( $label ); ?></label></p>
						<?php endforeach; ?>
						<?php
						self::checkbox( 'comments', __( 'Comments', 'plainly-linked' ), (bool) $set['comments'] );
						self::checkbox( 'drafts', __( 'Drafts, private and scheduled content too', 'plainly-linked' ), (bool) $set['drafts'] );
						?>
						<p class="description"><?php esc_html_e( 'Menus, widgets, headers, footers and patterns are always checked.', 'plainly-linked' ); ?></p>
					</fieldset>
					<fieldset>
						<legend><?php esc_html_e( 'Kinds', 'plainly-linked' ); ?></legend>
						<?php
						self::checkbox( 'images', __( 'Pictures', 'plainly-linked' ), (bool) $set['images'] );
						self::checkbox( 'external', __( 'Links to other websites', 'plainly-linked' ), (bool) $set['external'] );
						?>
					</fieldset>
					<p>
						<label for="plainly-linked-skip"><strong><?php esc_html_e( 'Don’t check these addresses', 'plainly-linked' ); ?></strong></label><br>
						<textarea id="plainly-linked-skip" name="skip" rows="4" class="large-text code" aria-describedby="plainly-linked-skip-help"><?php echo esc_textarea( $set['skip'] ); ?></textarea>
					</p>
					<p class="description" id="plainly-linked-skip-help"><?php esc_html_e( 'One on each line. A part of an address is enough, such as amazon.com. A * stands for anything, such as example.com/*/shop.', 'plainly-linked' ); ?></p>
				</div>

				<div class="plainly-linked-panel">
					<h2><?php esc_html_e( 'Speed', 'plainly-linked' ); ?></h2>
					<p><label><input type="radio" name="speed" value="normal" <?php checked( $set['speed'], 'normal' ); ?>> <?php esc_html_e( 'Normal', 'plainly-linked' ); ?></label></p>
					<p><label><input type="radio" name="speed" value="gentle" <?php checked( $set['speed'], 'gentle' ); ?>> <?php esc_html_e( 'Gentle: slower, for small or busy web hosts', 'plainly-linked' ); ?></label></p>
				</div>

				<?php
				/**
				 * Fires at the end of the settings form.
				 */
				do_action( 'plainly_linked_settings' );
				?>
				<p><button class="button button-primary"><?php esc_html_e( 'Save settings', 'plainly-linked' ); ?></button></p>
			</form>

			<div class="plainly-linked-panel">
				<h2><?php esc_html_e( 'Hidden links', 'plainly-linked' ); ?></h2>
				<?php if ( $ignored ) : ?>
					<p><?php esc_html_e( 'You said these are fine, so they don’t show in the results.', 'plainly-linked' ); ?></p>
					<ul class="plainly-linked-hidden">
						<?php foreach ( $ignored as $hash => $url ) : ?>
							<li>
								<span class="plainly-linked-url"><?php echo esc_html( $url ); ?></span>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="plainly_linked_restore">
									<input type="hidden" name="hash" value="<?php echo esc_attr( $hash ); ?>">
									<?php wp_nonce_field( 'plainly_linked_restore', '_wpnonce', false ); ?>
									<button class="button"><?php esc_html_e( 'Bring back', 'plainly-linked' ); ?><span class="screen-reader-text"> <?php echo esc_html( $url ); ?></span></button>
								</form>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p><?php esc_html_e( 'None. When you press “It’s fine, hide this” on a link, it’s kept here so you can bring it back.', 'plainly-linked' ); ?></p>
				<?php endif; ?>
			</div>

			<?php
			if ( $found['skip'] || $found['hidden'] ) {
				self::render_import( $found );
			}
			?>

			<div class="plainly-linked-panel">
				<h2><?php esc_html_e( 'What this plugin stores', 'plainly-linked' ); ?></h2>
				<p><?php esc_html_e( 'One table with your links and their results, your settings, and the list of hidden links. Changes you can undo are kept for a day. Everything is in your own database, and all of it is removed if you delete the plugin.', 'plainly-linked' ); ?></p>
				<p><?php echo esc_html( self::visit_note() ); ?> <?php esc_html_e( 'It also sees the name “PlainlyLinked” and your site’s language.', 'plainly-linked' ); ?></p>
			</div>
		</div>
		<?php
	}
}
