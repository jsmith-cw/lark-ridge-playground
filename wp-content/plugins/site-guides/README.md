# Site Guides

In-site help for people trying the Lark Ridge concept site on their own.

- **Start here** (`/wp-admin/admin.php?page=start-here`): what the site is, an eight-step tour that opens the right screen for each step, and the list of guides. The Playground link should land here. The Dashboard's Welcome panel points to it.
- **Guides**: a non-public `guide` post type, written in the block editor and read in wp-admin at `admin.php?page=start-here&guide=<slug>`. Listed under Start here > Guides.
- **Admin bar**: a Start here link right after the site name on every screen that has the bar (public site, wp-admin, block editor), shown as an icon on phones. It opens in the same tab.
- **Screen links**: a one-line "Guide:" notice on Agents > Sync, the Agents list and the Pages list (`site_guides_screen_links` filter).

## Built-in guides

Each guide is a file in `guides/`, block markup with a short header:

```html
<!--
Title: Sync agents from the agent system
Summary: One sentence shown under the title.
-->
<!-- wp:paragraph --> ...
```

The file name sets the order and slug (`01-sync-agents.html` is first, slug `sync-agents`). Activating the plugin creates them, and `wp guides seed` does it again at any time. A guide is updated from its file only while nobody has edited it on the site; edited guides are kept, and trashed guides stay in the trash.

Link with site-relative paths (`/wp-admin/edit.php?post_type=agent`, `/find-an-agent/?q=minot`) so guides work at any address. To open one post's editor, link through Start here by slug: `/wp-admin/admin.php?page=start-here&open=agent:karen-ostlie` or `open=page:find-an-agent`.

## Sample photos

`sample-photos/` holds photos for the Media Library, so people have pictures to place before they upload their own. `photos.json` lists each file with its title, alt text, credit and source; CC BY photos put their credit in `caption`, which shows under the picture when it's placed with its caption, and others in `credit`, which goes to the description. `wp guides seed` adds each photo once (not on activation, since making the smaller copies is slow in Playground). A photo already in the library is left alone; a deleted one comes back on the next seed.

## Hooks

- `site_guides_tour` (array): the Start here steps.
- `site_guides_screen_links` (array): admin screen ID => guide slug.
- `site_guides_is_playground` (bool): whether Start here says the copy lives in the visitor's browser. Detected from Playground's PHP runtime, or set `SITE_GUIDES_PLAYGROUND`.
