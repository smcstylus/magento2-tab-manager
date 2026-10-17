<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Grid Container Block
 * ============================================================
 *
 * Classic widget grid container for the managed tabs list.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block\Adminhtml;

use Magento\Backend\Block\Widget\Grid\Container;

class Tab extends Container
{
    /**
     * === SECTION: Init
     */
    protected function _construct()
    {
        $this->_controller = 'adminhtml_tab';
        $this->_blockGroup = 'SMCstylus_TabManager';
        $this->_headerText = __('Manage Product Tabs');
        $this->_addButtonLabel = __('Add New Tab');
        parent::_construct();
    }
}
