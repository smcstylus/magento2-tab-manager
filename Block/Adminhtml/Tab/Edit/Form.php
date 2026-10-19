<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Edit Form Block
 * ============================================================
 *
 * Builds the edit form:
 *  • Settings fieldset: identifier, type, status, sort order,
 *    theme tab dropdown (detected), CMS block dropdown.
 *  • One content fieldset per scope: "Default Scope" (store 0,
 *    the fallback) + one per store view — each with title and
 *    WYSIWYG content. This mirrors the per-language fields of
 *    the WP plugin; leaving a store's fields empty makes that
 *    store fall back to the default scope.
 *
 * ponytail: no JS show/hide per type; unused fields are simply
 * ignored at render time (notes on each field explain this).
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block\Adminhtml\Tab\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Cms\Model\Wysiwyg\Config as WysiwygConfig;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\TabManager\Controller\Adminhtml\Tab\Edit as EditController;
use SMCstylus\TabManager\Model\Config\Source\CmsBlocks;
use SMCstylus\TabManager\Model\Config\Source\ThemeTabs;
use SMCstylus\TabManager\Model\Config\Source\Type as TypeSource;

class Form extends Generic
{
    /**
     * @var WysiwygConfig
     */
    private WysiwygConfig $wysiwygConfig;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var TypeSource
     */
    private TypeSource $typeSource;

    /**
     * @var ThemeTabs
     */
    private ThemeTabs $themeTabs;

    /**
     * @var CmsBlocks
     */
    private CmsBlocks $cmsBlocks;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        WysiwygConfig $wysiwygConfig,
        StoreManagerInterface $storeManager,
        TypeSource $typeSource,
        ThemeTabs $themeTabs,
        CmsBlocks $cmsBlocks,
        array $data = []
    ) {
        $this->wysiwygConfig = $wysiwygConfig;
        $this->storeManager = $storeManager;
        $this->typeSource = $typeSource;
        $this->themeTabs = $themeTabs;
        $this->cmsBlocks = $cmsBlocks;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * === SECTION: Build form
     */
    protected function _prepareForm()
    {
        /** @var \SMCstylus\TabManager\Model\Tab $tab */
        $tab = $this->_coreRegistry->registry(EditController::REGISTRY_KEY);
        $storeData = (array)$tab->getData('store_data');

        /** @var \Magento\Framework\Data\Form $form */
        $form = $this->_formFactory->create([
            'data' => [
                'id' => 'edit_form',
                'action' => $this->getUrl('*/*/save'),
                'method' => 'post',
                'enctype' => 'multipart/form-data',
            ],
        ]);
        $form->setUseContainer(true);

        if ($tab->getId()) {
            $form->addField('tab_id', 'hidden', ['name' => 'tab_id', 'value' => $tab->getId()]);
        }

        // === SECTION: Settings fieldset
        $fieldset = $form->addFieldset('settings_fieldset', ['legend' => __('Tab Settings')]);
        $fieldset->addField('identifier', 'text', [
            'name' => 'identifier',
            'label' => __('Identifier'),
            'title' => __('Identifier'),
            'required' => true,
            'note' => __('Unique slug: a-z, 0-9, "_" and "-" (e.g. "installation", "faq").'),
            'value' => $tab->getData('identifier'),
        ]);
        $fieldset->addField('type', 'select', [
            'name' => 'type',
            'label' => __('Type'),
            'title' => __('Type'),
            'values' => $this->typeSource->toOptionArray(),
            'value' => $tab->getData('type') ?: \SMCstylus\TabManager\Model\Tab::TYPE_TEXT,
            'note' => __('Text uses the per-store content below. CMS Block ignores content. Existing theme tab keeps the theme output and only renames/reorders it.'),
        ]);
        $fieldset->addField('theme_child', 'select', [
            'name' => 'theme_child',
            'label' => __('Theme Tab'),
            'title' => __('Theme Tab'),
            'values' => $this->themeTabs->toOptionArray(),
            'value' => (string)$tab->getData('theme_child'),
            'note' => __('Only for type "Existing theme tab": the hardcoded theme/core tab this entry manages.'),
        ]);
        $fieldset->addField('cms_block', 'select', [
            'name' => 'cms_block',
            'label' => __('CMS Block'),
            'title' => __('CMS Block'),
            'values' => $this->cmsBlocks->toOptionArray(),
            'value' => (string)$tab->getData('cms_block'),
            'note' => __('Only for type "CMS Block": the block identifier; Magento serves each store its own block version.'),
        ]);
        $fieldset->addField('icon_class', 'text', [
            'name' => 'icon_class',
            'label' => __('Icon CSS class'),
            'title' => __('Icon CSS class'),
            'value' => (string)$tab->getData('icon_class'),
            'note' => __(
                'Optional icon shown before the tab label — use "Browse all icons" to pick one by sight. '
                . 'Remix Icon ships with this module (e.g. <code>ri-file-text-line</code>); the icon fonts the theme already loads can be used too. '
                . 'Works for theme tabs as well, keeping their original label.'
            ),
        ]);
        $fieldset->addField('sort_order', 'text', [
            'name' => 'sort_order',
            'label' => __('Sort Order'),
            'title' => __('Sort Order'),
            'class' => 'validate-number',
            'value' => $tab->getData('sort_order') ?? 10,
        ]);
        $fieldset->addField('is_active', 'select', [
            'name' => 'is_active',
            'label' => __('Status'),
            'title' => __('Status'),
            'values' => [
                ['value' => 1, 'label' => __('Active')],
                ['value' => 0, 'label' => __('Inactive')],
            ],
            'value' => (int)($tab->getData('is_active') ?? 1),
        ]);

        // === SECTION: Display conditions (product-level; builder mounts here)
        $conditionsFieldset = $form->addFieldset('conditions_fieldset', [
            'legend' => __('Display Conditions'),
            'collapsable' => true,
        ]);
        $conditionsFieldset->addField('display_conditions', 'hidden', [
            'name' => 'display_conditions',
            'value' => (string)$tab->getData('display_conditions'),
        ]);
        $conditionsFieldset->addField('display_conditions_builder', 'note', [
            'label' => __('Show this tab'),
            'text' => '<div id="smctm-condition-builder" class="smctm-condition-builder"></div>',
            'note' => __(
                'Leave on "Show on every product" to always show the tab. '
                . 'Switch to rules to limit it — e.g. show a size guide only on clothing categories, '
                . 'not on accessories. A product matching no shown tab keeps the theme\'s own tabs.'
            ),
        ]);

        // === SECTION: Custom CSS / JS (global — applies to every store view)
        $assetsFieldset = $form->addFieldset('assets_fieldset', [
            'legend' => __('Custom CSS / JS (all store views)'),
            'collapsable' => true,
        ]);
        $assetsFieldset->addField('custom_css', 'textarea', [
            'name' => 'custom_css',
            'label' => __('CSS'),
            'title' => __('CSS'),
            'style' => 'height:12em; font-family:monospace;',
            'note' => __('Rendered inside a &lt;style&gt; tag on product pages where this tab is shown. Without &lt;style&gt; tags — CSS only.'),
            'value' => $tab->getData('custom_css'),
        ]);
        $assetsFieldset->addField('custom_js', 'textarea', [
            'name' => 'custom_js',
            'label' => __('JavaScript'),
            'title' => __('JavaScript'),
            'style' => 'height:12em; font-family:monospace;',
            'note' => __('Rendered inside a &lt;script&gt; tag on product pages where this tab is shown. Without &lt;script&gt; tags — JS only.'),
            'value' => $tab->getData('custom_js'),
        ]);

        // === SECTION: Per-scope content fieldsets (Default + each store view)
        $scopes = [0 => (string)__('Default Scope (fallback for all store views)')];
        foreach ($this->storeManager->getStores() as $store) {
            $scopes[(int)$store->getId()] = sprintf('%s [%s]', $store->getName(), $store->getCode());
        }
        $wysiwygConfig = $this->wysiwygConfig->getConfig();

        foreach ($scopes as $storeId => $label) {
            $scopeFieldset = $form->addFieldset('scope_fieldset_' . $storeId, [
                'legend' => $storeId === 0 ? $label : (string)__('Store View: %1', $label),
                'collapsable' => true,
            ]);
            $scopeFieldset->addField('store_title_' . $storeId, 'text', [
                'name' => 'store_data[' . $storeId . '][title]',
                'label' => __('Tab Title'),
                'title' => __('Tab Title'),
                'required' => false,
                'note' => $storeId === 0
                    ? __('Required for Text/CMS tabs; optional rename for theme tabs.')
                    : __('Leave empty to fall back to the default scope.'),
                'value' => $storeData[$storeId]['title'] ?? '',
            ]);
            $scopeFieldset->addField('store_content_' . $storeId, 'editor', [
                'name' => 'store_data[' . $storeId . '][content]',
                'label' => __('Content'),
                'title' => __('Content'),
                'style' => 'height:16em;',
                'wysiwyg' => true,
                'config' => $wysiwygConfig,
                'note' => __('Only used by Text tabs. Magento directives are processed: {{widget ...}}, {{block ...}}, {{store url="…"}}, {{media url="…"}}.'),
                'value' => $storeData[$storeId]['content'] ?? '',
            ]);
        }

        $this->setForm($form);
        return parent::_prepareForm();
    }
}
