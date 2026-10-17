<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Sort Order Cell Renderer
 * ============================================================
 *
 * Renders the Sort Order cell as a drag handle plus the stored
 * value, so the grid can be reordered by dragging while still
 * showing the number that is actually persisted.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.2.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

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
