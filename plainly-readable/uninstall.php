<?php
/**
 * Clean up on uninstall.
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'plainly_readable_settings' );
delete_post_meta_by_key( '_plainly_readable_score' );
delete_post_meta_by_key( '_plainly_readable_grade' );
delete_post_meta_by_key( '_plainly_readable_summary' );
delete_metadata( 'user', 0, '_plainly_readable_upgrade_hidden', '', true );
