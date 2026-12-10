<?php
/**
 * Media Health tabbed view.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$tabs = array(
	'overview'   => array( 'label' => __( 'Overview', 'librizent-media-library-health' ), 'icon' => 'dashicons-chart-pie' ),
	'alt'        => array( 'label' => __( 'ALT Text', 'librizent-media-library-health' ), 'icon' => 'dashicons-editor-textcolor' ),
	'large'      => array( 'label' => __( 'Large Images', 'librizent-media-library-health' ), 'icon' => 'dashicons-image-crop' ),
	'file-size'  => array( 'label' => __( 'Heavy Files', 'librizent-media-library-health' ), 'icon' => 'dashicons-performance' ),
	'filenames'  => array( 'label' => __( 'File Names', 'librizent-media-library-health' ), 'icon' => 'dashicons-tag' ),
	'dimensions' => array( 'label' => __( 'Dimensions', 'librizent-media-library-health' ), 'icon' => 'dashicons-editor-expand' ),
	'files'      => array( 'label' => __( 'Missing Files', 'librizent-media-library-health' ), 'icon' => 'dashicons-warning' ),
	'duplicates' => array( 'label' => __( 'Duplicates', 'librizent-media-library-health' ), 'icon' => 'dashicons-images-alt2' ),
	'unused'     => array( 'label' => __( 'Possibly Unused', 'librizent-media-library-health' ), 'icon' => 'dashicons-visibility' ),
);

$librizent_issue_key_map = array(
	'alt'        => 'missing_alt',
	'large'      => 'oversized',
	'file-size'  => 'large_file_size',
	'filenames'  => 'poor_filename',
	'dimensions' => 'missing_dimensions',
	'files'      => 'inaccessible_files',
	'duplicates' => 'duplicates',
	'unused'     => 'possibly_unused',
);

$librizent_has_results = ! empty( $results['stats'] ) && is_array( $results['stats'] );
?>
<div class="wrap librizent-wrap">
	<header class="librizent-page-header">
		<div class="librizent-page-header__content">
			<div class="librizent-brand-line">
				<span class="librizent-brand-mark librizent-brand-mark--small" aria-hidden="true"><span class="dashicons dashicons-chart-area"></span></span>
				<span class="librizent-eyebrow"><?php esc_html_e( 'Audit workspace', 'librizent-media-library-health' ); ?></span>
				<span class="librizent-version-badge"><?php echo esc_html( 'v' . LIBRIZENT_VERSION ); ?></span>
			</div>
			<h1><?php esc_html_e( 'Media Health', 'librizent-media-library-health' ); ?></h1>
			<p class="librizent-lead"><?php esc_html_e( 'Move from the overall score to the exact attachments that need review-without automatic fixes or destructive actions.', 'librizent-media-library-health' ); ?></p>
		</div>
		<a class="button librizent-header-action" href="<?php echo esc_url( librizent_admin_url( 'librizent' ) ); ?>"><span class="dashicons dashicons-dashboard" aria-hidden="true"></span><?php esc_html_e( 'Dashboard', 'librizent-media-library-health' ); ?></a>
	</header>

	<nav class="librizent-tabs" aria-label="<?php esc_attr_e( 'Media Health sections', 'librizent-media-library-health' ); ?>">
		<?php foreach ( $tabs as $librizent_tab_key => $librizent_tab_data ) : ?>
			<a class="librizent-tab <?php echo esc_attr( $tab === $librizent_tab_key ? 'is-active' : '' ); ?>" aria-current="<?php echo esc_attr( $tab === $librizent_tab_key ? 'page' : 'false' ); ?>" href="<?php echo esc_url( librizent_admin_url( 'librizent-health', array( 'tab' => $librizent_tab_key ) ) ); ?>">
				<span class="dashicons <?php echo esc_attr( $librizent_tab_data['icon'] ); ?>" aria-hidden="true"></span>
				<span><?php echo esc_html( $librizent_tab_data['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php
	$librizent_notice = isset( $_GET['librizent_notice'] ) ? sanitize_key( wp_unslash( $_GET['librizent_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notice.
	if ( 'alt_updated' === $librizent_notice ) :
		?>
		<div class="notice notice-success is-dismissible librizent-inline-notice"><p><?php esc_html_e( 'ALT text updated.', 'librizent-media-library-health' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $librizent_has_results ) : ?>
		<section class="librizent-empty-dashboard" aria-labelledby="librizent-health-empty-title">
			<div class="librizent-empty-dashboard__icon"><span class="dashicons dashicons-search" aria-hidden="true"></span></div>
			<div>
				<h2 id="librizent-health-empty-title"><?php esc_html_e( 'Run a scan to populate your audit workspace.', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Media Health lists are built from the latest completed manual scan, so the numbers always reflect real WordPress data.', 'librizent-media-library-health' ); ?></p>
				<a class="button button-primary librizent-primary-action" href="<?php echo esc_url( librizent_admin_url( 'librizent' ) ); ?>"><?php esc_html_e( 'Go to Dashboard', 'librizent-media-library-health' ); ?></a>
			</div>
		</section>
	</div>
	<?php return; ?>
	<?php endif; ?>

	<?php
	$librizent_current_settings = librizent_get_settings();
	$librizent_scan_threshold      = isset( $results['settings']['large_image_threshold'] ) ? absint( $results['settings']['large_image_threshold'] ) : 0;
	$librizent_file_threshold_mb = isset( $results['settings']['large_file_threshold_mb'] ) ? absint( $results['settings']['large_file_threshold_mb'] ) : 2;
	$librizent_threshold_changed      = $librizent_scan_threshold && $librizent_scan_threshold !== absint( $librizent_current_settings['large_image_threshold'] );
	$librizent_file_threshold_changed = $librizent_file_threshold_mb !== absint( $librizent_current_settings['large_file_threshold_mb'] );
	if ( $librizent_threshold_changed || $librizent_file_threshold_changed ) :
		?>
		<div class="notice notice-warning inline librizent-inline-notice">
			<p><?php esc_html_e( 'A scan threshold has changed since this scan. Run a new scan to refresh all results.', 'librizent-media-library-health' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( 'overview' === $tab ) : ?>
		<section class="librizent-section">
			<h2><?php esc_html_e( 'Scan overview', 'librizent-media-library-health' ); ?></h2>
			<p><?php esc_html_e( 'Librizent reports review signals rather than making destructive changes. Counts below come from the most recent completed scan.', 'librizent-media-library-health' ); ?></p>
			<div class="librizent-score-card librizent-score-card--wide">
				<span class="librizent-card-label"><?php esc_html_e( 'Media Health Score', 'librizent-media-library-health' ); ?></span>
				<strong><?php echo esc_html( absint( $results['health']['score'] ) ); ?> <small>/ 100</small></strong>
				<p><?php echo esc_html( $results['health']['methodology'] ); ?></p>
			</div>

			<h3><?php esc_html_e( 'Score deductions', 'librizent-media-library-health' ); ?></h3>
			<div class="librizent-table-wrap">
			<table class="widefat striped librizent-table">
				<thead><tr><th><?php esc_html_e( 'Issue', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Affected', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Eligible media', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Maximum weight', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Current deduction', 'librizent-media-library-health' ); ?></th></tr></thead>
				<tbody>
				<?php
				$librizent_penalty_labels = array(
					'missing_alt'        => __( 'Missing ALT text', 'librizent-media-library-health' ),
					'oversized'          => __( 'Oversized images', 'librizent-media-library-health' ),
					'large_file_size'    => __( 'Heavy image files', 'librizent-media-library-health' ),
					'missing_dimensions' => __( 'Missing dimensions', 'librizent-media-library-health' ),
					'poor_filename'      => __( 'Potentially poor filenames', 'librizent-media-library-health' ),
					'duplicates'         => __( 'Possible duplicates', 'librizent-media-library-health' ),
					'possibly_unused'    => __( 'Possibly unused media', 'librizent-media-library-health' ),
					'inaccessible_files' => __( 'Missing or unreadable local files', 'librizent-media-library-health' ),
				);
				foreach ( $results['health']['penalties'] as $librizent_key => $librizent_penalty ) :
					?>
					<tr>
						<td><?php echo esc_html( isset( $librizent_penalty_labels[ $librizent_key ] ) ? $librizent_penalty_labels[ $librizent_key ] : ucwords( str_replace( '_', ' ', $librizent_key ) ) ); ?></td>
						<td><?php echo esc_html( absint( $librizent_penalty['count'] ) ); ?></td>
						<td><?php echo esc_html( absint( $librizent_penalty['denominator'] ) ); ?></td>
						<td><?php echo esc_html( absint( $librizent_penalty['weight'] ) ); ?> <?php esc_html_e( 'points', 'librizent-media-library-health' ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (float) $librizent_penalty['penalty'], 1 ) ); ?> <?php esc_html_e( 'points', 'librizent-media-library-health' ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		</section>
	<?php else : ?>
		<?php
		$librizent_issue_key = $librizent_issue_key_map[ $tab ];
		$librizent_page_data = $this->get_issue_page( $results, $librizent_issue_key );
		?>

		<?php if ( 'alt' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Images missing ALT text', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Only completely empty ALT values are flagged. Edit ALT text manually when it is appropriate for the image’s purpose; decorative images may intentionally use empty ALT text.', 'librizent-media-library-health' ); ?></p>
				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No missing ALT text was found in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Image', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'File', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Upload date', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'ALT status / edit', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); $post = get_post( $librizent_attachment_id ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><?php echo esc_html( $librizent_attachment_id ); ?></td><td><?php echo $post ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $post->post_date_gmt . ' UTC' ) ) ) : esc_html__( 'Unknown', 'librizent-media-library-health' ); ?></td><td>
					<span class="librizent-status-text"><?php esc_html_e( 'Empty ALT text', 'librizent-media-library-health' ); ?></span>
					<?php if ( current_user_can( 'edit_post', $librizent_attachment_id ) ) : ?>
					<form class="librizent-alt-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="librizent_update_alt" />
						<input type="hidden" name="attachment_id" value="<?php echo esc_attr( $librizent_attachment_id ); ?>" />
						<?php wp_nonce_field( 'librizent_update_alt_' . $librizent_attachment_id ); ?>
						<label class="screen-reader-text" for="librizent-alt-<?php echo esc_attr( $librizent_attachment_id ); ?>"><?php esc_html_e( 'ALT text', 'librizent-media-library-health' ); ?></label>
						<input id="librizent-alt-<?php echo esc_attr( $librizent_attachment_id ); ?>" type="text" name="alt_text" value="" class="regular-text" />
						<button class="button" type="submit"><?php esc_html_e( 'Edit ALT Text', 'librizent-media-library-health' ); ?></button>
					</form>
					<?php endif; ?>
				</td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>

		<?php elseif ( 'large' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Oversized images', 'librizent-media-library-health' ); ?></h2>
				<p><?php echo esc_html( sprintf( /* translators: %d: pixel threshold. */ __( 'Images wider or taller than %d px were flagged. Librizent does not compress or replace them.', 'librizent-media-library-health' ), $librizent_scan_threshold ) ); ?></p>
				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No oversized images were found in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Image', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Filename', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Dimensions', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'File size', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); $librizent_dimensions = $this->get_dimensions( $librizent_attachment_id ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><?php echo esc_html( absint( $librizent_dimensions['width'] ) . ' × ' . absint( $librizent_dimensions['height'] ) . ' px' ); ?></td><td><?php echo esc_html( librizent_format_bytes( $librizent_file_info['size'] ) ); ?></td><td><?php echo esc_html( $librizent_attachment_id ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>

		<?php elseif ( 'file-size' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Heavy image files', 'librizent-media-library-health' ); ?></h2>
				<p><?php echo esc_html( sprintf( /* translators: %d: file-size threshold in megabytes. */ __( 'Readable local image files larger than %d MB were flagged. Large file size can affect storage, backups, and delivery performance. Librizent does not compress or replace files.', 'librizent-media-library-health' ), $librizent_file_threshold_mb ) ); ?></p>
				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No heavy image files were found in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Image', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Filename', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'File size', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Dimensions', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); $librizent_dimensions = $this->get_dimensions( $librizent_attachment_id ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><strong><?php echo esc_html( librizent_format_bytes( $librizent_file_info['size'] ) ); ?></strong></td><td><?php echo esc_html( absint( $librizent_dimensions['width'] ) . ' × ' . absint( $librizent_dimensions['height'] ) . ' px' ); ?></td><td><?php echo esc_html( $librizent_attachment_id ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>

		<?php elseif ( 'filenames' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Potentially poor filenames', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'These names look camera-, screenshot-, or app-generated. This is a review signal, not a claim that the filename is definitely bad. Consider using descriptive filenames for future uploads.', 'librizent-media-library-health' ); ?></p>
				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No potentially poor filenames were found in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Image', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Filename', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Suggestion', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><?php echo esc_html( $librizent_attachment_id ); ?></td><td><?php esc_html_e( 'Consider using a descriptive filename. Librizent will not rename this file.', 'librizent-media-library-health' ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>

		<?php elseif ( 'dimensions' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Missing or incomplete image dimensions', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Reliable image dimensions help WordPress and themes reserve layout space and make better media decisions. These items have missing attachment dimension metadata or dimensions that could not be determined.', 'librizent-media-library-health' ); ?></p>
				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No dimension issues were found in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Image', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Filename', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Dimensions / status', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'File type', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); $librizent_dimensions = $this->get_dimensions( $librizent_attachment_id ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><?php echo esc_html( $librizent_attachment_id ); ?></td><td><strong><?php echo esc_html( absint( $librizent_dimensions['width'] ) . ' × ' . absint( $librizent_dimensions['height'] ) . ' px' ); ?></strong><br /><?php echo esc_html( $librizent_dimensions['status'] ); ?></td><td><?php echo esc_html( (string) get_post_mime_type( $librizent_attachment_id ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>

		<?php elseif ( 'files' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Missing or unreadable local files', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'These attachment records do not currently resolve to a readable local source file. This can happen after a manual file move, incomplete migration, restore problem, or storage configuration change. If your site intentionally offloads media, verify the storage integration before treating a result as broken.', 'librizent-media-library-health' ); ?></p>
				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No missing or unreadable local files were found in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Preview', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'File type', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Status', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Action', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); $librizent_edit_link = get_edit_post_link( $librizent_attachment_id, 'raw' ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><?php echo esc_html( $librizent_attachment_id ); ?></td><td><?php echo esc_html( (string) get_post_mime_type( $librizent_attachment_id ) ); ?></td><td><strong><?php esc_html_e( 'Local file unavailable', 'librizent-media-library-health' ); ?></strong></td><td><?php if ( $librizent_edit_link ) : ?><a class="button button-small" href="<?php echo esc_url( $librizent_edit_link ); ?>"><?php esc_html_e( 'View Attachment', 'librizent-media-library-health' ); ?></a><?php else : ?><?php esc_html_e( 'No edit link available', 'librizent-media-library-health' ); ?><?php endif; ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>

		<?php elseif ( 'duplicates' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Possible duplicate files', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Smaller readable files are compared by SHA-256 hash. Larger files use a conservative metadata signature. Results are possible duplicates for manual review; nothing is deleted automatically.', 'librizent-media-library-health' ); ?></p>
				<?php
				$librizent_group_lookup = array();
				foreach ( $results['duplicate_groups'] as $librizent_group_name => $librizent_group_ids ) {
					foreach ( $librizent_group_ids as $librizent_group_id ) {
						$librizent_group_lookup[ absint( $librizent_group_id ) ] = $librizent_group_name;
					}
				}
				?>
				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No possible duplicates were found in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Preview', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Filename', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'File size', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Dimensions', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Upload date', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Possible duplicate group', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); $librizent_dimensions = wp_attachment_is_image( $librizent_attachment_id ) ? $this->get_dimensions( $librizent_attachment_id ) : array( 'width' => 0, 'height' => 0 ); $post = get_post( $librizent_attachment_id ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><?php echo esc_html( librizent_format_bytes( $librizent_file_info['size'] ) ); ?></td><td><?php echo esc_html( absint( $librizent_dimensions['width'] ) . ' × ' . absint( $librizent_dimensions['height'] ) . ' px' ); ?></td><td><?php echo $post ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $post->post_date_gmt . ' UTC' ) ) ) : esc_html__( 'Unknown', 'librizent-media-library-health' ); ?></td><td><?php echo esc_html( isset( $librizent_group_lookup[ $librizent_attachment_id ] ) ? $librizent_group_lookup[ $librizent_attachment_id ] : __( 'Possible Duplicate', 'librizent-media-library-health' ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>

		<?php elseif ( 'unused' === $tab ) : ?>
			<section class="librizent-section">
				<h2><?php esc_html_e( 'Possibly Unused Media', 'librizent-media-library-health' ); ?></h2>
				<div class="notice notice-warning inline librizent-inline-notice"><p><?php esc_html_e( '“Possibly Unused” is not proof that a file is unused. Media can be referenced in custom fields, theme options, page builders, CSS, JavaScript, WooCommerce data, or external integrations that this scanner does not inspect.', 'librizent-media-library-health' ); ?></p></div>
				<p><?php esc_html_e( 'The scan checks attachment relationships, featured-image usage, and common references in post/page content. Always review an item in context before making any decision.', 'librizent-media-library-health' ); ?></p>

				<?php
				$librizent_review_id = isset( $_GET['review'] ) ? absint( wp_unslash( $_GET['review'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only review panel.
				$librizent_unused_ids = isset( $results['issues']['possibly_unused'] ) ? array_map( 'absint', $results['issues']['possibly_unused'] ) : array();
				if ( $librizent_review_id && in_array( $librizent_review_id, $librizent_unused_ids, true ) ) :
					$librizent_usage = $this->get_usage( $librizent_review_id );
					?>
					<div class="librizent-review-panel">
						<h3><?php echo esc_html( sprintf( /* translators: %d: attachment ID. */ __( 'Usage review for attachment #%d', 'librizent-media-library-health' ), $librizent_review_id ) ); ?></h3>
						<?php if ( empty( $librizent_usage['confirmed'] ) && empty( $librizent_usage['possible'] ) ) : ?>
							<p><strong><?php esc_html_e( 'No usage was found by Librizent’s limited WordPress-native checks.', 'librizent-media-library-health' ); ?></strong> <?php esc_html_e( 'This still does not prove the file is unused.', 'librizent-media-library-health' ); ?></p>
						<?php else : ?>
							<?php if ( ! empty( $librizent_usage['confirmed'] ) ) : ?><h4><?php esc_html_e( 'Confirmed relationships', 'librizent-media-library-health' ); ?></h4><ul><?php foreach ( $librizent_usage['confirmed'] as $librizent_usage_item ) : ?><li><?php echo esc_html( $librizent_usage_item['label'] ); ?></li><?php endforeach; ?></ul><?php endif; ?>
							<?php if ( ! empty( $librizent_usage['possible'] ) ) : ?><h4><?php esc_html_e( 'Possible content usage', 'librizent-media-library-health' ); ?></h4><ul><?php foreach ( $librizent_usage['possible'] as $librizent_usage_item ) : ?><li><?php echo esc_html( $librizent_usage_item['label'] ); ?></li><?php endforeach; ?></ul><?php endif; ?>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( empty( $librizent_page_data['ids'] ) ) : ?><p class="librizent-empty-state"><?php esc_html_e( 'No media was marked “Possibly Unused” in the latest scan.', 'librizent-media-library-health' ); ?></p><?php else : ?>
				<div class="librizent-table-wrap"><table class="widefat striped librizent-table"><thead><tr><th><?php esc_html_e( 'Preview', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Filename', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Attachment ID', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Upload date', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Status', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Actions', 'librizent-media-library-health' ); ?></th></tr></thead><tbody>
				<?php foreach ( $librizent_page_data['ids'] as $librizent_attachment_id ) : $librizent_file_info = $this->get_file_info( $librizent_attachment_id ); $post = get_post( $librizent_attachment_id ); $librizent_edit_link = get_edit_post_link( $librizent_attachment_id, 'raw' ); ?>
				<tr><td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td><td><?php echo esc_html( $librizent_file_info['filename'] ); ?></td><td><?php echo esc_html( $librizent_attachment_id ); ?></td><td><?php echo $post ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $post->post_date_gmt . ' UTC' ) ) ) : esc_html__( 'Unknown', 'librizent-media-library-health' ); ?></td><td><strong><?php esc_html_e( 'Possibly Unused', 'librizent-media-library-health' ); ?></strong></td><td><a class="button button-small" href="<?php echo esc_url( librizent_admin_url( 'librizent-health', array( 'tab' => 'unused', 'review' => $librizent_attachment_id ) ) ); ?>"><?php esc_html_e( 'Review', 'librizent-media-library-health' ); ?></a> <?php if ( $librizent_edit_link ) : ?><a class="button button-small" href="<?php echo esc_url( $librizent_edit_link ); ?>"><?php esc_html_e( 'View Attachment', 'librizent-media-library-health' ); ?></a><?php endif; ?></td></tr>
				<?php endforeach; ?>
				</tbody></table></div>
				<?php endif; $this->render_pagination( $librizent_page_data['page'], $librizent_page_data['total_pages'] ); ?>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</div>
