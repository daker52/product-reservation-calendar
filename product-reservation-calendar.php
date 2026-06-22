<?php
/**
 * Plugin Name:       Embed Reservation Calendar Pro
 * Plugin URI:        https://kkcode.cz
 * Description:       Univerzální rezervační systém pro WordPress a WooCommerce. Vložte shortcode [prc_calendar] na stránku produktu – kalendář se automaticky vytvoří a přiřadí. Bez platební brány, s e-mailovými notifikacemi a volitelnou synchronizací Google Kalendáře.
 * Version:           1.4.2
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Ondřej Hak | KKCODE.CZ
 * Author URI:        https://kkcode.cz
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       product-reservation-calendar
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PRC_VERSION', '1.4.2' );
define( 'PRC_PLUGIN_FILE', __FILE__ );
define( 'PRC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PRC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PRC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once PRC_PLUGIN_DIR . 'includes/class-prc-database.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-calendar.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-booking.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-google-calendar.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-shortcode.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-ajax.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-admin.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-welcome.php';
require_once PRC_PLUGIN_DIR . 'includes/class-prc-plugin.php';

register_activation_hook( __FILE__, array( 'PRC_Database', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PRC_Database', 'deactivate' ) );

PRC_Plugin::instance();
