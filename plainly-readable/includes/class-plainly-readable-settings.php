<?php
/**
 * Settings page and helpers.
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores and renders plugin settings.
 */
class Plainly_Readable_Settings {

	const OPTION = 'plainly_readable_settings';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'target_grade'       => 8,
			'max_sentence_words' => 20,
			'max_paragraph_words' => 120,
			'post_types'         => array( 'post', 'page' ),
			'summary_place'      => 'before',
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting(
			'plainly_readable',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$out      = array();

		$out['target_grade']        = isset( $input['target_grade'] ) ? min( 16, max( 3, absint( $input['target_grade'] ) ) ) : $defaults['target_grade'];
		$out['max_sentence_words']  = isset( $input['max_sentence_words'] ) ? min( 60, max( 8, absint( $input['max_sentence_words'] ) ) ) : $defaults['max_sentence_words'];
		$out['max_paragraph_words'] = isset( $input['max_paragraph_words'] ) ? min( 400, max( 40, absint( $input['max_paragraph_words'] ) ) ) : $defaults['max_paragraph_words'];

		$place                = isset( $input['summary_place'] ) ? sanitize_key( $input['summary_place'] ) : '';
		$out['summary_place'] = array_key_exists( $place, Plainly_Readable_Summary::places() ) ? $place : $defaults['summary_place'];

		$out['post_types'] = array();
		if ( ! empty( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			foreach ( $input['post_types'] as $type ) {
				$type = sanitize_key( $type );
				if ( post_type_exists( $type ) ) {
					$out['post_types'][] = $type;
				}
			}
		}

		return $out;
	}

	/**
	 * Add Settings > Plainly Readable.
	 */
	public static function add_page() {
		add_options_page(
			__( 'Plainly Readable', 'plainly-readable' ),
			__( 'Plainly Readable', 'plainly-readable' ),
			'manage_options',
			'plainly-readable',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Render the settings page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s     = self::get();
		$name  = self::OPTION;
		$types = get_post_types( array( 'show_ui' => true, 'public' => true ), 'objects' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Plainly Readable', 'plainly-readable' ); ?></h1>
			<p><?php esc_html_e( 'Set the reading level you write for. Most plain-language guides aim for grade 8 or lower for the general public.', 'plainly-readable' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'plainly_readable' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="pr-target-grade"><?php esc_html_e( 'Target grade level', 'plainly-readable' ); ?></label></th>
						<td>
							<input type="number" min="3" max="16" id="pr-target-grade" name="<?php echo esc_attr( $name ); ?>[target_grade]" value="<?php echo esc_attr( $s['target_grade'] ); ?>" class="small-text" />
							<p class="description"><?php esc_html_e( 'Lower numbers mean easier reading. Content above this US school grade is flagged as hard to read.', 'plainly-readable' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pr-max-sentence"><?php esc_html_e( 'Long sentence limit (words)', 'plainly-readable' ); ?></label></th>
						<td><input type="number" min="8" max="60" id="pr-max-sentence" name="<?php echo esc_attr( $name ); ?>[max_sentence_words]" value="<?php echo esc_attr( $s['max_sentence_words'] ); ?>" class="small-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pr-max-paragraph"><?php esc_html_e( 'Long paragraph limit (words)', 'plainly-readable' ); ?></label></th>
						<td><input type="number" min="40" max="400" id="pr-max-paragraph" name="<?php echo esc_attr( $name ); ?>[max_paragraph_words]" value="<?php echo esc_attr( $s['max_paragraph_words'] ); ?>" class="small-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="pr-summary-place"><?php esc_html_e( 'Plain-language summary', 'plainly-readable' ); ?></label></th>
						<td>
							<select id="pr-summary-place" name="<?php echo esc_attr( $name ); ?>[summary_place]" aria-describedby="pr-summary-help">
								<?php foreach ( Plainly_Readable_Summary::places() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['summary_place'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description" id="pr-summary-help"><?php esc_html_e( 'Where visitors see the summary. It only shows on pages where you have written one, in the Plainly Readable sidebar.', 'plainly-readable' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Check these content types', 'plainly-readable' ); ?></th>
						<td>
							<fieldset>
								<?php foreach ( $types as $type ) : ?>
									<?php
									if ( 'attachment' === $type->name || ! post_type_supports( $type->name, 'editor' ) ) {
										continue;
									}
									?>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[post_types][]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, $s['post_types'], true ) ); ?> />
										<?php echo esc_html( $type->labels->name ); ?>
									</label><br />
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php Plainly_Readable_Upgrade::settings_section(); ?>
		</div>
		<?php
	}
}
