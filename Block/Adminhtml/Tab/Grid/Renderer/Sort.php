<?php
/**
 * SMCstylus_TabManager – Sort Order Cell Renderer.
 *
 * Renders the Sort Order cell as a drag handle plus the stored
 * value, so the grid can be reordered by dragging while still
 * showing the number that is actually persisted.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Block\Adminhtml\Tab\Grid\Renderer;

use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;

class Sort extends AbstractRenderer
{
    /**
     * === SECTION: Render cell
     *
     * @param DataObject $row
     * @return string
     */
    public function render(DataObject $row)
    {
        return '<span class="smctm-drag-handle" title="' . $this->escapeHtmlAttr(__('Drag to reorder')) . '">&#x2630;</span>'
            . '<span class="smctm-sort-value">' . (int)$row->getData('sort_order') . '</span>';
    }
}
