<?php
/**
 * Scan History view.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$librizent_latest        = isset( $history[0] ) && is_array( $history[0] ) ? $history[0] : array();
$librizent_previous      = isset( $history[1] ) && is_array( $history[1] ) ? $history[1] : array();
$librizent_latest_score  = isset( $librizent_latest['score'] ) ? absint( $librizent_latest['score'] ) : null;
$librizent_score_change  = null;
$librizent_latest_stats  = isset( $librizent_latest['stats'] ) && is_array( $librizent_latest['stats'] ) ? $librizent_latest['stats'] : array();
$librizent_latest_issues = 0;

foreach ( array( 'missing_alt', 'oversized', 'large_file_size', 'missing_dimensions', 'poor_filename', 'duplicates', 'possibly_unused', 'inaccessible_files' ) as $librizent_issue_key ) {
	$librizent_latest_issues += absint( isset( $librizent_latest_stats[ $librizent_issue_key ] ) ? $librizent_latest_stats[ $librizent_issue_key ] : 0 );
}

if ( null !== $librizent_latest_score && isset( $librizent_previous['score'] ) ) {
	$librizent_score_change = $librizent_latest_score - absint( $librizent_previous['score'] );
}

$librizent_notice = isset( $_GET['librizent_notice'] ) ? sanitize_key( wp_unslash( $_GET['librizent_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice state.
?>
<div class="wrap librizent-wrap">
	<header class="librizent-page-header">
		<div class="librizent-page-header__content">
			<div class="librizent-brand-line">
				<span class="librizent-brand-mark librizent-brand-mark--small" aria-hidden="true"><span class="dashicons dashicons-backup"></span></span>
				<span class="librizent-eyebrow"><?php esc_html_e( 'Progress Tracking', 'librizent-media-library-health' ); ?></span>
				<span class="librizent-version-badge"><?php echo esc_html( 'v' . LIBRIZENT_VERSION ); ?></span>
			</div>
			<h1><?php esc_html_e( 'Scan History', 'librizent-media-library-health' ); ?></h1>
			<p class="librizent-lead"><?php esc_html_e( 'Compare recent Media Health snapshots and see whether your library is improving without storing duplicate full scan datasets.', 'librizent-media-library-health' ); ?></p>
		</div>
		<a class="button librizent-header-action" href="<?php echo esc_url( librizent_admin_url( 'librizent' ) ); ?>"><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e( 'Run New Scan', 'librizent-media-library-health' ); ?></a>
	</header>

	<?php if ( 'history_cleared' === $librizent_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Librizent scan history was cleared. Your latest full scan results were not deleted.', 'librizent-media-library-health' ); ?></p></div>
	<?php endif; ?>

	<?php if ( empty( $history ) ) : ?>
		<section class="librizent-empty-dashboard" aria-labelledby="librizent-history-empty-title">
			<div class="librizent-empty-dashboard__icon"><span class="dashicons dashicons-backup" aria-hidden="true"></span></div>
			<div>
				<h2 id="librizent-history-empty-title"><?php esc_html_e( 'Your next completed scan will start the history.', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Librizent keeps up to 10 compact scan summaries locally. No history is sent off-site, and full issue lists are not duplicated here.', 'librizent-media-library-health' ); ?></p>
				<a class="button button-primary librizent-save-settings" href="<?php echo esc_url( librizent_admin_url( 'librizent' ) ); ?>"><?php esc_html_e( 'Go to Dashboard', 'librizent-media-library-health' ); ?></a>
			</div>
		</section>
	<?php else : ?>
		<div class="librizent-insight-grid librizent-history-summary" aria-label="<?php esc_attr_e( 'Scan history summary', 'librizent-media-library-health' ); ?>">
			<div class="librizent-insight-card">
				<span class="librizent-insight-card__icon dashicons dashicons-backup" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Scans retained', 'librizent-media-library-health' ); ?></span><strong><?php echo esc_html( number_format_i18n( count( $history ) ) ); ?></strong></div>
			</div>
			<div class="librizent-insight-card librizent-insight-card--positive">
				<span class="librizent-insight-card__icon dashicons dashicons-chart-line" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Latest health score', 'librizent-media-library-health' ); ?></span><strong><?php echo esc_html( null !== $librizent_latest_score ? $librizent_latest_score . '/100' : '-' ); ?></strong></div>
			</div>
			<div class="librizent-insight-card librizent-insight-card--attention">
				<span class="librizent-insight-card__icon dashicons dashicons-warning" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Latest issue signals', 'librizent-media-library-health' ); ?></span><strong><?php echo esc_html( number_format_i18n( $librizent_latest_issues ) ); ?></strong></div>
			</div>
			<div class="librizent-insight-card">
				<span class="librizent-insight-card__icon dashicons dashicons-controls-repeat" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Score change', 'librizent-media-library-health' ); ?></span><strong><?php echo null === $librizent_score_change ? esc_html__( 'No baseline', 'librizent-media-library-health' ) : esc_html( ( $librizent_score_change > 0 ? '+' : '' ) . $librizent_score_change ); ?></strong></div>
			</div>
		</div>

		<section class="librizent-workspace-card" aria-labelledby="librizent-history-title">
			<div class="librizent-workspace-toolbar librizent-history-toolbar">
				<div>
					<span class="librizent-eyebrow"><?php esc_html_e( 'Local scan snapshots', 'librizent-media-library-health' ); ?></span>
					<h2 id="librizent-history-title"><?php esc_html_e( 'Recent scan performance', 'librizent-media-library-health' ); ?></h2>
					<p><?php esc_html_e( 'Each row is a compact summary captured when a manual scan completes.', 'librizent-media-library-health' ); ?></p>
				</div>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="librizent-history-clear-form">
					<input type="hidden" name="action" value="librizent_clear_history" />
					<?php wp_nonce_field( 'librizent_clear_history' ); ?>
					<button type="submit" class="button librizent-danger-soft"><span class="dashicons dashicons-trash" aria-hidden="true"></span><?php esc_html_e( 'Clear History', 'librizent-media-library-health' ); ?></button>
				</form>
			</div>

			<div class="librizent-table-wrap">
				<table class="widefat striped librizent-table librizent-history-table">
					<thead><tr><th><?php esc_html_e( 'Completed', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Health Score', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Total Media', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Issue Signals', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Duration', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Trend', 'librizent-media-library-health' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $history as $librizent_index => $librizent_entry ) : ?>
						<?php
						$librizent_entry_stats = isset( $librizent_entry['stats'] ) && is_array( $librizent_entry['stats'] ) ? $librizent_entry['stats'] : array();
						$librizent_entry_score = absint( isset( $librizent_entry['score'] ) ? $librizent_entry['score'] : 0 );
						$librizent_issue_total = 0;
						foreach ( array( 'missing_alt', 'oversized', 'large_file_size', 'missing_dimensions', 'poor_filename', 'duplicates', 'possibly_unused', 'inaccessible_files' ) as $librizent_issue_key ) {
							$librizent_issue_total += absint( isset( $librizent_entry_stats[ $librizent_issue_key ] ) ? $librizent_entry_stats[ $librizent_issue_key ] : 0 );
						}
						$librizent_older      = isset( $history[ $librizent_index + 1 ] ) && is_array( $history[ $librizent_index + 1 ] ) ? $history[ $librizent_index + 1 ] : array();
						$librizent_trend      = isset( $librizent_older['score'] ) ? $librizent_entry_score - absint( $librizent_older['score'] ) : null;
						$librizent_duration   = absint( isset( $librizent_entry['duration'] ) ? $librizent_entry['duration'] : 0 );
						$librizent_completed  = absint( isset( $librizent_entry['completed_at'] ) ? $librizent_entry['completed_at'] : 0 );
						?>
						<tr>
							<td><strong><?php echo $librizent_completed ? esc_html( wp_date( get_option( 'date_format' ), $librizent_completed ) ) : esc_html__( 'Unknown', 'librizent-media-library-health' ); ?></strong><span class="librizent-table-subtext"><?php echo $librizent_completed ? esc_html( wp_date( get_option( 'time_format' ), $librizent_completed ) ) : ''; ?></span></td>
							<td><span class="librizent-score-badge"><?php echo esc_html( $librizent_entry_score ); ?><small>/100</small></span></td>
							<td><?php echo esc_html( number_format_i18n( absint( isset( $librizent_entry_stats['total'] ) ? $librizent_entry_stats['total'] : 0 ) ) ); ?></td>
							<td><strong><?php echo esc_html( number_format_i18n( $librizent_issue_total ) ); ?></strong><span class="librizent-table-subtext"><?php esc_html_e( 'across 8 health checks', 'librizent-media-library-health' ); ?></span></td>
							<td><?php echo esc_html( $librizent_duration > 0 ? human_time_diff( 0, $librizent_duration ) : __( 'Under 1 second', 'librizent-media-library-health' ) ); ?></td>
							<td>
								<?php if ( null === $librizent_trend ) : ?>
									<span class="librizent-trend librizent-trend--neutral"><?php esc_html_e( 'Baseline', 'librizent-media-library-health' ); ?></span>
								<?php elseif ( $librizent_trend > 0 ) : ?>
									<span class="librizent-trend librizent-trend--up"><span class="dashicons dashicons-arrow-up-alt" aria-hidden="true"></span><?php echo esc_html( '+' . $librizent_trend ); ?></span>
								<?php elseif ( $librizent_trend < 0 ) : ?>
									<span class="librizent-trend librizent-trend--down"><span class="dashicons dashicons-arrow-down-alt" aria-hidden="true"></span><?php echo esc_html( (string) $librizent_trend ); ?></span>
								<?php else : ?>
									<span class="librizent-trend librizent-trend--neutral"><?php esc_html_e( 'No change', 'librizent-media-library-health' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</section>

		<div class="librizent-explainer-card">
			<span class="dashicons dashicons-database" aria-hidden="true"></span>
			<div><h2><?php esc_html_e( 'Lightweight by design', 'librizent-media-library-health' ); ?></h2><p><?php esc_html_e( 'History stores only timestamps, score, duration, and aggregate counts for up to 10 scans. Clearing history removes these summaries only; it does not delete media or your latest detailed scan results.', 'librizent-media-library-health' ); ?></p></div>
		</div>
	<?php endif; ?>
</div>
