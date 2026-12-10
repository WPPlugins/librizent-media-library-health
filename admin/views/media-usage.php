<?php
/**
 * Media Usage view.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$librizent_has_results          = ! empty( $results['stats'] ) && is_array( $results['stats'] );
$librizent_stats                = $librizent_has_results ? $results['stats'] : array();
$librizent_issues               = $librizent_has_results && isset( $results['issues'] ) && is_array( $results['issues'] ) ? $results['issues'] : array();
$librizent_usage_found_ids      = isset( $librizent_issues['usage_found'] ) && is_array( $librizent_issues['usage_found'] ) ? array_values( array_filter( array_map( 'absint', $librizent_issues['usage_found'] ) ) ) : array();
$librizent_possibly_unused_ids  = isset( $librizent_issues['possibly_unused'] ) && is_array( $librizent_issues['possibly_unused'] ) ? array_values( array_filter( array_map( 'absint', $librizent_issues['possibly_unused'] ) ) ) : array();
$librizent_has_usage_index      = array_key_exists( 'usage_found', $librizent_issues );
$librizent_total_scanned        = absint( isset( $librizent_stats['total'] ) ? $librizent_stats['total'] : 0 );
$librizent_usage_found_count    = isset( $librizent_stats['usage_found'] ) ? absint( $librizent_stats['usage_found'] ) : max( 0, $librizent_total_scanned - count( $librizent_possibly_unused_ids ) );
$librizent_possibly_unused_count = absint( isset( $librizent_stats['possibly_unused'] ) ? $librizent_stats['possibly_unused'] : count( $librizent_possibly_unused_ids ) );
$librizent_review_id            = isset( $_GET['review'] ) ? absint( wp_unslash( $_GET['review'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only review state.
$librizent_review_usage         = array();
$librizent_review_post          = $librizent_review_id ? get_post( $librizent_review_id ) : null;

if ( $librizent_review_post && 'attachment' === $librizent_review_post->post_type ) {
	$librizent_review_usage = $this->get_usage( $librizent_review_id );
} else {
	$librizent_review_id = 0;
}

$librizent_attachment_counts = wp_count_posts( 'attachment' );
$librizent_current_media_count = isset( $librizent_attachment_counts->inherit ) ? absint( $librizent_attachment_counts->inherit ) : 0;

$librizent_filters = array(
	'all'    => array(
		'label' => __( 'All Media', 'librizent-media-library-health' ),
		'count' => $librizent_current_media_count,
	),
	'used'   => array(
		'label' => __( 'Usage Found', 'librizent-media-library-health' ),
		'count' => $librizent_usage_found_count,
	),
	'unused' => array(
		'label' => __( 'Possibly Unused', 'librizent-media-library-health' ),
		'count' => $librizent_possibly_unused_count,
	),
);
?>
<div class="wrap librizent-wrap">
	<header class="librizent-page-header">
		<div class="librizent-page-header__content">
			<div class="librizent-brand-line">
				<span class="librizent-brand-mark librizent-brand-mark--small" aria-hidden="true"><span class="dashicons dashicons-networking"></span></span>
				<span class="librizent-eyebrow"><?php esc_html_e( 'Usage Intelligence', 'librizent-media-library-health' ); ?></span>
				<span class="librizent-version-badge"><?php echo esc_html( 'v' . LIBRIZENT_VERSION ); ?></span>
			</div>
			<h1><?php esc_html_e( 'Media Usage', 'librizent-media-library-health' ); ?></h1>
			<p class="librizent-lead"><?php esc_html_e( 'Review where WordPress-native signals suggest media is being used, and investigate items that need a closer look.', 'librizent-media-library-health' ); ?></p>
		</div>
		<a class="button librizent-header-action" href="<?php echo esc_url( librizent_admin_url( 'librizent' ) ); ?>">
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<?php esc_html_e( 'Run a fresh scan', 'librizent-media-library-health' ); ?>
		</a>
	</header>

	<?php if ( ! $librizent_has_results ) : ?>
		<section class="librizent-empty-dashboard" aria-labelledby="librizent-usage-empty-title">
			<div class="librizent-empty-dashboard__icon"><span class="dashicons dashicons-networking" aria-hidden="true"></span></div>
			<div>
				<h2 id="librizent-usage-empty-title"><?php esc_html_e( 'Run a Media Health scan to build usage insights.', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Librizent records only the minimum usage classification needed for review. It does not alter or delete your media.', 'librizent-media-library-health' ); ?></p>
				<a class="button button-primary librizent-save-settings" href="<?php echo esc_url( librizent_admin_url( 'librizent' ) ); ?>"><?php esc_html_e( 'Go to Dashboard', 'librizent-media-library-health' ); ?></a>
			</div>
		</section>
	<?php else : ?>
		<div class="librizent-insight-grid" aria-label="<?php esc_attr_e( 'Media usage summary', 'librizent-media-library-health' ); ?>">
			<div class="librizent-insight-card">
				<span class="librizent-insight-card__icon dashicons dashicons-admin-media" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Media scanned', 'librizent-media-library-health' ); ?></span><strong><?php echo esc_html( number_format_i18n( $librizent_total_scanned ) ); ?></strong></div>
			</div>
			<div class="librizent-insight-card librizent-insight-card--positive">
				<span class="librizent-insight-card__icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Usage found', 'librizent-media-library-health' ); ?></span><strong><?php echo esc_html( number_format_i18n( $librizent_usage_found_count ) ); ?></strong></div>
			</div>
			<div class="librizent-insight-card librizent-insight-card--attention">
				<span class="librizent-insight-card__icon dashicons dashicons-visibility" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Possibly unused', 'librizent-media-library-health' ); ?></span><strong><?php echo esc_html( number_format_i18n( $librizent_possibly_unused_count ) ); ?></strong></div>
			</div>
			<div class="librizent-insight-card">
				<span class="librizent-insight-card__icon dashicons dashicons-clock" aria-hidden="true"></span>
				<div><span><?php esc_html_e( 'Latest scan', 'librizent-media-library-health' ); ?></span><strong class="librizent-insight-card__date"><?php echo esc_html( wp_date( get_option( 'date_format' ), absint( $results['completed_at'] ) ) ); ?></strong></div>
			</div>
		</div>

		<?php if ( ! $librizent_has_usage_index ) : ?>
			<div class="notice notice-info inline librizent-inline-notice"><p><?php esc_html_e( 'This scan was created before the Media Usage index was added. Run one fresh scan to enable the dedicated “Usage Found” filter. Existing “Possibly Unused” results remain available.', 'librizent-media-library-health' ); ?></p></div>
		<?php endif; ?>

		<div class="librizent-workspace-card">
			<div class="librizent-workspace-toolbar">
				<div>
					<span class="librizent-eyebrow"><?php esc_html_e( 'Latest scan classification', 'librizent-media-library-health' ); ?></span>
					<h2><?php esc_html_e( 'Usage review workspace', 'librizent-media-library-health' ); ?></h2>
				</div>
				<span class="librizent-review-chip"><?php echo esc_html( sprintf( /* translators: %d: number of displayed items. */ _n( '%d item', '%d items', absint( $usage_page['total'] ), 'librizent-media-library-health' ), absint( $usage_page['total'] ) ) ); ?></span>
			</div>

			<nav class="librizent-filter-tabs" aria-label="<?php esc_attr_e( 'Usage filters', 'librizent-media-library-health' ); ?>">
				<?php foreach ( $librizent_filters as $librizent_filter_key => $librizent_filter_data ) : ?>
					<?php
					$librizent_is_disabled = 'used' === $librizent_filter_key && ! $librizent_has_usage_index;
					$librizent_url         = librizent_admin_url( 'librizent-usage', array( 'status' => $librizent_filter_key ) );
					?>
					<?php if ( $librizent_is_disabled ) : ?>
						<span class="librizent-filter-tab is-disabled" aria-disabled="true"><?php echo esc_html( $librizent_filter_data['label'] ); ?> <span><?php echo esc_html( number_format_i18n( $librizent_filter_data['count'] ) ); ?></span></span>
					<?php else : ?>
						<a class="librizent-filter-tab <?php echo $filter === $librizent_filter_key ? 'is-active' : ''; ?>" href="<?php echo esc_url( $librizent_url ); ?>"<?php if ( $filter === $librizent_filter_key ) : ?> aria-current="page"<?php endif; ?>><?php echo esc_html( $librizent_filter_data['label'] ); ?> <span><?php echo esc_html( number_format_i18n( $librizent_filter_data['count'] ) ); ?></span></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</nav>

			<?php if ( $librizent_review_id ) : ?>
				<div class="librizent-usage-review" id="librizent-usage-review">
					<div class="librizent-usage-review__heading">
						<div>
							<span class="librizent-eyebrow"><?php esc_html_e( 'Live WordPress-native lookup', 'librizent-media-library-health' ); ?></span>
							<h3><?php echo esc_html( sprintf( /* translators: %d: attachment ID. */ __( 'Usage details for attachment #%d', 'librizent-media-library-health' ), $librizent_review_id ) ); ?></h3>
						</div>
						<a class="button" href="<?php echo esc_url( librizent_admin_url( 'librizent-usage', array( 'status' => $filter ) ) ); ?>"><?php esc_html_e( 'Close review', 'librizent-media-library-health' ); ?></a>
					</div>
					<?php if ( empty( $librizent_review_usage['confirmed'] ) && empty( $librizent_review_usage['possible'] ) ) : ?>
						<div class="librizent-usage-empty-signal"><span class="dashicons dashicons-warning" aria-hidden="true"></span><p><strong><?php esc_html_e( 'No usage was found by Librizent’s limited native checks.', 'librizent-media-library-health' ); ?></strong> <?php esc_html_e( 'This does not prove the file is unused; builders, custom fields, CSS, JavaScript, ecommerce data, theme settings, and integrations may reference media elsewhere.', 'librizent-media-library-health' ); ?></p></div>
					<?php else : ?>
						<div class="librizent-signal-columns">
							<div>
								<h4><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Confirmed relationships', 'librizent-media-library-health' ); ?></h4>
								<?php if ( empty( $librizent_review_usage['confirmed'] ) ) : ?><p class="librizent-muted-copy"><?php esc_html_e( 'No confirmed relationship was found.', 'librizent-media-library-health' ); ?></p><?php else : ?><ul><?php foreach ( $librizent_review_usage['confirmed'] as $librizent_usage_item ) : ?><li><?php echo esc_html( $librizent_usage_item['label'] ); ?></li><?php endforeach; ?></ul><?php endif; ?>
							</div>
							<div>
								<h4><span class="dashicons dashicons-search" aria-hidden="true"></span><?php esc_html_e( 'Possible content references', 'librizent-media-library-health' ); ?></h4>
								<?php if ( empty( $librizent_review_usage['possible'] ) ) : ?><p class="librizent-muted-copy"><?php esc_html_e( 'No common content reference was found.', 'librizent-media-library-health' ); ?></p><?php else : ?><ul><?php foreach ( $librizent_review_usage['possible'] as $librizent_usage_item ) : ?><li><?php echo esc_html( $librizent_usage_item['label'] ); ?></li><?php endforeach; ?></ul><?php endif; ?>
							</div>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( empty( $usage_page['ids'] ) ) : ?>
				<div class="librizent-empty-state librizent-empty-state--large">
					<span class="dashicons dashicons-filter" aria-hidden="true"></span>
					<p><?php esc_html_e( 'No media matches this usage filter.', 'librizent-media-library-health' ); ?></p>
				</div>
			<?php else : ?>
				<div class="librizent-table-wrap">
					<table class="widefat striped librizent-table librizent-usage-table">
						<thead><tr><th><?php esc_html_e( 'Preview', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Media', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Type', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Usage status', 'librizent-media-library-health' ); ?></th><th><?php esc_html_e( 'Actions', 'librizent-media-library-health' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( $usage_page['ids'] as $librizent_attachment_id ) : ?>
							<?php
							$librizent_file_info = $this->get_file_info( $librizent_attachment_id );
							$librizent_mime_type = (string) get_post_mime_type( $librizent_attachment_id );
							$librizent_edit_link = get_edit_post_link( $librizent_attachment_id, 'raw' );
							$librizent_is_unused = in_array( $librizent_attachment_id, $librizent_possibly_unused_ids, true );
							$librizent_is_used   = in_array( $librizent_attachment_id, $librizent_usage_found_ids, true );
							?>
							<tr>
								<td><?php $this->render_thumbnail( $librizent_attachment_id ); ?></td>
								<td><strong><?php echo esc_html( $librizent_file_info['filename'] ); ?></strong><span class="librizent-table-subtext"><?php echo esc_html( sprintf( /* translators: %d: attachment ID. */ __( 'Attachment #%d', 'librizent-media-library-health' ), $librizent_attachment_id ) ); ?></span></td>
								<td><?php echo esc_html( $librizent_mime_type ? $librizent_mime_type : __( 'Unknown', 'librizent-media-library-health' ) ); ?></td>
								<td>
									<?php if ( $librizent_is_unused ) : ?>
										<span class="librizent-status-pill librizent-status-pill--attention"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php esc_html_e( 'Possibly Unused', 'librizent-media-library-health' ); ?></span>
									<?php elseif ( $librizent_is_used ) : ?>
										<span class="librizent-status-pill librizent-status-pill--positive"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Usage Found', 'librizent-media-library-health' ); ?></span>
									<?php else : ?>
										<span class="librizent-status-pill"><span class="dashicons dashicons-update" aria-hidden="true"></span><?php esc_html_e( 'Not in Latest Scan', 'librizent-media-library-health' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="librizent-row-actions"><a class="button button-small" href="<?php echo esc_url( librizent_admin_url( 'librizent-usage', array( 'status' => $filter, 'review' => $librizent_attachment_id ) ) . '#librizent-usage-review' ); ?>"><?php esc_html_e( 'Review Usage', 'librizent-media-library-health' ); ?></a><?php if ( $librizent_edit_link ) : ?> <a class="button button-small" href="<?php echo esc_url( $librizent_edit_link ); ?>"><?php esc_html_e( 'View Attachment', 'librizent-media-library-health' ); ?></a><?php endif; ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php $this->render_pagination( $usage_page['page'], $usage_page['total_pages'] ); ?>
			<?php endif; ?>
		</div>

		<div class="librizent-explainer-card">
			<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
			<div><h2><?php esc_html_e( 'What “usage” means here', 'librizent-media-library-health' ); ?></h2><p><?php esc_html_e( 'Librizent checks attachment relationships, featured images, and common post-content references. “Usage Found” means at least one of these signals was detected. “Possibly Unused” means none of those limited checks found a reference-it is not permission to delete the file.', 'librizent-media-library-health' ); ?></p></div>
		</div>
	<?php endif; ?>
</div>
