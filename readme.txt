=== Dsquared Hub Connector ===
Contributors: dsquaredmedia
Tags: seo, schema, core web vitals, auto post, ai discovery
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.21.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WordPress site to Dsquared Media Hub — auto-post drafts, inject schema markup, sync SEO meta, and monitor site health.

== Description ==

The **Dsquared Hub Connector** bridges your WordPress website directly to your Dsquared Media Hub account. It allows the Hub to push content, SEO settings, and schema markup directly to your site, while reporting real-user performance metrics back to your dashboard.

All features are subscription-gated via an API key. If your subscription lapses, the plugin gracefully disables its features without affecting your website's functionality or breaking any existing content.

### Core Modules (v1.5.0)

*   **Auto-Post to Draft:** Receive blog content from the Hub's Blog Writer and create WordPress draft posts automatically. Supports title, body, categories, tags, and featured images. (Starter+ Tier)
*   **Schema Injector:** Push JSON-LD structured data from the Hub's Schema Generator directly into your pages. Supports per-post and site-wide schemas. (Growth+ Tier)
*   **SEO Meta Sync:** Sync optimized meta titles, descriptions, and OG data from the Hub's Page Optimizer. Compatible with Yoast, Rank Math, AIOSEO, and SEOPress. (Growth+ Tier)
*   **Site Health Monitor:** Collect real-user Core Web Vitals (LCP, CLS, INP, TTFB, FCP) and report them to the Hub for monitoring. Uses a lightweight ~2KB script. (Pro Tier)
*   **AI Discovery:** Generate an AI-readable business profile (`llms.txt`), inject LocalBusiness schema, and automatically ping IndexNow (Bing/Yandex) when content changes to ensure AI search engines know you exist. (Pro Tier)
*   **Content Decay Alerts:** Monitor your published posts for freshness and report stale content back to the Hub so you know what needs updating. (Growth+ Tier)
*   **Form Submission Capture:** Hook into popular form plugins (Contact Form 7, Gravity Forms, WPForms, Elementor) to capture leads, filter spam in real-time, and send clean lead data to your Hub pipeline. (Pro Tier)
*   **Alt Text Generator:** Review Media Library images with missing alt text, generate concise Hub-backed drafts, and save approved changes without leaving WordPress. People and headshots are left for manual review. (Growth+ Tier)

### Privacy & Data Collection

This plugin collects anonymous Core Web Vitals performance data from your visitors to help you monitor site health. If the Form Submission Capture module is enabled, it processes form submissions in real-time to filter spam and forwards clean leads to your Hub account. It does not store personal data locally.

== Installation ==

1.  Upload the `dsquared-hub-connector` folder to the `/wp-content/plugins/` directory, or install the ZIP file via the WordPress admin (Plugins &rarr; Add New &rarr; Upload Plugin).
2.  Activate the plugin through the 'Plugins' menu in WordPress.
3.  Navigate to the new **Dsquared Hub** menu item in your WordPress admin sidebar.
4.  Enter your Hub API key (found in your Hub Account settings) and click "Save & Validate".
5.  Once connected, enable the modules you want to use on the "Modules" tab.

== Frequently Asked Questions ==

= What happens if my subscription expires? =

If your Dsquared Media Hub subscription expires, the plugin will gracefully disable its features. Your website will not break, and all previously synced content, schema, and SEO meta will remain intact. You simply won't be able to push new changes from the Hub or collect new Site Health data until you renew.

= Does this plugin slow down my site? =

No. The plugin is designed to be extremely lightweight. The Site Health Monitor script is only ~2KB and runs asynchronously. The REST API endpoints only execute when the Hub specifically calls them.

= Which SEO plugins are supported for Meta Sync? =

The SEO Meta Sync module automatically detects and integrates with Yoast SEO, Rank Math, All in One SEO (AIOSEO), and SEOPress. If none of these are installed, it falls back to outputting native meta tags in the `<head>`.

= Which form plugins are supported for Lead Capture? =

The Form Submission Capture module currently supports Contact Form 7, Gravity Forms, WPForms, Elementor Forms, and Ninja Forms.

== Screenshots ==

1. The Connection tab showing API key validation and subscription status.
2. The Modules tab where you can enable/disable specific features based on your tier.
3. The Site Health tab showing real-user Core Web Vitals metrics.
4. The Activity Log showing recent actions pushed from the Hub.

== Changelog ==

= 1.21.5 =
* Add revision-guarded AI Access inventory, reviewed LLM publication, ownership-preserving restore, and emergency disable/resume.
* Exclude private, draft, password-protected and noindex content from generated discovery.
* Include the controlled updater, upload-filter and destination-bound scanner security repairs.

= 1.21.4 =
* Preserve upload security filters while installing or updating the connector.
* Bind link-scanner connections to the validated public destination and fail visibly on unsupported transports.
* Preserve the existing WordPress, hosting-policy, or administrator decision for connector auto-updates instead of forcing disabled sites back on.
* Keep the connector-specific hard-disable option available for explicitly pinned sites.

= 1.21.3 =
* Keep public pages responsive when the Hub is unavailable by refreshing connector entitlement only in controlled background or administrator contexts.
* Reuse one validation result per PHP request and bound controlled Hub refreshes to three seconds.

= 1.21.2 =
* Advertise the connector's exact supported REST routes in status and heartbeat payloads.
* Let the Hub verify secure same-site page fetching instead of treating a healthy connector as capability-unknown.

= 1.21.1 =
* Bind browser telemetry tokens to the current connector key and WordPress site; fail closed on invalid or stale credentials.
* Revalidate privileged requests with the Hub even when subscription metadata is cached.
* Clear derived telemetry and auth-cache state after key changes, deactivation, and uninstall.
* Preserve the 1.20 Alt Text Generator and 1.21 AI Discovery features.
* Deactivation retains the private key for reactivation. Uninstall removes local credentials but does not revoke remote Hub keys; permanent offboarding requires Hub revocation.

= 1.21.0 =
* Rebuilt AI Discovery with Auto, Append, and Manual llms.txt editing, curated links, preview, and validation.
* Generate sectioned markdown links from indexable site content while excluding noindex and thank-you pages.
* Publish valid AI crawler groups in robots.txt after existing directives.
* Queue and batch IndexNow submissions, return the key file with HTTP 200, and add a manual all-URLs submit action.
* Added authenticated Hub REST controls for reading, saving, regenerating, and submitting AI Discovery data.
* Regenerate physical discovery files and UTF-8 response rules during plugin upgrades.

= 1.20.0 =
* Add a review-first Alt Text Generator inside WordPress admin.
* Keep Media Library inventory and approved saves local while using the existing website-bound Hub connection for paid AI drafts.
* Show the exact managed credit quote before generation and refund skipped people/headshots or failed generations.

= 1.19.0 =
* Add a per-page Schema (JSON-LD) editor with Guided and Raw JSON modes.
* Add exact-page Hub schema publishing through the authenticated connector API.
* Show schema coverage and source on the Pages list.

= 1.18.3 =
* Keep the primary Brand Profile schema on the homepage, map marketing labels such as “Indoor Sports Club” to a valid Schema.org type, and defer to reviewed Hub schema when present.

= 1.18.2 =
* Keep URL-targeted homepage schema on the homepage; reject unresolved interior pages and mismatched post IDs instead of placing location facts on the wrong page.

= 1.18.1 =
* Verify the connector key against this WordPress site's URL before saving it.
* Keep the existing connection when a pasted key belongs to another site or the Hub cannot verify it.

= 1.18.0 =
* Adds an authenticated reviewed page-heading endpoint for Hub H1 recommendations.
* Creates a normal WordPress revision and updates the first explicit stored H1 when present.

= 1.17.10 =
* Fetch same-site audit pages in deterministic three-request batches with a 27-second page-fetch budget.
* Preserve per-hop redirect validation, exact-site job binding, cancellation checks, chunk idempotency, and serial fallback compatibility.
* Emit bounded versioned `connector_html` JSON-LD evidence, distinguishing measured presence/absence from failed extraction without storing raw markup.
* Cap every page response at 400 KB plus one truncation sentinel byte before buffering, preventing oversized pages from becoming false schema absences.

= 1.17.9 =
* Add an authenticated, idempotent crawler wake endpoint so newly queued Hub audits can start immediately while retaining the five-minute recovery poll.

= 1.17.8 =
* Continue large Hub audit crawls in bounded background batches instead of waiting five minutes between every 20 pages.
* Keep the existing five-minute poll as a recovery path when a host cannot launch the immediate continuation.

= 1.17.7 =
* Fixes AI Discovery output so `llms.txt` is a concise discovery index and `llms-full.txt` contains the expanded profile, key pages, and recent articles.

= 1.17.6 =
* Safely removes verified inactive version-suffixed connector copies left by older manual ZIP installs without running their uninstall routines or erasing shared settings.

= 1.17.5 =
* Updates: WordPress's "Check again" action now clears the connector's release cache so newly published versions appear immediately.
* Reliability: Update checks use the repository's canonical GitHub owner path and the plugin-row link now performs a true forced refresh.

= 1.17.4 =
* Security: Public event and Core Web Vitals scripts now use a narrow telemetry token instead of the private connector key.
* Security: Browser telemetry sends the token in the `X-DHC-API-Key` header and never places it in a URL.
* Reliability: Existing installs provision the telemetry token automatically after upgrade and retry failures with bounded exponential backoff.
* Cleanup: Removing the plugin deletes its telemetry token, retry state, and provisioning schedule.

= 1.16.0 =
* Large-site scans now support up to 500 pages in one logical audit. Each accepted chunk rotates the same tenant/job/connector/nonce-bound claim and renews its one-hour idle lease, with a four-hour absolute cap.
* A transient chunk-upload failure restores the pre-tick URL frontier so pages are retried instead of silently skipped.

= 1.15.2 =
*   Fix: Run the Hub scan worker from the proven heartbeat schedule as well as its dedicated cron, preventing queued scans when a host drops the newer cron row.
*   Safety: Keep the crawler cadence lock for 270 seconds so overlapping heartbeat and crawler events cannot process two batches.

= 1.5.0 =
*   New: AI Discovery module — generates `llms.txt`, LocalBusiness schema, and pings IndexNow.
*   New: Content Decay Alerts module — monitors post freshness and reports stale content.
*   New: Form Submission Capture module — hooks into popular form plugins, filters spam, and sends leads to the Hub.
*   New: Self-hosted auto-updater integration.
*   New: WordPress Privacy Policy integration.
*   Update: Admin UI expanded to support new modules and AI Discovery settings.

= 1.0.0 =
*   Initial release.
*   Core modules: Auto-Post to Draft, Schema Injector, SEO Meta Sync, Site Health Monitor.
