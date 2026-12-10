<?php
/**
 * Core plugin bootstrap.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates plugin components.
 */
final class Librizent {

	/**
	 * Singleton instance.
	 *
	 * @var Librizent|null
	 */
	private static $instance = null;

	/**
	 * Returns singleton instance.
	 *
	 * @return Librizent
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Activation defaults.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( 'librizent_settings', false ) ) {
			add_option(
				'librizent_settings',
				array(
					'large_image_threshold'  => 2000,
					'large_file_threshold_mb' => 2,
					'items_per_page'         => 20,
				),
				'',
				false
			);
		}
	}

	/**
	 * Registers all runtime hooks.
	 *
	 * @return void
	 */
	public function run() {
		$analyzer     = new Librizent_Media_Analyzer();
		$health_score = new Librizent_Health_Score();
		$scanner      = new Librizent_Scanner( $analyzer, $health_score );
		$settings     = new Librizent_Settings();
		$admin        = new Librizent_Admin( $analyzer, $health_score );

		$scanner->register_hooks();
		$settings->register_hooks();
		$admin->register_hooks();
	}

	/**
	 * Prevent direct construction.
	 */
	private function __construct() {}
}
