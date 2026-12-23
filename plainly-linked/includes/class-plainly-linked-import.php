<?php
/**
 * Brings settings over from Broken Link Checker.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads that plugin's exclusion list and dismissed links. Never changes them.
 */
class Plainly_Linked_Import {

	/**
	 * Is there anything to bring over?
	 *
	 * @return array{skip:string[],hidden:string[]}
	 */
	public static function found() {
		global $wpdb;
		$options = get_option( 'wsblc_options' );
		$options = is_string( $options ) ? json_decode( $options, true ) : $options;
		$skip    = is_array( $options ) && ! empty( $options['exclusion_list'] ) ? array_filter( array_map( 'strval', (array) $options['exclusion_list'] ) ) : array();
		$hidden  = array();
		$table   = $wpdb->prefix . 'blc_links';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Another plugin's table, read once when asked.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
			$hidden = $wpdb->get_col( $wpdb->prepare( 'SELECT url FROM %i WHERE dismissed = 1 OR false_positive = 1 LIMIT 2000', $table ) );
		}
		// phpcs:enable
		return array(
			'skip'   => array_values( $skip ),
			'hidden' => array_values( array_filter( $hidden ) ),
		);
	}

	/**
	 * Bring everything over.
	 *
	 * @return int How many things were added.
	 */
	public static function run() {
		$found = self::found();
		$lines = array_filter( array_map( 'trim', preg_split( '/\R/', (string) Plainly_Linked_Settings::get( 'skip' ) ) ) );
		$new   = array_diff( array_map( 'sanitize_text_field', $found['skip'] ), $lines );
		$added = count( $new );
		if ( $new ) {
			Plainly_Linked_Settings::update( array( 'skip' => implode( "\n", array_merge( $lines, $new ) ) ) );
		}
		$ignored = Plainly_Linked_Settings::ignored();
		foreach ( $found['hidden'] as $url ) {
			$url = Plainly_Linked_Sources::absolute( sanitize_url( $url ), home_url( '/' ) );
			if ( '' !== $url && ! isset( $ignored[ Plainly_Linked_Store::hash( $url ) ] ) ) {
				Plainly_Linked_Settings::set_ignored( $url, true );
				++$added;
			}
		}
		update_option( 'plainly_linked_imported', 1, false );
		return $added;
	}
}
