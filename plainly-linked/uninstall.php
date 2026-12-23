<?php
/**
 * Clean up on uninstall: the table, the options and the scheduled checks.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Remove everything this plugin stored on the current site.
 */
function plainly_linked_uninstall_site() {
	global $wpdb;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'plainly_linked' ) );
	$wpdb->query(
		$wpdb->prepare(
			'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
			$wpdb->options,
			$wpdb->esc_like( 'plainly_linked_' ) . '%',
			$wpdb->esc_like( '_transient_plainly_linked_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_plainly_linked_' ) . '%'
		)
	);
	// phpcs:enable
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	wp_clear_scheduled_hook( 'plainly_linked_weekly' );
	wp_clear_scheduled_hook( 'plainly_linked_continue' );
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $plainly_linked_site ) {
		switch_to_blog( $plainly_linked_site );
		plainly_linked_uninstall_site();
		restore_current_blog();
	}
} else {
	plainly_linked_uninstall_site();
}
