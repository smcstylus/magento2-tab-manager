<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Type Source
 * ============================================================
 *
 * Render modes, mirroring the WP plugin:
 *  • text      → WYSIWYG/HTML content stored per store view;
 *                Magento directives ({{widget}}, {{block}},
 *                {{store}}, {{media}}) are processed — the
 *                Magento equivalent of WP shortcodes.
 *  • cms_block → renders a CMS block by identifier; Magento
 *                resolves the store-specific block natively.
 *  • theme     → manages an existing theme/core tab already in
 *                the detailed_info group (rename/reorder/hide).
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use SMCstylus\TabManager\Model\Tab;

class Type implements OptionSourceInterface
{
    /**
     * @return array<int,array{value:string,label:\Magento\Framework\Phrase}>
     */
    public function toOptionArray()
    {
        return [
            ['value' => Tab::TYPE_TEXT, 'label' => __('Text / WYSIWYG (supports {{widget}} and {{block}} directives)')],
            ['value' => Tab::TYPE_CMS_BLOCK, 'label' => __('CMS Block')],
            ['value' => Tab::TYPE_THEME, 'label' => __('Existing theme tab')],
        ];
    }

    /**
     * @return array<string,string>
     */
    public function toArray(): array
    {
        $out = [];
        foreach ($this->toOptionArray() as $option) {
            $out[$option['value']] = (string)$option['label'];
        }
        return $out;
    }
}
