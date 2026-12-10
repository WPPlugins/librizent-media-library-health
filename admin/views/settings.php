<?php
/**
 * Settings view.
 *
 * @package Librizent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap librizent-wrap">
	<header class="librizent-page-header">
		<div class="librizent-page-header__content">
			<div class="librizent-brand-line">
				<span class="librizent-brand-mark librizent-brand-mark--small" aria-hidden="true"><span class="dashicons dashicons-admin-generic"></span></span>
				<span class="librizent-eyebrow"><?php esc_html_e( 'Configuration', 'librizent-media-library-health' ); ?></span>
				<span class="librizent-version-badge"><?php echo esc_html( 'v' . LIBRIZENT_VERSION ); ?></span>
			</div>
			<h1><?php esc_html_e( 'Settings', 'librizent-media-library-health' ); ?></h1>
			<p class="librizent-lead"><?php esc_html_e( 'Tune image dimension and file-size thresholds, plus review density, without changing your media files.', 'librizent-media-library-health' ); ?></p>
		</div>
	</header>

	<div class="librizent-settings-layout">
		<section class="librizent-settings-card" aria-labelledby="librizent-scan-settings-title">
			<div class="librizent-settings-card__header">
				<span class="librizent-settings-card__icon dashicons dashicons-filter" aria-hidden="true"></span>
				<div>
					<h2 id="librizent-scan-settings-title"><?php esc_html_e( 'Scan preferences', 'librizent-media-library-health' ); ?></h2>
					<p><?php esc_html_e( 'Keep the audit focused on the thresholds that make sense for your site.', 'librizent-media-library-health' ); ?></p>
				</div>
			</div>
			<form method="post" action="options.php" class="librizent-settings-form">
				<?php
				settings_fields( 'librizent_settings_group' );
				do_settings_sections( 'librizent-settings' );
				submit_button( __( 'Save Settings', 'librizent-media-library-health' ), 'primary librizent-save-settings' );
				?>
			</form>
		</section>

		<aside class="librizent-settings-sidebar" aria-label="<?php esc_attr_e( 'Librizent safety information', 'librizent-media-library-health' ); ?>">
			<div class="librizent-principles-card">
				<span class="librizent-principles-card__icon dashicons dashicons-shield-alt" aria-hidden="true"></span>
				<h2><?php esc_html_e( 'Safe by design', 'librizent-media-library-health' ); ?></h2>
				<p><?php esc_html_e( 'Librizent is an audit tool. It helps you find and understand media issues without silently changing your library.', 'librizent-media-library-health' ); ?></p>
				<ul class="librizent-check-list">
					<li><?php esc_html_e( 'Manual scans only', 'librizent-media-library-health' ); ?></li>
					<li><?php esc_html_e( 'No automatic deletion or renaming', 'librizent-media-library-health' ); ?></li>
					<li><?php esc_html_e( 'No external API or tracking', 'librizent-media-library-health' ); ?></li>
					<li><?php esc_html_e( 'No automatic image replacement', 'librizent-media-library-health' ); ?></li>
				</ul>
			</div>
			<div class="librizent-version-card">
				<span><?php esc_html_e( 'Installed version', 'librizent-media-library-health' ); ?></span>
				<strong><?php echo esc_html( LIBRIZENT_VERSION ); ?></strong>
				<p><?php esc_html_e( 'Librizent - Media Library Health', 'librizent-media-library-health' ); ?></p>
			</div>
		</aside>
	</div>
</div>
