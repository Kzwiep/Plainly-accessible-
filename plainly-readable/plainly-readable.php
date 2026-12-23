<?php
/**
 * Plugin Name:       Plainly Readable – Readability Checker
 * Plugin URI:        https://plainlyplugins.com/readable/
 * Description:       Plain-language checks in the block editor: reading level, long sentences, passive voice and wordy phrases, with one-click swaps and a plain-language summary for harder pages.
 * Version:           1.1.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Plainly Plugins
 * Author URI:        https://plainlyplugins.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plainly-readable
 *
 * @package PlainlyReadable
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLAINLY_READABLE_VERSION', '1.1.1' );
// Version of the hooks add-ons (such as Pro) rely on.
define( 'PLAINLY_READABLE_API', 4 );
define( 'PLAINLY_READABLE_PRO_URL', 'https://plainlyplugins.com/pricing/#readable-pro' );
define( 'PLAINLY_READABLE_TRIAL_URL', 'https://checkout.freemius.com/product/49168/plan/86888/?trial=true' );
define( 'PLAINLY_READABLE_FILE', __FILE__ );
define( 'PLAINLY_READABLE_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLAINLY_READABLE_URL', plugin_dir_url( __FILE__ ) );

require_once PLAINLY_READABLE_DIR . 'includes/class-plainly-readable-analyzer.php';
require_once PLAINLY_READABLE_DIR . 'includes/class-plainly-readable-settings.php';
require_once PLAINLY_READABLE_DIR . 'includes/class-plainly-readable-editor.php';
require_once PLAINLY_READABLE_DIR . 'includes/class-plainly-readable-columns.php';
require_once PLAINLY_READABLE_DIR . 'includes/class-plainly-readable-summary.php';
require_once PLAINLY_READABLE_DIR . 'includes/class-plainly-readable-upgrade.php';

/**
 * Boot the plugin.
 */
function plainly_readable_init() {
	Plainly_Readable_Settings::init();
	Plainly_Readable_Editor::init();
	Plainly_Readable_Columns::init();
	Plainly_Readable_Summary::init();
	Plainly_Readable_Upgrade::init();

	/**
	 * Fires after Plainly Readable has loaded. Add-ons (such as Pro) hook in here.
	 */
	do_action( 'plainly_readable_loaded' );
}
add_action( 'plugins_loaded', 'plainly_readable_init' );

/**
 * Add a Settings link on the Plugins screen.
 *
 * @param array $links Existing links.
 * @return array
 */
function plainly_readable_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=plainly-readable' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'plainly-readable' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'plainly_readable_action_links' );
