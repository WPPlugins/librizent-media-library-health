<?php
/**
 * Plugin Name:       Librizent – Media Library Audit & Missing Alt Text Finder
 * Description:       Find and understand hidden problems in your WordPress Media Library.
 * Version:           1.0.2
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Muhammad Mujahid Sarfraz
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       librizent-media-library-health
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LIBRIZENT_VERSION', '1.0.2' );
define( 'LIBRIZENT_FILE', __FILE__ );
define( 'LIBRIZENT_PATH', plugin_dir_path( __FILE__ ) );
define( 'LIBRIZENT_URL', plugin_dir_url( __FILE__ ) );

require_once LIBRIZENT_PATH . 'includes/helpers.php';
require_once LIBRIZENT_PATH . 'includes/class-librizent-health-score.php';
require_once LIBRIZENT_PATH . 'includes/class-librizent-media-analyzer.php';
require_once LIBRIZENT_PATH . 'includes/class-librizent-scanner.php';
require_once LIBRIZENT_PATH . 'includes/class-librizent-settings.php';
require_once LIBRIZENT_PATH . 'includes/class-librizent-admin.php';
require_once LIBRIZENT_PATH . 'includes/class-librizent.php';

register_activation_hook( __FILE__, array( 'Librizent', 'activate' ) );

/**
 * Boots the plugin.
 *
 * @return void
 */
function librizent_run() {
	Librizent::instance()->run();
}
add_action( 'plugins_loaded', 'librizent_run' );
