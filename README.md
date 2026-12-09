<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Tab Manager

**Build the product page tabs from the admin — per store view, per product family, with product data inside the content.**

[![Magento](https://img.shields.io/badge/Magento-2.4.5%20–%202.4.6--p15-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.2-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)
[![Icons](https://img.shields.io/badge/icons-Font%20Awesome%20%C2%B7%20Bootstrap%20%C2%B7%20Remix-0a7bbb)](#highlights)

[Highlights](#highlights) · [Screenshots](#screenshots) · [Directives](#directives-for-the-content) · [Admin](#admin) · [Install](#install) · [Documentation](https://github.com/smcstylus/magento2-tab-manager#readme)

<br>

<a href="media/readme/product-tabs.png"><img src="media/readme/product-tabs.png" alt="Managed tabs on a product page" width="900"></a>

<sub>Managed tabs on a product page: each with its icon, the Specifications tab filled from the product's own attributes.</sub>

</div>

---

## Why

Magento's product tabs come from the theme and the layout files: renaming one, translating it per
store view, adding a data sheet or showing a tab only for some products means editing templates.
Tab Manager moves all of that to an admin grid — the Magento port of the WordPress plugin
*SMCstylus WOO Product Tab Manager*.

## Highlights

<table>
<tr>
<td width="33%" valign="top">

### 🗂️ Three tab types
**Text** (WYSIWYG with Magento directives), **CMS Block** (by identifier, store-specific) and
**Existing theme tab** (keep, rename and reorder the theme's own tabs).

</td>
<td width="33%" valign="top">

### 🌍 Per store view
A Default Scope title and content, with optional overrides per store view.

</td>
<td width="33%" valign="top">

### 🎯 Display conditions
Show a tab only on matching products: category, attribute, product type, SKU, product ID or
customer group.

</td>
</tr>
<tr>
<td valign="top">

### 🧩 Product data inside content
A `{{block}}` directive prints any attribute of the product being viewed — data sheets without
theme templates.

</td>
<td valign="top">

### 🎨 Icons, picked visually
A searchable grid of every icon the storefront can render: **Font Awesome 4.7 and 6, Bootstrap Icons
and Remix Icon** from Main Core, identical on any theme, plus the icon fonts the theme already loads.

</td>
<td valign="top">

### ↕️ Drag & drop order
Reorder in the grid; mass enable, disable and delete; custom CSS and JS per tab.

</td>
</tr>
</table>

**Exclusive mode:** with no active tab the module does nothing; with at least one, the product
page shows only managed tabs. Nothing is deleted — disable the module and the original tabs
return.

## Screenshots

Click any screenshot to view it at full size.

<table>
<tr>
<td width="50%" valign="top">

**Manage Product Tabs**

<a href="media/readme/tabs-grid.png"><img src="media/readme/tabs-grid.png" alt="The tabs grid"></a>

<sub>All tab types in one grid, ordered by drag & drop.</sub>

</td>
<td width="50%" valign="top">

**Editing a tab**

<a href="media/readme/tab-edit.png"><img src="media/readme/tab-edit.png" alt="The tab edit form"></a>

<sub>Icon, display conditions, custom CSS, the Default Scope content and one section per store view.</sub>

</td>
</tr>
</table>

## Directives for the content

Text tabs process Magento directives (`{{widget}}`, `{{block}}`, `{{store url=""}}`,
`{{media url=""}}`). The module adds three blocks that work in **any** CMS content — tabs, CMS
blocks, CMS pages.

**`ProductAttribute`** prints an attribute of the product being viewed:

```text
{{block class="SMCstylus\TabManager\Block\ProductAttribute" code="ean_code"}}
{{block class="SMCstylus\TabManager\Block\ProductAttribute" code="screen_size" suffix=" in"}}
{{block class="SMCstylus\TabManager\Block\ProductAttribute" code="warranty_years" suffix=" years" default="-"}}
{{block class="SMCstylus\TabManager\Block\ProductAttribute" code="battery_wh,battery_capacity" suffix=" Wh"}}
```

`code` is required and may list several codes — the first with a value wins, so one tab serves
product families that store the same fact under different attributes. `default`, `prefix` and
`suffix` are optional. Dropdowns print their option label; output is HTML-escaped and empty
outside a product page. An **Insert attribute** dropdown above each editor writes the directive
at the cursor.

**`ProductCmsBlock`** picks a CMS block by testing the product's attributes:

```text
{{block class="SMCstylus\TabManager\Block\ProductCmsBlock" rules="
    gaming & rgb_keyboard -> setup_gaming_rgb;
    gaming & !rgb_keyboard -> setup_gaming;
    usb4 -> setup_docking
" default="setup_general"}}
```

Rules are separated by `;`, conditions by `&`, `!` negates, the first match wins; `default` names
a fallback identifier. Blocks resolve by identifier, so every store view gets its own version.

**`ProductAttachments`** lists the product's downloadable files under a heading that appears only
when there are files. It works with whichever attachments module the shop runs: with
**SMCstylus Product Attachments** enabled it renders that module's block (the `title` becomes its
heading); otherwise with **Amasty Product Attachment** enabled it renders Amasty's block and prints the
`title` (in `tag`, default `h3`) above it; with neither enabled it renders nothing, and logs nothing:

```text
{{block class="SMCstylus\TabManager\Block\ProductAttachments" title="Documentation"}}
```

**`Product\Datasheet`** is the block class behind the theme's Data Sheet product tab. A template gets
`getProduct()` (the current product) and `getProductById($id)` (a linked product loaded for the
current store, or an empty object when the id is missing or the product does not exist, so
`->getName()` never fails). In a layout file:

```xml
<block class="SMCstylus\TabManager\Block\Product\Datasheet" name="datasheet.tab"
       template="Vendor_Module::path.phtml" group="detailed_info"/>
```

or in a text tab: `{{block class="SMCstylus\TabManager\Block\Product\Datasheet" template="Vendor_Module::path.phtml"}}`.
In the template: `<?= $block->escapeHtml($block->getProductById($_product->getGlueId())->getName()) ?>`.

## Admin

**SMCstylus Tools → Tab Manager → Manage Tabs** — ACL `SMCstylus_TabManager::tabs`.

- **Grid:** Edit per row (the row is clickable too), mass Delete / Enable / Disable, drag & drop
  ordering in the Sort Order column (positions rewritten as 10, 20, 30…; disabled while the grid
  is sorted by another column).
- **Form:** only the fields the chosen type uses; store view sections start collapsed, Default
  Scope open; an icon picker; custom CSS and JS rendered once per product page that shows the
  tab.
- **Display conditions:** *Match ALL* or *Match ANY* over Category, Attribute (value or option
  label), Product type, SKU, Product ID and Customer group, with *is any of*, *is none of*,
  *equals*, *does not equal*, *contains*, *has a value*, *has no value*. Customer-group rules are
  full-page-cache safe. A product that matches no managed tab keeps the theme's own tabs. At most
  50 rules per tab.

### Icons

The icons come from the isolated libraries of SMCstylus Main Core (1.17.0 or later), so a tab looks the
same on any theme, whatever Font Awesome or Bootstrap version it loads: Font Awesome 4.7
(`smc-fa47 fa-truck`), Font Awesome 6 Free (`smc-fa6s` / `smc-fa6r` / `smc-fa6b fa-house`), Bootstrap
Icons (`smc-bi bi-cart`) and Remix Icon (`ri-home-line`). The icon picker stores that value. No CDN,
no network at runtime; the stylesheets of only the libraries the tabs of a product page use are added
to that page (Font Awesome 6 Brands only when a brand icon is used), none when a tab uses a theme font.

On the storefront, Font Awesome 6, Bootstrap Icons and Remix Icon icons are drawn as **inline SVG**
(Main Core 1.17.0 or later bundles their official SVG sprites): a `<span class="smc-tab-icon">` of 1em
height around the `<svg>`, in the tab's text colour (`currentColor`, so active and hover states follow
it), and the icon font is **not loaded** for them. Only Font Awesome 4.7 and a theme's own icon fonts,
which have no official SVG, still use the font, and a product page loads a library's stylesheet only
when at least one of its tabs needs it. The icon picker in the admin is unchanged.

A value saved earlier as Font Awesome 4 (`fa fa-truck`, `fa-truck`) is printed as the scoped Font
Awesome 4.7 (`smc-fa47 fa-truck`), with no data migration. Any other class (an icon font of the theme,
such as Porto Icons) is printed as typed and the theme provides the font; the picker lists those fonts
too, read from the theme's stylesheets. Licences of the bundled libraries: Main Core, `view/base/web/icons`.

### How the order is kept

The product page renders tabs in the order blocks joined the `detailed_info` group, and Magento
cannot move an entry that is already there. Kept theme tabs are therefore detached and re-attached
through `Block\ThemeTabProxy` at the configured position; the original block still renders
itself, so Reviews keeps its list, pagination and form. Managed tabs drop the theme's empty
24px icon box, so a tab without an icon starts flush left.

## Requirements

- Magento Open Source 2.4.5 – 2.4.6-p15
- PHP 8.1 – 8.2
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) >= 1.17.0

## Install

```bash
composer require smcstylus/module-tab-manager
php bin/magento module:enable SMCstylus_TabManager
php bin/magento setup:upgrade
php bin/magento cache:flush
```

Composer also installs SMCstylus Main Core, which the module needs.

<details>
<summary>Without Composer</summary>

Copy the module to `app/code/SMCstylus/TabManager` and [Main Core](https://github.com/smcstylus/magento2-main-core) to `app/code/SMCstylus/MainCore`, then run
the `bin/magento` commands above, enabling `SMCstylus_MainCore` together with the module.

</details>

**Update:** `composer update smcstylus/module-tab-manager`, then `setup:upgrade` and `cache:flush`, then the static content deploy below.

> [!IMPORTANT]
> The WYSIWYG **Show / Hide Editor** and **Insert Widget** buttons need the admin static content.
> `setup:upgrade` clears `pub/static`, so afterwards run
> `php bin/magento setup:static-content:deploy -f en_US` (your admin locale).

## Notes

- The theme-tab scanner reads the default-scope frontend theme.
- `etc/frontend/di.xml` suppresses the Porto theme's own custom tabs; remove that plugin on an
  installation without Porto.

## Links

- Repository: <https://github.com/smcstylus/magento2-tab-manager>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-tab-manager/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-tab-manager>

## License

MIT. See [LICENSE](LICENSE).

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
