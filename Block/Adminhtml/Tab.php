<?php
/**
 * SMCstylus_TabManager – Grid Container Block.
 *
 * Classic widget grid container for the managed tabs list.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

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
