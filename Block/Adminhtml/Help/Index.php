<?php
/**
 * SMCstylus_TabManager – Help page block.
 *
 * The Tab Manager manual. Content only: the shared template in
 * SMCstylus_MainCore turns these sections into the page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_TabManager';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-layout-top-line';
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return null;
    }

    /**
     * @inheritdoc
     */
    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smctabmanager/about/index');
    }

    /**
     * @inheritdoc
     */
    public function getDocSections(): array
    {
        return [
            [
                'id' => 'start',
                'title' => (string)__('Getting started'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Tab Manager lives under `SMCstylus Tools > Tab Manager` in the admin menu, with two screens: **Manage Tabs** and **About**. There is no settings page: the module ships no `system.xml`, so every behaviour is controlled from the tab grid and the tab edit form.')],
                    ['type' => 'p', 'text' => (string)__('The module follows an exclusive-mode contract. With no active tab defined, the product page is left exactly as the theme built it. As soon as one active tab exists, the product page shows only the tabs defined in Tab Manager, hiding every other theme or core tab, until the module is disabled or every managed tab is deactivated.')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Open `Manage Tabs` and click **Add New Tab**.'),
                        (string)__('Give it an **Identifier** and pick a **Type**: Text / WYSIWYG, CMS Block, or Existing theme tab.'),
                        (string)__('Fill in the **Default Scope** title and content (or the theme tab / CMS block selector, depending on type), set **Status** to Active, and save.'),
                    ]],
                    ['type' => 'warn', 'text' => (string)__('Saving the first active tab switches exclusive mode on immediately for every store view. Build and check the tab before setting **Status** to Active if the storefront must not change yet.')],
                ],
            ],
            [
                'id' => 'tab-types',
                'title' => (string)__('Tab types'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every managed tab is one of three types, chosen in the **Type** field. Switching type does not clear the other fields, so the same tab can be repurposed without retyping the identifier or sort order.')],
                    ['type' => 'table', 'head' => [(string)__('Type'), (string)__('What it renders'), (string)__('Typical use')], 'rows' => [
                        [(string)__('Text / WYSIWYG'), (string)__('The stored HTML, filtered through the CMS block template filter, so `{{widget}}`, `{{block}}`, `{{store url="…"}}` and `{{media url="…"}}` all work.'), (string)__('Free-form tab content authored directly in the admin.')],
                        ['CMS Block', (string)__('`Magento\\Cms\\Block\\BlockByIdentifier` for the chosen identifier; Magento resolves the store-specific version natively.'), (string)__('Content already maintained as a CMS block, or shared with other parts of the site.')],
                        [(string)__('Existing theme tab'), (string)__('Whatever block already fills that slot — Description, Reviews, an attachments tab — rendered through a proxy so it can be renamed or moved.'), (string)__('Reordering or renaming a tab the theme hardcodes, without touching its own logic.')],
                    ]],
                    ['type' => 'note', 'text' => (string)__('A tab is only rendered when its type has what it needs: a Text tab needs a title and content, a CMS Block tab needs an identifier and a title, a theme tab needs a **Theme Tab** selection. A tab missing any of that is silently skipped, even when marked Active.')],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('Tab settings reference'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('These are the fields on the tab edit form, exactly as labelled there.')],
                    ['type' => 'table', 'head' => [(string)__('Field'), (string)__('What it controls'), (string)__('Required')], 'rows' => [
                        [(string)__('Identifier'), (string)__('Unique slug: a-z, 0-9, `_` and `-`. Builds the tab\'s element id and CSS selector.'), (string)__('Always')],
                        [(string)__('Type'), (string)__('Text / WYSIWYG, CMS Block, or Existing theme tab.'), (string)__('Always')],
                        [(string)__('Theme Tab'), (string)__('Alias of the existing theme/core tab this entry manages, detected from the theme layout.'), (string)__('Type = Existing theme tab')],
                        ['CMS Block', (string)__('Identifier of the CMS block to render.'), (string)__('Type = CMS Block')],
                        [(string)__('Icon CSS class'), (string)__('Class shown before the tab label. Pick one from the bundled libraries (Font Awesome 4.7 and 6, Bootstrap Icons, Remix Icon; e.g. `smc-fa6s fa-house`) or type the class of an icon font the theme loads. On the storefront Font Awesome 6, Bootstrap Icons and Remix Icon are drawn as inline SVG, so no icon font is loaded for them; Font Awesome 4.7 and the theme\'s fonts still use the font.'), (string)__('Optional, any type')],
                        [(string)__('Sort Order'), (string)__('Position among the shown tabs, ascending. Rewritten in steps of 10 whenever the grid is reordered by drag and drop.'), (string)__('Always')],
                        [(string)__('Status'), (string)__('Active or Inactive. At least one active tab turns exclusive mode on for every store view.'), (string)__('Always')],
                        ['CSS', (string)__('Printed once inside a `<style>` tag on every product page where this tab is shown. All store views, no `<style>` tags in the field itself.'), (string)__('Optional')],
                        [(string)__('JavaScript'), (string)__('Printed once inside a `<script>` tag on the same pages. All store views, no `<script>` tags in the field itself.'), (string)__('Optional')],
                        [(string)__('Tab Title (per scope)'), (string)__('Store-specific title. **Default Scope** is the fallback used by every store view that leaves its own title empty.'), (string)__('Text/CMS Block: required at Default Scope. Theme tab: optional rename.')],
                        [(string)__('Content (per scope)'), (string)__('WYSIWYG body, used only by Text tabs. Magento directives are processed.'), (string)__('Text tabs only')],
                    ]],
                ],
            ],
            [
                'id' => 'conditions',
                'title' => (string)__('Display conditions'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every tab can be limited to some products. Under **Display conditions**, choose **Show only when it matches the rules below**, then **Match ALL rules** or **Match ANY rule**, and add rules with **+ Add rule**.')],
                    ['type' => 'table', 'head' => [(string)__('Field'), (string)__('Compared with')], 'rows' => [
                        [(string)__('Category'), (string)__('The categories the product is assigned to, by id.')],
                        [(string)__('Attribute'), (string)__('The chosen attribute: its stored value, and for dropdowns also the option label.')],
                        [(string)__('Product type'), (string)__('simple, configurable, bundle and the other Magento product types.')],
                        [(string)__('SKU'), (string)__('The product SKU.')],
                        [(string)__('Product ID'), (string)__('The product id.')],
                        [(string)__('Customer group'), (string)__('The visitor\'s customer group; NOT LOGGED IN for guests.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('Operators: **is any of**, **is none of**, **equals**, **does not equal**, **contains**, **has a value**, **has no value**. Comparisons ignore case. A rule left without a value, or an Attribute rule without an attribute, is dropped when the tab is saved.')],
                    ['type' => 'note', 'text' => (string)__('A product that matches no managed tab keeps the theme\'s own tabs. Customer-group rules are safe with the full page cache: Magento caches a separate page per customer group.')],
                ],
            ],
            [
                'id' => 'ordering',
                'title' => (string)__('Reordering and mass actions'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The **Manage Tabs** grid sorts by **Sort Order** ascending by default. The Sort Order column carries a drag handle, and dragging a row rewrites every visible tab\'s order in steps of 10 (10, 20, 30, …), leaving room to slot a tab in between later without renumbering everything.')],
                    ['type' => 'note', 'text' => (string)__('Drag and drop only works while the grid is sorted by **Sort Order** ascending. Sorting by any other column disables it with the message "Sort the grid by Sort Order ascending to reorder by dragging."')],
                    ['type' => 'p', 'text' => (string)__('The grid has no filter row or saved filter state by design: a shop has a handful of tabs, they fit on one page, and a hidden filter would make the drag ordering meaningless. Selecting rows and using the mass action dropdown offers **Delete**, **Enable** and **Disable**.')],
                ],
            ],
            [
                'id' => 'directives',
                'title' => (string)__('Directives inside tab content'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Three blocks fill gaps Magento\'s own directives do not cover. They work inside any Text tab, CMS block or CMS page, through the native `{{block}}` directive.')],
                    ['type' => 'h3', 'text' => (string)__('One product attribute')],
                    ['type' => 'code', 'text' => '{{block class="SMCstylus\TabManager\Block\ProductAttribute" code="screen_size" suffix=" in"}}'],
                    ['type' => 'p', 'text' => (string)__('`code` may list several comma-separated attribute codes; the first one with a value wins, so one tab can serve product families that store the same fact under different attributes. `default`, `prefix` and `suffix` are optional. Output follows the attribute\'s own front-end configuration: HTML-allowed attributes print as markup, everything else is escaped.')],
                    ['type' => 'h3', 'text' => (string)__('Conditional CMS block')],
                    ['type' => 'code', 'text' => "{{block class=\"SMCstylus\\TabManager\\Block\\ProductCmsBlock\" rules=\"\n    gaming & rgb_keyboard -> setup_gaming_rgb;\n    gaming & !rgb_keyboard -> setup_gaming;\n    usb4 -> setup_docking\n\" default=\"setup_general\"}}"],
                    ['type' => 'p', 'text' => (string)__('Rules are separated by `;`, the first match wins. A condition is an attribute code, optionally negated with `!`; it counts as true when the attribute has a value other than empty, `0` or "No". `default` names the CMS block identifier to use when nothing matches.')],
                    ['type' => 'h3', 'text' => (string)__('Product attachments')],
                    ['type' => 'code', 'text' => '{{block class="SMCstylus\TabManager\Block\ProductAttachments" title="Documentation"}}'],
                    ['type' => 'p', 'text' => (string)__('Renders the current product\'s files, with a heading printed only when there is at least one file. Uses SMCstylus Product Attachments when it is enabled, otherwise Amasty Product Attachment when that is enabled, otherwise nothing. Renders nothing when the product has none or outside a product page.')],
                    ['type' => 'h3', 'text' => (string)__('Data sheet block')],
                    ['type' => 'p', 'text' => (string)__("The block class behind the theme's Data Sheet product tab. It gives a template `getProduct()` (the current product) and `getProductById($id)` (a linked product loaded for the current store, or an empty object when the id is missing or the product does not exist, so `->getName()` never fails). Use it in a layout file, with your own template:")],
                    ['type' => 'code', 'text' => '<block class="SMCstylus\TabManager\Block\Product\Datasheet" name="datasheet.tab" template="Vendor_Module::path.phtml" group="detailed_info"/>'],
                    ['type' => 'p', 'text' => (string)__('Or in a text tab, with any template that exists in the theme or a module:')],
                    ['type' => 'code', 'text' => '{{block class="SMCstylus\TabManager\Block\Product\Datasheet" template="Vendor_Module::path.phtml"}}'],
                    ['type' => 'p', 'text' => (string)__("In the template, print a linked product's name, escaped:")],
                    ['type' => 'code', 'text' => '<?= $block->escapeHtml($block->getProductById($_product->getGlueId())->getName()) ?>'],
                ],
            ],
            [
                'id' => 'theme',
                'title' => (string)__('How it interacts with the theme'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('An observer on `layout_generate_blocks_after` runs once the product page layout is built. It looks for the `product.info.details` block and, once at least one active tab exists, hides every theme/core tab in its `detailed_info` group that Tab Manager does not manage, injects the managed tabs, and reorders everything by **Sort Order**. No code is removed: disabling the module, or deactivating every tab, hands the page straight back to the theme.')],
                    ['type' => 'p', 'text' => (string)__('An **Existing theme tab** entry does not re-render the theme\'s block: the original block is detached from its layout position and re-attached through `SMCstylus\\TabManager\\Block\\ThemeTabProxy`, so a tab like Reviews keeps its own pagination and form while still being movable to any position.')],
                    ['type' => 'p', 'text' => (string)__('Custom CSS and JS from the tabs shown on a page are collected once and attached to the first of these containers that exists in the layout: `head.additional`, `content`, `before.body.end`. The stylesheets of the bundled icon libraries are only loaded when a tab on the page actually uses one of their icons.')],
                    ['type' => 'note', 'text' => (string)__('On a Porto theme, a plugin on `Smartwave\\Porto\\Helper\\Customtabs::getCustomTabs()` empties Porto\'s own custom CMS/attribute tabs while Tab Manager is actively managing tabs, so the exclusive-mode contract holds even for tabs Porto renders outside the `detailed_info` group. This plugin targets Porto specifically; on a non-Porto theme the rest of the module still works unchanged.')],
                ],
            ],
            [
                'id' => 'multistore',
                'title' => (string)__('Multiple store views'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every tab has one global definition — identifier, type, sort order, status, icon, custom CSS/JS — plus a set of per-scope title/content rows, one per store view plus **Default Scope** (store 0). A store view that leaves its title and content empty falls back to Default Scope automatically; saving both empty on a store view removes that override entirely rather than storing blank values.')],
                    ['type' => 'p', 'text' => (string)__('For an **Existing theme tab**, the per-scope title is an optional rename: leaving it empty keeps the theme\'s own label for that store view. For CMS Block tabs, the block content itself is resolved per store view by Magento\'s own CMS block storage; only the title comes from Tab Manager\'s scope rows.')],
                ],
            ],
            [
                'id' => 'troubleshooting',
                'title' => (string)__('Troubleshooting'),
                'blocks' => [
                    ['type' => 'table', 'head' => [(string)__('Symptom'), (string)__('Cause and fix')], 'rows' => [
                        [(string)__('Product page still shows the original theme tabs'), (string)__('No tab is Active yet. Exclusive mode only turns on once at least one managed tab is Active; until then the module changes nothing.')],
                        [(string)__('A tab is Active but missing from the storefront'), (string)__('Its type is missing what it needs: a Text tab needs a title and content on the resolved scope, a CMS Block tab needs an identifier and a title, a theme tab needs a Theme Tab selection that actually exists on that page.')],
                        [(string)__('A tab shows on some products only'), (string)__('Its display conditions exclude the others. Open the tab, check **Display conditions**, or choose **Show on every product**.')],
                        [(string)__('Editing a tab does not change the storefront'), (string)__('The product page is served from full page cache. Tab Manager has no cache tags of its own, so a tab edit does not invalidate it automatically; flush the cache after saving.')],
                        [(string)__('Custom CSS/JS from a tab never appears on the page'), (string)__('None of `head.additional`, `content` or `before.body.end` exist in the theme\'s layout for that page, so the assets block has nowhere to attach and is silently skipped.')],
                        [(string)__('Porto\'s own custom tabs still show next to managed tabs'), (string)__('The suppression plugin only targets `Smartwave\\Porto\\Helper\\Customtabs`. On a non-Porto theme it has no effect; on Porto, check that at least one managed tab is Active.')],
                        [(string)__('Drag and drop does not reorder the grid'), (string)__('The grid must be sorted by Sort Order ascending; any other sort disables dragging.')],
                        [(string)__('Save fails with an identifier error'), (string)__('Identifier accepts only a-z, 0-9, `_` and `-`, and must be unique across all tabs (enforced by a database constraint as well as the form validation).')],
                        [(string)__('"Manage Tabs" or "About" is missing from the menu'), (string)__('The signed-in admin role lacks the `SMCstylus_TabManager::tabs` or `SMCstylus_TabManager::about` ACL resource. Grant it under System > Permissions > User Roles.')],
                    ]],
                ],
            ],
        ];
    }
}
