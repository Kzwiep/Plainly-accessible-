<?php
/**
 * Settings for the free plugin: the pre-publish check and the safe fixes.
 *
 * When Plainly Accessible Pro is active it shows these same fields on its
 * own, larger Settings screen, so there is only ever one Settings page.
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stored options and the Settings screen.
 */
class Plainly_A11y_Settings {

	const OPTION = 'plainly_a11y_options';
	const GROUP  = 'plainly_a11y_options';
	const SLUG   = 'plainly-accessible-settings';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 50 );
	}

	/**
	 * The safe fixes on offer, all off by default.
	 *
	 * @return array<string, array{label: string, help: string}>
	 */
	public static function fixes() {
		return array(
			'skip_link' => array(
				'label' => __( 'Add a "Skip to content" link', 'plainly-accessible' ),
				'help'  => __( 'Keyboard users can jump past the menu straight to the page content. Only added when your theme does not already have one.', 'plainly-accessible' ),
			),
			'focus'     => array(
				'label' => __( 'Always show where the keyboard is', 'plainly-accessible' ),
				'help'  => __( 'Adds a clear outline around the link, button or field that keyboard users are on, even if your theme hides it.', 'plainly-accessible' ),
			),
			'labels'    => array(
				'label' => __( 'Name the search box and comment fields', 'plainly-accessible' ),
				'help'  => __( 'Gives the search box and comment form fields a name screen readers can read out, when the theme leaves it out.', 'plainly-accessible' ),
			),
			'zoom'      => array(
				'label' => __( 'Let visitors zoom in on phones', 'plainly-accessible' ),
				'help'  => __( 'Removes settings that stop people from pinching to zoom, so visitors with low vision can enlarge the page.', 'plainly-accessible' ),
			),
			'lang'      => array(
				'label' => __( 'Tell browsers the page language', 'plainly-accessible' ),
				'help'  => __( 'Adds your site language to pages that are missing it, so screen readers pronounce words correctly.', 'plainly-accessible' ),
			),
		);
	}

	/**
	 * Saved options with defaults.
	 *
	 * @return array{prepublish: string, fixes: string[]}
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$modes = array_keys( self::prepublish_modes() );
		return array(
			'prepublish' => isset( $saved['prepublish'] ) && in_array( $saved['prepublish'], $modes, true ) ? $saved['prepublish'] : 'warn',
			'fixes'      => isset( $saved['fixes'] ) ? array_values( array_intersect( (array) $saved['fixes'], array_keys( self::fixes() ) ) ) : array(),
		);
	}

	/**
	 * Whether a safe fix is turned on.
	 *
	 * @param string $fix Fix key.
	 * @return bool
	 */
	public static function fix_on( $fix ) {
		return in_array( $fix, self::get()['fixes'], true );
	}

	/**
	 * Pre-publish check modes. "Required" comes with Pro.
	 *
	 * @return array<string, string>
	 */
	public static function prepublish_modes() {
		$modes = array(
			'off'  => __( 'Off', 'plainly-accessible' ),
			'warn' => __( 'Show problems before publishing (recommended)', 'plainly-accessible' ),
		);
		/**
		 * Extra pre-publish modes, such as Pro's "required".
		 *
		 * @param array<string, string> $modes Mode => label.
		 */
		return (array) apply_filters( 'plainly_a11y_prepublish_modes', $modes );
	}

	/**
	 * Register the option. Pro registers it in its own group too.
	 *
	 * @param string $group Settings group.
	 */
	public static function register_setting( $group = '' ) {
		register_setting(
			'' !== (string) $group ? $group : self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Clean the submitted options.
	 *
	 * @param mixed $input Submitted values.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$modes = array_keys( self::prepublish_modes() );
		return array(
			'prepublish' => isset( $input['prepublish'] ) && in_array( $input['prepublish'], $modes, true ) ? $input['prepublish'] : 'warn',
			'fixes'      => isset( $input['fixes'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) $input['fixes'] ), array_keys( self::fixes() ) ) ) : array(),
		);
	}

	/**
	 * Settings under the Accessibility menu, unless Pro shows its own.
	 */
	public static function register_menu() {
		/**
		 * Whether another screen (Plainly Accessible Pro) shows these settings.
		 *
		 * @param bool $elsewhere True to skip the free Settings screen.
		 */
		if ( apply_filters( 'plainly_a11y_settings_elsewhere', false ) ) {
			return;
		}
		add_submenu_page(
			Plainly_A11y_Admin::SLUG,
			__( 'Accessibility settings', 'plainly-accessible' ),
			__( 'Settings', 'plainly-accessible' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * The fields, for this screen or Pro's.
	 */
	public static function render_fields() {
		$s    = self::get();
		$name = self::OPTION;
		?>
		<h2 id="plainly-a11y-prepublish-h"><?php esc_html_e( 'Check before publishing', 'plainly-accessible' ); ?></h2>
		<p class="description plainly-a11y-narrow"><?php esc_html_e( 'When someone clicks Publish in the block editor, Plainly Accessible checks the draft and lists any problems in the page content, so they can be fixed before visitors see them. You can also run this check any time from the Accessibility panel in the editor sidebar.', 'plainly-accessible' ); ?></p>
		<fieldset class="plainly-a11y-fieldset" aria-labelledby="plainly-a11y-prepublish-h">
			<?php foreach ( self::prepublish_modes() as $key => $label ) : ?>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[prepublish]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['prepublish'], $key ); ?>> <?php echo esc_html( $label ); ?></label><br>
			<?php endforeach; ?>
			<?php if ( ! Plainly_A11y_Admin::pro_active() ) : ?>
				<p class="description"><?php esc_html_e( 'With Plainly Accessible Pro you can also require serious problems to be fixed before a page can be published.', 'plainly-accessible' ); ?></p>
			<?php endif; ?>
		</fieldset>

		<h2 id="plainly-a11y-fixes-h"><?php esc_html_e( 'Safe fixes', 'plainly-accessible' ); ?></h2>
		<p class="description plainly-a11y-narrow"><?php esc_html_e( 'Small, well-tested fixes for common theme problems. Each one changes the page code your visitors get; none of them is an overlay or widget. All are off until you turn them on. Check your site after turning one on, and turn it off if anything looks wrong.', 'plainly-accessible' ); ?></p>
		<fieldset class="plainly-a11y-fieldset plainly-a11y-fixes" aria-labelledby="plainly-a11y-fixes-h">
			<?php foreach ( self::fixes() as $key => $fix ) : ?>
				<?php $id = 'plainly-a11y-fix-' . $key; ?>
				<p>
					<label for="<?php echo esc_attr( $id ); ?>"><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>[fixes][]" value="<?php echo esc_attr( $key ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-help" <?php checked( in_array( $key, $s['fixes'], true ) ); ?>> <strong><?php echo esc_html( $fix['label'] ); ?></strong></label><br>
					<span class="description" id="<?php echo esc_attr( $id ); ?>-help"><?php echo esc_html( $fix['help'] ); ?></span>
				</p>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	/**
	 * The free Settings screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap plainly-a11y plainly-a11y-settings">
			<?php Plainly_A11y_Admin::render_header(); ?>
			<h1><?php esc_html_e( 'Accessibility settings', 'plainly-accessible' ); ?></h1>
			<hr class="wp-header-end">
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<?php self::render_fields(); ?>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
