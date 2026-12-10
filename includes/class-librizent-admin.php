<?php
/**
 * WordPress admin integration.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin menus, pages, assets, and manual actions.
 */
class Librizent_Admin {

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
	 * Plugin page hook suffixes.
	 *
	 * @var array<int,string>
	 */
	private $page_hooks = array();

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
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_librizent_update_alt', array( $this, 'handle_update_alt' ) );
		add_action( 'admin_post_librizent_clear_history', array( $this, 'handle_clear_history' ) );
	}

	/**
	 * Registers menu pages.
	 *
	 * @return void
	 */
	public function register_menu() {
		$capability = librizent_audit_capability();
		$top_hook   = add_menu_page(
			__( 'Librizent', 'librizent-media-library-health' ),
			__( 'Librizent', 'librizent-media-library-health' ),
			$capability,
			'librizent',
			array( $this, 'render_dashboard' ),
			'dashicons-chart-area',
			58
		);

		$this->page_hooks[] = $top_hook;
		$this->page_hooks[] = add_submenu_page( 'librizent', __( 'Dashboard', 'librizent-media-library-health' ), __( 'Dashboard', 'librizent-media-library-health' ), $capability, 'librizent', array( $this, 'render_dashboard' ) );
		$this->page_hooks[] = add_submenu_page( 'librizent', __( 'Media Health', 'librizent-media-library-health' ), __( 'Media Health', 'librizent-media-library-health' ), $capability, 'librizent-health', array( $this, 'render_media_health' ) );
		$this->page_hooks[] = add_submenu_page( 'librizent', __( 'Media Usage', 'librizent-media-library-health' ), __( 'Media Usage', 'librizent-media-library-health' ), $capability, 'librizent-usage', array( $this, 'render_media_usage' ) );
		$this->page_hooks[] = add_submenu_page( 'librizent', __( 'Scan History', 'librizent-media-library-health' ), __( 'Scan History', 'librizent-media-library-health' ), $capability, 'librizent-history', array( $this, 'render_scan_history' ) );
		$this->page_hooks[] = add_submenu_page( 'librizent', __( 'Settings', 'librizent-media-library-health' ), __( 'Settings', 'librizent-media-library-health' ), 'manage_options', 'librizent-settings', array( $this, 'render_settings' ) );
	}

	/**
	 * Loads assets only on Librizent screens.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( ! in_array( $hook_suffix, $this->page_hooks, true ) ) {
			return;
		}

		wp_enqueue_style( 'librizent-admin', LIBRIZENT_URL . 'admin/css/admin.css', array(), LIBRIZENT_VERSION );
		wp_enqueue_script( 'librizent-admin', LIBRIZENT_URL . 'admin/js/admin.js', array( 'jquery' ), LIBRIZENT_VERSION, true );
		wp_localize_script(
			'librizent-admin',
			'LibrizentAdmin',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'librizent_scan' ),
				'scanStarted' => __( 'Scan started…', 'librizent-media-library-health' ),
				'scanFailed'  => __( 'The scan could not continue. You can start a new scan safely.', 'librizent-media-library-health' ),
				'scanDone'    => __( 'Scan complete. Refreshing results…', 'librizent-media-library-health' ),
				'clearHistoryConfirm' => __( 'Clear all saved Librizent scan history summaries? Your latest detailed scan and Media Library will not be changed.', 'librizent-media-library-health' ),
			)
		);
	}

	/**
	 * Renders dashboard.
	 *
	 * @return void
	 */
	public function render_dashboard() {
		$this->guard_audit_page();
		$results = librizent_get_scan_results();
		include LIBRIZENT_PATH . 'admin/views/dashboard.php';
	}

	/**
	 * Renders Media Health tabs.
	 *
	 * @return void
	 */
	public function render_media_health() {
		$this->guard_audit_page();
		$results = librizent_get_scan_results();
		$allowed = array( 'overview', 'alt', 'large', 'file-size', 'filenames', 'dimensions', 'files', 'duplicates', 'unused' );
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation state.
		if ( ! in_array( $tab, $allowed, true ) ) {
			$tab = 'overview';
		}
		include LIBRIZENT_PATH . 'admin/views/media-health.php';
	}

	/**
	 * Renders the Media Usage workspace.
	 *
	 * @return void
	 */
	public function render_media_usage() {
		$this->guard_audit_page();
		$results = librizent_get_scan_results();
		$allowed = array( 'all', 'used', 'unused' );
		$filter  = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter state.
		if ( ! in_array( $filter, $allowed, true ) ) {
			$filter = 'all';
		}
		if ( 'used' === $filter && ! isset( $results['issues']['usage_found'] ) ) {
			$filter = 'all';
		}
		$usage_page = $this->get_usage_page( $results, $filter );
		include LIBRIZENT_PATH . 'admin/views/media-usage.php';
	}

	/**
	 * Renders compact scan history.
	 *
	 * @return void
	 */
	public function render_scan_history() {
		$this->guard_audit_page();
		$history = librizent_get_scan_history();
		include LIBRIZENT_PATH . 'admin/views/scan-history.php';
	}

	/**
	 * Renders settings page.
	 *
	 * @return void
	 */
	public function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Librizent settings.', 'librizent-media-library-health' ) );
		}
		include LIBRIZENT_PATH . 'admin/views/settings.php';
	}

	/**
	 * Clears plugin-owned scan history after an explicit user action.
	 *
	 * @return void
	 */
	public function handle_clear_history() {
		check_admin_referer( 'librizent_clear_history' );

		if ( ! current_user_can( librizent_audit_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to clear Librizent scan history.', 'librizent-media-library-health' ) );
		}

		delete_option( 'librizent_scan_history' );
		wp_safe_redirect(
			librizent_admin_url(
				'librizent-history',
				array( 'librizent_notice' => 'history_cleared' )
			)
		);
		exit;
	}

	/**
	 * Updates one attachment ALT value after explicit user action.
	 *
	 * @return void
	 */
	public function handle_update_alt() {
		$attachment_id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;
		check_admin_referer( 'librizent_update_alt_' . $attachment_id );

		if ( ! current_user_can( librizent_audit_capability() ) || ! $attachment_id || ! current_user_can( 'edit_post', $attachment_id ) ) {
			wp_die( esc_html__( 'You do not have permission to edit this attachment.', 'librizent-media-library-health' ) );
		}

		if ( ! wp_attachment_is_image( $attachment_id ) ) {
			wp_die( esc_html__( 'ALT text can only be edited here for image attachments.', 'librizent-media-library-health' ) );
		}

		$alt_text = isset( $_POST['alt_text'] ) ? sanitize_text_field( wp_unslash( $_POST['alt_text'] ) ) : '';
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt_text );
		$this->refresh_alt_result( $attachment_id, $alt_text );

		$redirect = librizent_admin_url(
			'librizent-health',
			array(
				'tab'             => 'alt',
				'librizent_notice' => 'alt_updated',
			)
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Keeps the latest scan result consistent after a manual ALT edit.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $alt_text      Saved ALT value.
	 * @return void
	 */
	private function refresh_alt_result( $attachment_id, $alt_text ) {
		$results = librizent_get_scan_results();
		if ( empty( $results['issues']['missing_alt'] ) || ! is_array( $results['issues']['missing_alt'] ) ) {
			return;
		}

		$ids = array_map( 'absint', $results['issues']['missing_alt'] );
		if ( '' !== trim( $alt_text ) ) {
			$ids = array_values( array_diff( $ids, array( absint( $attachment_id ) ) ) );
		} elseif ( ! in_array( absint( $attachment_id ), $ids, true ) ) {
			$ids[] = absint( $attachment_id );
		}

		$results['issues']['missing_alt'] = $ids;
		$results['stats']['missing_alt']  = count( $ids );
		$results['health']                = $this->health_score->calculate( $results['stats'] );
		librizent_update_nonautoload_option( 'librizent_scan_results', $results );
	}

	/**
	 * Checks access for audit pages.
	 *
	 * @return void
	 */
	private function guard_audit_page() {
		if ( ! current_user_can( librizent_audit_capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to access Librizent.', 'librizent-media-library-health' ) );
		}
	}

	/**
	 * Returns paginated attachment IDs for an issue.
	 *
	 * @param array<string,mixed> $results   Scan results.
	 * @param string              $issue_key Issue key.
	 * @return array<string,mixed>
	 */
	public function get_issue_page( $results, $issue_key ) {
		$settings = librizent_get_settings();
		$per_page = absint( $settings['items_per_page'] );
		$page     = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.
		$ids      = isset( $results['issues'][ $issue_key ] ) && is_array( $results['issues'][ $issue_key ] ) ? array_map( 'absint', $results['issues'][ $issue_key ] ) : array();
		$total    = count( $ids );
		$offset   = ( $page - 1 ) * $per_page;

		return array(
			'ids'         => array_slice( $ids, $offset, $per_page ),
			'page'        => $page,
			'per_page'    => $per_page,
			'total'       => $total,
			'total_pages' => max( 1, (int) ceil( $total / max( 1, $per_page ) ) ),
		);
	}

	/**
	 * Returns a paginated set of media IDs for the usage workspace.
	 *
	 * @param array<string,mixed> $results Latest scan results.
	 * @param string              $filter  Usage filter.
	 * @return array<string,mixed>
	 */
	public function get_usage_page( $results, $filter ) {
		$settings = librizent_get_settings();
		$per_page = max( 1, absint( $settings['items_per_page'] ) );
		$page     = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination.

		if ( 'used' === $filter || 'unused' === $filter ) {
			$key = 'used' === $filter ? 'usage_found' : 'possibly_unused';
			$ids = isset( $results['issues'][ $key ] ) && is_array( $results['issues'][ $key ] ) ? array_values( array_filter( array_map( 'absint', $results['issues'][ $key ] ) ) ) : array();
			$total = count( $ids );
			$offset = ( $page - 1 ) * $per_page;

			return array(
				'ids'         => array_slice( $ids, $offset, $per_page ),
				'page'        => $page,
				'per_page'    => $per_page,
				'total'       => $total,
				'total_pages' => max( 1, (int) ceil( $total / $per_page ) ),
			);
		}

		$query = new WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'posts_per_page'         => $per_page,
				'paged'                  => $page,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'fields'                 => 'ids',
				'ignore_sticky_posts'    => true,
				'update_post_term_cache' => false,
			)
		);

		return array(
			'ids'         => array_map( 'absint', $query->posts ),
			'page'        => $page,
			'per_page'    => $per_page,
			'total'       => absint( $query->found_posts ),
			'total_pages' => max( 1, absint( $query->max_num_pages ) ),
		);
	}

	/**
	 * Renders pagination links for issue tables.
	 *
	 * @param int $page        Current page.
	 * @param int $total_pages Total pages.
	 * @return void
	 */
	public function render_pagination( $page, $total_pages ) {
		if ( $total_pages <= 1 ) {
			return;
		}

		$base = remove_query_arg( 'paged' );
		$links = paginate_links(
			array(
				'base'      => add_query_arg( 'paged', '%#%', $base ),
				'format'    => '',
				'current'   => max( 1, $page ),
				'total'     => max( 1, $total_pages ),
				'type'      => 'list',
				'prev_text' => __( 'Previous', 'librizent-media-library-health' ),
				'next_text' => __( 'Next', 'librizent-media-library-health' ),
			)
		);

		if ( $links ) {
			echo '<nav class="librizent-pagination" aria-label="' . esc_attr__( 'Issue pagination', 'librizent-media-library-health' ) . '">';
			echo wp_kses_post( $links );
			echo '</nav>';
		}
	}

	/**
	 * Renders a small attachment thumbnail.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return void
	 */
	public function render_thumbnail( $attachment_id ) {
		$image = wp_get_attachment_image( $attachment_id, array( 64, 64 ), true, array( 'class' => 'librizent-thumb' ) );
		if ( $image ) {
			echo wp_kses_post( $image );
		} else {
			echo '<span class="dashicons dashicons-media-default librizent-file-icon" aria-hidden="true"></span>';
		}
	}

	/**
	 * Returns filename and file size information.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>
	 */
	public function get_file_info( $attachment_id ) {
		$file = get_attached_file( $attachment_id );
		$size = 0;
		if ( $file && is_readable( $file ) ) {
			$size = wp_filesize( $file );
			$size = false === $size ? 0 : absint( $size );
		}

		return array(
			'file'     => $file,
			'filename' => $file ? wp_basename( $file ) : get_the_title( $attachment_id ),
			'size'     => $size,
		);
	}

	/**
	 * Returns dimensions for table display.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>
	 */
	public function get_dimensions( $attachment_id ) {
		$file     = get_attached_file( $attachment_id );
		$metadata = wp_get_attachment_metadata( $attachment_id );
		return $this->analyzer->get_dimensions_status( $file, is_array( $metadata ) ? $metadata : array() );
	}

	/**
	 * Returns usage overview for a review panel.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public function get_usage( $attachment_id ) {
		return $this->analyzer->get_usage_overview( $attachment_id );
	}
}
