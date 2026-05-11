<?php
/**
 * Login Armor
 *
 * @package     LoginArmor
 * @author      Fabrice Ducarme
 * @copyright   2025 Fabrice Ducarme
 * @license     GPLv2 or later
 *
 * @wordpress-plugin
 * Plugin Name: Login Armor
 * Plugin URI:  https://wpformation.com/login-armor
 * Description: Hide your login URL, block brute force attacks, harden WordPress, and monitor all admin activity.
 * Version:     2.1.13
 * Author:      Fabrice Ducarme
 * Author URI:  https://wpformation.com
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: login-armor
 * Domain Path: /languages
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Network:     true
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'LOGIN_ARMOR_VERSION', '2.1.13' );
define( 'LOGIN_ARMOR_FILE', __FILE__ );
define( 'LOGIN_ARMOR_DIR', plugin_dir_path( __FILE__ ) );
define( 'LOGIN_ARMOR_URL', plugin_dir_url( __FILE__ ) );
define( 'LOGIN_ARMOR_BASENAME', plugin_basename( __FILE__ ) );

// Load main class.
require_once LOGIN_ARMOR_DIR . 'includes/class-login-armor.php';

// Activation and deactivation hooks.
register_activation_hook( __FILE__, [ \LoginArmor\LoginArmor::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ \LoginArmor\LoginArmor::class, 'deactivate' ] );

// Initialize plugin after all plugins are loaded.
add_action( 'plugins_loaded', static function (): void {
	\LoginArmor\LoginArmor::get_instance();
} );
