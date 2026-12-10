<?php
/**
 * Settings API integration.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages plugin settings.
 */
class Librizent_Settings {

	/**
	 * Registers hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Registers the plugin setting and fields.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'librizent_settings_group',
			'librizent_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(
					'large_image_threshold'  => 2000,
					'large_file_threshold_mb' => 2,
					'items_per_page'         => 20,
				),
			)
		);

		add_settings_section(
			'librizent_scan_settings',
			'',
			array( $this, 'render_section' ),
			'librizent-settings'
		);

		add_settings_field(
			'librizent_large_image_threshold',
			__( 'Large image threshold', 'librizent-media-library-health' ),
			array( $this, 'render_threshold_field' ),
			'librizent-settings',
			'librizent_scan_settings'
		);

		add_settings_field(
			'librizent_large_file_threshold_mb',
			__( 'Heavy image file-size threshold', 'librizent-media-library-health' ),
			array( $this, 'render_file_size_threshold_field' ),
			'librizent-settings',
			'librizent_scan_settings'
		);

		add_settings_field(
			'librizent_items_per_page',
			__( 'Items per page', 'librizent-media-library-health' ),
			array( $this, 'render_items_field' ),
			'librizent-settings',
			'librizent_scan_settings'
		);
	}

	/**
	 * Sanitizes settings.
	 *
	 * @param mixed $input Raw settings.
	 * @return array<string,int>
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		$threshold = absint( isset( $input['large_image_threshold'] ) ? $input['large_image_threshold'] : 2000 );
		$threshold = max( 500, min( 10000, $threshold ) );

		$file_threshold = absint( isset( $input['large_file_threshold_mb'] ) ? $input['large_file_threshold_mb'] : 2 );
		$file_threshold = max( 1, min( 100, $file_threshold ) );

		$allowed_items = array( 20, 50, 100 );
		$items         = absint( isset( $input['items_per_page'] ) ? $input['items_per_page'] : 20 );
		if ( ! in_array( $items, $allowed_items, true ) ) {
			$items = 20;
		}

		return array(
			'large_image_threshold'  => $threshold,
			'large_file_threshold_mb' => $file_threshold,
			'items_per_page'         => $items,
		);
	}

	/**
	 * Renders settings section help.
	 *
	 * @return void
	 */
	public function render_section() {
		echo '<p>' . esc_html__( 'Scans run only when you request them. Changing the threshold does not modify media files; run a new scan to refresh results.', 'librizent-media-library-health' ) . '</p>';
	}

	/**
	 * Renders threshold field.
	 *
	 * @return void
	 */
	public function render_threshold_field() {
		$settings = librizent_get_settings();
		?>
		<input type="number" min="500" max="10000" step="50" name="librizent_settings[large_image_threshold]" value="<?php echo esc_attr( $settings['large_image_threshold'] ); ?>" class="small-text" />
		<span><?php esc_html_e( 'px (width or height)', 'librizent-media-library-health' ); ?></span>
		<p class="description"><?php esc_html_e( 'Images larger than this width or height are flagged for review. Librizent does not compress or replace them.', 'librizent-media-library-health' ); ?></p>
		<?php
	}

	/**
	 * Renders the heavy image file-size threshold field.
	 *
	 * @return void
	 */
	public function render_file_size_threshold_field() {
		$settings = librizent_get_settings();
		?>
		<input type="number" min="1" max="100" step="1" name="librizent_settings[large_file_threshold_mb]" value="<?php echo esc_attr( $settings['large_file_threshold_mb'] ); ?>" class="small-text" />
		<span><?php esc_html_e( 'MB per image', 'librizent-media-library-health' ); ?></span>
		<p class="description"><?php esc_html_e( 'Readable local image files larger than this size are flagged for review. Librizent does not compress, resize, or replace them.', 'librizent-media-library-health' ); ?></p>
		<?php
	}

	/**
	 * Renders per-page field.
	 *
	 * @return void
	 */
	public function render_items_field() {
		$settings = librizent_get_settings();
		?>
		<select name="librizent_settings[items_per_page]">
			<?php foreach ( array( 20, 50, 100 ) as $count ) : ?>
				<option value="<?php echo esc_attr( $count ); ?>" <?php selected( absint( $settings['items_per_page'] ), $count ); ?>><?php echo esc_html( $count ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}
}
