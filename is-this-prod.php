<?php
/**
 * Plugin Name:       Is This Prod?
 * Plugin URI:        https://github.com/web83info/is-this-prod
 * Description:       Displays the current WordPress environment (Local, Development, Staging, Production) on the login screen and in the admin bar.
 * Version:           1.0.0
 * Requires at least: 5.5
 * Requires PHP:      7.4
 * Author:            web83info
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       is-this-prod
 * Domain Path:       /languages
 *
 * @package IsThisProd
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IS_THIS_PROD_VERSION', '1.0.0' );
define( 'IS_THIS_PROD_FILE', __FILE__ );
define( 'IS_THIS_PROD_DIR', plugin_dir_path( __FILE__ ) );
define( 'IS_THIS_PROD_URL', plugin_dir_url( __FILE__ ) );

require_once IS_THIS_PROD_DIR . 'includes/class-environment.php';
require_once IS_THIS_PROD_DIR . 'includes/class-settings.php';
require_once IS_THIS_PROD_DIR . 'includes/class-import-export.php';
require_once IS_THIS_PROD_DIR . 'includes/class-admin-bar.php';
require_once IS_THIS_PROD_DIR . 'includes/class-login-screen.php';
require_once IS_THIS_PROD_DIR . 'includes/class-plugin.php';

/**
 * Initialize the plugin.
 *
 * @return void
 */
function is_this_prod_init(): void {
	\IsThisProd\Plugin::get_instance()->init();
}
add_action( 'plugins_loaded', 'is_this_prod_init' );
