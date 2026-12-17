=== Tanik Spell Checker ===
Contributors: tanik2003
Tags: spelling, spell check, content audit, proofreading, accessibility
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Review English spelling issues in WordPress content and apply selected corrections locally.

== Description ==
Tanik Spell Checker helps you review English spelling in saved WordPress content. Choose US or UK English, scan editable posts, pages, public custom post types, reusable blocks and stored templates, filter spelling issues by priority, and review individual or bulk corrections. The plugin does not send content to external services.

The local SCOWL-derived US word list and curated UK spelling conversion rules are not comprehensive. Priorities are heuristic, not a determination of business impact. Low-confidence words require manual review. The plugin scans saved titles, excerpts, text in post content and image alt attributes. It does not inspect all rendered frontend text, dynamic blocks, SEO/custom metadata, builder JSON, menus, widgets, or every shortcode. Source line numbers refer to stored content, not rendered page lines. Results live in the admin browser session. Scan requests share a dictionary and word cache within each batch. Actual scan speed depends on the hosting environment and content. Corrections store a verified original baseline per post in post metadata. Repeated corrections retain that baseline until Undo All Changes. Undo skips posts with later edits or missing permissions. Legacy backups from 0.2.0 and earlier may only restore the last saved correction; overwritten history cannot be recovered. Site backups are still recommended. Corrections and undo require the unfiltered_html capability to preserve markup.

= Third-party resources =
The included en-us.txt word list is derived from the Debian hunspell-en-us package (SCOWL). Upstream source and packaging: https://tracker.debian.org/pkg/scowl and https://wordlist.aspell.net/ . Copyright and license notices are included in dictionaries/LICENSE-SCOWL.txt. The runtime uses en-us.txt, variants.txt and common.txt directly; no dictionary compilation is required during installation or use.

= Source code =
The complete human-readable JavaScript and CSS used by the plugin are included in assets/admin.js and assets/admin.css. These files are loaded directly by WordPress; no minification, bundling or JavaScript/CSS build step is required. PHP source is included in the plugin root.

== Installation ==
1. Back up your site and test the plugin on a staging copy first.
2. Upload the ZIP using Plugins > Add New > Upload Plugin.
3. Activate and open Spell Checker in the admin menu, or use Dashboard in the Installed Plugins list.
4. Select an English variant and run Full scan.
5. Review suggestions before applying corrections. Use Select all filtered suggestions to select eligible issues across all result pages. Use Undo All Changes to restore retained original content when needed.
6. Add names and specialist vocabulary to the custom dictionary to exclude them from future scans.

= Upgrading from 0.2.0 or earlier =
The directory and main file have changed to tanik-spell-checker. Back up your database, deactivate the old plugin, then install and activate the new ZIP. Do not use the old plugin's Delete action while retaining its custom dictionary and undo backups: its uninstall routine removes that data. Remove the inactive old files using SFTP or your hosting file manager after confirming the upgrade. Do not activate both versions simultaneously.

== Frequently Asked Questions ==
= Is it guaranteed to find every spelling mistake? =
No. Dictionary-based checks miss valid-word errors and may flag names or domain-specific vocabulary. Add appropriate terms to the custom dictionary.
= Does it need an API key? =
No. All processing takes place in WordPress.
= Does this support every page builder? =
No. Stored HTML text is supported; dynamic content and builder-specific attributes have not been validated.
= Can I undo changes? =
Undo All Changes restores the retained baseline for each eligible post in batches. Subsequent manual edits are skipped and reported, not overwritten. For older versions, only the last retained backup is available. This is not a replacement for site backups.
= Does Select All include other result pages? =
Yes. It selects actionable suggestions in the current priority and search filter across all scanned result pages. Low-confidence issues remain manual-review only.

== Screenshots ==
1. Spell Checker dashboard with US and UK English flag selection, scan progress, priority filters, highlighted spelling issues, select-all control, and correction controls.

== Changelog ==
= 0.3.6 =
* Remove dictionary build-only files from the installation package while retaining runtime word lists and license notices.
* Format admin JavaScript and CSS as readable source and document their locations.

= 0.3.5 =
* Clarify the description, setup instructions and bundled dictionary attribution.
* Use unique plugin-specific prefixes for AJAX actions, nonces, asset handles, JavaScript globals and stored data.
* Migrate retained correction backups and custom dictionary entries from earlier versions when the dashboard first requests data.

= 0.3.4 =
* Scope uninstall cleanup variables locally and use the full tanik_spell_checker prefix to address both reported Plugin Check naming warnings. Existing data keys and cleanup behavior are unchanged.

= 0.3.3 =
* Prefix uninstall routine variables to resolve the reported WordPress Plugin Check naming convention warning. Cleanup behavior is unchanged.

= 0.3.2 =
* Add US and UK flag emoji to the English language selector while retaining the existing language codes and scan behavior. Flag appearance depends on the operating system and browser.

= 0.3.1 =
* Fix plugin initialization so the Spell Checker sidebar menu, Dashboard action link, assets and AJAX handler register correctly.
* Use plugin-specific class names to avoid collisions with earlier beta versions.
* Retain the 0.3.0 correction history, selection, settings and plugin slug.

= 0.3.0 =
* Replace per-post Undo latest buttons with one Undo All Changes action, processed in bounded batches with conflict reporting.
* Retain and verify the first available undo baseline across repeated corrections; preserve legacy backups where possible.
* Select all actionable filtered suggestions across pagination; show selection count and indeterminate checkbox state.
* Add Dashboard action link and author portfolio URL.
* Rename plugin directory, main file, text domain and admin slug to tanik-spell-checker.
* Verify AJAX nonces in request input handling; retain permission checks.
* Update contributor, installation, screenshots, FAQ and upgrade documentation.
= 0.2.0 =
* Scan up to 25 editable content items in one request with a shared spelling engine and adaptive time budget.
* Fall back to individual requests if a batch fails.
* Paginate scan results and throttle report rendering to reduce browser overhead.
* Align dashboard fields and buttons with consistent heights, spacing and responsive wrapping.
* Add screenshot caption for the WordPress.org listing.
* Retain the existing plugin directory and admin slug for beta upgrades.
= 0.1.1 =
* Correct plugin branding and shorten the admin sidebar label.
= 0.1.0 =
* Initial staging beta: local spelling checks, priority filters, batch requests, correction review, custom dictionary, and latest correction undo.
