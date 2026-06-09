<?php
/**
 * PSR-4 Autoloader
 *
 * @package Airy_Frontend_Forms
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PSR-4 Autoloader
 *
 * @package Airy_Frontend_Forms
 */
class AFFCF_Autoloader {

	/**
	 * Class map for faster loading
	 *
	 * @var array.
	 */
	private static $class_map = array();

	/**
	 * Register autoloader
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload classes
	 *
	 * @param string $classname Class name.
	 */
	public static function autoload( $classname ) {
		// Only autoload our classes.
		if ( strpos( $classname, 'AFFCF_' ) !== 0 ) {
			return;
		}

		// Check class map first.
		if ( isset( self::$class_map[ $classname ] ) ) {
			require_once self::$class_map[ $classname ];
			return;
		}

		// Convert class name to file path.
		$filename = str_replace( 'AFFCF_', '', $classname );
		$filename = str_replace( '_', '-', strtolower( $filename ) );

		// Define subdirectories to search.
		$subdirs = array(
			'core',
			'admin',
			'admin/forms',
			'frontend',
			'frontend/fields',
			'frontend/validators',
			'email',
			'security',
			'database',
			'database/models',
			'database/repositories',
			'compatibility',
			'helpers',
		);

		// Try to find the file.
		foreach ( $subdirs as $subdir ) {
			$file_path = AFFCF_PLUGIN_DIR . 'includes/' . $subdir . '/class-affcf-' . $filename . '.php';

			if ( file_exists( $file_path ) ) {
				require_once $file_path;
				self::$class_map[ $classname ] = $file_path; // Cache for future use.
				return;
			}
		}

		// Try interfaces.
		$interface_file = AFFCF_PLUGIN_DIR . 'includes/interfaces/interface-' . $filename . '.php';
		if ( file_exists( $interface_file ) ) {
			require_once $interface_file;
			return;
		}

		// Try traits.
		$trait_file = AFFCF_PLUGIN_DIR . 'includes/traits/trait-' . $filename . '.php';
		if ( file_exists( $trait_file ) ) {
			require_once $trait_file;
			return;
		}
	}
}
