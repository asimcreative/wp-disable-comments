# WP Disable Comments: turn off WordPress comments site-wide or per post type

WP Disable Comments is a free, open-source WordPress plugin for site owners who do not want comments: it disables comments everywhere or only on the post types you choose. It closes comments and pingbacks, hides existing comments, and removes what is left behind: the Comments menu, Discussion settings, dashboard and sidebar widgets, comment blocks, the `/wp/v2/comments` REST endpoints, comment feeds and XML-RPC pingbacks. It also has a safe bulk delete tool for spam or all comments, and network settings for multisite. Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

```bash
cd wp-content/plugins && git clone https://github.com/asimcreative/wp-disable-comments.git
```

[![CI](https://github.com/asimcreative/wp-disable-comments/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/wp-disable-comments/actions/workflows/ci.yml) [![License: GPL v2 or later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE) [![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4.svg)](https://www.php.net/) [![WordPress 6.6+](https://img.shields.io/badge/WordPress-6.6%2B-21759b.svg)](https://wordpress.org/) [![Tested up to 7.2](https://img.shields.io/badge/tested%20up%20to-7.2-21759b.svg)](https://wordpress.org/) [![Code style: WPCS](https://img.shields.io/badge/code%20style-WPCS-success.svg)](phpcs.xml.dist)

![Settings, Disable Comments screen in WordPress with "Everywhere" selected: the Comments menu and Discussion settings are gone from the admin menu](docs/screenshot.png)

Ticking "Allow people to submit comments on new posts" off in Settings → Discussion only affects new posts. Old posts stay open, spam bots keep posting through the REST API and XML-RPC, and the Comments menu, widgets and feeds remain. This plugin switches comments off properly, in one place, without deleting anything unless you ask it to.

## Features

- **Two modes.** Disable comments **everywhere**, or **only on selected post types** (for example pages and media, while blog posts stay open). Custom post types such as WooCommerce products are listed too.
- **Closes comments and pingbacks** through `comments_open` and `pings_open`, and removes `comments` and `trackbacks` support, so the Discussion and Comments boxes and the Comments column disappear from the editor and post lists.
- **Hides existing comments** on disabled post types (optional). They stay in the database and come back if you switch the plugin off.
- **Theme-proof.** The theme's `comments.php` is replaced by an empty template on disabled post types, so you do not get a stray "Comments are closed." line. The `comment-reply` script is not loaded there.
- **Admin cleanup** when disabled everywhere: the Comments menu, Settings → Discussion, the comment screens (direct visits redirect to the dashboard), the admin bar bubble and the multisite "Manage Comments" items, the Recent Comments list in the Activity widget and the comment count in At a Glance.
- **Widgets and blocks.** The classic Recent Comments widget is unregistered. Core comment blocks (`core/comments`, `core/post-comments-form`, `core/latest-comments` and friends) are hidden from the inserter and print nothing on the front end. They are not unregistered, so block themes never show "This block is not supported".
- **REST API.** Everywhere: the `/wp/v2/comments` routes are removed. Per post type: comments on those types are hidden from `GET /wp/v2/comments` (reading one by its ID answers 404) and new ones are refused with a 403.
- **Comment feeds.** The comment feed `<link>` tags go, and comment feed URLs redirect with a 301 to the post (or the home page for the site-wide feed).
- **XML-RPC pingbacks.** `pingback.ping`, `pingback.extensions.getPingbacks` and the `wp.*Comment*` methods are removed, the `X-Pingback` header is dropped and outgoing pingbacks stop. Publishing through XML-RPC keeps working.
- **New posts start closed.** `default_comment_status` and `default_ping_status` read as `closed` while comments are off everywhere.
- **Bulk delete tool (optional).** Permanently delete spam comments, all comments, or all comments on chosen post types. Requires `manage_options`, a nonce, typing `DELETE`, and a browser confirmation. Runs in batches and cleans the comment and post caches.
- **Multisite aware.** Each site has its own settings. When network activated, Network Admin → Settings → Disable Comments can apply one set of settings to every site, including post types that only exist on some sites.
- **Lightweight.** No database tables, no external requests, one small dependency-free admin script.

## Requirements

- WordPress 6.6 or later (tested up to 7.2)
- PHP 7.4 or later (8.x supported)
- Single site or multisite

## Installation

1. Download the latest release zip from the [GitHub repository](https://github.com/asimcreative/wp-disable-comments), or clone it into `wp-content/plugins/wp-disable-comments`.
2. Upload it via **Plugins → Add New → Upload Plugin** and activate **WP Disable Comments**. Nothing changes until you choose a mode.
3. Open **Settings → Disable Comments**, pick **Everywhere** or **Only on selected post types**, and save.
4. On multisite, network activate the plugin and use **Network Admin → Settings → Disable Comments** if every site should follow the same rules.

```bash
cd wp-content/plugins
git clone https://github.com/asimcreative/wp-disable-comments.git
```

## Settings reference

Site settings are stored in the `wpdc_settings` option and edited under **Settings → Disable Comments** (requires `manage_options`).

| Setting | Key | Values | Default |
| --- | --- | --- | --- |
| Disable comments | `mode` | `off`, `everywhere`, `post_types` | `off` |
| Post types | `post_types` | list of post type keys | empty |
| Hide existing comments | `hide_existing` | bool | `true` |
| Remove comment feeds | `remove_feeds` | bool | `true` |
| Remove REST endpoints | `remove_rest` | bool | `true` |
| Disable XML-RPC pingbacks | `remove_xmlrpc` | bool (applies in `everywhere` mode) | `true` |

Network settings use the same keys in the `wpdc_network_settings` site option, plus `force` (bool, default `false`). With `force` on and the plugin network activated, every site uses the network settings and its own screen becomes read-only.

### What each mode removes

| | Everywhere | Selected post types |
| --- | --- | --- |
| Comment form, pingbacks, editor boxes | all content | chosen types |
| Existing comments (with "Hide existing") | all content | chosen types |
| Comments menu, Discussion screen, admin bar, dashboard items | removed | kept |
| Recent Comments widget, Latest Comments block | removed | kept, without comments on chosen types (with "Hide existing") |
| `/wp/v2/comments` | routes removed | chosen types filtered out, inserts refused |
| Comment feeds | all redirected | chosen types redirected and left out of the site-wide feed |
| XML-RPC pingback methods, `X-Pingback` | removed | kept (closed posts refuse pings anyway) |

## Bulk delete

The **Delete comments** box at the bottom of the settings screen is independent of the mode. Choose:

- **Spam comments only**: rows with `comment_approved = 'spam'`.
- **All comments**: every comment, including spam and trash. Stored comment counts are recounted.
- **All comments on these post types**: comments whose post has one of the ticked types.

Only real comments are deleted: comment types `comment` (or empty on older sites), `pingback`, `trackback` and `review` (WooCommerce product reviews). Other records that plugins keep in the comments table, such as WooCommerce order notes (`order_note`), webhook delivery logs (`webhook_delivery`) and Action Scheduler logs (`action_log`), are never deleted, and the numbers shown next to each choice are counted with the same conditions as the delete. Change the list with the `wpdc_purge_comment_types` filter.

Type `DELETE` and confirm. Comments and their meta are removed in batches of 500 with direct, prepared queries (much faster than `wp_delete_comment()` on sites with a large spam backlog), replies to deleted comments move to the top level, and comment and post caches are cleaned. **There is no undo: back up the database first.**

## Hooks

| Hook | Type | Arguments | Use it to |
| --- | --- | --- | --- |
| `wpdc_settings` | filter | `array $settings` | Force settings from code. The result is sanitized again. |
| `wpdc_disabled_for_post_type` | filter | `bool $disabled, string\|null $post_type` | Make exceptions for a post type. |
| `wpdc_post_type_choices` | filter | `array $choices` | Change the post types listed on the settings screens. |
| `wpdc_redirect_admin_screens` | filter | `string[] $screens` | Change which admin screens redirect to the dashboard. |
| `wpdc_purge_batch_size` | filter | `int $size` | Delete more or fewer comments per query (1 to 5000). |
| `wpdc_purge_comment_types` | filter | `string[] $types` | Change which comment types the bulk delete tool counts and deletes. |
| `wpdc_comments_purged` | action | `int $deleted, string $scope, string[] $post_types` | Log bulk deletes or clear an external cache. |

```php
// Disable comments everywhere from code, e.g. in a must-use plugin.
add_filter( 'wpdc_settings', function ( $settings ) {
	$settings['mode'] = 'everywhere';
	return $settings;
} );

// Keep WooCommerce product reviews open while everything else is closed.
add_filter( 'wpdc_disabled_for_post_type', function ( $disabled, $post_type ) {
	return 'product' === $post_type ? false : $disabled;
}, 10, 2 );
```

## FAQ

### Is WP Disable Comments free?

Yes. It is free, open-source software licensed GPL-2.0-or-later.

### Does disabling comments delete them?

No. Comments are only hidden. Switch the plugin off (or the mode to Off) and they are back. Only the bulk delete tool deletes, and only after you type `DELETE`.

### Will spam bots still be able to post comments?

No. `wp-comments-post.php` refuses comments on closed posts, the REST route is removed or refuses inserts, and XML-RPC no longer has `wp.newComment` or `pingback.ping`. If spam still arrives, a page cache may be serving an old form; purge it.

### Can I keep comments on blog posts but turn them off on pages and media?

Yes. Choose **Only on selected post types** and tick Pages and Media.

### Why does my theme still show a comment section?

Some themes print their own markup outside `comments_template()`. With "Hide existing comments" on, the comment list, count and form are empty; if a heading remains, hide it with your theme's settings or CSS.

### Does it work with WooCommerce product reviews?

Product reviews are comments on the `product` post type. Leave Products unticked (or use the `wpdc_disabled_for_post_type` example above) to keep reviews.

### What happens on multisite?

Activated on one site, it only affects that site. Network activated, each site has its own settings unless the network admin ticks **Apply to every site in the network**.

### Does the plugin make external requests or collect data?

No. No tracking, no telemetry, no external assets.

## Development

```bash
composer install
composer test    # PHPUnit unit tests
composer phpcs   # WordPress coding standards
```

The rules live in classes that do not call WordPress (`Settings`, `Policy`, `RestRules`, `XmlRpcRules`, `FeedRules`, `BlockRules`, `AdminBarNodes`, `Purge`) and are tested with plain PHPUnit. The other classes wire them to WordPress hooks. `uninstall.php` is tested with small function stubs.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

---

Built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).
