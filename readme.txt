=== WP Disable Comments ===
Contributors: asimcreative
Tags: disable comments, comments, spam, pingbacks, multisite
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Disable comments site-wide or per post type. Removes the comment UI, menus, widgets, blocks, REST endpoints, feeds and XML-RPC pingbacks.

== Description ==

WP Disable Comments switches comments off properly. Choose "Everywhere" or "Only on selected post types" and the plugin closes comments and pingbacks, hides existing comments, and removes what is left behind. Nothing is deleted unless you use the optional bulk delete tool.

= Features =

* **Everywhere or per post type**: posts, pages, media and custom post types such as WooCommerce products.
* **Closes comments and pingbacks** and removes comment and trackback support, so the Discussion and Comments boxes and the Comments column disappear.
* **Hides existing comments** on disabled post types (optional). They stay in the database.
* **Empty comments template** on disabled post types, so themes print no "Comments are closed." line, and no comment-reply script.
* **Admin cleanup** when disabled everywhere: Comments menu, Settings > Discussion, comment screens, admin bar bubble, Activity widget comments and the At a Glance count.
* **Widgets and blocks**: the Recent Comments widget is unregistered; core comment blocks are hidden from the inserter and print nothing.
* **REST API**: removes /wp/v2/comments when disabled everywhere; otherwise filters out disabled post types and refuses new comments on them.
* **Comment feeds**: links removed, feed URLs redirect with a 301.
* **XML-RPC pingbacks**: pingback and comment methods removed, X-Pingback header dropped, outgoing pingbacks stopped. Publishing through XML-RPC keeps working.
* **Bulk delete tool**: delete spam, all comments or all comments on chosen post types, after typing DELETE. Batched and cache-aware. WooCommerce order notes and other non-comment records are never deleted.
* **Multisite**: per-site settings, plus network settings that can apply to every site when network activated.

= For developers =

Hooks: `wpdc_settings`, `wpdc_disabled_for_post_type`, `wpdc_post_type_choices`, `wpdc_redirect_admin_screens`, `wpdc_purge_batch_size`, `wpdc_purge_comment_types`, `wpdc_comments_purged`. See the README on GitHub for examples.

= Privacy =

No external requests, no tracking, no telemetry, no cookies.

== Installation ==

1. Upload the `wp-disable-comments` folder to `/wp-content/plugins/`, or install the zip via Plugins > Add New > Upload Plugin.
2. Activate the plugin. Nothing changes until you choose a mode.
3. Go to Settings > Disable Comments, choose Everywhere or Only on selected post types, and save.
4. On multisite, network activate it and use Network Admin > Settings > Disable Comments to apply the same settings to every site.

== Frequently Asked Questions ==

= Is WP Disable Comments free? =

Yes. It is free, open-source software licensed GPL-2.0-or-later.

= Does disabling comments delete them? =

No. Comments are only hidden. Switch the plugin off (or the mode to Off) and they are back. Only the bulk delete tool deletes, and only after you type DELETE.

= Will spam bots still be able to post comments? =

No. wp-comments-post.php refuses comments on closed posts, the REST route is removed or refuses inserts, and XML-RPC no longer has wp.newComment or pingback.ping. If spam still arrives, a page cache may be serving an old form; purge it.

= Can I keep comments on blog posts but turn them off on pages and media? =

Yes. Choose Only on selected post types and tick Pages and Media.

= Why does my theme still show a comment section? =

Some themes print their own markup outside comments_template(). With "Hide existing comments" on, the comment list, count and form are empty; if a heading remains, hide it with your theme's settings or CSS.

= Does it work with WooCommerce product reviews? =

Product reviews are comments on the product post type. Leave Products unticked (or use the wpdc_disabled_for_post_type filter) to keep reviews.

= What happens on multisite? =

Activated on one site, it only affects that site. Network activated, each site has its own settings unless the network admin ticks Apply to every site in the network.

= Does the plugin make external requests or collect data? =

No. No tracking, no telemetry, no external assets.

== Changelog ==

= 1.0.2 =
* Fixed: with comments disabled for some post types only, `/wp/v2/comments` no longer lists comments on those post types.
* Fixed: the Recent Comments widget and the Latest Comments block no longer list hidden comments of those post types.
* Fixed: the site-wide comments feed no longer contains comments on those post types.

= 1.0.1 =
* Fixed: "All comments" in the bulk delete tool no longer deletes WooCommerce order notes, webhook delivery logs, Action Scheduler logs or other records that are not comments. The numbers shown now match the rows deleted.
* Changed: comment counts are recounted after a bulk delete instead of being set to 0.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.2 =
Fixes comments on disabled post types still showing in the REST API, the comment widget and block, and the site-wide feed.

= 1.0.1 =
Fixes the bulk delete tool deleting WooCommerce order notes with "All comments". Update before using the tool.

= 1.0.0 =
Initial release.
