# Solo changelog

## 2.0.2 - 2027-01-01

### Fixed

- The preloader no longer stays on the page after a click or a form submit that does not leave it: a link to a place on the same page, or a link or form handled by Ajax. Forms that open in a new tab, close a dialog or open another program (`mailto:`) do not show it, and `data-solo-preloader-ignore` now also works on a form. After a file download it ends after the maximum display time; a link with the `download` attribute does not show it. It is gone when the visitor returns with the Back button. A link to another page still shows it at once.
- While the preloader covers the page after a click, the Tab key no longer reaches the controls hidden behind it. Escape closes the preloader, and focus returns to the control that was used.
- After Ajax replaces part of a page, or the visitor returns with the Back button, the region width classes, the sticky menu and the mobile menu keep following the window size. Before, any Ajax update stopped them until the next page load.
- Clicking outside an open click menu, or crossing the menu breakpoint, now also sets `aria-expanded="false"` on the menu buttons. Screen readers announced the closed menus as open.
- After Ajax replaces part of a page, an open sidebar menu still closes with Escape or a click outside it, and the primary menu's submenu positions and the optional keyboard script keep following the window size. Ajax updates also no longer add one more click and resize listener each. A menu that is removed right after it was added no longer keeps its keyboard script.
- The mobile menu button gets its click handler once, also when parts of the page are added before the page has loaded.
- When Ajax removes the primary menu, links to a place on the page stop below the admin bar only, not below the menu that is gone. Escape no longer writes to a removed menu that was open under the pointer.
- The update steps in the README and in `docs/COMMANDS.md` use `drush maint:set` for maintenance mode. The command they named does not exist in Drush 13.
- The rename list (`docs/CLASS-MIGRATION.md`) gives the one `once()` name the mobile menu button has now, `solo-menu-hamburger-init`, for both older names.

## 2.0.1 - 2026-12-31

### Added

- Utility classes `solo-views-row-top-border` and `solo-views-row-bottom-border`: a line above, or under, every row of a View with the Unformatted list style, first and last included, in the region's border color. Put one in the class field of each region that should have the lines, or on a View. On the page wrapper they have no effect. Grid, HTML list and Table styles are not changed. [#3648132](https://www.drupal.org/project/solo/issues/3648132)
- Utility classes `solo-block-top-border` and `solo-block-bottom-border`: a line above, or under, every block, first and last included, in the region's border color. Put one in the class field of each region or container that should have the lines. On the page wrapper they have no effect, so they never reach the header or the system messages. Every kind of block gets the line, menu blocks included, for visitors and logged-in users alike. [#3648132](https://www.drupal.org/project/solo/issues/3648132)

### Fixed

- The sticky main menu now sticks below the admin bar for logged-in users: core Toolbar, core Navigation's top bar, and Gin's versions of them. Before, it stuck at the very top of the window, behind the bar, so it looked as if it did not stick. A new script measures the bar and follows it when its height changes; it is sent only to users who have an admin bar, and visitors see no change. The open sticky menu on small screens fits the space below the bar, and focused links and anchor targets are no longer hidden under the stuck menu. A sub-theme that sets its own `top: 0` on `.solo-sticky` outside a cascade layer keeps sticking at 0. [#3648184](https://www.drupal.org/project/solo/issues/3648184)
- The System Messages region shows a block placed in it, such as a View, again. In 2.0.0 the region stayed hidden unless it held a Drupal message. [#3648009](https://www.drupal.org/project/solo/issues/3648009)
- The System Messages region no longer shows an empty band when a block placed in it prints nothing. Its inner box had padding in 2.0.0, unlike 1.x. [#3648009](https://www.drupal.org/project/solo/issues/3648009)
- The page title follows its font size settings for small and large screens and its Google font again, and its default size is back to 64px on large screens. In 2.0.0 every page title was 36px in the heading font. [#3648164](https://www.drupal.org/project/solo/issues/3648164)
- Headings (h1 to h6) are sized in rem again and get smaller on small screens, as in 1.x. In 2.0.0 the W3.CSS heading sizes in fixed px (h1 36px, h3 24px) won over Solo's own, because the W3.CSS part of solo-host-overrides.css came last; it now comes first, as w3.css loaded first in 1.x. The same order also restores Solo's focus outline, form font, hr and list padding rules over the W3.CSS ones. [#3648164](https://www.drupal.org/project/solo/issues/3648164)

## 2.0.0 - 2026-12-10

Changes since 1.0.39.

### Breaking changes and update steps

**Sub-theme owners: this release renames Solo's CSS classes, element ids, CSS variables, library ids, files and JavaScript names, so a sub-theme's CSS, Twig and JavaScript break until it is migrated.** Run `drush solo:migrate-classes my_theme` first. It is a dry run and changes nothing. Read the list, then run it again with `--apply`. The command also migrates library ids, JavaScript names and region color variables, and reports moved files. The upgrade guide is `docs/UPGRADING-TO-2.0.md`, the change map from 1.0.39 is `docs/UPGRADE-1.0.39-TO-2.0.0.md`, and the full list per kind is `docs/CLASS-MIGRATION.md`.

**Update steps for a site on 1.0.39:**

1. Back up the database and the files folder.
2. Update both projects in one command: `composer require "drupal/solo:^2.0" "drupal/solo_utilities:^2.0" -W`. Solo 2 requires Solo Utilities 2.
3. Run `drush updb`, then `drush cr`. The update installs Solo Utilities if it is missing and moves the stored settings of Solo and of every sub-theme to their new names. It also rewrites the inline CSS saved in the settings. The update keeps a copy of the old settings, and `drush solo:settings-restore` puts it back. A site on a Solo release older than 1.0.32 must update to 1.0.39 first.
4. Run `drush solo:preflight` (from Solo Utilities) to list what your sub-theme and custom modules still need.

What changed, and what to do about it:

- Requirements: Solo 2 needs Drupal `^11.3 || ^12` and PHP 8.3. Drupal 10 and Drupal 11.0 to 11.2 are no longer supported. It also requires the Solo Utilities module 2.0, which now holds the theme settings form and all of its logic.
- Every Solo class and id now starts with `solo-` and follows one naming pattern. 42 public classes and ids, 8 behaviors, 12 `once()` ids, the `debug_verbosity` settings key, the `solo-aria-change` event and 8 data attributes are renamed (see the README table). Old public class names stay as second selectors in CSS and JavaScript, old behavior names as aliases, and the old key, event and attributes are still sent or read. They keep working in every 2.x release.
- The hamburger icon's three bars are classes (`solo-svg-top`, `solo-svg-middle`, `solo-svg-bottom`), not ids, because the icon prints more than once per page. A sub-theme that styled `#svg-top` (1.x) or `#solo-svg-top` changes it to `.solo-svg-top`.
- Library ids are renamed to `<layer>-<name>` (for example `solo/solo-sitemap` is now `solo/component-sitemap`, `solo/solo-berry-blue-dreams` is `solo/scheme-berry-blue-dreams`, `solo/solo-gfex-abel` is `solo/font-abel-external`). Every old id stays as a deprecated alias that loads the new library, and Drupal logs a deprecation when it is used. `libraries-override` and `libraries-extend` entries on an old id must switch to the new id. `solo/solo-search` is split into `component-search-block` and `component-search-page`. `solo/w3-css` is split into one library per file and the bundle `bundle-w3-css`. Stored settings (font, scheme and breakpoint names) are unchanged.
- `solo.libraries.yml` now holds only `base-layers`, `bundle-global` and `bundle-menu`. Solo Utilities builds every other library (fonts, color schemes, breakpoints, components, W3.CSS) from the data files in `fonts/`, `schemes/`, `scripts/breakpoints/` and `libraries/`.
- Files are renamed: stylesheets and scripts moved into layer folders, the five breakpoint families renamed `solo-page-sb-*` and `solo-menu-mn-*`, the W3.CSS palettes moved to `css/utilities/solo-color-*.css`, `solo-file.css` and `solo-file-upload.css` merged into `solo-input-file.css`, and the empty `solo-menu-keyboard.css` removed. A sub-theme that names a Solo file path directly must follow the new path. Font files under `fonts/font-files/` are internal: a sub-theme `@font-face` that points at them should attach the `solo/font-<name>-local` library instead.
- Region color variables: all 15 regions use one set of `--r-<role>` names, registered as typed colors (a value that is not a color is ignored). A gradient goes in `--r-background-image`, while `--r-background` holds only a color. The 1.x short names (`--r-tx`, `--r-bg`, `--r-lk` and the rest in the README table) stay as read-only aliases in `css/base/solo-region-legacy.css`, so a rule that sets an old name must be rewritten. The `--r-sc-*` scheme defaults are gone; a read-only alias keeps an old name that a sub-theme prints. A color a site sets on the page wrapper no longer overrides a scheme's per-region link and heading colors.
- CSS layers: base, layout, component, breakpoint, theme, color scheme, W3.CSS and font styles now sit in the layers `solo.reset`, `solo.tokens`, `solo.base`, `solo.layout`, `solo.theme`, `solo.schemes` and `solo.utilities`, and reduced motion and the W3.CSS show and hide helpers in `solo.locked`. Rules that must beat unlayered module CSS are in the new `solo-host-overrides.css`. Solo's own `!important` declarations sit outside the layers, so a site owner's typed custom CSS with `!important` still overrides them as in 1.x. Library colors are variables (`--solo-<class>` and `--solo-<class>-on`), and the `!important` on the color classes is gone. A sub-theme that depended on Solo's old cascade order should be checked.
- Font Awesome: the only choices are now Font Awesome 7 locally or from the CDN. Sites on the 5.x or 6.x CDN option use Font Awesome 7 from the CDN. A sub-theme that names the 1.x libraries `solo/font-awesome-4-in`, `-4-ex`, `-5-ex` or `-6-ex` keeps its icons, because the old ids are deprecated aliases of `solo/font-awesome-7-in` and `solo/font-awesome-7-ex`. Icons that exist only under Font Awesome 4 names may need renaming.
- A new site starts with the social icons off and no social links filled in (they used to point to the maintainer's accounts). The footer credit link stays. Existing sites keep what they saved.
- The footer regions, footer menu and copyright band sit in one `<footer>` landmark (`#solo-footer-landmark`). The copyright band is now a `<div>` inside it, and the footer prints nothing when it is empty. Footer and copyright bands no longer double their padding: vertical padding is now 24 to 32px, and the byline on a full node page sits left under the title instead of on the right.
- The leftover file `templates/navigation/menu--footer-menu.html.twig.old` is removed. The footer menu keeps its current template.
- Starter sub-theme: `solo_subtheme` uses the new names and is now a Drupal core starterkit, so `php core/scripts/drupal generate-theme my_theme --starterkit solo_subtheme --path themes/custom` works. `drush solo:subtheme` is unchanged for users.
- Drupal's admin toolbar (the Navigation module) now sits above Solo's header and menu. Solo sets core's `--drupal-admin-z-index*` variables (sidebar 1201), and the old `#admin-toolbar` rule is removed. Dialogs use core's level (1260).

### Bug fixes

- The logo path setting refuses addresses with a scheme and no slash, such as `javascript:` and `data:`. A value saved before the update is not changed; check it after updating.
- Menu links keep the Target saved on them (#3645433). An external link set to "Same window" no longer opens a new tab. An external link with no saved Target still opens a new tab with `rel="noopener"` and the hidden "(opens in new tab)" text, which now appears on every menu link that opens a new tab and on no other. A link no longer prints two `target` or two `rel` attributes. All nine Solo menu templates changed.
- Menu hover no longer flickers in stacked menus such as a sidebar. The line under menu links is revealed with a clip instead of a transform, menu links no longer get `overflow: hidden` so focus outlines are not clipped, and the line also shows on keyboard focus. `dis-anim-link` still turns it off.
- Top search: no scroll bar flashes while the search panel opens or closes. It scrolls only once fully open, and stays scrollable on a short or zoomed screen (WCAG 1.4.10).
- System messages: a long word (a class name or file path in an error) wraps inside the message, so a message never makes the page wider than the screen. The region takes no space when there is no message, so no empty colored band shows under the header.
- Font Awesome from the CDN (settings 2, 3 and 4) loads again. The `solo/font-awesome-7-ex` library had been dropped because its integrity and crossorigin attributes were rejected.
- Color schemes with gradient region grounds paint the gradient again on the header, page title, bottom, footer and copyright areas.
- Region border colors: in Berry Blue Dreams, Cotton Candy Whispers and Monochrome Splash, a region's own border color now reaches the content inside the region. Four leftover scheme rules had re-declared the border color on every element inside the main or top container.
- Irish Grover now shows Irish Grover. Its CSS named a different font.
- Comment heading level and comment form position are limited to their allowed choices.
- Mega menu: the script that moves dropdowns away from the screen edge no longer touches mega menu panels, which lay out their own columns.
- The skip-link target anchors take no space, so no empty band shows above the main menu.
- Accessibility:
  - A dropdown opened by hovering now closes with Escape wherever focus is, without moving the pointer (WCAG 1.4.13).
  - Hover-only menus are reachable by keyboard (Enter or Space opens the dropdown). The search panel always moves focus into its field and back to its opener.
  - A skip link (header, main navigation, main content, footer) shows only when its region has content.
  - The primary menu and sidebar menu regions no longer wrap the menu's own labeled nav in a second navigation landmark, and the menu wrappers drop an `aria-label` that a plain div cannot carry. A menu block whose title is set to none keeps a visually hidden label.
  - The sitemap is a plain nested list (it claimed tree roles without tree keyboard support). The hamburger's `aria-controls` points at the real menubar id before JavaScript runs. The Email social link name is translatable.
  - The pager ellipsis no longer carries `role="presentation"`, so screen readers keep it inside the pager list.
  - Links, buttons and form fields show one two-color focus ring (the region's text color with a halo in its background color), so keyboard focus is visible on any palette. The back-to-top button uses it too. The popup login focus ring uses the region text color (3:1 against its ground).
  - The `.w3-tiny` to `.w3-jumbo` font sizes and the clickable image caption are in rem, so text-only zoom resizes them.
  - The color-coded system tabs (View, Edit, Delete, Revisions) use darker fills, so the white label on hover and on the active tab reads at 4.5:1 or more. The label at rest keeps the region link color.
  - Social icons have text names and say when they open a new tab. The login opener keeps its visible label as its name. The preloader is hidden when JavaScript is off. Forced-colors mode shows the animated site name and page title as plain text.
  - The logo and the site name are one link (in the header branding block, the logo link is hidden from keyboard and screen readers when the name is printed), and the repeated `title` attributes are gone. The menu branding logo name is the site's own logo alt text as written; only the fallback "Home" is translated.
  - Color contrast: Midnight Whispers (the default scheme) lists every region once with its full color set. Text that missed WCAG AA now passes: link hover in the dark breadcrumb, bottom, footer, footer menu and copyright areas, headings in the main, welcome and top areas, and top-region link hover. Backgrounds are unchanged. The other 49 schemes get the same per-region layout, with 34 text colors in 16 schemes that missed WCAG AA now passing. Most are a shade darker. Cotton Candy Whispers' links and page title on its pink header and title bands become near-white.
- Templates are brought in line with Drupal core (no redundant landmark roles, description ids on details, the description-before position and classes in form elements, `view_mode` for term titles).

### Features

- New setting: show the breadcrumb before the page title (Global site settings, next to "Flip the main menu order"). Off by default. The page wrapper gets `solo-page--breadcrumb-flipped` when it is on.
- Every font can now load locally, from the same updated files APEX ships, each with its license. Local files carry Latin characters only, so a site in another script should keep loading from Google. Bitter, Cairo, Exo 2 and Work Sans stop at weight 800 when local.
- Social and interface icons follow the link or text color and its hover. A color set in the social icon settings still wins.
- New Solo logo, favicon and screenshots. The logo is the theme's default logo (replace or turn it off in Appearance settings), and it sits at the top of the settings menu, which scrolls under it. The page wrapper backdrop picture is replaced with Solo's own abstract artwork.
- Every color scheme record (`schemes/*.yml`) has a short description and its brand colors (menu bar, button, link, menu text, page text). The scheme contrast check reads each region's own heading color, so all 50 schemes pass it.
- W3.CSS copy modernized like W3CSS Theme's: old-browser rules removed, slide and zoom animations no longer undo `.w3-display-*` centering, `.w3-top` and `.w3-bottom` pinned edge to edge, keyboard access to hover content, reduced motion, and 24 new layout classes, including `w3-flex`, `w3-flex-wrap`, `w3-grid`, `w3-grid-2/3/4`, `w3-grid-auto` and `w3-gap`, with the same names and values as W3CSS Theme (`css/w3-css/SOURCE.md`).
- `drush solo:migrate-classes` migrates class names, library ids, JavaScript names and region color variables, and reports moved files.
- Documentation: the upgrade guide `docs/UPGRADING-TO-2.0.md`, the change map `docs/UPGRADE-1.0.39-TO-2.0.0.md`, and the class list `docs/CLASS-MIGRATION.md` (generated by Solo Utilities `scripts/class-list.py`). Links in the README and the package file point to `solo.flashwebcenter.com` (live demo) and `docs.flashwebcenter.com` (documentation). The README follows the drupal.org README template.
- Extend and Appearance pages: every module and theme description is a short, professional statement that begins with a verb. Credits, links and version notes moved out of the info files. Setting labels say "content" instead of "node" and "YouTube" instead of "Youtube", and the preloader reads "Loading…".
- Solo and Solo Utilities work without the Search module, which Drupal 12 core no longer ships. The Search Results settings show a short note asking you to install Search, and the saved search settings are kept.
- Code standards: JavaScript follows Drupal core's ESLint and Prettier rules (files no longer start with `'use strict';`), and CSS follows core's Stylelint and Prettier rules with `min-width` and `max-width` media queries. Only formatting, property order and notation changed; computed values are the same. The CI job lints Solo's own `css/` folder, checks the CSS specificity budget and fails when a removed 1.x region color name is used outside the archive, the README table, the changelog and the docs.
- Breakpoint build: the 1200px upper bound of the tablet layouts comes from `scripts/breakpoints/breakpoints.json` through a `{{MAX_1200}}` placeholder in `scripts/build-breakpoints.py`. The generated CSS is unchanged.

### Compatibility

- Drupal `^11.3 || ^12` (1.0.39 allowed `^10.1 || ^11 || ^12`).
- PHP 8.3 or later (1.0.39 allowed PHP 8.1).
- Requires Solo Utilities 2.0 (`drupal/solo_utilities: ^2.0`). Solo Utilities 2.0 conflicts with Solo below 2.0.
