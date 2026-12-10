<?php
/**
 * Media analysis routines.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Analyzes individual media attachments.
 */
class Librizent_Media_Analyzer {

	/**
	 * Analyzes an attachment for scan issues.
	 *
	 * @param int                 $attachment_id Attachment ID.
	 * @param array<string,mixed> $settings      Plugin settings.
	 * @param bool|null           $usage_found   Optional pre-indexed usage signal. Null performs a focused lookup.
	 * @return array<string,mixed>|WP_Error
	 */
	public function analyze( $attachment_id, $settings, $usage_found = null ) {
		$attachment_id = absint( $attachment_id );
		$post          = get_post( $attachment_id );

		if ( ! $post || 'attachment' !== $post->post_type ) {
			return new WP_Error( 'librizent_invalid_attachment', __( 'The attachment could not be loaded.', 'librizent-media-library-health' ) );
		}

		$mime_type = (string) get_post_mime_type( $attachment_id );
		$is_image  = wp_attachment_is_image( $attachment_id );
		$file      = get_attached_file( $attachment_id );
		$metadata  = wp_get_attachment_metadata( $attachment_id );
		$metadata  = is_array( $metadata ) ? $metadata : array();
		$filename  = $file ? wp_basename( $file ) : wp_basename( (string) get_attached_file( $attachment_id, true ) );

		if ( '' === $filename ) {
			$filename = sanitize_file_name( get_the_title( $attachment_id ) );
		}

		$result = array(
			'id'                  => $attachment_id,
			'mime_type'           => $mime_type,
			'kind'                => $this->get_media_kind( $mime_type ),
			'is_image'            => $is_image,
			'missing_alt'         => false,
			'oversized'           => false,
			'large_file_size'     => false,
			'missing_dimensions'  => false,
			'poor_filename'       => false,
			'possibly_unused'     => false,
			'duplicate_signature' => '',
			'inaccessible_file'   => false,
		);

		if ( $is_image ) {
			$result['missing_alt']        = '' === trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
			$result['poor_filename']      = $this->is_potentially_poor_filename( $filename );
			$dimensions                   = $this->get_dimensions_status( $file, $metadata );
			$result['missing_dimensions'] = ! empty( $dimensions['has_issue'] );
			$width                        = absint( isset( $dimensions['width'] ) ? $dimensions['width'] : 0 );
			$height                       = absint( isset( $dimensions['height'] ) ? $dimensions['height'] : 0 );
			$threshold                    = max( 500, absint( isset( $settings['large_image_threshold'] ) ? $settings['large_image_threshold'] : 2000 ) );
			$result['oversized']          = $width > $threshold || $height > $threshold;
		}

		if ( null === $usage_found ) {
			$usage                     = $this->get_usage_overview( $attachment_id );
			$result['possibly_unused'] = empty( $usage['confirmed'] ) && empty( $usage['possible'] );
		} else {
			$has_attachment_parent     = $post->post_parent > 0;
			$result['possibly_unused'] = ! $has_attachment_parent && ! $usage_found;
		}

		$file_size = 0;
		if ( $file && is_file( $file ) && is_readable( $file ) ) {
			$file_size = wp_filesize( $file );
			$file_size = false === $file_size ? 0 : absint( $file_size );
		} else {
			$result['inaccessible_file'] = true;
		}

		if ( $is_image && $file_size > 0 ) {
			$file_threshold_mb          = max( 1, absint( isset( $settings['large_file_threshold_mb'] ) ? $settings['large_file_threshold_mb'] : 2 ) );
			$result['large_file_size'] = $file_size > ( $file_threshold_mb * MB_IN_BYTES );
		}

		$result['duplicate_signature'] = $this->get_duplicate_signature( $file, $file_size, $mime_type, $metadata, $filename );

		return $result;
	}

	/**
	 * Returns a broad attachment kind.
	 *
	 * @param string $mime_type MIME type.
	 * @return string
	 */
	private function get_media_kind( $mime_type ) {
		if ( 0 === strpos( $mime_type, 'image/' ) ) {
			return 'image';
		}
		if ( 0 === strpos( $mime_type, 'video/' ) ) {
			return 'video';
		}
		if ( 0 === strpos( $mime_type, 'audio/' ) ) {
			return 'audio';
		}

		return 'document';
	}

	/**
	 * Detects filenames that look camera/app-generated rather than descriptive.
	 *
	 * @param string $filename Filename.
	 * @return bool
	 */
	public function is_potentially_poor_filename( $filename ) {
		$name = strtolower( (string) pathinfo( $filename, PATHINFO_FILENAME ) );
		$name = rawurldecode( $name );

		$patterns = array(
			'/^(img|dsc|dscn|image)[-_ ]?\d{2,}$/i',
			'/^screenshot[-_ ]?\d+/i',
			'/^whatsapp[-_ ]?image/i',
			'/^pxl[-_ ]?\d+/i',
			'/^photo[-_ ]?\d{2,}$/i',
			'/^untitled[-_ ]?\d*/i',
		);

		foreach ( $patterns as $pattern ) {
			if ( preg_match( $pattern, $name ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Returns dimensions and whether attachment metadata is incomplete.
	 *
	 * @param string|false        $file     Local file path.
	 * @param array<string,mixed> $metadata Attachment metadata.
	 * @return array<string,mixed>
	 */
	public function get_dimensions_status( $file, $metadata ) {
		$meta_width  = absint( isset( $metadata['width'] ) ? $metadata['width'] : 0 );
		$meta_height = absint( isset( $metadata['height'] ) ? $metadata['height'] : 0 );

		if ( $meta_width > 0 && $meta_height > 0 ) {
			return array(
				'has_issue' => false,
				'width'     => $meta_width,
				'height'    => $meta_height,
				'status'    => __( 'Dimensions available', 'librizent-media-library-health' ),
			);
		}

		$file_width  = 0;
		$file_height = 0;
		if ( $file && is_readable( $file ) ) {
			$image_size = wp_getimagesize( $file );
			if ( is_array( $image_size ) ) {
				$file_width  = absint( isset( $image_size[0] ) ? $image_size[0] : 0 );
				$file_height = absint( isset( $image_size[1] ) ? $image_size[1] : 0 );
			}
		}

		if ( $file_width > 0 && $file_height > 0 ) {
			return array(
				'has_issue' => true,
				'width'     => $file_width,
				'height'    => $file_height,
				'status'    => __( 'Attachment metadata is missing dimensions; file dimensions were detected.', 'librizent-media-library-health' ),
			);
		}

		return array(
			'has_issue' => true,
			'width'     => 0,
			'height'    => 0,
			'status'    => __( 'Dimensions could not be determined.', 'librizent-media-library-health' ),
		);
	}

	/**
	 * Builds a duplicate signature. Hashing is limited to reasonably sized local
	 * files so scans do not become uncontrolled I/O operations.
	 *
	 * @param string|false        $file      Local file path.
	 * @param int                 $file_size File size.
	 * @param string              $mime_type MIME type.
	 * @param array<string,mixed> $metadata  Attachment metadata.
	 * @param string              $filename  Filename.
	 * @return string
	 */
	private function get_duplicate_signature( $file, $file_size, $mime_type, $metadata, $filename ) {
		if ( $file_size <= 0 ) {
			return '';
		}

		/**
		 * Filters the largest file Librizent will hash during duplicate analysis.
		 *
		 * @param int $max_bytes Maximum bytes. Default 20 MB.
		 */
		$max_hash_bytes = absint( apply_filters( 'librizent_hash_max_bytes', 20 * MB_IN_BYTES ) );

		if ( $file && is_readable( $file ) && $file_size <= $max_hash_bytes ) {
			$hash = hash_file( 'sha256', $file );
			if ( is_string( $hash ) && '' !== $hash ) {
				return 'hash:' . $hash;
			}
		}

		$width  = absint( isset( $metadata['width'] ) ? $metadata['width'] : 0 );
		$height = absint( isset( $metadata['height'] ) ? $metadata['height'] : 0 );
		$name   = strtolower( (string) pathinfo( $filename, PATHINFO_FILENAME ) );

		return 'meta:' . hash( 'sha256', implode( '|', array( $file_size, $mime_type, $width, $height, $name ) ) );
	}

	/**
	 * Returns confirmed and possible WordPress-native usage signals.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public function get_usage_overview( $attachment_id ) {
		global $wpdb;

		$attachment_id = absint( $attachment_id );
		$attachment    = get_post( $attachment_id );
		$usage         = array(
			'confirmed' => array(),
			'possible'  => array(),
		);

		if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
			return $usage;
		}

		if ( $attachment->post_parent > 0 ) {
			$parent = get_post( $attachment->post_parent );
			if ( $parent ) {
				$usage['confirmed'][] = array(
					'type'    => 'attachment_relationship',
					'post_id' => absint( $parent->ID ),
					'label'   => sprintf(
						/* translators: %s: post title. */
						__( 'Attached to: %s', 'librizent-media-library-health' ),
						get_the_title( $parent )
					),
				);
			}
		}

		$featured_query = new WP_Query(
			array(
				'post_type'              => 'any',
				'post_status'            => 'any',
				'posts_per_page'         => 5,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Intentional bounded admin-only lookup for posts using this attachment as featured image.
				'meta_key'               => '_thumbnail_id',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Paired with the indexed key above and limited to five results for audit review.
				'meta_value'             => $attachment_id,
			)
		);

		foreach ( $featured_query->posts as $post_id ) {
			$usage['confirmed'][] = array(
				'type'    => 'featured_image',
				'post_id' => absint( $post_id ),
				'label'   => sprintf(
					/* translators: %s: post title. */
					__( 'Featured image: %s', 'librizent-media-library-health' ),
					get_the_title( $post_id )
				),
			);
		}

		$url           = wp_get_attachment_url( $attachment_id );
		$class_pattern = '%' . $wpdb->esc_like( 'wp-image-' . $attachment_id ) . '%';
		$url_pattern   = $url ? '%' . $wpdb->esc_like( $url ) . '%' : '';

		if ( '' !== $url_pattern ) {
			$query = $wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE ID != %d
				AND post_type NOT IN ('attachment', 'revision')
				AND post_status NOT IN ('auto-draft', 'trash')
				AND (post_content LIKE %s OR post_content LIKE %s)
				LIMIT 5",
				$attachment_id,
				$class_pattern,
				$url_pattern
			);
		} else {
			$query = $wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				WHERE ID != %d
				AND post_type NOT IN ('attachment', 'revision')
				AND post_status NOT IN ('auto-draft', 'trash')
				AND post_content LIKE %s
				LIMIT 5",
				$attachment_id,
				$class_pattern
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared read-only lookup; table name is a trusted core property.
		$content_ids = $wpdb->get_col( $query );

		foreach ( $content_ids as $post_id ) {
			$usage['possible'][] = array(
				'type'    => 'post_content',
				'post_id' => absint( $post_id ),
				'label'   => sprintf(
					/* translators: %s: post title. */
					__( 'Referenced in content: %s', 'librizent-media-library-health' ),
					get_the_title( $post_id )
				),
			);
		}

		return $usage;
	}
}
