<?php
/**
 * Plugin Name:       Plainly Accessible – Accessibility Checker
 * Plugin URI:        https://plainlyplugins.com/accessible/
 * Description:       Scan your pages for accessibility problems and get plain-English explanations of how to fix them.
 * Version:           1.2.6
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Plainly Plugins
 * Author URI:        https://plainlyplugins.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       plainly-accessible
 *
 * @package PlainlyAccessible
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PLAINLY_A11Y_VERSION', '1.2.6' );
define( 'PLAINLY_A11Y_PRO_URL', 'https://plainlyplugins.com/pricing/' );
define( 'PLAINLY_A11Y_FILE', __FILE__ );
define( 'PLAINLY_A11Y_DIR', plugin_dir_path( __FILE__ ) );
define( 'PLAINLY_A11Y_URL', plugin_dir_url( __FILE__ ) );

/*
 * Base URL of our own fix-guide library. Leave empty until the guides site
 * is live; each result then links to the scanning engine's own help page.
 */
if ( ! defined( 'PLAINLY_A11Y_GUIDE_BASE' ) ) {
	define( 'PLAINLY_A11Y_GUIDE_BASE', 'https://plainlyplugins.com/fix/' );
}

require_once PLAINLY_A11Y_DIR . 'includes/plain-english.php';
require_once PLAINLY_A11Y_DIR . 'includes/class-plainly-a11y-admin.php';
require_once PLAINLY_A11Y_DIR . 'includes/class-plainly-a11y-review.php';

add_action( 'plugins_loaded', array( 'Plainly_A11y_Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'Plainly_A11y_Review', 'init' ) );
