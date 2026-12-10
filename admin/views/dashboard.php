<?php
/**
 * Dashboard view.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$librizent_has_results = ! empty( $results['stats'] ) && is_array( $results['stats'] );
$librizent_stats       = $librizent_has_results ? $results['stats'] : array();
$librizent_score       = $librizent_has_results && isset( $results['health']['score'] ) ? absint( $results['health']['score'] ) : null;

$librizent_score_label = __( 'Not scanned yet', 'librizent-media-library-health' );
if ( null !== $librizent_score ) {
	if ( $librizent_score >= 85 ) {
		$librizent_score_label = __( 'Excellent', 'librizent-media-library-health' );
	} elseif ( $librizent_score >= 70 ) {
		$librizent_score_label = __( 'Good', 'librizent-media-library-health' );
	} elseif ( $librizent_score >= 50 ) {
		$librizent_score_label = __( 'Needs attention', 'librizent-media-library-health' );
	} else {
		$librizent_score_label = __( 'Action recommended', 'librizent-media-library-health' );
	}
}

$librizent_summary_cards = array(
	array( 'key' => 'total', 'label' => __( 'Total Media', 'librizent-media-library-health' ), 'icon' => 'dashicons-admin-media' ),
	array( 'key' => 'images', 'label' => __( 'Images', 'librizent-media-library-health' ), 'icon' => 'dashicons-format-image' ),
	array( 'key' => 'videos', 'label' => __( 'Videos', 'librizent-media-library-health' ), 'icon' => 'dashicons-video-alt3' ),
	array( 'key' => 'audios', 'label' => __( 'Audio', 'librizent-media-library-health' ), 'icon' => 'dashicons-format-audio' ),
	array( 'key' => 'documents', 'label' => __( 'Documents', 'librizent-media-library-health' ), 'icon' => 'dashicons-media-document' ),
);

$librizent_issue_cards = array(
	array( 'key' => 'missing_alt', 'tab' => 'alt', 'label' => __( 'Missing ALT Text', 'librizent-media-library-health' ), 'description' => __( 'Images with completely empty ALT values.', 'librizent-media-library-health' ), 'icon' => 'dashicons-editor-textcolor' ),
	array( 'key' => 'oversized', 'tab' => 'large', 'label' => __( 'Oversized Images', 'librizent-media-library-health' ), 'description' => __( 'Images exceeding your configured dimension threshold.', 'librizent-media-library-health' ), 'icon' => 'dashicons-image-crop' ),
	array( 'key' => 'large_file_size', 'tab' => 'file-size', 'label' => __( 'Heavy Image Files', 'librizent-media-library-health' ), 'description' => __( 'Readable local images exceeding your configured file-size threshold.', 'librizent-media-library-health' ), 'icon' => 'dashicons-performance' ),
	array( 'key' => 'missing_dimensions', 'tab' => 'dimensions', 'label' => __( 'Missing Dimensions', 'librizent-media-library-health' ), 'description' => __( 'Images with incomplete or unavailable dimension metadata.', 'librizent-media-library-health' ), 'icon' => 'dashicons-editor-expand' ),
	array( 'key' => 'poor_filename', 'tab' => 'filenames', 'label' => __( 'Poor File Names', 'librizent-media-library-health' ), 'description' => __( 'Potentially generic camera, screenshot, or app-generated names.', 'librizent-media-library-health' ), 'icon' => 'dashicons-tag' ),
	array( 'key' => 'inaccessible_files', 'tab' => 'files', 'label' => __( 'Missing or Unreadable Files', 'librizent-media-library-health' ), 'description' => __( 'Attachments whose local source file could not be found or read.', 'librizent-media-library-health' ), 'icon' => 'dashicons-warning' ),
	array( 'key' => 'duplicates', 'tab' => 'duplicates', 'label' => __( 'Possible Duplicates', 'librizent-media-library-health' ), 'description' => __( 'Files that appear similar enough to deserve a manual review.', 'librizent-media-library-health' ), 'icon' => 'dashicons-images-alt2' ),
	array( 'key' => 'possibly_unused', 'tab' => 'unused', 'label' => __( 'Possibly Unused', 'librizent-media-library-health' ), 'description' => __( 'Media not found by Librizent’s conservative native usage checks.', 'librizent-media-library-health' ), 'icon' => 'dashicons-visibility' ),
);
?>
<div class="wrap librizent-wrap">
	<header class="librizent-page-header librizent-page-header--hero">
		<div class="librizent-page-header__content">
			<div class="librizent-brand-line">
				<span class="librizent-brand-mark" aria-hidden="true"><span class="dashicons dashicons-format-gallery"></span></span>
				<span class="librizent-eyebrow"><?php esc_html_e( 'Media Library Health', 'librizent-media-library-health' ); ?></span>
				<span class="librizent-version-badge"><?php echo esc_html( 'v' . LIBRIZENT_VERSION ); ?></span>
			</div>
			<h1><?php esc_html_e( 'A clearer view of your Media Library.', 'librizent-media-library-health' ); ?></h1>
			<p class="librizent-lead"><?php esc_html_e( 'Find hidden media problems, understand what needs attention, and review every issue safely before making changes.', 'librizent-media-library-health' ); ?></p>
			<div class="librizent-hero-actions">
				<button type="button" class="button button-primary librizent-primary-action" id="librizent-run-scan">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Run Media Health Scan', 'librizent-media-library-health' ); ?></span>
				</button>
				<a class="button librizent-secondary-action" href="<?php echo esc_url( librizent_admin_url( 'librizent-health' ) ); ?>"><?php esc_html_e( 'Review Media Health', 'librizent-media-library-health' ); ?></a>
			</div>
		</div>
		<div class="librizent-hero-art" aria-hidden="true">
			<span class="librizent-orb librizent-orb--one"></span>
			<span class="librizent-orb librizent-orb--two"></span>
			<span class="librizent-hero-icon dashicons dashicons-format-gallery"></span>
		</div>
	</header>

	<div id="librizent-scan-progress" class="librizent-progress-wrap" hidden>
		<div class="librizent-progress-meta">
			<strong><?php esc_html_e( 'Scanning Media Library', 'librizent-media-library-health' ); ?></strong>
			<span class="librizent-progress-text" aria-live="polite"></span>
		</div>
		<div class="librizent-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="<?php esc_attr_e( 'Media scan progress', 'librizent-media-library-health' ); ?>">
			<span class="librizent-progress-bar" style="width:0%"></span>
		</div>
		<p class="librizent-progress-help"><?php esc_html_e( 'You can keep this page open while Librizent processes the library in small, safe batches.', 'librizent-media-library-health' ); ?></p>
	</div>

	<?php if ( ! $librizent_has_results ) : ?>
		<section class="librizent-empty-dashboard" aria-labelledby="librizent-first-scan-title">
			<div class="librizent-empty-dashboard__icon"><span class="dashicons dashicons-chart-area" aria-hidden="true"></span></div>
			<div>
				<h2 id="librizent-first-scan-title"><?php esc_html_e( 'Your first health snapshot is one scan away.', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Librizent only scans when you ask it to. No media is deleted, renamed, compressed, replaced, or automatically edited.', 'librizent-media-library-health' ); ?></p>
			</div>
		</section>
	<?php else : ?>
		<section class="librizent-dashboard-overview" aria-labelledby="librizent-health-overview-title">
			<div class="librizent-score-panel">
				<div class="librizent-score-ring" style="--librizent-score: <?php echo esc_attr( min( 100, $librizent_score ) ); ?>;" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: health score. */ __( 'Media Health Score: %d out of 100', 'librizent-media-library-health' ), $librizent_score ) ); ?>">
					<div class="librizent-score-ring__inner">
						<strong><?php echo esc_html( $librizent_score ); ?></strong>
						<span><?php esc_html_e( '/ 100', 'librizent-media-library-health' ); ?></span>
					</div>
				</div>
				<div class="librizent-score-copy">
					<span class="librizent-eyebrow"><?php esc_html_e( 'Overall Media Health', 'librizent-media-library-health' ); ?></span>
					<h2 id="librizent-health-overview-title"><?php echo esc_html( $librizent_score_label ); ?></h2>
					<p><?php echo esc_html( isset( $results['health']['methodology'] ) ? $results['health']['methodology'] : '' ); ?></p>
					<a href="<?php echo esc_url( librizent_admin_url( 'librizent-health' ) ); ?>" class="librizent-text-link"><?php esc_html_e( 'See score breakdown', 'librizent-media-library-health' ); ?> <span aria-hidden="true">→</span></a>
				</div>
			</div>
			<div class="librizent-scan-meta-card">
				<span class="librizent-scan-meta-card__icon dashicons dashicons-clock" aria-hidden="true"></span>
				<div>
					<span class="librizent-card-label"><?php esc_html_e( 'Last completed scan', 'librizent-media-library-health' ); ?></span>
					<strong><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), absint( $results['completed_at'] ) ) ); ?></strong>
					<p><?php esc_html_e( 'Results stay unchanged until you run another manual scan.', 'librizent-media-library-health' ); ?></p>
				</div>
			</div>
		</section>

		<section class="librizent-section-block" aria-labelledby="librizent-library-summary-title">
			<div class="librizent-section-heading">
				<div>
					<span class="librizent-eyebrow"><?php esc_html_e( 'Library snapshot', 'librizent-media-library-health' ); ?></span>
					<h2 id="librizent-library-summary-title"><?php esc_html_e( 'What Librizent scanned', 'librizent-media-library-health' ); ?></h2>
				</div>
			</div>
			<div class="librizent-card-grid librizent-card-grid--counts">
				<?php foreach ( $librizent_summary_cards as $librizent_card ) : ?>
					<div class="librizent-stat-card">
						<span class="librizent-stat-icon dashicons <?php echo esc_attr( $librizent_card['icon'] ); ?>" aria-hidden="true"></span>
						<div><strong><?php echo esc_html( isset( $librizent_stats[ $librizent_card['key'] ] ) ? absint( $librizent_stats[ $librizent_card['key'] ] ) : 0 ); ?></strong><span><?php echo esc_html( $librizent_card['label'] ); ?></span></div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="librizent-section-block" aria-labelledby="librizent-issues-title">
			<div class="librizent-section-heading">
				<div>
					<span class="librizent-eyebrow"><?php esc_html_e( 'Review queue', 'librizent-media-library-health' ); ?></span>
					<h2 id="librizent-issues-title"><?php esc_html_e( 'Issues affecting media health', 'librizent-media-library-health' ); ?></h2>
					<p><?php esc_html_e( 'Open any category to inspect the exact media items behind the count.', 'librizent-media-library-health' ); ?></p>
				</div>
			</div>
			<div class="librizent-card-grid librizent-card-grid--issues">
				<?php foreach ( $librizent_issue_cards as $librizent_card ) : ?>
					<a class="librizent-issue-card" href="<?php echo esc_url( librizent_admin_url( 'librizent-health', array( 'tab' => $librizent_card['tab'] ) ) ); ?>">
						<span class="librizent-issue-card__icon dashicons <?php echo esc_attr( $librizent_card['icon'] ); ?>" aria-hidden="true"></span>
						<span class="librizent-issue-card__content">
							<span class="librizent-issue-card__top"><strong><?php echo esc_html( isset( $librizent_stats[ $librizent_card['key'] ] ) ? absint( $librizent_stats[ $librizent_card['key'] ] ) : 0 ); ?></strong><span class="librizent-review-chip"><?php esc_html_e( 'Review', 'librizent-media-library-health' ); ?></span></span>
							<span class="librizent-issue-card__label"><?php echo esc_html( $librizent_card['label'] ); ?></span>
							<span class="librizent-issue-card__description"><?php echo esc_html( $librizent_card['description'] ); ?></span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="librizent-section-block" aria-labelledby="librizent-tools-title">
			<div class="librizent-section-heading">
				<div>
					<span class="librizent-eyebrow"><?php esc_html_e( 'Explore deeper', 'librizent-media-library-health' ); ?></span>
					<h2 id="librizent-tools-title"><?php esc_html_e( 'Turn scan data into useful review workflows', 'librizent-media-library-health' ); ?></h2>
				</div>
			</div>
			<div class="librizent-feature-links">
				<a class="librizent-feature-link" href="<?php echo esc_url( librizent_admin_url( 'librizent-usage' ) ); ?>">
					<span class="librizent-feature-link__icon dashicons dashicons-networking" aria-hidden="true"></span>
					<span><strong><?php esc_html_e( 'Media Usage', 'librizent-media-library-health' ); ?></strong><small><?php esc_html_e( 'Review usage signals and investigate possibly unused files.', 'librizent-media-library-health' ); ?></small></span>
					<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</a>
				<a class="librizent-feature-link librizent-feature-link--orange" href="<?php echo esc_url( librizent_admin_url( 'librizent-history' ) ); ?>">
					<span class="librizent-feature-link__icon dashicons dashicons-backup" aria-hidden="true"></span>
					<span><strong><?php esc_html_e( 'Scan History', 'librizent-media-library-health' ); ?></strong><small><?php esc_html_e( 'Compare recent Health Scores and issue trends over time.', 'librizent-media-library-health' ); ?></small></span>
					<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</a>
			</div>
		</section>

		<?php if ( ! empty( $librizent_stats['inaccessible_files'] ) ) : ?>
			<div class="notice notice-warning inline librizent-inline-notice">
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of files that could not be read. */
							_n( '%d local media file could not be read for file-level checks.', '%d local media files could not be read for file-level checks.', absint( $librizent_stats['inaccessible_files'] ), 'librizent-media-library-health' ),
							absint( $librizent_stats['inaccessible_files'] )
						)
					);
					?>
				</p>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
