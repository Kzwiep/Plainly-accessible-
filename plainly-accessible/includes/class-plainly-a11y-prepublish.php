<?php
/**
 * Check before publishing, in the block editor.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the pre-publish check into the block editor.
 */
class Plainly_A11y_Prepublish {

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
		add_action( 'after_setup_theme', array( __CLASS__, 'hide_admin_bar_in_check' ) );
	}

	/**
	 * Authors check their own drafts too, so hide the admin bar for them
	 * inside the check frame (editors are covered by the main screen).
	 */
	public static function hide_admin_bar_in_check() {
		// Read-only flag on a front-end request; nothing is changed.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET[ Plainly_A11y_Admin::SCAN_FLAG ] ) && current_user_can( 'edit_posts' ) ) {
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/**
	 * Add the check to the editor for public post types.
	 */
	public static function enqueue() {
		$mode = Plainly_A11y_Settings::get()['prepublish'];
		if ( 'off' === $mode || ! Plainly_A11y_Admin::engine_present() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ( empty( $screen->post_type ) || ! is_post_type_viewable( $screen->post_type ) ) ) {
			return;
		}

		wp_enqueue_script(
			'plainly-a11y-prepublish',
			PLAINLY_A11Y_URL . 'assets/js/prepublish.js',
			array( 'wp-plugins', 'wp-element', 'wp-components', 'wp-data', 'wp-editor', 'wp-edit-post' ),
			PLAINLY_A11Y_VERSION,
			true
		);
		wp_enqueue_style( 'plainly-a11y-prepublish', PLAINLY_A11Y_URL . 'assets/css/prepublish.css', array(), PLAINLY_A11Y_VERSION );

		$rules = array();
		foreach ( plainly_a11y_plain_english_rules() as $id => $rule ) {
			$rules[ $id ] = array(
				'title' => $rule['title'],
				'fix'   => $rule['fix'],
			);
		}

		/**
		 * Settings passed to the pre-publish check, such as which WCAG
		 * level to check and checks that are turned off.
		 *
		 * @param array $config Settings.
		 */
		$config = apply_filters(
			'plainly_a11y_prepublish_config',
			array(
				'mode'          => $mode,
				'canOverride'   => current_user_can( 'manage_options' ),
				'engineUrl'     => PLAINLY_A11Y_URL . 'assets/vendor/axe.min.js',
				'scanFlag'      => Plainly_A11y_Admin::SCAN_FLAG,
				'timeoutMs'     => 30000,
				'wcagTags'      => array( 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ),
				'disabledRules' => array(),
				'rules'         => $rules,
				'strings'       => array(
					'title'      => __( 'Accessibility check', 'plainly-accessible' ),
					'intro'      => __( 'Check this draft for accessibility problems in the page content before visitors see it.', 'plainly-accessible' ),
					'check'      => __( 'Check this draft', 'plainly-accessible' ),
					'again'      => __( 'Check again', 'plainly-accessible' ),
					'checking'   => __( 'Checking the draft…', 'plainly-accessible' ),
					'noProblems' => __( 'No problems found in the page content. Automatic checks catch only part of all problems, so read it through once with the keyboard too.', 'plainly-accessible' ),
					'summaryOne' => __( '1 problem found in the page content:', 'plainly-accessible' ),
					/* translators: %s: number of problems */
					'summaryMany' => __( '%s problems found in the page content:', 'plainly-accessible' ),
					/* translators: %s: number of places */
					'places'     => __( '(%s places)', 'plainly-accessible' ),
					'wholePage'  => __( 'The content area could not be found on this page, so problems from the whole page are shown.', 'plainly-accessible' ),
					'locked'     => __( 'Fix the critical and serious problems before publishing. Your site requires this.', 'plainly-accessible' ),
					'override'   => __( 'Publish anyway (administrators only)', 'plainly-accessible' ),
					'imageAlt'    => __( 'Image has no text description', 'plainly-accessible' ),
					'imageAltFix' => __( 'Select the image, then fill in "Alternative text" in the block settings with what it means on this page. If it is only decoration, tick "Mark as decorative" instead.', 'plainly-accessible' ),
					/* translators: %s: image number */
					'selectImage' => __( 'Select image %s', 'plainly-accessible' ),
					'noPreview'  => __( 'Save the draft first, then check again.', 'plainly-accessible' ),
					'loadFailed' => __( 'The draft preview could not be checked. Save the draft and try again.', 'plainly-accessible' ),
					'timedOut'   => __( 'The check took too long and was stopped. Try again.', 'plainly-accessible' ),
					'impact'     => array(
						'critical' => __( 'Critical', 'plainly-accessible' ),
						'serious'  => __( 'Serious', 'plainly-accessible' ),
						'moderate' => __( 'Moderate', 'plainly-accessible' ),
						'minor'    => __( 'Minor', 'plainly-accessible' ),
					),
				),
			)
		);

		wp_add_inline_script( 'plainly-a11y-prepublish', 'window.plainlyA11yPrepublish = ' . wp_json_encode( $config ) . ';', 'before' );
	}
}
