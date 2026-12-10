<?php
/**
 * Shared helper functions.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns plugin settings with defaults applied.
 *
 * @return array<string,int>
 */
function librizent_get_settings() {
	$defaults = array(
		'large_image_threshold'  => 2000,
		'large_file_threshold_mb' => 2,
		'items_per_page'         => 20,
	);
	$saved    = get_option( 'librizent_settings', array() );

	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return wp_parse_args( $saved, $defaults );
}

/**
 * Saves an option while ensuring it is not autoloaded when first created.
 *
 * @param string $name  Option name.
 * @param mixed  $value Option value.
 * @return bool
 */
function librizent_update_nonautoload_option( $name, $value ) {
	if ( false === get_option( $name, false ) ) {
		return add_option( $name, $value, '', false );
	}

	return update_option( $name, $value, false );
}

/**
 * Gets the most recent completed scan result.
 *
 * @return array<string,mixed>
 */
function librizent_get_scan_results() {
	$results = get_option( 'librizent_scan_results', array() );
	return is_array( $results ) ? $results : array();
}

/**
 * Gets compact summaries of recently completed scans.
 *
 * @return array<int,array<string,mixed>>
 */
function librizent_get_scan_history() {
	$history = get_option( 'librizent_scan_history', array() );
	return is_array( $history ) ? array_values( $history ) : array();
}

/**
 * Formats bytes for display.
 *
 * @param int|float $bytes Bytes.
 * @return string
 */
function librizent_format_bytes( $bytes ) {
	$bytes = absint( $bytes );
	if ( 0 === $bytes ) {
		return __( 'Unknown', 'librizent-media-library-health' );
	}

	return size_format( $bytes, 2 );
}

/**
 * Returns the plugin capability used for audit pages and scan actions.
 *
 * Administrators are the safe default because a complete Media Library scan can
 * reveal usage relationships across content that lower-privileged users may not
 * otherwise be able to inspect. Developers can change this with the filter.
 *
 * @return string
 */
function librizent_audit_capability() {
	/**
	 * Filters the capability required to access Librizent audit screens.
	 *
	 * @param string $capability Capability name.
	 */
	return (string) apply_filters( 'librizent_audit_capability', 'manage_options' );
}

/**
 * Returns a URL to a Librizent admin page.
 *
 * @param string              $page Page slug.
 * @param array<string,mixed> $args Optional query arguments.
 * @return string
 */
function librizent_admin_url( $page, $args = array() ) {
	$url = add_query_arg( 'page', sanitize_key( $page ), admin_url( 'admin.php' ) );

	if ( $args ) {
		$url = add_query_arg( $args, $url );
	}

	return $url;
}
