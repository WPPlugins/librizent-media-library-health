<?php
/**
 * Uninstall cleanup for Librizent.
 *
 * @package Librizent
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'librizent_settings' );
delete_option( 'librizent_scan_state' );
delete_option( 'librizent_scan_results' );
delete_option( 'librizent_scan_history' );
