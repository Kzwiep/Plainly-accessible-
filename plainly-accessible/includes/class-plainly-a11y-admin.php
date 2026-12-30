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
			add_filter( 'post_password_required', array( __CLASS__, 'open_password_pages' ), 10, 2 );
		}
	}

	/**
	 * Inside the scan frame, show password-protected pages to people who
	 * can edit them, so the real page is checked instead of the password
	 * form. Nothing changes for visitors.
	 *
	 * @param bool         $required Whether the password form would show.
	 * @param WP_Post|null $post     The post.
	 * @return bool
	 */
	public static function open_password_pages( $required, $post ) {
		if ( $required && $post instanceof WP_Post && current_user_can( 'edit_post', $post->ID ) ) {
			return false;
		}
		return $required;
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
		// Registered on every admin screen so add-ons can reuse the shared look.
		wp_register_style(
			'plainly-a11y-admin',
			PLAINLY_A11Y_URL . 'assets/css/admin.css',
			array(),
			PLAINLY_A11Y_VERSION
		);

		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style( 'plainly-a11y-admin' );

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
			'blockArgs'     => array(
				'path' => Plainly_A11y_Locate::PATH_ARG,
				'name' => Plainly_A11y_Locate::NAME_ARG,
			),
			'mediaEdit'     => admin_url( 'post.php?action=edit&post=' ),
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
				/* translators: %s: page title */
				'resultsFor'   => __( 'Results for %s', 'plainly-accessible' ),
				'fixFirst'     => __( 'Fix the critical ones first.', 'plainly-accessible' ),
				/* translators: %s: number of places on the page */
				'placesShort'  => __( '%s places', 'plainly-accessible' ),
				'placeShort'   => __( '1 place', 'plainly-accessible' ),
				'noEngine'     => __( 'The scanning engine is missing. See the notice at the top of this page.', 'plainly-accessible' ),
				'loadFailed'   => __( 'The page could not be loaded for scanning. Check that it is published and on this site.', 'plainly-accessible' ),
				'timedOut'     => __( 'The scan took too long and was stopped. Try again, or try a smaller page.', 'plainly-accessible' ),
				'noProblems'   => __( 'No problems found on this page', 'plainly-accessible' ),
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
				'foundIn'      => __( 'Found in', 'plainly-accessible' ),
				'regions'      => array(
					'menu'    => __( 'a menu, which usually appears on every page', 'plainly-accessible' ),
					'header'  => __( 'the site header, which usually appears on every page', 'plainly-accessible' ),
					'footer'  => __( 'the site footer, which usually appears on every page', 'plainly-accessible' ),
					'sidebar' => __( 'a sidebar or widget area, which often appears on many pages', 'plainly-accessible' ),
					'products' => __( 'a product card, which repeats for every product in your shop', 'plainly-accessible' ),
				),
				'groupPage'    => __( 'On this page', 'plainly-accessible' ),
				'groupPageNote' => __( 'Found outside your menu, header, footer and sidebar.', 'plainly-accessible' ),
				'groupShared'  => __( 'In shared parts of your site', 'plainly-accessible' ),
				'groupSharedNote' => __( 'These are in a menu, header, footer, sidebar or product card, so they usually show up on many pages. Fix each one once.', 'plainly-accessible' ),
				/* translators: %s: "1 problem" or "N problems" */
				'sharedToo'    => __( 'Shared parts of your site, such as the menu or footer, have %s too.', 'plainly-accessible' ),
				/* translators: %s: "1 problem" or "N problems" */
				'sharedOnly'   => __( 'This page\'s own content has no problems we can detect. Shared parts of your site, such as the menu or footer, have %s.', 'plainly-accessible' ),
				/* translators: %s: number of problems */
				'countShared'  => __( '+ %s in shared parts', 'plainly-accessible' ),
				'sharedCard'   => __( 'This is in a product card that repeats across your shop. Fix it once and it is fixed for every product.', 'plainly-accessible' ),
				'goToBlock'    => __( 'Go to this block', 'plainly-accessible' ),
				'goToFirst'    => __( 'Go to the first one', 'plainly-accessible' ),
				'openPicture'  => __( 'Open this picture in the Media Library', 'plainly-accessible' ),
				'sharedNote'   => __( 'This is in a part of your site that is shared by many pages. Fix it once and it is fixed everywhere.', 'plainly-accessible' ),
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
				'contrastTitle'  => __( 'Colours that would pass', 'plainly-accessible' ),
				/* translators: 1: text colour, 2: background colour, 3: current contrast ratio, 4: needed ratio */
				'contrastNow'    => __( 'Now: text %1$s on %2$s, contrast %3$s to 1 (needs %4$s to 1).', 'plainly-accessible' ),
				/* translators: %s: number of places with these colours */
				'contrastPlaces' => __( 'Used in %s places.', 'plainly-accessible' ),
				/* translators: 1: suggested text colour, 2: contrast ratio */
				'contrastText'   => __( 'Change the text colour to %1$s (contrast %2$s to 1)', 'plainly-accessible' ),
				/* translators: 1: suggested background colour, 2: contrast ratio */
				'contrastBg'     => __( 'Or change the background to %1$s (contrast %2$s to 1)', 'plainly-accessible' ),
				'contrastNone'   => __( 'No shade of these colours passes. Pick a much darker or lighter colour.', 'plainly-accessible' ),
				'contrastNoBg'   => __( 'This text sits on an image or gradient, so the colours could not be measured. Check it by eye, or add a solid background behind the text.', 'plainly-accessible' ),
				'contrastHow'    => __( 'Each suggestion keeps the same colour family, just darker or lighter. Change it where the colour is set: the block\'s Color settings, Appearance > Editor > Styles, or your theme\'s colour options.', 'plainly-accessible' ),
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
				/**
				 * Which post statuses to offer for checking. Add-ons can add
				 * private posts and pages.
				 *
				 * @param string[] $statuses Post statuses.
				 */
				'post_status'    => (array) apply_filters( 'plainly_a11y_scan_statuses', array( 'publish' ) ),
				/**
				 * How many posts and pages to offer for checking.
				 *
				 * @param int $limit Number of items.
				 */
				'posts_per_page' => (int) apply_filters( 'plainly_a11y_scan_limit', 200 ),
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
			$label       = $type_object ? $type_object->labels->singular_name : '';
			if ( 'private' === $post->post_status ) {
				$label = '' !== $label ? $label . ', ' . __( 'private', 'plainly-accessible' ) : __( 'private', 'plainly-accessible' );
			} elseif ( '' !== $post->post_password ) {
				$label = '' !== $label ? $label . ', ' . __( 'password protected', 'plainly-accessible' ) : __( 'password protected', 'plainly-accessible' );
			}
			$targets[] = array(
				'url'   => get_permalink( $post ),
				'edit'  => (string) get_edit_post_link( $post, 'raw' ),
				'title' => '' !== $label ? $title . ' (' . $label . ')' : $title,
			);
		}

		/**
		 * Pages offered for checking. Add-ons can add archives and other
		 * addresses on this site.
		 *
		 * @param array<int, array{url: string, title: string, edit: string}> $targets Pages.
		 */
		return (array) apply_filters( 'plainly_a11y_scan_targets', $targets );
	}

	/**
	 * The small branded header shown at the top of every Plainly Accessible
	 * screen. Add-ons can add links and a tag through filters.
	 */
	public static function render_header() {
		/**
		 * Links shown on the right of the header.
		 *
		 * @param array<int, array{url: string, label: string, external?: bool}> $links Links.
		 */
		$links = apply_filters(
			'plainly_a11y_header_links',
			array(
				array(
					'url'      => preg_replace( '#fix/?$#', '', PLAINLY_A11Y_GUIDE_BASE ),
					'label'    => __( 'Help', 'plainly-accessible' ),
					'external' => true,
				),
			)
		);
		if ( ! self::pro_active() ) {
			$links[] = array(
				'url'      => PLAINLY_A11Y_PRO_URL,
				'label'    => __( 'Try Pro free', 'plainly-accessible' ),
				'external' => true,
			);
		}
		/**
		 * Short tag shown after the name, such as "Pro". Empty for none.
		 *
		 * @param string $tag Tag text.
		 */
		$tag = (string) apply_filters( 'plainly_a11y_header_tag', '' );
		?>
		<div class="plainly-a11y-brand">
			<div class="plainly-a11y-brand-name">
				<svg class="plainly-a11y-logo" width="32" height="32" viewBox="0 0 64 64" aria-hidden="true" focusable="false"><rect width="64" height="64" rx="14" fill="#1d2327"></rect><path d="M22 50V14h11a10 10 0 0 1 0 20H22" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"></path><path d="M40 44l4 4 9-10" fill="none" stroke="#72aee6" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
				<span><?php esc_html_e( 'Plainly Accessible', 'plainly-accessible' ); ?></span>
				<?php if ( '' !== $tag ) : ?>
					<span class="plainly-a11y-brand-tag"><?php echo esc_html( $tag ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( $links ) : ?>
				<nav class="plainly-a11y-brand-links" aria-label="<?php esc_attr_e( 'Plainly Accessible', 'plainly-accessible' ); ?>">
					<?php foreach ( $links as $link ) : ?>
						<?php if ( ! empty( $link['external'] ) ) : ?>
							<a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $link['label'] ); ?> <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'plainly-accessible' ); ?></span></a>
						<?php else : ?>
							<a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Whether Plainly Accessible Pro is installed and active.
	 *
	 * @return bool
	 */
	public static function pro_active() {
		return defined( 'PLAINLY_PRO_VERSION' );
	}

	/**
	 * Names and short meanings of the four severity levels.
	 *
	 * @return array<string, array{name: string, meaning: string}>
	 */
	public static function impact_labels() {
		return array(
			'critical' => array(
				'name'    => __( 'Critical', 'plainly-accessible' ),
				'meaning' => __( 'Blocks some visitors completely', 'plainly-accessible' ),
			),
			'serious'  => array(
				'name'    => __( 'Serious', 'plainly-accessible' ),
				'meaning' => __( 'Makes the page very hard to use', 'plainly-accessible' ),
			),
			'moderate' => array(
				'name'    => __( 'Moderate', 'plainly-accessible' ),
				'meaning' => __( 'Annoying or confusing', 'plainly-accessible' ),
			),
			'minor'    => array(
				'name'    => __( 'Minor', 'plainly-accessible' ),
				'meaning' => __( 'Small fix, worth doing', 'plainly-accessible' ),
			),
		);
	}

	/**
	 * Severity icon, shown beside the colour so severity never relies on colour alone.
	 *
	 * @param string $impact critical, serious, moderate or minor.
	 * @param int    $size   Pixel size.
	 * @return string SVG markup.
	 */
	public static function icon_svg( $impact, $size = 20 ) {
		$paths = array(
			'critical' => '<path d="M7.9 2h8.2L22 7.9v8.2L16.1 22H7.9L2 16.1V7.9z"/><path d="M15 9l-6 6M9 9l6 6"/>',
			'serious'  => '<path d="M12 3L2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
			'moderate' => '<circle cx="12" cy="12" r="10"/><path d="M12 11v6M12 7h.01"/>',
			'minor'    => '<circle cx="12" cy="12" r="10"/><path d="M8 12h8"/>',
		);
		$inner = isset( $paths[ $impact ] ) ? $paths[ $impact ] : $paths['minor'];
		return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $inner . '</svg>';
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
			<?php self::render_header(); ?>
			<h1><?php esc_html_e( 'Check a page', 'plainly-accessible' ); ?></h1>
			<hr class="wp-header-end">
			<p class="plainly-a11y-intro">
				<?php esc_html_e( 'Pick a page, run the check, and fix what it finds. Each problem comes with a plain-English explanation and the steps to fix it.', 'plainly-accessible' ); ?>
			</p>
			<?php
			/**
			 * Fires below the introduction on the main screen.
			 */
			do_action( 'plainly_a11y_after_header' );
			?>

			<form id="plainly-a11y-form" class="plainly-a11y-form plainly-a11y-panel">
				<div class="plainly-a11y-field">
					<label for="plainly-a11y-target"><?php esc_html_e( 'Page to check', 'plainly-accessible' ); ?></label>
					<select id="plainly-a11y-target" name="target">
						<?php foreach ( $targets as $target ) : ?>
							<option value="<?php echo esc_url( $target['url'] ); ?>" data-edit="<?php echo esc_url( $target['edit'] ); ?>"><?php echo esc_html( $target['title'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<button type="submit" class="button button-primary" id="plainly-a11y-run">
					<?php esc_html_e( 'Check this page', 'plainly-accessible' ); ?>
				</button>
				<?php
				/**
				 * Fires beside the "Check this page" button, so add-ons can add buttons.
				 */
				do_action( 'plainly_a11y_scan_buttons' );
				?>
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
				<p id="plainly-a11y-summary" class="plainly-a11y-summary"></p>
				<ul id="plainly-a11y-counts" class="plainly-a11y-counts">
					<?php foreach ( self::impact_labels() as $impact => $label ) : ?>
						<li class="plainly-a11y-count plainly-a11y-impact-<?php echo esc_attr( $impact ); ?>" data-impact="<?php echo esc_attr( $impact ); ?>">
							<span class="plainly-a11y-count-label"><?php echo self::icon_svg( $impact ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup built in icon_svg(). ?> <?php echo esc_html( $label['name'] ); ?></span>
							<span class="plainly-a11y-count-number">0</span>
							<span class="plainly-a11y-count-meaning"><?php echo esc_html( $label['meaning'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
				<div id="plainly-a11y-clear" class="plainly-a11y-clear plainly-a11y-panel" hidden>
					<svg class="plainly-a11y-clear-icon" width="72" height="72" viewBox="0 0 72 72" aria-hidden="true" focusable="false"><circle cx="36" cy="36" r="36" fill="#edfaef"></circle><circle cx="36" cy="36" r="26" fill="#00691f"></circle><path d="M24 37l8 8 16-17" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
					<div class="plainly-a11y-clear-text">
						<p class="plainly-a11y-clear-title"><?php esc_html_e( 'No problems found on this page', 'plainly-accessible' ); ?></p>
						<p><?php esc_html_e( 'The automatic check passed. Automatic checks catch only part of all accessibility problems, so take a few minutes for the hand checks below.', 'plainly-accessible' ); ?></p>
						<p><button type="button" class="button button-primary" id="plainly-a11y-again"><?php esc_html_e( 'Check another page', 'plainly-accessible' ); ?></button></p>
					</div>
				</div>
				<div id="plainly-a11y-list"></div>
				<div id="plainly-a11y-review"></div>
				<div id="plainly-a11y-upgrade"></div>
			</section>

			<section class="plainly-a11y-manual plainly-a11y-panel" aria-labelledby="plainly-a11y-manual-heading">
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
