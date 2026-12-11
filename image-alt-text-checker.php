<?php
/**
 * Plugin Name:       Image Alt Text Checker
 * Plugin URI:        https://github.com/marwan1496/image-alt-text-checker
 * Description:       Find images in your media library that are missing alt text and fix them in bulk.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Marwan Shokry
 * Author URI:        https://github.com/marwan1496
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       image-alt-text-checker
 *
 * @package Image_Alt_Text_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IATC_VERSION', '1.0.0' );
define( 'IATC_FILE', __FILE__ );
define( 'IATC_DIR', plugin_dir_path( __FILE__ ) );
define( 'IATC_URL', plugin_dir_url( __FILE__ ) );

require_once IATC_DIR . 'includes/class-iatc-scanner.php';
require_once IATC_DIR . 'includes/class-iatc-admin.php';

if ( is_admin() ) {
	add_action( 'plugins_loaded', array( new IATC_Admin(), 'init' ) );
}
