<?php
/**
 * Plugin Name:       Plainly Linked – Broken Link Checker
 * Description:       Finds broken links and missing images, explains each one in plain English, and helps you fix it. No account, no link limits.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            kzwiep
 * Author URI:        https://profiles.wordpress.org/kzwiep/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plainly-linked
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLAINLY_LINKED_VERSION', '1.0.0' );
// Version of the hooks add-ons (such as Pro) rely on.
define( 'PLAINLY_LINKED_API', 1 );
define( 'PLAINLY_LINKED_DB', '1' );
define( 'PLAINLY_LINKED_FILE', __FILE__ );
define( 'PLAINLY_LINKED_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLAINLY_LINKED_URL', plugin_dir_url( __FILE__ ) );

require_once PLAINLY_LINKED_DIR . 'includes/plain-english.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-settings.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-store.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-html.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-sources.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-checker.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-scan.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-fixer.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-import.php';
require_once PLAINLY_LINKED_DIR . 'includes/class-plainly-linked-admin.php';

/**
 * Boot the plugin.
 */
function plainly_linked_init() {
	Plainly_Linked_Store::maybe_install();
	Plainly_Linked_Scan::init();
	Plainly_Linked_Settings::init();
	Plainly_Linked_Admin::init();

	/**
	 * Fires after Plainly Linked has loaded. Add-ons (such as Pro) hook in here.
	 */
	do_action( 'plainly_linked_loaded' );
}
add_action( 'plugins_loaded', 'plainly_linked_init' );

register_deactivation_hook( __FILE__, array( 'Plainly_Linked_Scan', 'clear_events' ) );
