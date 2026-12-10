=== Librizent – Media Library Audit & Missing Alt Text Finder ===
Contributors: mujahidwp
Tags: media library, missing alt text, unused media, image audit, duplicate images
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audit your Media Library: missing alt text, oversized and heavy images, missing files, duplicates and possibly unused media. Nothing is deleted.

== Description ==

Librizent is a lightweight Media Library health and audit plugin. It helps site owners find review-worthy media issues before they become website problems.

Librizent is not an image optimization plugin. It does not compress, replace, rename, or automatically delete media. It does not automatically write ALT text.

The workflow is deliberately safe: **Scan → Review → Decide**.

= Features =

* Media Health Score calculated from actual scan results.
* Missing ALT text detection for images with completely empty ALT values.
* Oversized image detection with a configurable pixel threshold.
* Heavy image file-size detection with a configurable per-image MB threshold.
* Missing or incomplete image dimension metadata detection.
* Missing or unreadable local attachment file detection, with an offloaded-media caution.
* Potentially poor filename detection using conservative filename patterns.
* Possible duplicate detection using SHA-256 hashes where practical and metadata signatures as a fallback.
* Possibly Unused Media review using WordPress-native attachment, featured-image, and content-reference checks.
* Manual ALT text editing with capability and nonce checks.
* Batched manual scanning designed to avoid loading the full Media Library into memory.
* Batch-built usage index so post-content and featured-image checks are not repeated once per attachment.
* Dedicated Media Usage workspace with Usage Found, Possibly Unused, and live attachment review states.
* Scan History with up to 10 compact local summaries, score trends, issue totals, and scan duration.
* Five focused admin destinations: Dashboard, Media Health, Media Usage, Scan History, and Settings.
* No external services, registration, API keys, telemetry, tracking, or AI features.

= Important safety note about unused media =

Librizent intentionally uses the wording **Possibly Unused**. A WordPress media item can be referenced from custom fields, theme options, page builders, CSS, JavaScript, WooCommerce data, or external integrations that this scanner cannot prove exhaustively.

Always review media in context before deleting it. Librizent does not provide automatic deletion.

= Health Score =

The Media Health Score starts at 100. Each issue category has a maximum weight. The deduction for that category is proportional to the share of eligible media affected, capped at the category's maximum weight.

The score breakdown is shown in the admin so users can see exactly why the score changed.

== Installation ==

1. Upload the `librizent-media-library-health` folder to `/wp-content/plugins/`, or install the plugin ZIP through Plugins > Add New > Upload Plugin.
2. Activate Librizent through the Plugins screen.
3. Open Librizent > Dashboard.
4. Select **Run Media Health Scan**.
5. Review findings under Librizent > Media Health.
6. Use Librizent > Media Usage to inspect usage signals, and Librizent > Scan History to compare completed scans.

== Frequently Asked Questions ==

= Does Librizent optimize or compress images? =

No. Librizent is an audit and health tool, not an image optimizer.

= Does Librizent delete unused media? =

No. It never automatically deletes media. The "Possibly Unused" result is a review signal, not proof that a file is unused.

= Does Librizent automatically generate or change ALT text? =

No. Librizent has no AI functionality and never writes ALT text automatically. Users can manually save ALT text for a flagged image.

= Does Librizent send data to another server? =

No. Librizent does not require an external service, API key, registration, telemetry, or tracking.

= What does the heavy image file-size check do? =

It flags readable local image files above the MB threshold you choose in Settings. It does not compress, resize, replace, or otherwise modify the file.

= What does the missing or unreadable files check mean? =

It means the attachment record did not resolve to a readable local source file during the scan. This can indicate a broken migration or moved file, but sites that intentionally offload media should verify their storage integration before treating a result as broken.

= How are possible duplicates detected? =

Readable local files up to a conservative size limit are compared with SHA-256 hashes. Larger files use a metadata-based signature and remain explicitly labeled as possible duplicates.

= Why can a file be marked Possibly Unused even if I use it? =

Media can be referenced outside standard post content and featured images. Page builders, custom fields, theme options, CSS, JavaScript, ecommerce data, and external integrations may store references in ways this lightweight scan does not inspect.

= Does the scan run on every admin page load? =

No. Scans are manual and processed in small AJAX batches. Before attachment analysis, Librizent builds a lightweight usage index from common WordPress content references and featured images in batches, then reuses that index during the media scan. Stored scan results are used for review pages until the next scan.

= What does the Media Usage page check? =

It uses the latest manual scan to classify attachments when WordPress-native usage signals were found or when an item was marked Possibly Unused. Opening Review Usage performs a focused live lookup for attachment relationships, featured-image use, and common post-content references. These checks are intentionally conservative and cannot prove that media is unused everywhere.

= What is stored in Scan History? =

Librizent keeps up to 10 compact local summaries containing timestamps, scan duration, Health Score, and aggregate counts. It does not duplicate full issue lists in history, and clearing history does not delete media or the latest detailed scan.

== Privacy ==

Librizent works locally inside your WordPress installation. It does not send Media Library data, scan results, site information, or user information to external servers. It does not use telemetry, tracking, remote APIs, external fonts, or third-party JavaScript/CSS services.

The plugin stores its settings, the latest scan state/results, and up to 10 compact scan-history summaries in WordPress options. These plugin-owned options are removed by the included uninstall routine when the plugin is deleted through WordPress.

== Screenshots ==

1. Librizent Dashboard with purple/orange branding, overall score, scan action, and issue cards.
2. Missing ALT Text review with manual ALT editing.
3. Large Images review showing dimensions and file sizes.
4. Possibly Unused Media review with usage limitations explained.
5. Transparent score deduction breakdown.
6. Media Usage workspace with usage-state filters and focused attachment review.
7. Scan History showing score trends, scan duration, and aggregate issue counts.
8. Heavy image file-size review with configurable threshold and file details.
9. Missing or unreadable local file review for broken attachment records.
10. Modern Settings screen for image dimension threshold, file-size threshold, and review pagination.

== Changelog ==

= 1.0.2 =
* Completed a WordPress.org guideline hardening pass against the current Plugin Directory guidance.
* Added a direct-access guard to the root index file.
* Added the Librizent audit capability check to manual ALT updates in addition to attachment edit permission and nonce verification.
* Added canonical UUID validation for AJAX scan identifiers before state comparison.
* Standardized local file-size reads on WordPress core `wp_filesize()` for the declared WordPress requirement.
* Removed tier-related ambiguity from public copy and added an explicit local-only privacy disclosure.
* Re-checked remote calls, bundled libraries, update mechanisms, executable downloads, input handling, output escaping, SQL preparation, internationalization, and uninstall cleanup.
* Prepared the package for a clean Librizent WordPress.org submission.
* Verified that the plugin folder, main plugin filename, and text domain all use `librizent-media-library-health`.
* Removed the unused local translation Domain Path header so WordPress.org language packs can use the canonical plugin slug.
* Hardened the default audit capability to administrators while keeping the capability filter available to developers.
* Re-checked nonces, capability checks, sanitization, escaping, prepared database reads, direct-access guards, and uninstall cleanup.

= 1.0.1 =
* Renamed the plugin to Librizent - Media Library Health.
* Updated plugin branding, internal identifiers, admin UI references, file names, and asset handles to Librizent.
* Updated the WordPress.org text domain to `librizent-media-library-health`.
* Bumped the plugin version to 1.0.1.

= 1.0.0 =
* Initial release.
* Added batched Media Library health scanning.
* Added missing ALT, oversized image, heavy image file-size, dimension, filename, duplicate, possibly-unused, and missing/unreadable file detectors.
* Added transparent Media Health Score.
* Added manual ALT editing, settings, usage review, and safe uninstall cleanup.
* Added the polished purple/orange Librizent admin interface.
* Added a dedicated Media Usage workspace with stored usage classification, filters, pagination, and focused live review.
* Added compact Scan History with up to 10 local summaries, score trends, issue totals, scan duration, and protected history clearing.
* Expanded the professional Librizent menu to five destinations: Dashboard, Media Health, Media Usage, Scan History, and Settings.
* Improved large-library scan performance by building WordPress-native usage signals in batches instead of running content and featured-image lookups separately for every attachment.
