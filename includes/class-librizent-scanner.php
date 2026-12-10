<?php
/**
 * Batched scanner.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs Media Library scans in small AJAX batches.
 */
class Librizent_Scanner {

	/**
	 * Analyzer.
	 *
	 * @var Librizent_Media_Analyzer
	 */
	private $analyzer;

	/**
	 * Health score calculator.
	 *
	 * @var Librizent_Health_Score
	 */
	private $health_score;

	/**
	 * Constructor.
	 *
	 * @param Librizent_Media_Analyzer $analyzer     Analyzer.
	 * @param Librizent_Health_Score   $health_score Health score calculator.
	 */
	public function __construct( $analyzer, $health_score ) {
		$this->analyzer     = $analyzer;
		$this->health_score = $health_score;
	}

	/**
	 * Registers AJAX handlers.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_librizent_start_scan', array( $this, 'ajax_start_scan' ) );
		add_action( 'wp_ajax_librizent_process_scan', array( $this, 'ajax_process_scan' ) );
	}

	/**
	 * Initializes a new scan.
	 *
	 * @return void
	 */
	public function ajax_start_scan() {
		check_ajax_referer( 'librizent_scan', 'nonce' );
		$this->verify_ajax_request();

		$counts = wp_count_posts( 'attachment' );
		$total  = isset( $counts->inherit ) ? absint( $counts->inherit ) : 0;

		$scan_id = wp_generate_uuid4();

		$state = array(
			'status'                => 'running',
			'scan_id'               => $scan_id,
			'started_at'            => time(),
			'phase'                 => 'usage_index',
			'usage_cursor'          => 0,
			'usage_posts_processed' => 0,
			'usage_ids'             => array(),
			'attachment_cursor'     => 0,
			'processed'             => 0,
			'total'                 => $total,
			'settings'              => librizent_get_settings(),
			'stats'                 => $this->empty_stats(),
			'issues'                => $this->empty_issues(),
			'signature_map'         => array(),
			'duplicate_map'         => array(),
			'errors'                => array(),
		);

		librizent_update_nonautoload_option( 'librizent_scan_state', $state );

		if ( 0 === $total ) {
			$results = $this->finalize_scan( $state );
			wp_send_json_success(
				array(
					'complete' => true,
					'progress' => 100,
					'results'  => $this->public_results_payload( $results ),
				)
			);
		}

		wp_send_json_success(
			array(
				'complete'  => false,
				'scanId'    => $scan_id,
				'progress'  => 0,
				'processed' => 0,
				'total'     => $total,
			)
		);
	}

	/**
	 * Processes one scan batch.
	 *
	 * @return void
	 */
	public function ajax_process_scan() {
		global $wpdb;

		check_ajax_referer( 'librizent_scan', 'nonce' );
		$this->verify_ajax_request();

		$state   = get_option( 'librizent_scan_state', array() );
		$scan_id = isset( $_POST['scan_id'] ) ? sanitize_text_field( wp_unslash( $_POST['scan_id'] ) ) : '';
		if ( ! is_array( $state ) || 'running' !== ( isset( $state['status'] ) ? $state['status'] : '' ) ) {
			wp_send_json_error( array( 'message' => __( 'No active Librizent scan was found. Start a new scan.', 'librizent-media-library-health' ) ), 409 );
		}

		$state_scan_id = isset( $state['scan_id'] ) ? (string) $state['scan_id'] : '';
		$is_valid_uuid = 1 === preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $scan_id );
		if ( ! $is_valid_uuid || '' === $state_scan_id || ! hash_equals( $state_scan_id, $scan_id ) ) {
			wp_send_json_error( array( 'message' => __( 'This scan was replaced by a newer scan. Start again to continue safely.', 'librizent-media-library-health' ) ), 409 );
		}

		if ( 'usage_index' === ( isset( $state['phase'] ) ? $state['phase'] : '' ) ) {
			$usage_index_complete = $this->process_usage_index_batch( $state );

			if ( ! $usage_index_complete ) {
				librizent_update_nonautoload_option( 'librizent_scan_state', $state );
				wp_send_json_success(
					array(
						'complete'  => false,
						'progress'  => 5,
						'processed' => 0,
						'total'     => absint( $state['total'] ),
						'message'   => sprintf(
							/* translators: %s: number of content items checked while building the usage index. */
							__( 'Preparing usage index… %s content items checked.', 'librizent-media-library-health' ),
							number_format_i18n( absint( $state['usage_posts_processed'] ) )
						),
					)
				);
			}
		}

		/**
		 * Filters the number of attachments processed per AJAX request.
		 *
		 * @param int $batch_size Batch size.
		 */
		$batch_size        = max( 5, min( 100, absint( apply_filters( 'librizent_scan_batch_size', 20 ) ) ) );
		$attachment_cursor = absint( isset( $state['attachment_cursor'] ) ? $state['attachment_cursor'] : 0 );
		$sql               = $wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts}
			WHERE ID > %d
			AND post_type = 'attachment'
			AND post_status = 'inherit'
			ORDER BY ID ASC
			LIMIT %d",
			$attachment_cursor,
			$batch_size
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared, read-only cursor query avoids increasingly expensive OFFSET scans on large Media Libraries.
		$attachment_ids = array_map( 'absint', $wpdb->get_col( $sql ) );

		if ( $attachment_ids ) {
			get_posts(
				array(
					'post_type'              => 'attachment',
					'post_status'            => 'inherit',
					'post__in'               => $attachment_ids,
					'posts_per_page'         => count( $attachment_ids ),
					'orderby'                => 'post__in',
					'no_found_rows'          => true,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
				)
			);
		}

		foreach ( $attachment_ids as $attachment_id ) {
			$usage_found = isset( $state['usage_ids'][ $attachment_id ] );
			$analysis    = $this->analyzer->analyze( $attachment_id, $state['settings'], $usage_found );

			if ( is_wp_error( $analysis ) ) {
				$state['errors'][] = array(
					'id'      => absint( $attachment_id ),
					'message' => $analysis->get_error_message(),
				);
				continue;
			}

			$this->apply_analysis( $state, $analysis );
		}

		$processed_this_batch = count( $attachment_ids );
		$state['processed']   += $processed_this_batch;
		if ( $attachment_ids ) {
			$state['attachment_cursor'] = max( $attachment_ids );
		}

		$complete = 0 === $processed_this_batch || $state['processed'] >= absint( $state['total'] );

		if ( $complete ) {
			$results = $this->finalize_scan( $state );
			wp_send_json_success(
				array(
					'complete'  => true,
					'progress'  => 100,
					'processed' => absint( $results['stats']['total'] ),
					'total'     => absint( $state['total'] ),
					'results'   => $this->public_results_payload( $results ),
				)
			);
		}

		librizent_update_nonautoload_option( 'librizent_scan_state', $state );

		$progress = $state['total'] > 0 ? min( 99, 5 + (int) floor( ( $state['processed'] / $state['total'] ) * 94 ) ) : 100;
		wp_send_json_success(
			array(
				'complete'  => false,
				'progress'  => $progress,
				'processed' => absint( $state['processed'] ),
				'total'     => absint( $state['total'] ),
			)
		);
	}

	/**
	 * Builds reusable usage signals from site content in bounded batches.
	 *
	 * This prevents Media Library scans from running featured-image and content
	 * lookups separately for every attachment. Only attachment IDs are retained.
	 *
	 * @param array<string,mixed> $state Scan state, by reference.
	 * @return bool True when the usage-index phase is complete.
	 */
	private function process_usage_index_batch( &$state ) {
		global $wpdb;

		/**
		 * Filters the number of content records inspected per usage-index request.
		 *
		 * @param int $batch_size Content batch size.
		 */
		$batch_size = max( 25, min( 500, absint( apply_filters( 'librizent_usage_index_batch_size', 200 ) ) ) );
		$cursor     = absint( isset( $state['usage_cursor'] ) ? $state['usage_cursor'] : 0 );
		$sql        = $wpdb->prepare(
			"SELECT ID, post_content FROM {$wpdb->posts}
			WHERE ID > %d
			AND post_type NOT IN ('attachment', 'revision')
			AND post_status NOT IN ('auto-draft', 'trash')
			ORDER BY ID ASC
			LIMIT %d",
			$cursor,
			$batch_size
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared, bounded read-only cursor query is used to build a scalable usage index without per-attachment content scans.
		$rows = $wpdb->get_results( $sql );

		if ( ! $rows ) {
			$state['phase'] = 'attachments';
			return true;
		}

		$post_ids    = array();
		$media_paths = array();
		foreach ( $rows as $row ) {
			$post_id    = absint( $row->ID );
			$post_ids[] = $post_id;
			$state['usage_cursor'] = max( absint( $state['usage_cursor'] ), $post_id );

			foreach ( $this->extract_content_attachment_ids( (string) $row->post_content ) as $attachment_id ) {
				$state['usage_ids'][ $attachment_id ] = 1;
			}

			foreach ( $this->extract_content_media_paths( (string) $row->post_content ) as $media_path ) {
				$media_paths[ $media_path ] = $media_path;
			}
		}

		$this->index_featured_images( $post_ids, $state['usage_ids'] );
		$this->index_content_media_paths( array_values( $media_paths ), $state['usage_ids'] );
		$state['usage_posts_processed'] += count( $rows );

		if ( count( $rows ) < $batch_size ) {
			$state['phase'] = 'attachments';
			return true;
		}

		return false;
	}

	/**
	 * Adds featured-image attachment IDs for a content batch to the usage index.
	 *
	 * @param array<int,int> $post_ids  Content post IDs.
	 * @param array<int,int> $usage_ids Usage map, by reference.
	 * @return void
	 */
	private function index_featured_images( $post_ids, &$usage_ids ) {
		$post_ids = array_values( array_filter( array_map( 'absint', $post_ids ) ) );
		if ( ! $post_ids ) {
			return;
		}

		update_meta_cache( 'post', $post_ids );
		foreach ( $post_ids as $post_id ) {
			$thumbnail_id = absint( get_post_thumbnail_id( $post_id ) );
			if ( $thumbnail_id > 0 ) {
				$usage_ids[ $thumbnail_id ] = 1;
			}
		}
	}

	/**
	 * Maps upload-relative paths found in content to attachment IDs.
	 *
	 * Queries are chunked so content with many media URLs cannot create an
	 * unbounded SQL statement.
	 *
	 * @param array<int,string> $media_paths Upload-relative media paths.
	 * @param array<int,int>    $usage_ids   Usage map, by reference.
	 * @return void
	 */
	private function index_content_media_paths( $media_paths, &$usage_ids ) {
		global $wpdb;

		$media_paths = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $media_paths ) ) ) );
		if ( ! $media_paths ) {
			return;
		}

		foreach ( array_chunk( $media_paths, 200 ) as $path_chunk ) {
			$placeholders = implode( ', ', array_fill( 0, count( $path_chunk ), '%s' ) );

			// The placeholders are generated internally and every path value is passed to wpdb::prepare().
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
			$sql = $wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta}
				WHERE meta_key = '_wp_attached_file'
				AND meta_value IN ({$placeholders})",
				$path_chunk
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Prepared, bounded read-only lookup maps upload paths to attachment IDs.
			$attachment_ids = $wpdb->get_col( $sql );
			foreach ( $attachment_ids as $attachment_id ) {
				$attachment_id = absint( $attachment_id );
				if ( $attachment_id > 0 ) {
					$usage_ids[ $attachment_id ] = 1;
				}
			}
		}
	}

	/**
	 * Extracts upload-relative file paths from common media URLs in post content.
	 *
	 * Intermediate image-size suffixes are normalized back to the attached file
	 * name when possible so a rendered thumbnail can still identify its source.
	 *
	 * @param string $content Post content.
	 * @return array<int,string>
	 */
	private function extract_content_media_paths( $content ) {
		static $upload_base_path = null;

		if ( '' === $content ) {
			return array();
		}

		if ( null === $upload_base_path ) {
			$uploads          = wp_get_upload_dir();
			$upload_base_path = isset( $uploads['baseurl'] ) ? (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ) : '';
			$upload_base_path = untrailingslashit( $upload_base_path );
		}

		if ( '' === $upload_base_path ) {
			return array();
		}

		$pattern = '#' . preg_quote( $upload_base_path, '#' ) . '/([^"\'<>?\\s]+)#i';
		if ( ! preg_match_all( $pattern, html_entity_decode( $content, ENT_QUOTES, 'UTF-8' ), $matches ) || empty( $matches[1] ) ) {
			return array();
		}

		$paths = array();
		foreach ( $matches[1] as $match ) {
			$path = rawurldecode( (string) $match );
			$path = preg_replace( '/-\\d+x\\d+(?=\\.[^.\\/]+$)/', '', $path );
			$path = ltrim( (string) $path, '/' );

			if ( '' !== $path && false === strpos( $path, '../' ) ) {
				$paths[ $path ] = $path;
			}
		}

		return array_values( $paths );
	}

	/**
	 * Extracts common WordPress attachment-ID references from post content.
	 *
	 * This intentionally does not claim exhaustive coverage. Raw URLs, builder
	 * storage, custom fields, CSS, JavaScript, and external systems may reference
	 * media without these markers, so unmatched items remain "Possibly Unused".
	 *
	 * @param string $content Post content.
	 * @return array<int,int>
	 */
	private function extract_content_attachment_ids( $content ) {
		if ( '' === $content ) {
			return array();
		}

		$ids      = array();
		$patterns = array(
			'/\\bwp-image-(\\d+)\\b/i',
			'/\\battachment[_-](\\d+)\\b/i',
			'/[?&]attachment_id=(\\d+)\\b/i',
			'/<!--\\s*wp:(?:image|cover|media-text)\\s+\\{[^>]*?"id"\\s*:\\s*(\\d+)/i',
		);

		foreach ( $patterns as $pattern ) {
			if ( preg_match_all( $pattern, $content, $matches ) && ! empty( $matches[1] ) ) {
				foreach ( $matches[1] as $match ) {
					$attachment_id = absint( $match );
					if ( $attachment_id > 0 ) {
						$ids[ $attachment_id ] = $attachment_id;
					}
				}
			}
		}

		if ( preg_match_all( "/\\b(?:ids|include)\\s*=\\s*[\"']([0-9,\\s]+)[\"']/i", $content, $lists ) && ! empty( $lists[1] ) ) {
			foreach ( $lists[1] as $list ) {
				foreach ( preg_split( '/\\s*,\\s*/', $list ) as $match ) {
					$attachment_id = absint( $match );
					if ( $attachment_id > 0 ) {
						$ids[ $attachment_id ] = $attachment_id;
					}
				}
			}
		}

		if ( preg_match_all( '/"ids"\\s*:\\s*\\[([0-9,\\s]+)\\]/i', $content, $json_lists ) && ! empty( $json_lists[1] ) ) {
			foreach ( $json_lists[1] as $list ) {
				foreach ( preg_split( '/\\s*,\\s*/', $list ) as $match ) {
					$attachment_id = absint( $match );
					if ( $attachment_id > 0 ) {
						$ids[ $attachment_id ] = $attachment_id;
					}
				}
			}
		}

		return array_values( $ids );
	}

	/**
	 * Verifies scan AJAX capability requirements.
	 *
	 * @return void
	 */
	private function verify_ajax_request() {
		if ( ! current_user_can( librizent_audit_capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to run this scan.', 'librizent-media-library-health' ) ), 403 );
		}
	}

	/**
	 * Applies analysis data to the persisted scan state.
	 *
	 * @param array<string,mixed> $state    Scan state, by reference.
	 * @param array<string,mixed> $analysis Attachment analysis.
	 * @return void
	 */
	private function apply_analysis( &$state, $analysis ) {
		$id   = absint( $analysis['id'] );
		$kind = sanitize_key( $analysis['kind'] );

		++$state['stats']['total'];
		if ( isset( $state['stats'][ $kind . 's' ] ) ) {
			++$state['stats'][ $kind . 's' ];
		}

		$issue_keys = array( 'missing_alt', 'oversized', 'large_file_size', 'missing_dimensions', 'poor_filename', 'possibly_unused' );
		foreach ( $issue_keys as $issue_key ) {
			if ( ! empty( $analysis[ $issue_key ] ) ) {
				++$state['stats'][ $issue_key ];
				$state['issues'][ $issue_key ][] = $id;
			}
		}

		if ( empty( $analysis['possibly_unused'] ) ) {
			++$state['stats']['usage_found'];
			$state['issues']['usage_found'][] = $id;
		}

		if ( ! empty( $analysis['inaccessible_file'] ) ) {
			++$state['stats']['inaccessible_files'];
			$state['issues']['inaccessible_files'][] = $id;
		}

		$signature = isset( $analysis['duplicate_signature'] ) ? (string) $analysis['duplicate_signature'] : '';
		if ( '' === $signature ) {
			return;
		}

		$key = substr( hash( 'sha256', $signature ), 0, 24 );
		if ( isset( $state['duplicate_map'][ $key ] ) ) {
			$state['duplicate_map'][ $key ][] = $id;
			return;
		}

		if ( isset( $state['signature_map'][ $key ] ) ) {
			$state['duplicate_map'][ $key ] = array( absint( $state['signature_map'][ $key ] ), $id );
			unset( $state['signature_map'][ $key ] );
			return;
		}

		$state['signature_map'][ $key ] = $id;
	}

	/**
	 * Finalizes and persists a completed scan.
	 *
	 * @param array<string,mixed> $state Scan state.
	 * @return array<string,mixed>
	 */
	private function finalize_scan( $state ) {
		$duplicate_ids = array();
		$groups        = array();
		$group_number  = 1;

		foreach ( $state['duplicate_map'] as $ids ) {
			$ids = array_values( array_unique( array_map( 'absint', $ids ) ) );
			if ( count( $ids ) < 2 ) {
				continue;
			}
			$groups[ 'group-' . $group_number ] = $ids;
			$duplicate_ids = array_merge( $duplicate_ids, $ids );
			++$group_number;
		}

		$duplicate_ids                       = array_values( array_unique( $duplicate_ids ) );
		$state['stats']['duplicates']         = count( $duplicate_ids );
		$state['issues']['duplicates']        = $duplicate_ids;
		$score                                = $this->health_score->calculate( $state['stats'] );
		$results                              = array(
			'completed_at'     => time(),
			'started_at'       => absint( $state['started_at'] ),
			'settings'         => $state['settings'],
			'stats'            => $state['stats'],
			'issues'           => $state['issues'],
			'duplicate_groups' => $groups,
			'health'           => $score,
			'errors'           => array_slice( $state['errors'], 0, 50 ),
		);

		librizent_update_nonautoload_option( 'librizent_scan_results', $results );
		$this->record_scan_history( $state, $results );
		delete_option( 'librizent_scan_state' );

		return $results;
	}

	/**
	 * Stores a compact, bounded history entry for a completed manual scan.
	 *
	 * @param array<string,mixed> $state   Completed scan state.
	 * @param array<string,mixed> $results Final scan results.
	 * @return void
	 */
	private function record_scan_history( $state, $results ) {
		$history = librizent_get_scan_history();
		$stats   = isset( $results['stats'] ) && is_array( $results['stats'] ) ? $results['stats'] : array();
		$keys    = array( 'total', 'images', 'videos', 'audios', 'documents', 'missing_alt', 'oversized', 'large_file_size', 'missing_dimensions', 'poor_filename', 'duplicates', 'possibly_unused', 'usage_found', 'inaccessible_files' );
		$summary = array();

		foreach ( $keys as $key ) {
			$summary[ $key ] = absint( isset( $stats[ $key ] ) ? $stats[ $key ] : 0 );
		}

		$completed_at = absint( isset( $results['completed_at'] ) ? $results['completed_at'] : time() );
		$started_at   = absint( isset( $results['started_at'] ) ? $results['started_at'] : $completed_at );
		$history_entry = array(
			'scan_id'      => isset( $state['scan_id'] ) ? sanitize_text_field( (string) $state['scan_id'] ) : '',
			'completed_at' => $completed_at,
			'started_at'   => $started_at,
			'duration'     => max( 0, $completed_at - $started_at ),
			'score'        => absint( isset( $results['health']['score'] ) ? $results['health']['score'] : 0 ),
			'stats'        => $summary,
		);

		array_unshift( $history, $history_entry );

		/**
		 * Filters the maximum number of compact scan summaries Librizent retains.
		 *
		 * @param int $limit History entry limit. Default 10.
		 */
		$limit   = max( 1, min( 50, absint( apply_filters( 'librizent_scan_history_limit', 10 ) ) ) );
		$history = array_slice( $history, 0, $limit );
		librizent_update_nonautoload_option( 'librizent_scan_history', $history );
	}

	/**
	 * Returns statistics initialized to zero.
	 *
	 * @return array<string,int>
	 */
	private function empty_stats() {
		return array(
			'total'              => 0,
			'images'             => 0,
			'videos'             => 0,
			'audios'             => 0,
			'documents'          => 0,
			'missing_alt'        => 0,
			'oversized'          => 0,
			'large_file_size'    => 0,
			'missing_dimensions' => 0,
			'poor_filename'      => 0,
			'duplicates'         => 0,
			'possibly_unused'    => 0,
			'usage_found'        => 0,
			'inaccessible_files' => 0,
		);
	}

	/**
	 * Returns empty issue buckets.
	 *
	 * @return array<string,array<int,int>>
	 */
	private function empty_issues() {
		return array(
			'missing_alt'        => array(),
			'oversized'          => array(),
			'large_file_size'    => array(),
			'missing_dimensions' => array(),
			'poor_filename'      => array(),
			'duplicates'         => array(),
			'possibly_unused'    => array(),
			'usage_found'         => array(),
			'inaccessible_files'  => array(),
		);
	}

	/**
	 * Limits data returned to JavaScript after completion.
	 *
	 * @param array<string,mixed> $results Full scan results.
	 * @return array<string,mixed>
	 */
	private function public_results_payload( $results ) {
		return array(
			'score' => absint( $results['health']['score'] ),
			'stats' => $results['stats'],
		);
	}
}
