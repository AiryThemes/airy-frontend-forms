<?php
/**
 * Check for ACF/SCF plugins
 *
 * @package Airy_Frontend_Forms
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin Checker Class
 */
class AFFCF_Plugin_Checker {
	use AFFCF_Singleton;

	/**
	 * Initialize
	 */
	protected function init() {
		add_action( 'admin_notices', array( $this, 'show_dependency_notice' ) );
	}

	/**
	 * Check if ACF is active
	 * Note: Returns false if SCF is active, since SCF takes priority
	 *
	 * @return bool.
	 */
	public static function is_acf_active() {
		// If SCF is active, don't treat it as ACF even if ACF compatibility exists.
		if ( self::is_scf_active() ) {
			return false;
		}

		return class_exists( 'ACF' ) || function_exists( 'acf' ) || class_exists( 'acf' );
	}

	/**
	 * Check if SCF is active
	 *
	 * @return bool.
	 */
	public static function is_scf_active() {
		return class_exists( 'Smart_Custom_Fields' );
	}

	/**
	 * Check if at least one field plugin is active
	 *
	 * @return bool.
	 */
	public static function has_field_plugin() {
		return self::is_scf_active() || self::is_acf_active();
	}

	/**
	 * Get active field plugin
	 * Priority: SCF first (more specific), then ACF
	 *
	 * @return string|null 'acf', 'scf', or null.
	 */
	public static function get_active_plugin() {
		// Check SCF FIRST - it's more specific.
		if ( self::is_scf_active() ) {
			return 'scf';
		}
		// Then check ACF.
		if ( self::is_acf_active() ) {
			return 'acf';
		}
		return null;
	}

	/**
	 * Show admin notice if no field plugin is active
	 */
	public function show_dependency_notice() {
		if ( ! self::has_field_plugin() && current_user_can( 'manage_options' ) ) {
			?>
			<div class="notice notice-warning is-dismissible">
				<p>
					<strong><?php esc_html_e( 'Airy Frontend Forms:', 'airy-frontend-forms' ); ?></strong>
					<?php esc_html_e( 'This plugin requires either Advanced Custom Fields (ACF) or Secure Custom Fields (SCF) to be installed and activated.', 'airy-frontend-forms' ); ?>
				</p>
			</div>
			<?php
		}
	}
}
