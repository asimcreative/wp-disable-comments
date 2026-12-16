# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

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
