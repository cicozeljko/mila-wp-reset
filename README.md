# Mila WP Reset

![Mila WP Reset](<mila-wp-reset/banner.png>)

Mila WP Reset is a self-contained WordPress administration toolkit for resetting a site, taking and restoring database snapshots, running targeted cleanup tools and grouping those tools into reusable collections. It gives site owners, freelancers, agencies and developers one safe control panel for rebuilding a WordPress installation, cleaning unwanted data and automating routine maintenance without working directly with files or database tables.

![Mila WP Reset](<mila-wp-reset/reset.png>)


| | |
|---|---|
| **Version** | 1.1.0 |
| **Requires WordPress** | 6.5+ |
| **Tested up to** | 7.2 |
| **Requires PHP** | 7.4+ |
| **License** | GPL-2.0-or-later |
| **Author** | [Cico Zeljko](https://artcentar.org/) |
| **Repository** | [github.com/cicozeljko/mila-wp-reset](https://github.com/cicozeljko/mila-wp-reset) |

## Overview

Resetting a WordPress site usually means deleting tables, removing users, cleaning files and rebuilding options by hand. Mila WP Reset brings those operations into the WordPress admin under a single **Mila Reset** menu with clear choices, safety guards and a consistent workflow.

The plugin is built around three reset modes, database snapshots, 37 cleanup tools, reusable tool collections and a beginner-friendly Help tab. Administrator accounts and the Administrator role are protected across every reset and user tool, while database tables that do not use the WordPress table prefix are left alone by reset operations.

Mila WP Reset is intended for:

- Site owners who need a clean WordPress installation without losing their administrator access or installed theme and plugin files.
- Freelancers and agencies resetting staging sites or preparing a site for handover.
- Developers who repeatedly clear posts, comments, options, users and custom tables during plugin or theme testing.
- Anyone who wants database checkpoints before making a major change.

## Features

- Three reset modes: **Site Reset**, **Full Reset** and **Custom Reset** with saved custom configurations.
- Database snapshots with create, restore, compare, SQL download, delete and bulk delete actions.
- Automated snapshot schedules for hourly, daily, weekly and monthly backups.
- 37 targeted cleanup tools grouped by files, comments, options, posts, pages, taxonomies, users and roles, local data and custom tables.
- Live item counts for countable tools before running a cleanup action.
- Collections for running several tools together with one click or on a daily, weekly or monthly schedule.
- Administrator protection that keeps all Administrator accounts and the saved Administrator role definition intact.
- Explicit confirmation for destructive actions, including typing `RESET` for reset forms.
- Contextual help banners, a right-side safety checklist and quick links to common WordPress maintenance screens.
- Beginner-friendly Help tab with a four-step quick start, tab guide, reset comparison, FAQ, glossary and safety checklist.
- Settings tab with contextual help preferences, last-tab memory, recent activity log and plugin data overview.
- Responsive admin interface with mobile section navigation, collapsible accordions and per-user saved interface state.
- Bundled translations for Serbian (Cyrillic and Latin), German and Spanish, with 602 translatable strings per locale.
- Automatic update checks through a GitHub-hosted JSON manifest and the native WordPress update API.
- Clean uninstall that removes plugin options, user preferences, scheduled events and snapshot tables.
- No external frontend libraries or build step; the admin interface uses plain CSS and ES modules.

## Reset modes

| Reset | Scope | What is kept |
| --- | --- | --- |
| **Site Reset** | Rebuilds the database as a fresh WordPress installation while leaving site files in place. Removes posts, pages, media, comments, non-administrator users, prefixed custom tables and Mila WP Reset data. | Current administrator, all Administrator accounts, Administrator role, active theme and active plugins, installed themes and plugins, MU plugins, uploads and other site files, essential site settings and tables that do not use the WordPress table prefix. |
| **Full Reset** | Rebuilds the database and wipes site files, giving you a clean WordPress installation with no theme or other plugins installed. Removes all content, options, non-administrator users, prefixed custom tables, uploads, themes, plugins, MU plugins, drop-ins, extra `wp-content` files and `.htaccess`. | Current administrator, all Administrator accounts, Administrator role, Mila WP Reset plugin files, activation and stored data, and tables that do not use the WordPress table prefix. |
| **Custom Reset** | Rebuilds the database and applies the options you select for themes, plugins, users, site information and Mila WP Reset data. | All Administrator accounts and the Administrator role are always kept. Other areas are kept or changed according to your configuration. |

### Site Reset

Site Reset gives you a clean database without touching your installed files. It removes all posts, pages, media, comments, non-administrator users, custom tables that use the WordPress table prefix and all Mila WP Reset data, including snapshots and plugin options.

The current administrator, every Administrator account, the Administrator role, installed themes and plugins, MU plugins, uploads and essential site settings are kept. Essential site settings include the site title, tagline, URLs, admin email, timezone, language and date and time formats. The active theme and active plugin list are restored after the reset, and database tables that do not use the WordPress table prefix are not changed.

### Full Reset

Full Reset is the most destructive option. It wipes the database and removes site files so that only the protected items remain: the current administrator, all Administrator accounts, the Administrator role, Mila WP Reset itself with its stored data and any database tables that do not use the WordPress table prefix.

All uploads and media files, themes, other plugins, MU plugins, drop-ins, extra `wp-content` files and the `.htaccess` file are removed. The site will have no theme and no plugins other than Mila WP Reset after the reset, so run it on a staging site first whenever possible.

### Custom Reset

Custom Reset combines a fresh database reset with granular choices for what happens next:

- **Themes**: keep themes as they are, or choose Activate, Deactivate or Delete for each installed theme.
- **Plugins**: keep plugins as they are, or choose Activate, Deactivate or Delete for each plugin. Mila WP Reset is always protected.
- **Users**: keep all users as they are, or select exactly which accounts should survive. Administrator accounts and the current administrator are always kept and locked in the list.
- **Site information**: keep current values, or set a new site title, tagline, URL and admin email during the reset.
- **Mila WP Reset data**: keep everything, or choose which groups survive: snapshots, saved custom resets, collections and settings or visibility data.

A custom reset configuration can be named and saved under **Saved Custom Resets**, then run again later or deleted individually or in bulk.

Every reset requires an administrator to type `RESET` in the confirmation field and confirm the action. There is no undo, so take a snapshot and keep a separate full backup before proceeding.

## Snapshots

Snapshots provide a database checkpoint before a reset, update or cleanup operation.

- **Create**: give the snapshot a meaningful name and copy every database table that uses the WordPress table prefix.
- **Inspect**: see when a snapshot was created, its WordPress version, whether it was created manually or automatically, its size, total row count and the tables it contains.
- **Restore**: replace the current prefixed tables with the snapshot copy. Existing prefixed tables that are not in the snapshot are removed during restore.
- **Compare**: see which tables exist only in the current database, only in the snapshot, are identical or differ, including schema differences and row count changes.
- **Download**: export the snapshot as a portable SQL file.
- **Delete**: remove one snapshot or several selected snapshots and their copied tables.

Snapshots copy database tables that use the WordPress table prefix only. They do not include themes, plugins, uploads or other files. Use a complete backup solution for files.

### Automated snapshots

Snapshots can be scheduled automatically:

- Every hour, starting now, starting at the next hour or only inside a specific hour window.
- Every day, starting now, at midnight or at a specific time, with optional weekdays to skip.
- Every week on a chosen day at midnight, or starting from now.
- Every month, starting from today or on the first day of the next month.

Scheduled snapshots run through WP-Cron and use the `Automatic` source label. WP-Cron depends on site traffic or a real server cron job, so configure a system cron on low-traffic sites if schedules must run at exact times.

## Cleanup tools

The Tools tab contains 37 targeted cleanup tools. Countable tools display how many items will be affected before you run them, and tools with nothing to clean hide their action button. Every tool runs immediately after confirmation and cannot be undone.

| Group | Tools |
| --- | --- |
| **Files** (8) | Empty `uploads` folder, Delete all themes, Delete all plugins, Clean `wp-content` folder, Delete MU plugins, Delete `.htaccess` file, Delete drop-in plugins, Purge cache |
| **Comments** (6) | Delete pending comments, Delete spam comments, Delete trashed comments, Delete pingbacks, Delete trackbacks, Delete all comments |
| **Options** (4) | Reset all options, Delete navigation menus, Delete widgets, Delete transients |
| **Posts** (5) | Delete posts, Delete media, Delete drafts, Delete auto-drafts, Empty trash |
| **Pages** (5) | Delete pages, Delete revisions, Delete drafts, Delete auto-drafts, Empty trash |
| **Taxonomies** (2) | Delete categories, Delete tags |
| **Users and roles** (2) | Reset user roles, Delete all users |
| **Local data** (3) | Delete cookies, Clear local storage, Delete session data |
| **Custom tables** (2) | Empty custom tables, Drop custom tables |

Notable tool safeguards:

- **Delete all themes** keeps the active theme by default. Uncheck **Keep active theme** if you want to delete it as well.
- **Delete all plugins** deactivates and deletes every plugin except Mila WP Reset.
- **Delete all users** keeps all Administrator accounts and the current administrator, and reassigns content owned by deleted users to the current administrator.
- **Reset user roles** restores default WordPress roles and capabilities, removes custom roles, and keeps the Administrator role and its capabilities unchanged.
- **Purge cache** flushes the WordPress object cache and clears caches from supported caching plugins.
- **Delete categories** keeps the default WordPress category and moves existing posts to it.
- **Custom tables** tools only affect tables that use the WordPress table prefix and are not WordPress core tables.
- **Clear local storage** runs entirely in your browser and cannot be added to collections.

## Collections and automation

Collections let you group cleanup tools and run them in sequence with one click.

- Choose any collection-ready tools in the Collection Builder.
- Name the collection and leave it on demand, or schedule it daily, weekly or monthly.
- Run a saved collection immediately from the Saved Collections list.
- Delete one collection or several selected collections in bulk; scheduled events are removed with the collection.
- Scheduled collections run through WP-Cron and remember their creator. If the creator no longer has the capabilities required for every tool in the collection, the scheduled run is skipped and logged instead of running with reduced permissions.

## Administrator protection and safety

Mila WP Reset applies the same guardrails consistently across reset modes, tools and collections:

- Every Administrator account and the current administrator are protected from deletion.
- The Administrator role definition and its capabilities are captured before a reset and restored afterwards.
- Custom Reset user selection locks Administrator accounts and the current administrator in the list.
- Mila WP Reset is protected from plugin deletion tools and Custom Reset plugin actions.
- Reset operations leave database tables that do not use the WordPress table prefix untouched.
- All admin actions require the appropriate WordPress capabilities. Resets require `manage_options` plus the capabilities needed for the selected actions, and cleanup tools enforce additional capabilities such as `delete_plugins`, `delete_themes`, `delete_users` and `promote_users` where applicable.
- Admin requests use the WordPress REST nonce and capability checks.
- Destructive actions require confirmation. Reset forms require typing `RESET` before the reset button can run.
- The activity log records snapshot actions, resets, tools, collections and schedule changes for review in the Settings tab.

## Admin interface

The plugin adds one top-level **Mila Reset** menu with six tabs:

- **Reset**: Site Reset, Full Reset, Custom Reset and Saved Custom Resets.
- **Snapshots**: create snapshots, manage available snapshots and configure automatic snapshot schedules.
- **Tools**: run individual cleanup tools grouped by area.
- **Collections**: build, run and schedule collections of tools.
- **Settings**: toggle contextual help banners, remember the last opened tab, review recent activity and inspect stored plugin data counts.
- **Help**: beginner guide with quick start, tab overview, reset selection advice, FAQ, glossary and safety checklist.

The right sidebar shows a **Before you reset** checklist, collapsible **Quick links** to Site Health, Plugins, Themes, Tools and Artcentar.org, and a **System information** panel. On small screens a section selector makes navigation easier. Accordion states and dismissed help hints are saved per user.

## Requirements

- WordPress 6.5 or newer.
- PHP 7.4 or newer.
- Single-site WordPress installations. Multisite is not supported.
- An administrator account with `manage_options` and the relevant capabilities for the actions you use.
- A database user allowed to create, rename and drop tables for snapshot and reset operations.
- Write access to the WordPress filesystem for file cleanup tools and Full Reset.
- WP-Cron or a real server cron job for scheduled snapshots and collections.
- Outbound HTTPS access to GitHub for automatic update checks.

## Installation

1. Download the plugin ZIP from the [releases page](https://github.com/cicozeljko/mila-wp-reset/releases) or clone the repository into `wp-content/plugins/mila-wp-reset`.
2. In WordPress admin, open **Plugins** and activate **Mila WP Reset**.
3. Open **Mila Reset** in the main admin menu.
4. Take a snapshot or review the Help tab before running your first reset.

## Getting started

1. Back up your database and files, and test destructive actions on a staging site first.
2. Open **Mila Reset > Snapshots** and create a manual snapshot if you want a database rollback point.
3. Open **Reset** and choose Site Reset, Full Reset or Custom Reset. Review the Removed and Kept lists before proceeding.
4. Type `RESET` and confirm the action.
5. For targeted maintenance, use **Tools** to run a single cleanup tool or **Collections** to run several tools together.
6. After a reset, verify the site, plugins and theme, and restore a snapshot if you need to roll the database back.

## Settings and Help

The **Settings** tab lets each administrator:

- Toggle contextual help banners on or off.
- Choose whether the last opened tab is remembered.
- Review the recent activity log, capped at the latest 20 entries.
- See stored plugin data counts for snapshots, saved custom resets and collections.

The **Help** tab explains the plugin in plain language, including a four-step quick start, what each tab does, how to choose the right reset, answers to common beginner questions, a glossary of terms and a safety checklist before running a reset.

## Translations

Mila WP Reset is translation-ready and ships bundled translations for four locales:

| Locale | Language |
| --- | --- |
| `sr_RS` | Serbian (Cyrillic) |
| `sr_RS_latin` | Serbian (Latin) |
| `de_DE` | German |
| `es_ES` | Spanish |

Each locale contains 602 translated strings. Every locale has `.po`, `.mo` and WordPress 6.5+ `.l10n.php` files in `languages/`, together with the base `.pot` template. Native-speaker review and corrections are welcome.

## Stored data and uninstall behavior

Mila WP Reset stores its data using standard WordPress options, user meta and prefixed snapshot tables:

- Plugin settings and feature options.
- Snapshot metadata and copied snapshot tables.
- Automated snapshot schedules.
- Saved custom reset configurations.
- Saved collections and their schedules.
- Activity log and plugin installation metadata.
- Per-user interface preferences for active tab, collapsed accordions and dismissed help hints.

Removing the plugin through the **Plugins** screen deletes Mila WP Reset options, per-user preferences, scheduled snapshot and collection events, and all snapshot tables created by the plugin. Other plugins and WordPress core data are not removed.

## Automatic updates

The plugin includes a lightweight update manager that uses the native WordPress plugin update API. It reads a JSON manifest from the project repository, validates version strings and HTTPS download hosts, caches the manifest in a transient and exposes update details on the standard Plugins screen.

## License

Mila WP Reset is released under the GPL-2.0-or-later license. See [LICENSE](LICENSE) for the full license text.

Plugin URI: [artcentar.org](https://artcentar.org/)  
Author: Cico Zeljko  
Repository: [github.com/cicozeljko/mila-wp-reset](https://github.com/cicozeljko/mila-wp-reset)
