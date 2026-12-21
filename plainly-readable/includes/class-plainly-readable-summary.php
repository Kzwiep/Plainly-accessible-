<?php
/**
 * Plain-language summary: a short, simple version of a page that writers add
 * in the editor sidebar and visitors see before or after the content.
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores and shows the summary.
 */
class Plainly_Readable_Summary {

	const META       = '_plainly_readable_summary';
	const MAX_LENGTH = 3000;

	/**
	 * Hook in.
	 */
	public static function init() {
		// Late, so custom content types are registered first.
		add_action( 'init', array( __CLASS__, 'register_meta' ), 99 );
		add_filter( 'the_content', array( __CLASS__, 'add_to_content' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Where the summary can go.
	 *
	 * @return array<string,string>
	 */
	public static function places() {
		return array(
			'before' => __( 'Before the content', 'plainly-readable' ),
			'after'  => __( 'After the content', 'plainly-readable' ),
			'off'    => __( 'Don\'t show it', 'plainly-readable' ),
		);
	}

	/**
	 * Whether a content type can have a summary. The editor can only save
	 * post meta for types that support custom fields.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public static function supported( $post_type ) {
		$settings = Plainly_Readable_Settings::get();
		return in_array( $post_type, (array) $settings['post_types'], true ) && post_type_supports( $post_type, 'custom-fields' );
	}

	/**
	 * Let the block editor load and save the summary.
	 */
	public static function register_meta() {
		$settings = Plainly_Readable_Settings::get();
		foreach ( (array) $settings['post_types'] as $type ) {
			if ( ! self::supported( $type ) ) {
				continue;
			}
			register_post_meta(
				$type,
				self::META,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'default'           => '',
					'sanitize_callback' => array( __CLASS__, 'sanitize' ),
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}

	/**
	 * Plain text only, at a sensible length.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	public static function sanitize( $value ) {
		$value = is_string( $value ) ? sanitize_textarea_field( $value ) : '';
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, self::MAX_LENGTH ) : substr( $value, 0, self::MAX_LENGTH );
	}

	/**
	 * A post's summary.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function get( $post_id ) {
		return trim( (string) get_post_meta( $post_id, self::META, true ) );
	}

	/**
	 * Heading shown above the summary.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function heading( $post_id = 0 ) {
		/**
		 * Heading shown above the plain-language summary.
		 *
		 * @param string $heading Heading text.
		 * @param int    $post_id Post ID.
		 */
		return (string) apply_filters( 'plainly_readable_summary_heading', __( 'Plain-language summary', 'plainly-readable' ), $post_id );
	}

	/**
	 * Where the summary goes for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string before|after|off
	 */
	public static function place( $post_id ) {
		$settings = Plainly_Readable_Settings::get();
		return isset( self::places()[ $settings['summary_place'] ] ) ? $settings['summary_place'] : 'before';
	}

	/**
	 * Whether to show a summary on the page being viewed.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	private static function should_show( $post_id ) {
		return $post_id
			&& 'off' !== self::place( $post_id )
			&& self::supported( get_post_type( $post_id ) )
			&& ! post_password_required( $post_id )
			&& '' !== self::get( $post_id );
	}

	/**
	 * Load the small stylesheet, only on pages that show a summary.
	 */
	public static function enqueue() {
		if ( is_singular() && self::should_show( get_queried_object_id() ) ) {
			wp_enqueue_style( 'plainly-readable-summary', PLAINLY_READABLE_URL . 'assets/css/summary.css', array(), PLAINLY_READABLE_VERSION );
		}
	}

	/**
	 * Summary markup.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public static function html( $post_id ) {
		$id = 'plainly-readable-summary-' . (int) $post_id;
		return '<section class="plainly-readable-summary" aria-labelledby="' . esc_attr( $id ) . '">'
			. '<h2 class="plainly-readable-summary__title" id="' . esc_attr( $id ) . '">' . esc_html( self::heading( $post_id ) ) . '</h2>'
			. wpautop( esc_html( self::get( $post_id ) ) )
			. '</section>';
	}

	/**
	 * Add the summary to the main content of a single post or page.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function add_to_content( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$post_id = get_the_ID();
		if ( get_queried_object_id() !== $post_id || ! self::should_show( $post_id ) ) {
			return $content;
		}

		// Posts split over several pages: first page, or last page.
		global $page, $numpages;
		$current = max( 1, (int) $page );
		if ( 'after' === self::place( $post_id ) ) {
			return $current >= max( 1, (int) $numpages ) ? $content . self::html( $post_id ) : $content;
		}
		return 1 === $current ? self::html( $post_id ) . $content : $content;
	}
}
