# SPEC: Performant Disable Comments

<!-- This file moves to a public repo. Facts about other plugins only: nothing about the companies behind them, and nothing about our plans. -->

| Field | Value |
| --- | --- |
| Slug | `performant-disable-comments` (free on WordPress.org: yes, checked 2026-12-25; the plugin URL redirected to search, which is not proof; recheck before the repo is created) |
| Status | approved 2026-12-25 |
| Category | site-health-performance |
| Last updated | 2026-12-29 (#125: §1, §4, §6.1, §8 flow 12, §9 `Purge` and `/purge`, for F14 as decided by Mike on 2026-12-29; earlier, 2026-12-28, release-gate review #103: §9 bootstrap classes and `perfdc_loaded`, §8.6 count wording, §12 test path, §14 caches; `docs/ROLLBACK.md` added) |
| Minimum versions | WordPress 6.8, PHP 8.0 (factory `research/PRODUCTION_PROFILE.md`) |
| Research | factory `research/performant-disable-comments.md` |
| Prefix | `perfdc_` (options, hooks); namespace `Performant\DisableComments`; REST `performant-disable-comments/v1`; CLI `wp performant-disable-comments` |

## 1. One-liner
Turn comments and pingbacks off everywhere or by post type, and hide their screens. Never deletes a comment unless you ask it to, and shows the count first; turn the plugin off and they come back.

## 2. The problem and who has it
A site owner who doesn't want comments (a business site, a portfolio, a docs site) gets spam, a Comments menu that does nothing for them, a comment script on every page, and comment feeds and REST routes that anyone can read. They want one switch, done properly, that doesn't ever lose a comment.

| User | Job | How they judge it |
| --- | --- | --- |
| Site owner | Turn comments off, and not see them again | One screen, one switch; no Comments menu, no "Comments are closed" line |
| Agency or freelancer | The same on every client site | A network setting on multisite; WP-CLI |
| Store owner | Comments off on pages and posts, product reviews kept | Reviews still work after the switch, and the screen says so |
| Developer | Make sure nothing is still reachable | Feeds, REST routes and XML-RPC methods answer as if comments did not exist |

## 3. Evidence: the pains we fix

The research read review titles only, not bodies (§15.2). Reviews of the largest plugin, 1★ filter, first page, 2026-12-25: [reviews](https://wordpress.org/support/plugin/disable-comments/reviews/?filter=1).

| # | Pain | Source | Our answer |
| --- | --- | --- | --- |
| P1 | An update made it "bloated with unnecessary functionality" | [reviews](https://wordpress.org/support/plugin/disable-comments/reviews/?filter=1) (titles: "New version is bloated with unnecessary functionality", "An update for the worse") | One screen, one job; nothing else added (§6.1) |
| P2 | "Annoying notifications and alien UI" after an update | same page ("Update adds annoying notifications and alien UI", "Distracting and unnecessary admin notifications", "Too Intrusive") | No notices, no upsell, native screen (§6.2) |
| P3 | A place comments still show (a leftover menu, feed, route or line) | Not yet evidenced by a thread; it is the job's definition (research, "hard parts") | Every surface in F2 to F7 has its own test |
| P4 | A store loses its product reviews | Not yet evidenced by a thread (research, "what could go wrong") | `product` is left on by default and the screen says so (F1) |

P3 and P4 are risks the research names, not complaints we found quoted. They are tested because the job fails without them.

## 4. Competitors and our angle

Figures from WordPress.org, 2026-12-25 (research).

| Plugin | Active installs | Last updated | Rating | Does well | Falls short |
| --- | --- | --- | --- | --- | --- |
| [Disable Comments](https://wordpress.org/plugins/disable-comments/) | 1,000,000+ | 2026-12-09 | 4.7 (283) | Widely installed | Recent 1★ titles describe bloat and notices after an update |
| [Disable Comments (rb)](https://wordpress.org/plugins/disable-comments-rb/) | 100,000+ | 2026-11-07 | 3.8 (25) | Not read | Not read |
| [WP Comment Cleaner](https://wordpress.org/plugins/delete-all-comments-of-website/) | 20,000+ | 2026-10-16 | 4.6 (59) | Not read | Not read |
| [Comments Plus](https://wordpress.org/plugins/comments-plus/) | 9,000+ | 2026-12-23 | 5.0 (41) | Not read | Not read |
| [Simply Disable Comments](https://wordpress.org/plugins/simply-disable-comments/) | 8,000+ | 2026-11-29 | 5.0 (4) | Not read | Not read |

**Our angle in one sentence:** the one-job version: it turns comments off in every place they show, never touches a stored comment on its own, and says nothing else.

**Parity with the closest competitor's free version.** Read on 2026-12-25 from the WordPress.org page (https://wordpress.org/plugins/disable-comments/) and its readme (https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=disable-comments). The page marks no feature as Pro or paid, so every feature it lists as part of the plugin is a row. Each row is one feature; where a feature is already a row, the existing row covers it. The settings screen's styling is not a feature and has no row (it is §9's `Admin\SettingsScreen`).

| Their free version | Ours (v0.1 / later / not doing / decide) | Where |
| --- | --- | --- |
| Turn comments off everywhere; one click to stop all comments | v0.1 | F1 |
| Turn comments off for chosen post types (pages, posts, media, docs) | v0.1 | F1 |
| Turn off pingbacks and trackbacks, including outgoing pingbacks | v0.1 | F1, F2 |
| Remove the X-Pingback header from all pages | v0.1 | F2 |
| Hide the Comments menu, dashboard widget, admin-bar item | v0.1 | F4 |
| Hide the Discussion settings page | v0.1 | F4 |
| Disable comment widgets so themes cannot use them | v0.1 | F2, F5 |
| Disable comment RSS/Atom feeds (theirs redirects to the parent post; ours answers 404, §8.4) | v0.1 | F5 |
| Remove comments from the REST API and XML-RPC | v0.1 | F6, F7 |
| Multisite network setting; manage subsites or the whole network | v0.1, with per-site override | F8 |
| Separate WooCommerce product review setting | v0.1 | F1 |
| WP-CLI commands to set and check comment settings | v0.1 | F9 |
| Delete existing comments, by type, including WooCommerce reviews | not doing in v0.1 (never deletes); **v0.3**, F14 | §6.3 |
| Count before deleting: the confirmation shows how many comments, of which types and post types, will go (DECISIONS row 136: a preview is a safety feature, not clutter) | **v0.3**, F14 | §6.3 |
| CSV download before deleting | not doing | §6.1 |
| Keep the Block Editor "Notes" working while other comments are off | v0.1 | F1, F6 |
| Exclude the settings for chosen user roles | not doing (#37, 2025-12-25): it adds a second axis to the one switch (§6.1) | — |
| Clear page caches when settings are saved (deleting comments is not done in v0.1, §6.3) | v0.1 | — |
| Configuration constants: keep the Discussion page; keep the comments template | v0.2 | F11, F12 |
| WPML compatibility | later (Mike, 2026-12-27: dropped from v0.2, no WPML claim) | F13 |
| Conditional rules by taxonomy term, page template or post age | not doing | §6.1 |
| Export and import of settings (JSON, with a diff preview) | not doing | §6.1 |
| Blocked-attempt counter in Site Health | not doing | §6.1 |
| Theme conflict scanner | not doing | §6.1 |
| AI-agent Abilities API, read and write (STANDARDS §1: no AI features) | not doing | §6.1 |
| Setup wizard after activation | not doing | §6.2 |
| Usage data sharing toggle | not doing | §6.4 |
| Usage analytics and a site-scan service, both opt-in | not doing | §6.4 |

**Decide (one-line recommendation for Mike; the developer does not mark these v0.1):**
- *Keep the Block Editor "Notes" working:* decided v0.1 (lead, 2026-12-25). Notes are comments on posts; turning comments off would silently break the editor's Notes, the same kind of surprise §6.5 forbids for product reviews. Keep the `note` type open under F1.
- *Exclude the settings for chosen user roles:* recommend not doing (§6.1). It adds a second axis to the one switch.
- *Clear page caches on save or delete:* decided v0.1 (lead, 2026-12-25, issue #38). Without it a cached page keeps showing the comment form after the switch. Saving clears the page caches we can reach through their own PHP functions, with no outside request; deleting is not done in v0.1.

## 5. Search keywords

| Field | Value |
| --- | --- |
| Head phrase (in the name) | disable comments |
| Tags | disable comments, comments, pingbacks, trackbacks, spam |
| Other phrases | turn off comments, remove comments, disable pingbacks |

Chosen from the leader's name; volumes not measured.

## 6. Must never
1. **Add features beyond the job.** One settings screen. No anti-spam, no comment tools, except the F14 delete (v0.3, §6.3).
2. **Show a notice, banner, upsell or admin-bar item of ours**, on any screen, including after activation.
3. **Delete or modify a stored comment** or any comment metadata, except by the owner's own confirmed delete action (v0.3, F14, which shows the count first). Never on activation, save, deactivation or uninstall. Closing happens when a page is read; nothing is written to `wp_comments`, `wp_commentmeta`, or `comment_status` and `ping_status` on posts.
4. **Send data anywhere.** No outside request.
5. **Break product reviews by surprise.** `product` is left on by default (F1).
6. **Do anything on a front-end page load beyond reading one autoloaded option** and applying filters.
7. **Block code that creates comments on purpose.** `wp_insert_comment()` called by another plugin (an importer, a form plugin) still works; we close the public ways in.
8. **Make deactivation lose anything.** Turn the plugin off and every comment, setting and feed is back as before.

## 7. Scope
All free, v0.1:

| Capability | In v0.1 |
| --- | --- |
| F1 One switch and scope: comments and pingbacks off for all post types, or for the chosen ones; `product` left on by default; the block editor's `note` comment type is never closed or hidden | yes |
| F2 Close at read time: `comments_open` and `pings_open` return false; stored comments are hidden from themes and widgets; `X-Pingback` header removed | yes |
| F3 Existing posts: posts whose `comment_status` is `open` read as closed, with no rows rewritten; the screen shows how many stored comments are kept | yes |
| F4 Admin: when no post type keeps comments, remove the Comments menu, the Discussion settings page, the dashboard "Recent Comments" widget, the admin-bar comments item and the comments column and boxes; for a type that is off, remove its Comments and Discussion boxes and column | yes |
| F5 Front end: remove the `comment-reply` script, the comments template output, the recent-comments widget and the comment and per-post comment feed links; comment feed addresses answer 404 | yes |
| F6 REST: answer the `/wp/v2/comments` routes with 404 when no type keeps comments; when some do, comments of types that are off are not returned and can't be created. Requests for the `note` type (block editor Notes) are left to core, so they still need edit rights | yes |
| F7 XML-RPC: remove the comment and pingback methods (list in §9) | yes |
| F8 Multisite: a network setting and a per-site override | yes |
| F9 WP-CLI: `status`, `set --scope=all|<types>` | yes |
| F10 Copy diagnostics (CORE C8) | yes |

**v0.2** (written 2026-12-26 from the rows the parity table marks v0.2; v0.1 above is unchanged). All free, no outside connection, no new dependency, no new personal data:

| Capability | In v0.2 |
| --- | --- |
| F11 **v0.2** Keep the Discussion page by constant: when `PERFDC_KEEP_DISCUSSION_PAGE` is `true` in `wp-config.php`, Settings → Discussion and `options-discussion.php` stay available even when no post type keeps comments; every other F4 removal still applies | yes |
| F12 **v0.2** Keep the comments template by constant: when `PERFDC_KEEP_COMMENTS_TEMPLATE` is `true`, the theme's `comments_template()` file still loads on affected posts, with no stored comments and comments closed, instead of printing nothing | yes |
| F13 **later** (Mike, 2026-12-27: dropped from v0.2, no WPML claim) WPML compatibility: the scope applies to every language version of a post by its post type; no per-language setting; the F2 to F7 surfaces stay closed for translated posts | no |

**v0.3** (row 136, lead 2026-12-28; v0.1 and v0.2 above are unchanged). All free, no outside connection, no new dependency:

| Capability | In v0.3 |
| --- | --- |
| F14 **v0.3** Delete existing comments by type, only on the owner's own request (`manage_options`, nonce). Before the delete runs, the confirmation shows how many comments of which types (and which post types) will go, counted by the same query the delete uses. The delete runs only after the owner confirms that count. No CSV export | planned |

**Not doing (v1), and why:** deleting existing comments without that count and confirmation (a decision about stored data, out of v0.1); a timer that closes old posts (not a switch); spam filtering; per-post choices (WordPress already has the box).

## 8. User flows and acceptance criteria
1. **Turn comments off everywhere**
   - [ ] Given a fresh install with nothing changed, then comments and pingbacks are off for every type except `product` (the plugin's default), and a signed-out `comments_open( $post_id )` is false for a post whose stored `comment_status` is `open`.
   - [ ] Given "All post types" is saved, when an administrator opens wp-admin, then there is no Comments menu, no Settings → Discussion, no "Recent Comments" widget and no comments item in the admin bar.
   - [ ] Given a post that had 3 approved comments, then the front end shows no comments or form, and the database still holds the 3 rows unchanged.
2. **Chosen post types**
   - [ ] Given only Pages are selected, then a Post still accepts comments and a Page does not, and the Comments menu stays.
   - [ ] Given a type is off, then its edit screen has no Discussion box and its list has no comments column.
3. **Turn the plugin off**
   - [ ] Given comments were hidden on a post, when the plugin is deactivated, then they show again and the post's `comment_status` is as before.
4. **Every surface closed**
   - [ ] Signed out, a POST to `wp-comments-post.php` for an affected post is refused and creates no row.
   - [ ] `/comments/feed/` and `/post-slug/feed/` answer 404; no `<link rel="alternate">` for comment feeds is in the head.
   - [ ] `GET /wp-json/wp/v2/comments` is 404 when no type keeps comments; `POST` is refused for an affected type when some do.
   - [ ] XML-RPC `system.listMethods` lists none of the methods in §9, and a `pingback.ping` call returns a fault.
   - [ ] No `X-Pingback` header; the script `comment-reply` is never enqueued.
   - [ ] The core Comments blocks render nothing on an affected post.
5. **WooCommerce**
   - [ ] Given WooCommerce active and the defaults, then a product accepts and shows reviews, the Comments menu stays (product reviews are moderated there), and the screen says "Product reviews are left on."
   - [ ] Given `product` is added to the off list, then reviews are closed and hidden, rows kept.
6. **Existing comments**
   - [ ] The screen shows the count of stored comments (approved plus pending, the same figure as `approved` and `moderated` in `wp_count_comments()`; spam and trash are not counted), counted with one `get_comments` count query, admin only, with the words "kept, not deleted".
7. **Multisite**
   - [ ] Given the plugin is network-activated and the network setting is "All post types", then every site follows it until its own administrator picks "Use this site's setting".
   - [ ] Given a site has its own setting, then a later network change does not alter that site, and the site's screen says so.
   - [ ] A site administrator without `manage_network_options` can't open the network screen.
8. **Not allowed, empty, other plugins**
   - [ ] Without `manage_options`: no menu, REST answers 403.
   - [ ] With another plugin that calls `wp_insert_comment()`, the row is created; it is hidden on the front end if the type is off.
   - [ ] With a theme that calls `comments_template()` directly, nothing prints (standard themes only in v0.1; §15.3).

9. **Keep the Discussion page (v0.2, F11)**
   - [ ] Given `PERFDC_KEEP_DISCUSSION_PAGE` is `true` and no type keeps comments, then Settings → Discussion is in the menu and `options-discussion.php` opens for an administrator, while the Comments menu, dashboard widget and admin-bar item are still gone.
   - [ ] Given the constant is not defined, then F4 behaves as in flow 1.
   - [ ] Given the constant is defined as anything other than boolean `true` (for example the string `'false'`), then it is ignored, and Copy diagnostics says so.
   - [ ] Given the constant is `true`, then the settings screen says "Discussion settings kept by PERFDC_KEEP_DISCUSSION_PAGE" and offers no switch for it; a user without `manage_options` still can't open the page.
10. **Keep the comments template (v0.2, F12)**
   - [ ] Given `PERFDC_KEEP_COMMENTS_TEMPLATE` is `true` and a classic theme calls `comments_template()` on an affected post, then the theme's comments file loads, `have_comments()` is false, `comments_open()` is false and no form prints.
   - [ ] Given the constant is not defined or not `true`, then nothing prints, as in flow 4.
   - [ ] Given the constant is `true`, then stored comments are still hidden from the template, no row is written, and the core Comments blocks still render nothing.
11. **WPML (later, F13; not in v0.2)**
   - [ ] Given a post and its translation of the same post type, when that type is off, then both read as closed on the front end, in REST and in XML-RPC, and neither shows a comments box in wp-admin.
   - [ ] Given the translation plugin is not active, then no code of F13 runs and no query is added.
   - [ ] Given a translated post of a type that is left on (`product`), then it stays open.
12. **Delete existing comments, with a count first (v0.3, F14, §6.3)**
   - [ ] Given comments of two types on two post types, when the owner picks one type and one post type, then the confirmation shows that count, and after confirming exactly those rows are gone and every other row is unchanged.
   - [ ] Without the confirmed count, `manage_options` or the nonce, nothing is deleted.
   - [ ] `note` is never counted or deleted unless chosen.
   - [ ] Activation, save, deactivation and uninstall still write nothing (`NoWritesTest`).

## 9. Design
- **Components** (CORE C2, C3, C4, C8, C12 and C13 excluded): `Scope` (which types are off, from settings and defaults), `Closer` (`comments_open`, `pings_open`, `comments_array`, `get_comments_number`, comments template and blocks), `PostTypes` (remove support, boxes and columns), `AdminScreens` (menus, widget, admin bar, direct-URL redirects), `Assets` (scripts and widget), `Feeds`, `RestRoutes`, `XmlRpc`, `Headers` (`X-Pingback`), `Network` (network setting and site override), `Settings` (also clears page caches after a changed save; `Network` clears each changed site's page caches after a changed network save, a cleared network setting, or a site returning to the network setting), `Admin\SettingsScreen`, `Diagnostics` (the F10 block and Site Health section), `Rest`, `Cli`. Bootstrap, not product components: `Plugin` (wires the components on `plugins_loaded`), `Lifecycle` (activation default, network activation, new sites; deactivation does nothing, §14), `Requirements` (PHP and WordPress version check), `Autoloader`. **v0.2 adds:** `Constants` (reads `PERFDC_KEEP_DISCUSSION_PAGE` and `PERFDC_KEEP_COMMENTS_TEMPLATE`; `AdminScreens` and `Closer` ask it). **v0.3 adds:** `Purge` (F14, `src/Purge.php`: the count and the delete share one WHERE clause over comment types, post types and every comment status; the delete runs through `wp_delete_comment( $id, true )`, 100 rows per request).
- **Direct addresses:** when the Comments menu is removed, `edit-comments.php`, `comment.php` and `options-discussion.php` redirect to the dashboard for everyone.
- **XML-RPC methods removed** (checked against core's `wp_xmlrpc_server` list, §15.2): `wp.newComment`, `wp.getComments`, `wp.getComment`, `wp.editComment`, `wp.deleteComment`, `wp.getCommentStatusList`, `wp.getCommentCount`, `pingback.ping`, `pingback.extensions.getPingbacks`.
- **Order:** filters registered on `init` after post types exist; menus removed late on `admin_menu`.

| Stored | Where | Default | Removed on uninstall |
| --- | --- | --- | --- |
| Scope (`all` or a list of types), types left on, the override flag | one option `perfdc_settings`, autoloaded, under 1 KB | all, with `product` left on | yes |
| Network scope and types left on | site option `perfdc_network` | not set (sites use their own) | yes |

- **REST:** `GET/POST /settings`; `manage_options`, REST nonce. Network: `manage_network_options`. **v0.3 adds** `GET /purge` (the count) and `POST /purge` (one batch, only when the posted `confirmed` equals a fresh count, else 409); `manage_options`, REST nonce; per site only, the network screen gets no delete.
- **Hooks:** filter `perfdc_is_off( $off, $post_type, $post_id )` to decide per request; action `perfdc_loaded`, fired once the plugin has booted, for code that needs to run after it (we attach nothing to it). No other hooks of ours.
- **v0.2 states:** *F11/F12:* constant unset = v0.1 behaviour (empty state); constant set to anything but `true` = ignored, named in Copy diagnostics (error state); constant `true` = a read-only line on the screen (it can't be changed there, and saving settings never writes it). Nothing is stored for either constant, so the stored-data table, uninstall and REST are unchanged. *F13:* no setting and no screen; if the translation plugin is missing there is nothing to show. Permissions for all three are the v0.1 ones.
- **Admin:** Settings → Disable Comments (Network Admin → Settings on multisite). The scope first (all, or a list of post types with "Product reviews are left on" beside `product`), the kept-comments count, a short "what is removed" list. States: saved, save failed (nothing changed), "following the network setting".

| Component | Flows (§8) | Roles |
| --- | --- | --- |
| `Scope`, `Closer`, `Headers`, `Assets` | 1, 3, 4, 8 | signed out, administrator |
| `PostTypes`, `AdminScreens` | 1, 2, 5, 8 | administrator, editor |
| `Feeds`, `RestRoutes`, `XmlRpc` | 4 | signed out |
| `Network` | 7 | super admin, site administrator |
| `Settings`, `SettingsScreen`, `Rest`, `Cli` | 1, 2, 6, 7, 8 | administrator, super admin, shell |
| `Constants` (v0.2) | 9, 10 | administrator, signed out |
| `Purge` (v0.3) | 12 | administrator |

## 10. Performance budget

| Context | Budget | How measured |
| --- | --- | --- |
| Front-end page (active vs inactive) | +0 queries, 0 bytes of our code or markup; the comment script and comment markup disappear | PR gate |
| Our admin screen | at most 3 queries of our own (the count of stored comments is one) | PHPUnit |
| Background work | none | no scheduled events registered |
| v0.2 front-end page (F12) | still +0 queries: two `defined()` checks; F11 runs in wp-admin only | PR gate, plus a run with the constant set |

## 11. Compatibility
- Versions: factory `research/PRODUCTION_PROFILE.md`.
- Single and multisite; network-activated gives the network setting, per-site activation gives that site's own.
- WooCommerce: `product` left on by default; HPOS and checkout are not touched.
- Classic and block themes; core Comments blocks; themes that call `comments_template()` directly are covered where the core filter runs (§15.3).
- Alongside: other comment plugins (a form plugin, a discussion plugin) are not blocked from creating rows (§6.7).

## 12. Tests that prove it

| Pain or flow | Test | Passes when |
| --- | --- | --- |
| Flow 1, §6.3 | `tests/phpunit/NoWritesTest.php` | Comment tables and post `comment_status` have identical checksums before and after enabling, saving, and uninstalling |
| Flow 3, §6.8 | `tests/phpunit/DeactivateTest.php` | Comments read as before |
| P3, flow 4 | `tests/phpunit/Surfaces/*Test.php`, `tests/e2e/surfaces.spec.ts` | Each surface in flow 4 is closed |
| Flow 2 | `tests/phpunit/ScopeTest.php` | Off for chosen types only |
| P4, flow 5 | `tests/phpunit/ProductReviewsTest.php` | Reviews stay by default |
| P1, P2, §6.1 and 6.2 | `tests/phpunit/NoNoticesTest.php` | No admin notice, no outside link beyond Learn more; one screen registered |
| §6.4 | outbound-request logger in CORE C14 | Zero requests |
| §6.6 | front-end query budget in `bin/check` | +0 |
| Flow 7 | `tests/phpunit/NetworkTest.php` (multisite) | Network, override, permission |
| §6.7 | `tests/phpunit/InsertCommentTest.php` | `wp_insert_comment()` still inserts |
| Flow 9 (v0.2, F11) | `tests/phpunit/KeepDiscussionTest.php` | Constant `true` keeps the page and nothing else; unset or non-`true` is v0.1 behaviour; no write to comment tables |
| Flow 10 (v0.2, F12) | `tests/phpunit/KeepTemplateTest.php`, `tests/e2e/keep-template.spec.ts` | Template loads empty and closed; no form; blocks render nothing |
| Flow 11 (later, F13) | `tests/phpunit/TranslatedPostsTest.php` | A translated post of an off type reads closed on every surface; `product` stays open; no code runs without the plugin |
| Flow 12 (v0.3, F14), §6.3 | `tests/phpunit/DeleteCountTest.php` | The confirmation count equals the rows the delete then removes, for the same types and post types; nothing is deleted without the nonce, `manage_options` and the confirmed count; `note` is never counted or deleted unless chosen; activation, save, deactivation and uninstall still write nothing |
| §6.6 (v0.2) | front-end query budget in `bin/check`, with each constant set | +0 |

Edge cases: a post type added after saving "All"; a post type registered without comments support; a custom comment type (`review`, `pingback`); a post password; a comment feed with plain permalinks; wp-admin on a site with no posts; a user bookmarked on the Comments screen.

## 13. Privacy, security and outside connections
- **Outside connections: none.**
- No personal data is stored by the plugin. It hides comments, which hold personal data; the site's own exporter and eraser still see them.
- Settings are saved with `manage_options` and a nonce, validated against registered post type names (a list of known slugs, never free text).

## 14. Install, upgrade, deactivate, uninstall
Activation applies the default (§8.1): comments off except `product`; no notice. Deactivation: everything is back; settings kept. Deactivation clears no page cache, so the site owner clears theirs (`docs/ROLLBACK.md`). Uninstall removes the two options only, unless "keep data" is ticked; **no comment is ever touched**. On a network, each site's "keep data" keeps that site's option, and the main site's also keeps `perfdc_network`.

## 15. Open questions
1. **Resolved 2026-12-25.** The leader's WordPress.org page and readme were read (sources in §4); every free feature is a row in §4 parity, marked v0.1, later, not doing or decide. (The developer, first issue; the lead checks.)
2. **Resolved 2026-12-25.** The XML-RPC method list in §9 matches the comment and pingback methods in `wp_xmlrpc_server::__construct()` (read on the dev stack's core; none have changed since 3.x). (The developer.)
3. Which themes print their own comments markup without `comments_template()`; the v0.1 claim covers standard themes only. (The developer, with the theme matrix.)
4. Whether a type added later under "All post types" inherits the setting (this draft says yes, with `product` the only default exception). (The developer, confirmed in the issue's Decisions.)

5. **(later, F13)** How the code detects the translation plugin, and which of its behaviours (language switching, duplicated posts, translated comment counts) can make a translated post read open. Not known from this file; the lab finds out first. (The developer, with a test copy of the plugin, see Decisions for Mike in the v0.2 PR.)
6. **(v0.2)** Whether the two constants should also be readable with `wp performant-disable-comments status`. This draft says yes, read-only (F9 already prints the state). (The developer.)

## 16. Sources
- Installs, ratings, dates: https://api.wordpress.org/plugins/info/1.2/ (searches "disable comments"), 2026-12-25 (from the research).
- Reviews: https://wordpress.org/support/plugin/disable-comments/reviews/?filter=1, 2026-12-25 (titles only).
- https://developer.wordpress.org/reference/hooks/comments_open/
