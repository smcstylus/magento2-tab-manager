# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

> Draft generated from the module Git history; entries are commit messages,
> not user-facing release notes. Review before publication.

## [Unreleased]

## [2.9.2] - 2026-12-09

### Changed

- Author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author.

## [2.9.1] - 2026-11-03

### Fixed

- A theme tab placed by the module (for example Reviews) keeps its own id (`#tab-label-reviews`, `#reviews`) instead of `smctab_<name>`. Magento loads the review list only when that tab opens, so approved reviews never showed, and the "N reviews" and "Add your review" links under the product name did not open the tab. The rule that hides the theme's icon box now targets that id too.

## [2.9.0] - 2026-11-01

### Added

- `SMCstylus\TabManager\Block\Product\Datasheet`, the block class for the theme's "Data Sheet" product tab (`datasheet.phtml`): `getProduct()` (the product of the page) and `getProductById($id)` (a product in the current store, or an empty `DataObject` for an empty, non-numeric or missing id, never an exception). It replaces the block class a third-party module supplied for the same tab.
- Help page and README describe the block (layout and `{{block}}` usage, template example); translations en, fr, de, it, ro.

## [2.8.0] - 2026-10-31

### Added

- The `ProductAttachments` directive supports SMCstylus Product Attachments: when that module is enabled it renders its block (the `title` becomes its heading, printed only when there are files); otherwise, when Amasty Product Attachment is enabled, it renders Amasty's block as before, with the `title` above it; otherwise nothing, and nothing is logged. Modules are detected with the module manager instead of a class check.

### Changed

- Tab title icons are drawn as inline SVG on the storefront wherever Main Core has the SVG (Font Awesome 6 solid / regular / brands, Bootstrap Icons, Remix Icon): `<span class="smc-tab-icon" aria-hidden="true">` with the `<svg>` at 1em height in the tab's text colour (`currentColor`: active and hover follow the tab), same size and baseline as the font glyph. The icon font is no longer loaded for them; a product page adds a library's stylesheet only when at least one of its tabs still needs the font (Font Awesome 4.7, a theme's own font). The admin icon picker is unchanged.
- Help, README and the form note describe both; translations en, ro, fr, de, it.
- Requires SMCstylus Main Core 1.17.0 or later (`Icon\IconSvg`).

## [2.7.0] - 2026-10-22

### Added

- Tab icons come from Main Core's isolated icon libraries (Font Awesome 4.7 and 6 Free, Bootstrap Icons, Remix Icon), so they look the same on any theme. The icon picker offers those libraries (with "Show more" paging) followed by the theme's own icon fonts; the stored value is the library value, e.g. `smc-fa6s fa-house`.
- Self-check `Test/check-icons.php`: markup per kind of icon value, the stylesheets per set of tabs, the picker's libraries.

### Changed

- A tab saved with a Font Awesome 4 class (`fa fa-truck`, `fa-truck`) is printed as the scoped Font Awesome 4.7, with no data migration; a theme's own icon font is printed as before.
- A product page loads only the stylesheets of the libraries its tabs use (Font Awesome 6 Brands only for a brand icon), none for theme fonts.
- Help, README and the form note describe the bundled libraries; translations en, ro, fr, de, it.
- Requires SMCstylus Main Core 1.8.9 or later.

## [2.6.7] - 2026-10-19

### Changed

- Requires SMCstylus Main Core 1.8.4 or later: before 1.7.5 Main Core writes no module log in production mode, errors included, and before 1.8.3 the About page links documentation and support to a site that does not exist yet.

## [2.6.6] - 2026-10-19

### Changed

- PHP support is stated as 8.1 – 8.2, the versions Magento 2.4.6 supports; it said 8.3, which needs Magento 2.4.7 or later.

## [2.6.5] - 2026-10-19

### Changed

- The documentation and support links in `composer.json`, the README and the module catalogue point at the GitHub repository: its README and its issues.

## [2.6.4] - 2026-10-19

### Changed

- File headers give the author with email, website and the module's GitHub repository, in one format; the per-file `@version` tags, which no longer matched the module version, and the repeated feature lists are gone.
- The changelog, issues and home page links in `composer.json`, the README and the module catalogue point at the GitHub repository.

## [2.6.3] - 2026-10-19

### Fixed

- `composer.json` requires SMCstylus Main Core 1.7.0 or later, the version that provides the shared Help page this module uses (it asked for 1.6.0).
- The Display Conditions note and the examples in Help and in the code comments came from one shop's catalogue; they now use general examples.

## [2.6.2] - 2026-10-18

### Fixed

- Help and About phrases that name a PHP class were never translated: their translation keys held doubled backslashes, the text shown in the admin has single ones.

## [2.6.1] - 2026-10-18

### Added

- An error in `var/log/smcstylus_tabmanager.log` when the attachments section cannot be rendered, or when the tab check fails and Porto's own custom tabs are shown instead; both used to happen without a trace.

## [2.6.0] - 2026-10-18

### Fixed

- A display condition saved with a list value and a single-value operator (a Category or
  Customer group rule switched to *equals* or *contains*) raised "Array to string
  conversion" on the storefront; the whole tab injection then failed and the theme tabs
  came back on every product. Lists are compared item by item now.
- Rules left without a value, or Attribute rules without an attribute, were saved and hid
  the tab from every product in "all" mode; they are dropped on save. At most 50 rules.
- Too-long values were cut silently by MySQL (a cut condition group showed the tab
  everywhere); identifier, titles, content, custom CSS and JS are length-checked instead.
- Unknown tab types and store ids that do not exist (including negative ones, which could
  overwrite the default scope) are rejected.
- A validation error no longer throws away what was typed: the form comes back filled.
- Delete, mass delete, mass status, sort-order save and save accept POST only; the grid's
  GET Delete link is gone (delete from the edit page or with the mass action).
- Tab titles are HTML-escaped next to the icon, so "A & B" or "<" stay text.
- The condition builder's styles were not loaded on the edit page.
- The grid shows up to 200 tabs, so drag-and-drop ordering never spans pages.
- A duplicate identifier reports which identifier is taken; unexpected errors go to the
  module log instead of being shown raw.

### Added

- Help and README document display conditions; translations for en, ro, fr, de, it.

### Changed

- Correct tested Magento version (2.4.6-p15), magento2-* repository naming.

## [2.5.1] - 2026-09-20

### Fixed

- Display-condition mode radios now toggle

### Changed

- Release 2.5.0: per-tab display conditions

## [2.4.1] - 2026-09-16

### Changed

- Unify admin page titles

## [2.4.0] - 2026-09-16

### Changed

- Add shared Help page

## [2.3.5] - 2026-09-16

### Added

- About page on the shared SMCstylus layout

## [2.3.4] - 2026-09-16

### Changed

- Use the shared form widgets from MainCore

## [2.3.3] - 2026-09-16

### Changed

- Point the repository link at its own GitHub repo

## [2.3.2] - 2026-09-16

### Added

- Drop the filter row from the tab grid

### Changed

- Align the module version across composer.json and module.xml

## [2.3.1] - 2026-09-16

### Added

- Add SMCstylus_TabManager v1.0.0 (Magento port of WP product tab manager)
- Add ProductAttribute block for per-product values in WYSIWYG
- CSS/JS fields, collapsed scopes, attribute inserter, type-driven form
- Grid actions, mass actions and drag & drop ordering
- Tab icons picked visually, and no more phantom indent
- Searchable browser for every storefront icon
- Discover theme tab artwork instead of a fixed list
- Bundle Remix Icon, drop the theme SVG picker
- Attachments block, and fallback codes for one tab across product families
- Conditional CMS blocks, and fix tab ordering for kept theme tabs

### Fixed

- Stop escaping attributes that legitimately contain HTML

### Changed

- Fix escaping in README and drop a note that no longer holds
- Relicense under MIT

