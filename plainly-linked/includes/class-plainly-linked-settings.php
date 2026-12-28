<?php
/**
 * Settings: what to check, how often, and who to tell.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and saves the plugin's settings and the list of hidden links.
 */
class Plainly_Linked_Settings {

	const OPTION  = 'plainly_linked_settings';
	const IGNORED = 'plainly_linked_ignored';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_plainly_linked_save', array( __CLASS__, 'handle_save' ) );
	}

	/**
	 * Every setting with its starting value.
	 *
	 * Anything that makes the site visit links by itself ("weekly" and
	 * "new_links") starts turned off. Only the owner can turn it on.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'types'     => array_keys( self::content_types() ),
			'drafts'    => 0,
			'comments'  => 1,
			'images'    => 1,
			'external'  => 1,
			'skip'      => '',
			'speed'     => 'normal',
			'weekly'    => 0,
			'new_links' => 0,
			'notify'    => 0,
			'email'     => get_option( 'admin_email' ),
		);
	}

	/**
	 * All settings, or one of them.
	 *
	 * @param string $key Optional setting name.
	 * @return mixed
	 */
	public static function get( $key = '' ) {
		$saved = get_option( self::OPTION, array() );
		$all   = array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
		if ( '' === $key ) {
			return $all;
		}
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Save some settings and keep the rest. Starts or cancels automatic checks to match.
	 *
	 * @param array $new Clean values.
	 */
	public static function update( $new ) {
		update_option( self::OPTION, array_merge( self::get(), $new ), false );
		Plainly_Linked_Scan::sync_automatic();
	}

	/**
	 * Public content types the owner can choose from.
	 *
	 * @return array Name => label.
	 */
	public static function content_types() {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' !== $type->name ) {
				$types[ $type->name ] = $type->labels->name;
			}
		}
		return $types;
	}

	/**
	 * Is this address on the owner's "don't check" list?
	 *
	 * @param string $url Full address.
	 * @return bool
	 */
	public static function is_skipped( $url ) {
		foreach ( preg_split( '/\R/', (string) self::get( 'skip' ) ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$pattern = str_replace( '\*', '.*', preg_quote( $line, '~' ) );
			if ( preg_match( '~' . $pattern . '~i', $url ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Links the owner has marked as fine.
	 *
	 * @return array Hash => address.
	 */
	public static function ignored() {
		$list = get_option( self::IGNORED, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Hide a link, or bring it back.
	 *
	 * @param string $url    Full address.
	 * @param bool   $ignore Hide it?
	 */
	public static function set_ignored( $url, $ignore ) {
		$list = self::ignored();
		$hash = Plainly_Linked_Store::hash( $url );
		if ( $ignore ) {
			$list[ $hash ] = $url;
		} else {
			unset( $list[ $hash ] );
		}
		update_option( self::IGNORED, $list, false );
		Plainly_Linked_Store::update_by_hash( $hash, array( 'ignored' => $ignore ? 1 : 0 ) );
	}

	/**
	 * Save the settings form.
	 */
	public static function handle_save() {
		if ( ! current_user_can( Plainly_Linked_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'You don’t have permission to change these settings.', 'plainly-linked' ) );
		}
		check_admin_referer( 'plainly_linked_save' );

		$types = isset( $_POST['types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['types'] ) ) : array();
		$speed = isset( $_POST['speed'] ) ? sanitize_key( $_POST['speed'] ) : 'normal';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$note  = 'saved';
		$new   = array(
			'types'     => array_values( array_intersect( $types, array_keys( self::content_types() ) ) ),
			'drafts'    => isset( $_POST['drafts'] ) ? 1 : 0,
			'comments'  => isset( $_POST['comments'] ) ? 1 : 0,
			'images'    => isset( $_POST['images'] ) ? 1 : 0,
			'external'  => isset( $_POST['external'] ) ? 1 : 0,
			'skip'      => isset( $_POST['skip'] ) ? sanitize_textarea_field( wp_unslash( $_POST['skip'] ) ) : '',
			'speed'     => in_array( $speed, array( 'gentle', 'normal' ), true ) ? $speed : 'normal',
			'weekly'    => isset( $_POST['weekly'] ) ? 1 : 0,
			'new_links' => isset( $_POST['new_links'] ) ? 1 : 0,
			'notify'    => isset( $_POST['notify'] ) ? 1 : 0,
		);
		if ( is_email( $email ) ) {
			$new['email'] = $email;
		} elseif ( $new['notify'] ) {
			$note = 'bademail';
		}
		/**
		 * Fires before the settings are saved, once the form has been checked.
		 * Add-ons can save their own fields here.
		 */
		do_action( 'plainly_linked_save_settings' );
		self::update( $new );

		wp_safe_redirect( add_query_arg( 'note', $note, Plainly_Linked_Admin::url( 'settings' ) ) );
		exit;
	}
}
