=== Performant Disable Comments ===
Contributors: performantweb
Tags: disable comments, comments, pingbacks, trackbacks, spam
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn comments and pingbacks off everywhere or by post type, and hide their screens. Never deletes a comment; turn the plugin off and they come back.

== Description ==

Turns comments and pingbacks off everywhere or for the post types you choose, hides their screens, and never deletes a stored comment. Turn the plugin off and they come back. Settings → Disable Comments shows the scope, how many comments are kept, and what is removed. On multisite, a network administrator can set one setting for every site under Network Admin → Settings → Disable Comments; each site can use its own instead.

== Frequently Asked Questions ==

= Do I need to clear my page cache after changing the settings? =

No. Saving a changed setting clears the page caches of the cache plugins listed in the changelog. On a network, each site whose setting changed has its caches cleared. If you use another cache, clear it after saving. Turning the plugin off does not clear any cache, so clear yours after deactivating it.

= How do I get support? =

Open Settings → Disable Comments, copy the Copy diagnostics block at the bottom (or Tools → Site Health → Info) and paste your diagnostics into your support request. It lists the WordPress, PHP, database and web server versions, this plugin's settings, the home address, the active theme and the active plugins. Nothing is sent anywhere.

= Can I keep the Discussion settings page? =

Yes. Add this line to `wp-config.php`:

`define( 'PERFDC_KEEP_DISCUSSION_PAGE', true );`

Settings → Discussion then stays in the menu even when no post type keeps comments. The Comments menu, the dashboard widget and the admin-bar item are still removed. Any value other than `true` is ignored, and Copy diagnostics says so.

= My theme needs its comments template. Can I keep it? =

Yes. Add this line to `wp-config.php`:

`define( 'PERFDC_KEEP_COMMENTS_TEMPLATE', true );`

The theme's comments file still loads, with no comments and no form.

== Screenshots ==

1. Settings → Disable Comments with the defaults: comments and pingbacks are off on every post type except products, whose reviews stay on.
2. The same screen with one post type switched back on: that type keeps its comments, the others stay off.
3. Network Admin → Settings → Disable Comments on multisite: one setting for every site, with a per-site override.

== Changelog ==

= 0.1.0 =
* New: Settings → Disable Comments.
* New: a network setting on multisite, with a per-site override.
* New: Copy diagnostics, a plain-text block on the settings screen and in Site Health → Info.
* New: block editor Notes keep working while comments are off.
* Saving the settings clears the page caches of WP Super Cache, W3 Total Cache, WP Rocket, WP Fastest Cache and LiteSpeed Cache, so visitors stop seeing the comment form; on a network, each site whose setting changed is cleared. Nothing is sent anywhere.
* New: WP-CLI: `wp performant-disable-comments status` and `set --scope=all|<types>`.
* New: `PERFDC_KEEP_DISCUSSION_PAGE` in wp-config.php keeps Settings → Discussion when no post type keeps comments.
* New: `PERFDC_KEEP_COMMENTS_TEMPLATE` in wp-config.php keeps the theme's comments file, which loads with no comments and no form.
* Uninstall deletes the plugin's settings (on every site of a network), unless "keep data" is ticked. No comment is ever touched.
* For each post type that is off, removes the Discussion and Comments boxes and the comments column.
* Comment feeds of off posts, and the site-wide comment feed when no post type keeps comments, answer 404 and are not linked.
