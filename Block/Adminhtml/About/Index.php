<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – About page block
 * ============================================================
 *
 * Supplies the two things the module catalogue cannot know: what
 * Tab Manager actually does, and the order in which a store owner
 * should set it up. Everything else comes from SMCstylus_MainCore.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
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
    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smctabmanager/help/index');
    }

    /**
     * @inheritdoc
     */
    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('Tab types'),
                'items' => [
                    ['icon' => 'ri-quill-pen-line', 'title' => (string)__('Text / WYSIWYG'), 'text' => (string)__('Per-store HTML content that processes Magento directives such as widget, block, store url and media url.')],
                    ['icon' => 'ri-file-list-3-line', 'title' => (string)__('CMS block'), 'text' => (string)__('Renders a CMS block by identifier, with each store view resolving its own version automatically.')],
                    ['icon' => 'ri-folder-open-line', 'title' => (string)__('Existing theme tab'), 'text' => (string)__('Keep, rename per store or reorder a tab already hardcoded by the theme, such as Description or Reviews.')],
                ],
            ],
            [
                'label' => (string)__('Behaviour'),
                'items' => [
                    ['icon' => 'ri-eye-off-line', 'title' => (string)__('Exclusive mode'), 'text' => (string)__('As soon as one active tab exists, the product page shows only the tabs defined here, including Porto custom tabs, until the module is disabled.')],
                    ['icon' => 'ri-store-3-line', 'title' => (string)__('Multistore'), 'text' => (string)__('Each tab has a default scope plus an optional title and content override per store view.')],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function getSetupSteps(): array
    {
        return [
            [
                'title' => (string)__('Create a tab'),
                'text' => (string)__('Add a new tab and give it a default title and sort order.'),
                'url' => $this->getUrl('smctabmanager/tab/new'),
                'link' => (string)__('New tab'),
            ],
            [
                'title' => (string)__('Choose its type'),
                'text' => (string)__('Pick Text / WYSIWYG, CMS block, or an existing theme tab to manage.'),
            ],
            [
                'title' => (string)__('Add per-store overrides'),
                'text' => (string)__('Set a store-specific title or content wherever a store view should differ from the default scope.'),
            ],
            [
                'title' => (string)__('Manage and reorder'),
                'text' => (string)__('Enable, disable and drag tabs into order from the tab grid.'),
                'url' => $this->getUrl('smctabmanager/tab/index'),
                'link' => (string)__('Manage tabs'),
            ],
        ];
    }
}
