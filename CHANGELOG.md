# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed

- With comments disabled for some post types only and "Remove REST endpoints" on, a comment on a disabled post type could still be read by its ID through `GET /wp/v2/comments/{id}`, although the comments list left it out. It now answers 404.

## 1.0.2 - 2026-12-21

### Fixed

- With comments disabled for some post types only, `GET /wp/v2/comments` still listed comments on those post types. The REST query was given a `post_type__not_in` argument, which `WP_Comment_Query` does not support and silently ignores. The query is now limited to the post types that are still open through its `post_type` argument, and matches nothing when none is left.
- With comments disabled for some post types only and "Hide existing comments" on, the Recent Comments widget and the Latest Comments block still listed the hidden comments of those post types, with the name of the author and the post. Both now leave them out.
- With comments disabled for some post types only and "Remove comment feeds" on, the site-wide comments feed (`/comments/feed/`) still contained the comments on those post types. It now leaves them out.

## 1.0.1 - 2026-12-16

### Fixed

- Bulk delete "All comments" deleted every row in the comments table, including WooCommerce order notes (`order_note`), webhook delivery logs (`webhook_delivery`) and Action Scheduler logs (`action_log`), while the number shown left them out. Every scope now deletes only the comment types `comment`, empty, `pingback`, `trackback` and `review`, and the numbers on the form are counted with the same conditions, so they match the rows deleted.

### Changed

- Stored comment counts are recounted from the approved rows that are left after a bulk delete instead of being set to 0.

### Added

- `wpdc_purge_comment_types` filter to change which comment types the bulk delete tool counts and deletes.
- Tests that run the bulk delete SQL against an in-memory SQLite database with order notes, webhook and Action Scheduler records.

## 1.0.0 - 2026-12-16

### Added

- Disable comments everywhere or only on selected post types, including custom post types.
- Closes comments and pings, removes `comments` and `trackbacks` support, and makes new posts start closed when disabled everywhere.
- Optional hiding of existing comments, an empty comments template on disabled post types and no `comment-reply` script there.
- Admin cleanup when disabled everywhere: Comments menu, Settings → Discussion, comment screens redirect to the dashboard, admin bar items (including multisite "Manage Comments"), Activity widget comments and the At a Glance count.
- Recent Comments widget unregistered; core comment blocks hidden from the inserter and not rendered on disabled posts.
- REST API: `/wp/v2/comments` routes removed when disabled everywhere, otherwise disabled post types filtered out and new comments refused.
- Comment feed links removed and comment feed URLs redirected with a 301.
- XML-RPC pingback and comment methods removed, `X-Pingback` header dropped and outgoing pingbacks stopped.
- Bulk delete tool for spam, all comments or comments on chosen post types, with nonce, capability check, typed `DELETE` confirmation and a browser confirmation; batched queries with cache cleanup.
- Multisite support: per-site settings and a network settings screen that can apply settings to every site.
- Filters and actions: `wpdc_settings`, `wpdc_disabled_for_post_type`, `wpdc_post_type_choices`, `wpdc_redirect_admin_screens`, `wpdc_purge_batch_size`, `wpdc_comments_purged`.
- Uninstall cleanup for single sites and multisite.
- PHPUnit tests for settings, policy, REST, XML-RPC, feed, block, admin bar and bulk delete rules, and uninstall.
