<?php
/**
 * SMCstylus_TabManager – Grid Drag & Drop Bootstrap Block.
 *
 * Supplies js/grid-sort.js with the endpoint that stores the
 * dragged order.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Block\Adminhtml\Tab;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Serialize\Serializer\Json;

class GridSort extends Template
{
    /**
     * @var Json
     */
    private Json $json;

    /**
     * === SECTION: Constructor
     */
    public function __construct(Context $context, Json $json, array $data = [])
    {
        parent::__construct($context, $data);
        $this->json = $json;
    }

    /**
     * === SECTION: JS config
     */
    public function getJsConfigJson(): string
    {
        return $this->json->serialize([
            'saveUrl' => $this->getUrl('*/*/saveOrder'),
            'disabledNotice' => (string)__('Sort the grid by Sort Order ascending to reorder by dragging.'),
        ]);
    }
}
