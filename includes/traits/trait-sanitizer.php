<?php
/**
 * Sanitizer Trait File
 *
 * @package Airy_Frontend_Forms
 */

// If this file is called directly, abort.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * Data sanitization methods
 *
 * @package Airy_Frontend_Forms
 */

trait AFFCF_Sanitizer {
	/**
	 * Sanitize text field
	 *
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	protected function sanitize_text( $value ) {
		return sanitize_text_field( $value );
	}
	/**
	 * Sanitize textarea
	 *
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	protected function sanitize_textarea( $value ) {
		return sanitize_textarea_field( $value );
	}
	/**
	 * Sanitize email
	 *
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	protected function sanitize_email( $value ) {
		return sanitize_email( $value );
	}
	/**
	 * Sanitize URL
	 *
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	protected function sanitize_url( $value ) {
		return esc_url_raw( $value );
	}
	/**
	 * Sanitize HTML content
	 *
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	protected function sanitize_html( $value ) {
		return wp_kses_post( $value );
	}
	/**
	 * Sanitize integer
	 *
	 * @param mixed $value Value to sanitize.
	 * @return int Sanitized value.
	 */
	protected function sanitize_int( $value ) {
		return absint( $value );
	}
	/**
	 * Sanitize float
	 *
	 * @param mixed $value Value to sanitize.
	 * @return float Sanitized value.
	 */
	protected function sanitize_float( $value ) {
		return floatval( $value );
	}
	/**
	 * Sanitize array of text fields
	 *
	 * @param array $data Array to sanitize.
	 * @return array Sanitized array.
	 */
	protected function sanitize_array( $data ) {
		if ( ! is_array( $data ) ) {
			return array();
		}
		return array_map( 'sanitize_text_field', $data );
	}
	/**
	 * Sanitize boolean
	 *
	 * @param mixed $value Value to sanitize.
	 * @return bool Sanitized value.
	 */
	protected function sanitize_bool( $value ) {
		return (bool) $value;
	}
	/**
	 * Sanitize key
	 *
	 * @param mixed $value Value to sanitize.
	 * @return string Sanitized value.
	 */
	protected function sanitize_key( $value ) {
		return sanitize_key( $value );
	}
}
