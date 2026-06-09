<?php
/**
 * Plugin Name:       Airy Frontend Forms
 * Description:       Create powerful frontend submission forms for ACF and SCF with full control over fields, taxonomies, and post types.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            NXlogy, AiryThemes
 * Author URI:        https://airyhosting.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       airy-frontend-forms
 * Domain Path:       /languages
 *
 * @package Airy_Frontend_Forms
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}
/**
 * Plugin Constants
 */
define( 'AFFCF_VERSION', '1.0.0' );
define( 'AFFCF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AFFCF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AFFCF_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'AFFCF_DB_VERSION', '1.0' );
define( 'AFFCF_MIN_WP_VERSION', '6.8' );
define( 'AFFCF_MIN_PHP_VERSION', '8.0' );
/**
 * Check WordPress and PHP version before activation
 */
function affcf_check_requirements() {
	global $wp_version;
	// Check WordPress version.
	if ( version_compare( $wp_version, AFFCF_MIN_WP_VERSION, '<' ) ) {
		deactivate_plugins( AFFCF_PLUGIN_BASENAME );
		wp_die(
			sprintf(
				/* translators: 1: Required WordPress version, 2: Current WordPress version */
				esc_html__( 'Airy Frontend Forms requires WordPress %1$s or higher. You are running WordPress %2$s.', 'airy-frontend-forms' ),
				esc_html( AFFCF_MIN_WP_VERSION ),
				esc_html( $wp_version )
			)
		);
	}
	// Check PHP version.
	if ( version_compare( PHP_VERSION, AFFCF_MIN_PHP_VERSION, '<' ) ) {
		deactivate_plugins( AFFCF_PLUGIN_BASENAME );
		wp_die(
			sprintf(
				/* translators: 1: Required PHP version, 2: Current PHP version */
				esc_html__( 'Airy Frontend Forms requires PHP %1$s or higher. You are running PHP %2$s.', 'airy-frontend-forms' ),
				esc_html( AFFCF_MIN_PHP_VERSION ),
				esc_html( PHP_VERSION )
			)
		);
	}
}
register_activation_hook( __FILE__, 'affcf_check_requirements' );
/**
 * Include the autoloader
 */
require_once AFFCF_PLUGIN_DIR . 'includes/core/class-affcf-autoloader.php';
/**
 * Register autoloader
 */
AFFCF_Autoloader::register();
/**
 * Activation hook
 */
register_activation_hook( __FILE__, array( 'AFFCF_Activator', 'activate' ) );
/**
 * Deactivation hook
 */
register_deactivation_hook( __FILE__, array( 'AFFCF_Deactivator', 'deactivate' ) );
/**
 * Initialize the plugin
 */
function affcf_init() {
	AFFCF_Loader::get_instance();
}
add_action( 'plugins_loaded', 'affcf_init' );
