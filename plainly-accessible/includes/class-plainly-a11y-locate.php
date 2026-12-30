<?php
/**
 * Finds which block or picture a problem belongs to, and opens it.
 *
 * While a page is being checked (and only then, for people who may run
 * checks), each block's output is wrapped in small HTML comments that say
 * which block it came from. The scanner reads and removes these notes before
 * the check starts. "Go to this block" links then open the editor with that
 * block selected.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block and picture lookup.
 */
class Plainly_A11y_Locate {

	const ATTRIBUTE = 'plainlyA11yBlock';
	const PATH_ARG  = 'plainly_a11y_block';
	const NAME_ARG  = 'plainly_a11y_name';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'mark_while_scanning' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_jump' ) );
	}

	/**
	 * Add the markers, only inside the scan frame.
	 */
	public static function mark_while_scanning() {
		// Read-only flag on a front-end request; no data is changed, so no nonce is needed.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET[ Plainly_A11y_Admin::SCAN_FLAG ] ) || ! current_user_can( Plainly_A11y_Admin::CAPABILITY ) ) {
			return;
		}
		// Before WordPress turns blocks into HTML (priority 9) and before it adds hooked blocks (8).
		add_filter( 'the_content', array( __CLASS__, 'number_blocks' ), 7 );
		add_filter( 'render_block', array( __CLASS__, 'wrap_block' ), 999, 2 );
		add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'mark_image' ), 999, 2 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'keep_markers' ) );
	}

	/**
	 * Some blocks redraw themselves as the page loads and drop comments, so
	 * a small script moves each marker onto the elements it covers first.
	 * The scanner takes these off again before the check starts.
	 */
	public static function keep_markers() {
		wp_enqueue_script( 'plainly-a11y-markers', PLAINLY_A11Y_URL . 'assets/js/markers.js', array(), PLAINLY_A11Y_VERSION, true );
	}

	/**
	 * Give every block in the page's own content a number, such as "2.0"
	 * for the first block inside the third block.
	 *
	 * @param string $content Post content, before blocks are rendered.
	 * @return string
	 */
	public static function number_blocks( $content ) {
		$post = get_post();
		if ( ! $post || ! is_singular() || get_queried_object_id() !== (int) $post->ID || ! has_blocks( $content ) ) {
			return $content;
		}
		// On a post split into several pages the numbers would not match the editor.
		if ( false !== strpos( $post->post_content, '<!--nextpage-->' ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $content;
		}
		// The links open the block editor, so there is nothing to point to without it.
		if ( function_exists( 'use_block_editor_for_post' ) && ! use_block_editor_for_post( $post ) ) {
			return $content;
		}
		return serialize_blocks( self::add_numbers( parse_blocks( $content ), '' ) );
	}

	/**
	 * Number one level of blocks, then the blocks inside them.
	 *
	 * @param array  $blocks Parsed blocks.
	 * @param string $prefix Number of the block they sit in, with a dot.
	 * @return array
	 */
	private static function add_numbers( $blocks, $prefix ) {
		$n = 0;
		foreach ( $blocks as $i => $block ) {
			if ( null === $block['blockName'] ) {
				// The editor drops empty gaps between blocks but keeps loose text.
				if ( '' !== trim( $block['innerHTML'] ) ) {
					++$n;
				}
				continue;
			}
			$path = $prefix . $n;
			++$n;
			$blocks[ $i ]['attrs']                    = (array) $block['attrs'];
			$blocks[ $i ]['attrs'][ self::ATTRIBUTE ] = $path;
			if ( ! empty( $block['innerBlocks'] ) ) {
				$blocks[ $i ]['innerBlocks'] = self::add_numbers( $block['innerBlocks'], $path . '.' );
			}
		}
		return $blocks;
	}

	/**
	 * Wrap a numbered block's output in comments the scanner can read.
	 *
	 * @param string $html  Rendered block.
	 * @param array  $block Parsed block.
	 * @return string
	 */
	public static function wrap_block( $html, $block ) {
		if ( ! is_string( $html ) || '' === $html || empty( $block['blockName'] ) || ! isset( $block['attrs'][ self::ATTRIBUTE ] ) ) {
			return $html;
		}
		$path = (string) $block['attrs'][ self::ATTRIBUTE ];
		$name = (string) $block['blockName'];
		if ( 'core/null' === $name || ! self::valid_path( $path ) || ! self::valid_name( $name ) ) {
			return $html;
		}
		return '<!--plainly-a11y ' . $path . ' ' . $name . '-->' . $html . '<!--/plainly-a11y-->';
	}

	/**
	 * Note which Media Library picture an image came from. Pictures printed
	 * this way take their description from the Media Library.
	 *
	 * @param array   $attributes Image attributes.
	 * @param WP_Post $attachment The picture.
	 * @return array
	 */
	public static function mark_image( $attributes, $attachment ) {
		if ( is_array( $attributes ) && $attachment instanceof WP_Post && current_user_can( 'edit_post', $attachment->ID ) ) {
			$attributes['data-plainly-a11y-image'] = (string) $attachment->ID;
		}
		return $attributes;
	}

	/**
	 * In the block editor, select the block a "Go to this block" link points to.
	 */
	public static function enqueue_jump() {
		// Read-only: the numbers only decide which block is selected on screen.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$path = isset( $_GET[ self::PATH_ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::PATH_ARG ] ) ) : '';
		$name = isset( $_GET[ self::NAME_ARG ] ) ? sanitize_text_field( wp_unslash( $_GET[ self::NAME_ARG ] ) ) : '';
		// phpcs:enable
		if ( ! self::valid_path( $path ) || ! self::valid_name( $name ) ) {
			return;
		}
		wp_enqueue_script(
			'plainly-a11y-jump',
			PLAINLY_A11Y_URL . 'assets/js/jump.js',
			array( 'wp-data', 'wp-blocks', 'wp-block-editor', 'wp-editor', 'wp-notices', 'wp-dom-ready' ),
			PLAINLY_A11Y_VERSION,
			true
		);
		wp_add_inline_script(
			'plainly-a11y-jump',
			'window.plainlyA11yJump = ' . wp_json_encode(
				array(
					'path'    => $path,
					'name'    => $name,
					'args'    => array( self::PATH_ARG, self::NAME_ARG ),
					'strings' => array(
						'found'   => __( 'This is the block Plainly Accessible found a problem in.', 'plainly-accessible' ),
						'missing' => __( 'Plainly Accessible could not find that block. The page may have changed since it was checked. Check it again to get an up-to-date link.', 'plainly-accessible' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Whether this looks like a block number, such as "4" or "2.0.1".
	 *
	 * @param string $path Block number.
	 * @return bool
	 */
	private static function valid_path( $path ) {
		return 1 === preg_match( '/^\d{1,5}(\.\d{1,5}){0,30}$/D', $path );
	}

	/**
	 * Whether this looks like a block name, such as "core/image".
	 *
	 * @param string $name Block name.
	 * @return bool
	 */
	private static function valid_name( $name ) {
		return 1 === preg_match( '#^[a-z][a-z0-9-]*/[a-z][a-z0-9-]*$#D', $name ) && false === strpos( $name, '--' ) && '-' !== substr( $name, -1 );
	}
}
