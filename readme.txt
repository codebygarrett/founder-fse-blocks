=== Founder FSE Blocks ===
Contributors: codebygarrett
Tags: block, breadcrumb, navigation
Requires at least: 6.9
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 0.1.0
License: GNU General Public License v2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Companion blocks for the Founder FSE theme. Currently ships the `founder-fse/breadcrumbs` server-rendered breadcrumb block.

== Description ==

Founder FSE is a WordPress block theme that restricts itself to core blocks so it can be submitted to the WordPress.org theme directory. Anything in custom-block territory lives here, in this companion plugin.

Today this plugin ships one block:

* **`founder-fse/breadcrumbs`** — an accessible, server-rendered breadcrumb trail. Renders a `<nav aria-label="Breadcrumbs">` with an `<ol>` of crumbs; the current page is marked `aria-current="page"`; separator glyphs are `aria-hidden="true"`. Handles singular posts (with primary-category trail), pages (with parent chain), taxonomy archives (with term ancestry), author / date archives, search, 404, and the blog page on static-front-page sites.

The Founder FSE theme's default templates (`page.html`, `single.html`, `archive.html`, `search.html`, `404.html`) already include a `<!-- wp:template-part {"slug":"breadcrumbs"} /-->` reference. That template part renders the `founder-fse/breadcrumbs` block. When this plugin is active, breadcrumbs appear. When it isn't, the template part renders nothing — graceful no-op.

== Installation ==

1. In your WordPress admin, go to **Plugins → Add New → Upload Plugin**.
2. Select the Founder FSE Blocks zip and click **Install Now**.
3. Click **Activate**.

Then activate the Founder FSE theme. Breadcrumbs will appear on pages, posts, archives, search, and 404 automatically.

== Frequently Asked Questions ==

= Does this plugin work without the Founder FSE theme? =

The `founder-fse/breadcrumbs` block is registered regardless of which theme is active, so you can use it on any block theme by adding `<!-- wp:founder-fse/breadcrumbs /-->` to a template or template part. The classes it emits (`founder-fse-breadcrumbs`, `founder-fse-breadcrumbs__list`, `founder-fse-breadcrumbs__item`, `founder-fse-breadcrumbs__separator`) are unstyled by default — you'll want to add CSS if you aren't using the Founder FSE theme.

= Can I change the separator or hide the Home link? =

Yes. The block exposes `separator` (string, default `›`), `showHome` (boolean, default true), and `homeLabel` (string, default `Home`) attributes. Edit them from the block sidebar in the editor.

== Changelog ==

= 0.1.0 =
* Initial release. Extracted the `founder-fse/breadcrumbs` block from the Founder FSE theme into its own plugin so the theme can ship through the WordPress.org theme directory, where custom blocks are not permitted in themes.

== Copyright ==

Founder FSE Blocks, Copyright 2026 Garrett Johnson.
Founder FSE Blocks is distributed under the terms of the GNU GPL version 2 or later.
