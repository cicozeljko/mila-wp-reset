=== Mila WP Reset ===
Contributors: Cico Zeljko
Tags: reset, database, snapshot, backup, cleanup
Requires at least: 6.5
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reset, snapshot and clean your WordPress site from one safe control panel.

== Description ==

Mila WP Reset is a clean, self-contained reset toolkit for WordPress administrators and developers. Everything lives in the **Mila Reset** menu in the WordPress admin.

**Reset**

* **Site Reset** - restores the database to a fresh WordPress install while keeping all Administrator accounts, files, uploads, themes, plugins, the Administrator role and essential site settings.
* **Full Reset** - wipes the database and site files, keeping only Administrator accounts, the Administrator role, Mila WP Reset and non-WordPress tables.
* **Custom Reset** - choose what happens to each theme, plugin, user, site setting and Mila WP Reset data. Administrator accounts and the Administrator role are always kept. Save configurations for reuse later.

**Snapshots**

* Create a copy of every prefixed database table with a meaningful name.
* Restore, download as SQL, compare to the current database and delete snapshots (single or bulk).
* Schedule automated snapshots hourly, daily, weekly or monthly.

**Tools**

37 targeted cleanup tools grouped by area: files, comments, options, posts, pages, taxonomies, users and roles, local data and custom tables. Each countable tool shows how many items will be affected before you run it.

**Collections**

Group tools into a collection and run them in one click, or schedule the collection daily, weekly or monthly.

**Settings**

Toggle contextual help banners, choose whether the last opened tab is remembered, review recent activity and inspect plugin data.

**Help**

A beginner-friendly guide with a four-step quick start, an overview of every tab, help choosing the right reset, frequently asked questions, a plain-language glossary and a safety checklist.

== Translations ==

Mila WP Reset is fully translation-ready (`mila-wp-reset` text domain, `/languages` folder). The following translations are bundled:

* Serbian (Cyrillic) - `sr_RS`
* German - `de_DE`
* Spanish - `es_ES`

== Installation ==

1. Upload the `mila-wp-reset` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** screen.
3. Open **Mila Reset** in the main admin menu.

== Frequently Asked Questions ==

= Does Mila WP Reset work on multisite? =

No. Full resets are limited to single-site installations.

= Do snapshots include files? =

No. Snapshots copy database tables that use the WordPress table prefix. Use a full backup solution for files.

= Is uninstalling clean? =

Removing the plugin through the Plugins screen deletes its options, per-user preferences, scheduled events and snapshot tables.

== Changelog ==

= 1.1.0 =
* Added Help tab with a beginner guide, FAQ, glossary and safety checklist.
* Added Serbian (Cyrillic and Latin), German and Spanish translations.
* Improved mobile navigation with a section dropdown on small screens.
* Removed WP Switcher; renamed Nuclear Reset to Full Reset.
* Dead code cleanup and security hardening.

= 1.0.0 =
* Initial release.
