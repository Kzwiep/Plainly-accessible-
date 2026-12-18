<?php
/**
 * "Reading level" column on the posts list screens.
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a sortable readability column and keeps scores up to date on save.
 */
class Plainly_Readable_Columns {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'on_save' ), 20, 2 );
		add_action( 'admin_init', array( __CLASS__, 'register_columns' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'sort' ) );
		add_action( 'admin_head-edit.php', array( __CLASS__, 'styles' ) );
	}

	/**
	 * Re-score on save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$settings = Plainly_Readable_Settings::get();
		if ( ! in_array( $post->post_type, $settings['post_types'], true ) ) {
			return;
		}
		Plainly_Readable_Analyzer::score_post( $post );
	}

	/**
	 * Register columns for enabled post types.
	 */
	public static function register_columns() {
		$settings = Plainly_Readable_Settings::get();
		foreach ( $settings['post_types'] as $type ) {
			add_filter( "manage_{$type}_posts_columns", array( __CLASS__, 'add_column' ) );
			add_action( "manage_{$type}_posts_custom_column", array( __CLASS__, 'render_column' ), 10, 2 );
			add_filter( "manage_edit-{$type}_sortable_columns", array( __CLASS__, 'sortable' ) );
		}
	}

	/**
	 * Add the column header.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function add_column( $columns ) {
		$settings = Plainly_Readable_Settings::get();
		$columns['plainly_readable'] = esc_html(
			sprintf(
				/* translators: %d: target grade level. */
				__( 'Reading level (target: grade %d)', 'plainly-readable' ),
				(int) $settings['target_grade']
			)
		);
		return $columns;
	}

	/**
	 * Make it sortable.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public static function sortable( $columns ) {
		$columns['plainly_readable'] = 'plainly_readable';
		return $columns;
	}

	/**
	 * Sort by grade.
	 *
	 * @param WP_Query $query Query.
	 */
	public static function sort( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'plainly_readable' !== $query->get( 'orderby' ) ) {
			return;
		}
		$query->set( 'meta_key', '_plainly_readable_grade' );
		$query->set( 'orderby', 'meta_value_num' );
	}

	/**
	 * Render a cell.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'plainly_readable' !== $column ) {
			return;
		}
		$post  = get_post( $post_id );
		$score = get_post_meta( $post_id, '_plainly_readable_score', true );
		if ( ! is_array( $score ) || ! isset( $score['modified'] ) || $score['modified'] !== $post->post_modified_gmt ) {
			$score = Plainly_Readable_Analyzer::score_post( $post );
		}
		if ( empty( $score['words'] ) ) {
			echo '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'No text', 'plainly-readable' ) . '</span>';
			return;
		}

		$settings = Plainly_Readable_Settings::get();
		/** This filter is documented in includes/class-plainly-readable-editor.php */
		$target   = (int) apply_filters( 'plainly_readable_target_grade', (int) $settings['target_grade'], get_post_type( $post_id ) );
		$grade    = (float) $score['grade'];

		if ( $grade <= $target ) {
			$status = 'good';
			$label  = __( 'On target', 'plainly-readable' );
		} elseif ( $grade <= $target + 2 ) {
			$status = 'ok';
			$label  = __( 'A little hard', 'plainly-readable' );
		} else {
			$status = 'hard';
			$label  = __( 'Hard to read', 'plainly-readable' );
		}

		printf(
			'<span class="pr-col pr-col--%1$s"><span class="pr-dot" aria-hidden="true"></span>%2$s</span><br /><span class="pr-col-sub">%3$s</span>',
			esc_attr( $status ),
			esc_html(
				$grade < 1
					? __( 'Below grade 1', 'plainly-readable' )
					/* translators: %s: grade level number. */
					: sprintf( __( 'Grade %s', 'plainly-readable' ), number_format_i18n( $grade, 1 ) )
			),
			esc_html( $label )
		);
	}

	/**
	 * Small inline styles for the column.
	 */
	public static function styles() {
		?>
		<style>
			.column-plainly_readable { width: 9em; }
			.pr-col { font-weight: 600; white-space: nowrap; }
			.pr-col-sub { color: #50575e; font-size: 12px; }
			.pr-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 6px; vertical-align: middle; }
			.pr-col--good .pr-dot { background: #00a32a; }
			.pr-col--ok .pr-dot { background: #dba617; }
			.pr-col--hard .pr-dot { background: #d63638; }
		</style>
		<?php
	}
}
