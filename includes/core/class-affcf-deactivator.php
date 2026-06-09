<?php
/**
 * Plugin Deactivation Handler
 *
 * @package Airy_Frontend_Forms
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin deactivation handler
 *
 * @package Airy_Frontend_Forms
 */
class AFFCF_Deactivator {

	/**
	 * Deactivate plugin
	 */
	public static function deactivate() {
		// Flush rewrite rules.
		flush_rewrite_rules();

		// Clean up transients.
		self::cleanup_transients();

		// Set deactivation timestamp.
		update_option( 'affcf_deactivated_at', current_time( 'mysql' ) );
	}

	/**
	 * Cleanup transients
	 */
	private static function cleanup_transients() {
		global $wpdb;

		// Delete all plugin transients.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk cleanup of plugin transients on deactivation
		$wpdb->query(
			"DELETE FROM {$wpdb->options} 
			 WHERE option_name LIKE '_transient_affcf_%' 
			 OR option_name LIKE '_transient_timeout_affcf_%'"
		);
	}
}
