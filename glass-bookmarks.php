<?php
/**
 * Plugin Name:       Glass Bookmarks
 * Plugin URI:        https://www.facebook.com/share/1CJkZsQtna/
 * Description:       Keep a link collection in WordPress. Import and export browser bookmark files, tag links, and show them on any page with a shortcode. Created by Dulal Das.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Dulal Das
 * Author URI:        https://www.facebook.com/share/1CJkZsQtna/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       glass-bookmarks
 *
 * @package GlassBookmarks
 */

defined( 'ABSPATH' ) || exit;

define( 'GBM_VERSION', '1.0.0' );
define( 'GBM_DIR', plugin_dir_path( __FILE__ ) );
define( 'GBM_URL', plugin_dir_url( __FILE__ ) );

require_once GBM_DIR . 'includes/class-gbm-core.php';
require_once GBM_DIR . 'includes/class-gbm-netscape.php';
require_once GBM_DIR . 'includes/class-gbm-admin.php';
require_once GBM_DIR . 'includes/class-gbm-front.php';

add_action( 'init', array( 'GBM_Core', 'register' ) );
add_action( 'plugins_loaded', function () {
	GBM_Admin::init();
	GBM_Front::init();
} );
register_activation_hook( __FILE__, function () {
	GBM_Core::register();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
