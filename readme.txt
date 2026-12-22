=== Assist Accessibility ===
Contributors: assistpress
Tags: accessibility, wcag, a11y, alt text, contrast
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accessibility testing toolkit: WCAG 2.2-referenced content checks, alt text review, manual checklist, contrast checker and optional fixes.

== Description ==

Assist Accessibility helps you find and fix accessibility barriers in your WordPress content, and helps you keep track of the testing that no tool can do for you.

It is a testing toolkit, not an overlay. It does not claim to make your site "compliant", and no plugin honestly can: automated checks detect only a portion of accessibility barriers, and conformance with WCAG can only be established by a complete evaluation that includes manual testing.

= What it does =

* **Content scans.** 24 checks referenced to WCAG 2.2 success criteria: images without alt text, filename or placeholder alt text, empty and generic links, links that open a new tab without warning, heading structure, form labels (and fields labelled only by placeholder text), buttons without names, table headers and captions, frames without titles, ARIA misuse and more. Scans run on publish (and optionally on every save), on a schedule, in batches across the whole site, or for a single item.
* **Clear results.** Every finding has a severity (Error, Warning, Notice or Manual review), the WCAG reference, an explanation, how to fix it, and what the automated check cannot tell you. Findings can be dismissed with a reason (false positive, remediated, reviewed and accessible, not applicable), and dismissals stay put on later scans.
* **Rendered page check.** On demand, checks a small sample of complete pages as a logged-out visitor receives them (home page, the latest item of each content type, an archive, search results and the "page not found" page), so theme templates, menus, widgets, shortcodes and dynamic blocks are covered too, plus page-level features: page title, language, zoom and the main landmark. Findings that come from the theme are grouped as site-wide.
* **Editor integration.** A block editor sidebar and a classic editor box list the open issues of the item you are editing and scan it on demand. The Posts and Pages lists get an Accessibility column, a row action and a bulk scan action.
* **Media Accessibility.** Review and edit the default alt text of every image in the Media Library, with flags for missing, filename-like, generic and overly long alt text.
* **Manual Review checklist.** 35 checks in 7 categories for what needs a person: keyboard use, visible focus, zoom and reflow, screen reader output, media alternatives, forms and errors, and the WCAG 2.2 additions such as target size, dragging movements and accessible authentication.
* **Diagnostic Tools.** A Contrast Checker that follows the WCAG formula exactly (ratios are never rounded up to a pass), and a front-end diagnostics panel that checks the fully rendered page in your browser, including the theme header, menus and widgets. Only you see the panel, it switches itself off after 8 hours, and visitors never receive it.
* **Accessibility Fixes.** Nine small, individually switchable fixes for common theme and WordPress output problems, each labelled Safe, Caution or Advanced. Only four invisible "Safe" fixes are on by default (page language and direction, search and comment field labels, "read more" link context). The "Allow zooming on mobile" fix needs WordPress 6.9 or later, because it uses the page output buffer WordPress provides.
* **Accessibility Statement.** Generate a statement from what you enter, preview it, copy the HTML or create a draft page. It never claims conformance on your behalf.
* **Reports.** Site summary, results by content type, most frequent findings, per-content results and CSV exports.

= Multisite, WooCommerce and caching =

* **Multisite.** Supported per site. Network activation sets up every site (and sites created later); each site has its own settings, results and scheduled scans, and site administrators manage only their own site. There is no network-wide dashboard. Uninstall follows each site's "Delete data on uninstall" setting.
* **WooCommerce.** Select Products under Settings > General to scan product descriptions and short descriptions; the shop page is then part of the rendered page check. WooCommerce content is never modified.
* **Page caching.** The rendered page check sees what a logged-out visitor receives at that moment, which may be a cached copy. Clear the page cache first for up-to-date results. Logged-in administrators are normally served uncached pages, so front-end diagnostics check the live page.

= What it does not do =

* It does not make your site accessible or compliant on its own, and it will never tell you that it has.
* Content scans read the saved content of posts and pages. Theme templates, menus, widgets, shortcodes and dynamic (server-rendered) blocks are not part of content scans; the rendered page check covers a sample of complete pages, and front-end diagnostics check any page in your browser.
* The front-end contrast check reads computed styles; text over background images or gradients cannot be evaluated automatically.
* Fixes change what visitors receive, not your stored content, so the scanner keeps reporting the underlying problem until the source is fixed.

= Privacy =

Assist Accessibility makes no external requests, loads nothing from a CDN and collects no telemetry. All checks run on your server or in your own browser. The rendered page check requests pages of your own site, as a logged-out visitor, only when you start it. Scan results and manual review answers are stored in two database tables of the plugin's own; settings in one option; a per-item scan summary in post meta; and each user's diagnostics switch in user meta. Dismissals record which user made them.

= For developers =

Actions: `assist_accessibility_register_rule`, `assist_accessibility_before_scan`, `assist_accessibility_after_scan`, `assist_accessibility_issue_created`, `assist_accessibility_issue_dismissed`, `assist_accessibility_issue_reopened`, `assist_accessibility_fix_enabled`, `assist_accessibility_fix_disabled`, `assist_accessibility_fix_booted`.

Filters: `assist_accessibility_diagnostic_items`, `assist_accessibility_scan_content`, `assist_accessibility_manual_review_items`, `assist_accessibility_manage_capability`, `assist_accessibility_viewport_fix_buffer`, `assist_accessibility_new_window_phrases`, `assist_accessibility_rendered_targets`.

REST API (namespace `assist-accessibility/v1`): `GET posts/{id}/issues`, `POST posts/{id}/scan`, `POST issues/{id}/dismiss`, `POST issues/{id}/reopen`, `GET scan-status`. Content routes require permission to edit that content.

Custom checks implement `RuleInterface` (or extend `AbstractRule`) and are registered on `assist_accessibility_register_rule`. Custom front-end diagnostics are declared with the `assist_accessibility_diagnostic_items` filter and implemented in JavaScript with `AssistA11yDiagnostics.register()`.

== Installation ==

1. Upload the `assist-accessibility` folder to `/wp-content/plugins/`, or install the plugin through the Plugins screen.
2. Activate it.
3. Go to Accessibility > Accessibility Scan and run a full-site scan.
4. Review the results under Accessibility > Content Issues, then work through Accessibility > Manual Review.

== Frequently Asked Questions ==

= Will this make my site ADA or WCAG compliant? =

No. No plugin can. Assist Accessibility finds many common barriers and helps you fix them and track manual testing, but conformance requires a complete evaluation, including testing with a keyboard and assistive technology. The plugin never displays a "compliant" badge or claim.

= Is this an accessibility overlay? =

No. It does not add a toolbar or widget for visitors and does not try to repair pages with JavaScript at run time. The optional fixes are small, targeted changes to server output (plus a skip link and focus styles), each switchable on its own.

= Why are problems in my header or menu not listed under Content Issues? =

Content scans check post content only. Run the rendered page check (Accessibility > Accessibility Scan) to check a sample of complete pages, or turn on front-end diagnostics (Accessibility > Diagnostic Tools) and open any page on your site.

= Does it slow down my site? =

Scanning happens in the admin and via WP-Cron in small batches, never during visitor requests. On the front end, only fixes you have enabled run, and disabled fixes run no code at all.

= Does it work on multisite? =

Yes, per site: network-activate it or activate it on individual sites. Each site keeps its own settings and results. There is no network-wide overview.

= Does it work with page builders? =

Content scans read the post content that WordPress stores. Builders that store layouts elsewhere or render through shortcodes are only partly covered; use front-end diagnostics to check what visitors actually receive.

= What happens to my data when I uninstall? =

Deactivating keeps everything. Deleting the plugin keeps your data too, unless you enable "Delete data on uninstall" in Settings > Advanced.

== Changelog ==

= 0.1 - 22 Dec 2026 =
* Initial release.

== Upgrade Notice ==

= 0.1 =
Initial release.
