# SMCstylus TabManager (Magento 2)

Magento port of the WordPress "SMCstylus WOO Product Tab Manager" plugin.
Manages the product page detail tabs per store view.

## Features

- **Tab types** (render modes, mirroring the WP plugin):
  - `text` — per-store WYSIWYG/HTML content; Magento directives are processed
    (`{{widget ...}}`, `{{block ...}}`, `{{store url=""}}`, `{{media url=""}}`) —
    the Magento equivalent of WP shortcodes. Widgets also cover "blocks" inside
    text content.
  - `cms_block` — renders a CMS block **by identifier**; Magento resolves the
    store-specific block row natively (that is what makes it multistore-safe).
  - `theme` — manages a tab hardcoded by the theme/core. The dropdown is
    populated by scanning the merged frontend layout for
    `<block group="detailed_info">` (Description, More Information, Reviews and
    anything third-party modules add).
- **Multistore**: per-tab Default Scope (store 0, the fallback) + optional
  title/content override per store view — same model as per-language fields in
  the WP plugin, with store views instead of WPML languages.
- **Per-product values inside WYSIWYG** (`Block\ProductAttribute`): Magento has
  no directive that prints an attribute of the product being viewed, so writing
  a product data table by hand in a block was impossible without a theme
  template. This block fills that gap through the native `{{block}}` directive:

  ```text
  {{block class="SMCstylus\TabManager\Block\ProductAttribute" code="ean_code"}}
  {{block class="SMCstylus\TabManager\Block\ProductAttribute" code="flat_thickness" suffix=" cm"}}
  {{block class="SMCstylus\TabManager\Block\ProductAttribute" code="reaction_to_fire" default="-"}}
  ```

  Parameters: `code` (required), `default`, `prefix`, `suffix`. `code` accepts
  several comma-separated codes and the first with a value wins, so one tab can
  serve product families storing the same fact under different attributes
  (`flat_thickness,corner_thickness`). Select/multiselect
  attributes resolve to their option label (not the raw option id). Output is
  HTML-escaped; renders nothing outside a product page. Because it uses the
  native directive, it works in **any** CMS content — TabManager tabs, CMS
  blocks, CMS pages — not just this module.
- **Exclusive mode**: with no configured tab the module does nothing; with at
  least one active tab the product page shows ONLY managed tabs. Unselected
  theme tabs are hidden at layout level, and Porto's own custom CMS/attribute
  tabs are suppressed via a plugin on `Smartwave\Porto\Helper\Customtabs`.
  Nothing is deleted — disable the module and the original tabs return.

- **Custom CSS / JS per tab** (global, not per store — they are layout, not
  copy). Written in the tab form, rendered on product pages that show the tab
  as one `<style id="smctm-tab-css">` / `<script id="smctm-tab-js">`. Enter the
  code only, without the surrounding tags.
- **Tab icons, picked visually.** "Browse all icons…" opens a searchable grid
  of every icon the storefront can render, each previewed as it will actually
  look — **3805** of them here:
  - **Remix Icon 4.9.1 (3229 icons), bundled with this module** under
    `view/base/web` (stylesheet + woff2/woff; the legacy eot/ttf/svg formats
    were dropped). Being part of the module it works on any theme, with no
    CDN and no network at runtime. Released under the Remix Icon License 1.0 —
    see `view/base/web/fonts/REMIXICON-LICENSE.txt`.
  - whatever icon fonts the **theme** already loads (here Font Awesome, Porto
    Icons, Simple Line Icons), so the site's existing set stays usable.

  Class lists are parsed from the stylesheets themselves, so upgrading a font
  changes the list with it. The bundled stylesheet is added to a product page
  **only when a tab on it actually uses a `ri-` class** — no reason to ship
  150KB of icon CSS to a page whose tabs use the theme's own font.

  Font Awesome 5 splits glyphs across three fonts selected by a base class,
  so brand names are routed to `fab` and everything else to `fa`; otherwise a
  picked brand icon would render as a blank box.

- **No phantom indent.** The theme reserves a 24px box before every tab label
  (`.item.title > a:before`) and fills it per tab id with its own artwork. A
  managed tab has an id the theme knows nothing about, so that box sat empty
  and the tab looked indented next to the native ones. The module removes the
  box on its own tabs and renders the chosen icon as an `<i>` inside the
  label, so a tab with no icon starts flush left exactly like the theme's
  first tab.

- **Product attachments** (`Block\ProductAttachments`): renders the product's
  downloadable files with a heading that appears **only when there are files**.
  The theme's own data sheet prints its "Download documentation…" heading
  unconditionally, leaving a heading above nothing on products without
  attachments.

  ```text
  {{block class="SMCstylus\TabManager\Block\ProductAttachments" title="Documentation"}}
  ```

  Files are managed in **Catalog → Product Attachments → Attachments
  Management** (Amasty_ProductAttachment). The section disappears silently if
  that module is absent.

- **Conditional CMS block** (`Block\ProductCmsBlock`): picks a CMS block by
  testing the viewed product's attributes, so one tab can serve product
  families that need different content — the theme's installation tab hard-codes
  that if/else chain in a `.phtml`; here it is editable from the admin.

  ```text
  {{block class="SMCstylus\TabManager\Block\ProductCmsBlock" rules="
      easyfix -> video_easyfix;
      interior_icon & exterior_icon & easyblock -> video_easyblock_interior_exterior;
      interior_icon & !exterior_icon & grout_icon -> video_interior_only_with_grout
  "}}
  ```

  Rules are separated by `;`, conditions by `&`, `!` negates, first match wins;
  `default` names a fallback identifier. The block is resolved by identifier, so
  every store view gets its own version.

## Admin

`SMCstylus Tools → Tab Manager → Manage Tabs` (grid + classic form).
ACL: `SMCstylus_TabManager::tabs`, `SMCstylus_TabManager::about`.

The grid offers:

- **Action column** — Edit per row (the row itself is also clickable). A tab is
  deleted from its edit page or with the Delete mass action, both by POST.
- **Mass actions** — Delete, Enable, Disable for the selected tabs.
- **Drag & drop ordering** — drag the handle in the Sort Order column to
  reorder; positions are rewritten as 10, 20, 30… so a tab can still be slotted
  in between by typing a number. Dragging is disabled while the grid is sorted
  by another column, because the visible order would not be the stored one.

The edit form (`view/adminhtml/web/js/tab-type-fields.js` and the shared MainCore
form widgets) adds:

- **Type-driven fields** — only what the selected type uses is shown: Text keeps
  the content editors, CMS Block the block picker, Theme tab the theme picker.
  Titles stay visible for every type, since any tab can be renamed per store.
- **Collapsed store scopes** — Magento renders collapsible fieldsets with
  Bootstrap's `collapse` class and `data-bs-toggle`, but the admin theme ships
  no Bootstrap, so the markup does nothing and every scope stays expanded. The
  module wires real toggling and starts each store view closed; Default Scope
  stays open.
- **Insert attribute** — a dropdown above each content editor that drops the
  `ProductAttribute` directive at the cursor, so codes need not be memorised.
  Works with TinyMCE active and on the plain textarea.

### Display conditions

Each tab can be limited to some products: **Match ALL rules** or **Match ANY
rule** over Category, Attribute (stored value or option label), Product type,
SKU, Product ID and Customer group, with the operators *is any of*, *is none of*,
*equals*, *does not equal*, *contains*, *has a value*, *has no value*. A product
that matches no managed tab keeps the theme's own tabs; customer-group rules are
full-page-cache safe (Magento varies the cache per group). Rules without a value
are dropped on save; at most 50 rules per tab.

### Requires deployed admin static content

The WYSIWYG "Show / Hide Editor" and "Insert Widget" buttons depend on RequireJS
mixins (`*/js/system/config/validator-rules-mixin.js`). If those 404, the whole
mixin chain fails and the editor silently stops working. `setup:upgrade` clears
`pub/static`, so after it run:

```bash
php bin/magento setup:static-content:deploy -f en_US   # the admin interface locale
```

### Tab order comes from group membership, not layout order

The product page renders tabs in the order blocks were added to the
`detailed_info` group. Group entries are keyed by child id and Magento exposes
no way to remove or move one, so `reorderChild` cannot move a tab that was
already in the group before this module ran — a kept theme tab (Reviews) stayed
stuck at the front whatever order was configured.

Kept theme tabs are therefore detached from the details block, which makes
their stale group entry be skipped, and re-attached through
`Block\ThemeTabProxy` at the requested position. The original block object is
untouched and renders itself, so Reviews keeps its list, pagination and form.

## Install

```bash
php bin/magento module:enable SMCstylus_TabManager
php bin/magento setup:upgrade
php bin/magento cache:flush
```

## Notes / ceilings

- The theme-tab scanner uses the default-scope frontend theme; per-store theme
  scanning can be added if stores ever run different themes.
- The Porto suppression plugin lives in `etc/frontend/di.xml`; remove it on a
  non-Porto installation.
- Consumable columns in a rebuilt data-sheet tab use generic labels: usage
  figures are attributes of the product, but the linked grout/spray/glue
  products' own names are not reachable from an attribute directive.
