# Rollback

How to take Performant Disable Comments back off a site, what it leaves behind, and what each step does. Each claim names the code that proves it (`src/` and `uninstall.php` on `main`).

## Going back to a previous version

Version 0.1.0 is the first release, so there is no earlier zip to go back to yet. Until there is one, rolling back means turning the plugin off (below).

From the second release on, keep the zip of the version you run. To go back, deactivate the plugin, delete it, then upload the older zip under Plugins → Add New → Upload Plugin. The stored settings (below) are one option with a fixed name. Whether an older version reads settings saved by a newer one is not known yet; the release that adds the second version has to check that and write the answer here.

## Turning the plugin off

Deactivating is the switch back. Comments, pingbacks, feeds, REST routes, XML-RPC methods, the admin menus and the comment script all come back the next time they are read.

1. Plugins → Deactivate, or `wp plugin deactivate performant-disable-comments`.
2. Clear your page cache. Deactivating does not clear any cache (the plugin clears caches only when you save a changed setting), so a page cached while comments were off can keep showing "closed" and no form until the cache expires or you clear it.

What deactivation does and doesn't do:

- It writes nothing. The deactivation hook is empty (`src/Lifecycle.php`, `deactivate()`), so no comment, post, option or table changes.
- Its settings stay stored, so reactivating restores the same scope. Activation adds the default option only if it is missing (`add_option`, `src/Lifecycle.php`).
- It removes no comment. The plugin never deletes or edits a stored comment (`tests/phpunit/NoWritesTest.php`).

## What the plugin stores

The complete list. Nothing else is written, in any table, meta, transient or scheduled event (checked in `src/` and `performant-disable-comments.php`):

| Where | Name | What it holds | Written by |
| --- | --- | --- | --- |
| Option (autoloaded, under 1 KB) | `perfdc_settings` | The scope, the post types left on, whether the site uses its own setting, the "keep data" flag, and on a network site a copy of the network value | Activation (default), Settings save, the network copy (`src/Settings.php`, `src/Network.php`) |
| Site option (multisite, only once a network setting is saved) | `perfdc_network` | The network scope, the types left on | Network Admin → Settings (`src/Network.php`) |

The two `PERFDC_KEEP_*` constants in `wp-config.php` are read only and stored nothing.

The plugin registers no scheduled events, no cron jobs, no transients, no post or comment meta and no custom tables, and sends nothing off the site.

## Removing it

Deleting the plugin runs `uninstall.php`:

- Without "keep data" ticked, it deletes `perfdc_settings` on every site of a network, and `perfdc_network` on the network.
- With "keep data" ticked on a site, that site's `perfdc_settings` stays. On a network, ticking it on the main site also keeps `perfdc_network`.
- In both cases no comment, comment meta or post's comment field is touched (`uninstall.php`, `tests/phpunit/UninstallTest.php`).

To keep the settings when you delete the plugin, tick "keep data" on Settings → Disable Comments first. The flag is read from the stored option when the plugin is deleted.

## Checklist

- [ ] Tick "keep data" if you want the settings kept (optional).
- [ ] Deactivate, then delete the plugin.
- [ ] Clear your page cache.
- [ ] Check the Comments menu and Settings → Discussion are back, and that a post with stored comments shows them.
