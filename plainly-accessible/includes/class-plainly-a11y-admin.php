<?php
/**
 * Admin screen: page picker, scanner and results.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Accessibility admin page and loads its assets.
 */
class Plainly_A11y_Admin {

	const SLUG       = 'plainly-accessible';
	const CAPABILITY = 'edit_others_posts';
	const SCAN_FLAG  = 'plainly_a11y_scan';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'missing_engine_notice' ) );
		add_action( 'after_setup_theme', array( __CLASS__, 'hide_admin_bar_while_scanning' ) );
	}

	/**
	 * Path to the bundled axe-core file.
	 *
	 * @return string
	 */
	public static function engine_path() {
		return PLAINLY_A11Y_DIR . 'assets/vendor/axe.min.js';
	}

	/**
	 * Whether the scanning engine is present.
	 *
	 * @return bool
	 */
	public static function engine_present() {
		return file_exists( self::engine_path() );
	}

	/**
	 * Add the top-level "Accessibility" menu.
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'Plainly Accessible', 'plainly-accessible' ),
			__( 'Accessibility', 'plainly-accessible' ),
			self::CAPABILITY,
			self::SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-universal-access-alt',
			80
		);
	}

	/**
	 * The admin bar would be scanned as part of the page, so hide it inside
	 * the scan frame. Only applies to users who may run scans.
	 */
	public static function hide_admin_bar_while_scanning() {
		// Read-only flag on a front-end request; no data is changed, so no nonce is needed.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET[ self::SCAN_FLAG ] ) && current_user_can( self::CAPABILITY ) ) {
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/**
	 * Warn administrators when axe.min.js has not been added yet.
	 */
	public static function missing_engine_notice() {
		if ( self::engine_present() || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_' . self::SLUG !== $screen->id ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'The scanning engine is missing. Add axe.min.js from the axe-core package to the plugin folder at assets/vendor/axe.min.js, then reload this page.', 'plainly-accessible' );
		echo '</p></div>';
	}

	/**
	 * Load the scanner only on our own screen.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'plainly-a11y-admin',
			PLAINLY_A11Y_URL . 'assets/css/admin.css',
			array(),
			PLAINLY_A11Y_VERSION
		);

		wp_enqueue_script(
			'plainly-a11y-scanner',
			PLAINLY_A11Y_URL . 'assets/js/scanner.js',
			array(),
			PLAINLY_A11Y_VERSION,
			true
		);

		$config = array(
			'engineUrl'     => self::engine_present() ? PLAINLY_A11Y_URL . 'assets/vendor/axe.min.js' : '',
			'scanFlag'      => self::SCAN_FLAG,
			'guideBase'     => PLAINLY_A11Y_GUIDE_BASE,
			'guides'        => plainly_a11y_guide_slugs(),
			'rules'         => plainly_a11y_plain_english_rules(),
			'timeoutMs'     => 30000,
			'isBlockTheme'  => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(),
			'plugins'       => self::active_plugin_list(),
			'theme'         => array(
				'name'    => wp_get_theme()->get( 'Name' ),
				'slug'    => get_stylesheet(),
				'version' => wp_get_theme()->get( 'Version' ),
			),
			'wpVersion'     => get_bloginfo( 'version' ),
			'strings'       => array(
				'loading'      => __( 'Loading the page…', 'plainly-accessible' ),
				'scanning'     => __( 'Checking the page for accessibility problems…', 'plainly-accessible' ),
				'done'         => __( 'Scan finished.', 'plainly-accessible' ),
				'noEngine'     => __( 'The scanning engine is missing. See the notice at the top of this page.', 'plainly-accessible' ),
				'loadFailed'   => __( 'The page could not be loaded for scanning. Check that it is published and on this site.', 'plainly-accessible' ),
				'timedOut'     => __( 'The scan took too long and was stopped. Try again, or try a smaller page.', 'plainly-accessible' ),
				'noProblems'   => __( 'No automatically detectable problems found. Automated checks catch only part of all issues, so also work through the manual checklist below.', 'plainly-accessible' ),
				/* translators: 1: "1 problem" or "N problems", 2: "1 place" or "N places" */
				'summary'      => __( '%1$s found in %2$s on this page.', 'plainly-accessible' ),
				/* translators: %s: number of problems */
				'problemOne'   => __( '%s problem', 'plainly-accessible' ),
				/* translators: %s: number of problems */
				'problemMany'  => __( '%s problems', 'plainly-accessible' ),
				/* translators: %s: number of places */
				'placeOne'     => __( '%s place', 'plainly-accessible' ),
				/* translators: %s: number of places */
				'placeMany'    => __( '%s places', 'plainly-accessible' ),
				'reviewOne'    => __( '1 item needs a person to check it.', 'plainly-accessible' ),
				/* translators: %s: number of items to check by hand */
				'reviewMany'   => __( '%s items need a person to check them.', 'plainly-accessible' ),
				'whoAffected'  => __( 'Who this affects', 'plainly-accessible' ),
				'howToFix'     => __( 'How to fix it', 'plainly-accessible' ),
				'whereFound'   => __( 'Where it was found', 'plainly-accessible' ),
				'techDetails'  => __( 'Technical details for developers:', 'plainly-accessible' ),
				'fullGuide'    => __( 'Step-by-step fix guide', 'plainly-accessible' ),
				'opensNewTab'  => __( '(opens in a new tab)', 'plainly-accessible' ),
				'needsReview'  => __( 'Needs a person to check', 'plainly-accessible' ),
				'whoCanFix'    => __( 'Who can fix this', 'plainly-accessible' ),
				'ownerContent' => __( 'You can fix this in the page editor.', 'plainly-accessible' ),
				'ownerSite'    => __( 'You can usually fix this in the Site Editor (Appearance > Editor), where the header, footer and templates live.', 'plainly-accessible' ),
				'ownerTheme'   => __( 'This comes from your theme. Ask the theme author or your developer to fix it.', 'plainly-accessible' ),
				/* translators: %s: plugin name */
				'ownerPlugin'  => __( 'This comes from the %s plugin. Report it to that plugin\'s author.', 'plainly-accessible' ),
				'ownerMixed'   => __( 'Different places need different people to fix them. See each place below.', 'plainly-accessible' ),
				'editPage'     => __( 'Edit this page', 'plainly-accessible' ),
				/* translators: %s: plugin or theme name */
				'reportTitle'  => __( 'Message for the %s author', 'plainly-accessible' ),
				'reportIntro'  => __( 'Copy this message and send it to the author. It explains the problem and includes the technical details they need.', 'plainly-accessible' ),
				'reportLabel'  => __( 'Message to send', 'plainly-accessible' ),
				'copy'         => __( 'Copy message', 'plainly-accessible' ),
				'copied'       => __( 'Message copied.', 'plainly-accessible' ),
				'copyFailed'   => __( 'Could not copy automatically. Select the text in the box and copy it yourself.', 'plainly-accessible' ),
				'supportForum' => __( 'Open its support forum on WordPress.org', 'plainly-accessible' ),
				/* translators: Placeholders in braces are filled in automatically; keep them as they are. */
				'reportBody'   => __( "Subject: Accessibility problem: {title}\n\nHello,\n\nI use {owner} on my WordPress site, and an accessibility check found a problem that seems to come from it.\n\nProblem: {title}\nWho it affects: {who}\nTechnical details: {help} (axe-core rule \"{rule}\"; {standards})\nPage: {page}\n\nWhere it appears:\n{places}\n\nMy setup: WordPress {wp}; {versions}\n\nCould you look into fixing this in a future update? Thank you for your work on it.", 'plainly-accessible' ),
				/* translators: 1: plugin name, 2: version */
				'ownerPluginV' => __( 'the %1$s plugin (version %2$s)', 'plainly-accessible' ),
				/* translators: 1: theme name, 2: version */
				'ownerThemeV'  => __( 'the %1$s theme (version %2$s)', 'plainly-accessible' ),
				'impact'       => array(
					'critical' => __( 'Critical', 'plainly-accessible' ),
					'serious'  => __( 'Serious', 'plainly-accessible' ),
					'moderate' => __( 'Moderate', 'plainly-accessible' ),
					'minor'    => __( 'Minor', 'plainly-accessible' ),
				),
			),
		);

		/**
		 * Filter the scanner settings passed to the browser.
		 *
		 * @param array $config Scanner settings and interface text.
		 */
		$config = apply_filters( 'plainly_a11y_scanner_config', $config );

		wp_add_inline_script(
			'plainly-a11y-scanner',
			'window.plainlyA11y = ' . wp_json_encode( $config ) . ';',
			'before'
		);
	}

	/**
	 * Active plugins other than this one, so problems can be traced to them.
	 *
	 * @return array<int, array{slug: string, name: string}>
	 */
	private static function active_plugin_list() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$all    = get_plugins();
		$own    = plugin_basename( PLAINLY_A11Y_FILE );
		$result = array();
		foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
			if ( $file === $own || ! isset( $all[ $file ] ) ) {
				continue;
			}
			$slug = dirname( $file );
			if ( '.' === $slug ) {
				$slug = basename( $file, '.php' );
			}
			$result[] = array(
				'slug'    => strtolower( $slug ),
				'name'    => $all[ $file ]['Name'],
				'version' => $all[ $file ]['Version'],
			);
		}
		return $result;
	}

	/**
	 * Published pages and posts the user can pick from.
	 *
	 * @return array<int, array{url: string, title: string}>
	 */
	private static function scan_targets() {
		$front_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
		$targets  = array(
			array(
				'url'   => home_url( '/' ),
				'title' => __( 'Home page', 'plainly-accessible' ),
				'edit'  => $front_id ? (string) get_edit_post_link( $front_id, 'raw' ) : '',
			),
		);

		$post_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $post_types['attachment'] );

		$posts = get_posts(
			array(
				'post_type'      => array_values( $post_types ),
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);

		foreach ( $posts as $post ) {
			$title = get_the_title( $post );
			if ( '' === $title ) {
				/* translators: %d: post ID */
				$title = sprintf( __( '(no title) #%d', 'plainly-accessible' ), $post->ID );
			}
			$type_object = get_post_type_object( $post->post_type );
			$targets[]   = array(
				'url'   => get_permalink( $post ),
				'edit'  => (string) get_edit_post_link( $post, 'raw' ),
				'title' => $type_object ? $title . ' (' . $type_object->labels->singular_name . ')' : $title,
			);
		}

		return $targets;
	}

	/**
	 * Render the admin screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$targets = self::scan_targets();
		?>
		<div class="wrap plainly-a11y">
			<h1><?php esc_html_e( 'Accessibility check', 'plainly-accessible' ); ?></h1>
			<p class="plainly-a11y-intro">
				<?php esc_html_e( 'Pick a page, run the check, and fix what it finds. Each problem comes with a plain-English explanation and the steps to fix it.', 'plainly-accessible' ); ?>
			</p>

			<form id="plainly-a11y-form" class="plainly-a11y-form">
				<label for="plainly-a11y-target"><?php esc_html_e( 'Page to check', 'plainly-accessible' ); ?></label>
				<select id="plainly-a11y-target" name="target">
					<?php foreach ( $targets as $target ) : ?>
						<option value="<?php echo esc_url( $target['url'] ); ?>" data-edit="<?php echo esc_url( $target['edit'] ); ?>"><?php echo esc_html( $target['title'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="button button-primary" id="plainly-a11y-run">
					<?php esc_html_e( 'Check this page', 'plainly-accessible' ); ?>
				</button>
			</form>

			<?php
			/**
			 * Fires below the page picker, so add-ons can add their own controls.
			 */
			do_action( 'plainly_a11y_after_scan_form' );
			?>

			<p id="plainly-a11y-status" class="plainly-a11y-status" role="status" aria-live="polite"></p>

			<section id="plainly-a11y-results" class="plainly-a11y-results" aria-labelledby="plainly-a11y-results-heading" hidden>
				<h2 id="plainly-a11y-results-heading" tabindex="-1"><?php esc_html_e( 'Results', 'plainly-accessible' ); ?></h2>
				<p id="plainly-a11y-summary"></p>
				<div id="plainly-a11y-list"></div>
				<div id="plainly-a11y-review"></div>
			</section>

			<section class="plainly-a11y-manual" aria-labelledby="plainly-a11y-manual-heading">
				<h2 id="plainly-a11y-manual-heading"><?php esc_html_e( 'Check by hand', 'plainly-accessible' ); ?></h2>
				<p><?php esc_html_e( 'Automated checks find only part of all accessibility problems. Go through these on each important page:', 'plainly-accessible' ); ?></p>
				<ol>
					<li><?php esc_html_e( 'Use only the Tab key to move through the page. Can you reach and use every link, button and form field, and can you always see where you are?', 'plainly-accessible' ); ?></li>
					<li><?php esc_html_e( 'Read each image\'s alt text out of context. Does it say what the image means on this page, not just what it shows?', 'plainly-accessible' ); ?></li>
					<li><?php esc_html_e( 'Zoom the browser to 200%. Is all text still readable without scrolling sideways?', 'plainly-accessible' ); ?></li>
					<li><?php esc_html_e( 'Turn on a screen reader (VoiceOver on Mac or iPad) and listen to the page. Do headings and links make sense on their own?', 'plainly-accessible' ); ?></li>
					<li><?php esc_html_e( 'Check videos have captions and audio has a transcript.', 'plainly-accessible' ); ?></li>
					<li><?php esc_html_e( 'Submit each form with a mistake in it. Is the error message clear, and is it next to the field it is about?', 'plainly-accessible' ); ?></li>
				</ol>
			</section>

			<div id="plainly-a11y-frame-wrap" class="plainly-a11y-frame-wrap" aria-hidden="true"></div>
		</div>
		<?php
	}
}
