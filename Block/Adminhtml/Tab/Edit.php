<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Edit Form Container Block
 * ============================================================
 *
 * Classic form container with Save / Save & Continue / Delete /
 * Back buttons for the tab edit page.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block\Adminhtml\Tab;

use Magento\Backend\Block\Widget\Context;
use Magento\Backend\Block\Widget\Form\Container;
use Magento\Framework\Registry;
use SMCstylus\TabManager\Controller\Adminhtml\Tab\Edit as EditController;

class Edit extends Container
{
    /**
     * @var Registry
     */
    private Registry $registry;

    /**
     * === SECTION: Constructor
     */
    public function __construct(Context $context, Registry $registry, array $data = [])
    {
        $this->registry = $registry;
        parent::__construct($context, $data);
    }

    /**
     * === SECTION: Init
     */
    protected function _construct()
    {
        $this->_objectId = 'tab_id';
        $this->_controller = 'adminhtml_tab';
        $this->_blockGroup = 'SMCstylus_TabManager';
        parent::_construct();

        $this->buttonList->update('save', 'label', __('Save Tab'));
        $this->buttonList->add(
            'saveandcontinue',
            [
                'label' => __('Save and Continue Edit'),
                'class' => 'save',
                'data_attribute' => [
                    'mage-init' => [
                        'button' => ['event' => 'saveAndContinueEdit', 'target' => '#edit_form'],
                    ],
                ],
            ],
            -100
        );
        $tab = $this->registry->registry(EditController::REGISTRY_KEY);
        if (!$tab || !$tab->getId()) {
            $this->buttonList->remove('delete');
        }
    }

    /**
     * === SECTION: Header
     */
    public function getHeaderText()
    {
        $tab = $this->registry->registry(EditController::REGISTRY_KEY);
        if ($tab && $tab->getId()) {
            return __('Edit Tab "%1"', $tab->getData('identifier'));
        }
        return __('New Tab');
    }
}
