<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Edit Tab Controller
 * ============================================================
 *
 * Loads an existing tab (or an empty model) into the registry
 * and renders the edit form.
 *
 * @package   SMCstylus_TabManager
 * @category  Controller
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Controller\Adminhtml\Tab;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Registry;
use Magento\Framework\View\Result\PageFactory;
use SMCstylus\TabManager\Model\TabFactory;

class Edit extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_TabManager::tabs';
    public const REGISTRY_KEY = 'smcstylus_tabmanager_tab';

    /**
     * @var PageFactory
     */
    private PageFactory $resultPageFactory;

    /**
     * @var TabFactory
     */
    private TabFactory $tabFactory;

    /**
     * @var Registry
     */
    private Registry $registry;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        TabFactory $tabFactory,
        Registry $registry
    ) {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
        $this->tabFactory = $tabFactory;
        $this->registry = $registry;
    }

    /**
     * === SECTION: Execute
     */
    public function execute()
    {
        $tab = $this->tabFactory->create();
        $tabId = (int)$this->getRequest()->getParam('tab_id');
        if ($tabId) {
            $tab->load($tabId);
            if (!$tab->getId()) {
                $this->messageManager->addErrorMessage(__('This tab no longer exists.'));
                return $this->resultRedirectFactory->create()->setPath('*/*/');
            }
        }
        // After a failed save the posted values come back once, so nothing
        // typed is lost to a validation message.
        $posted = $this->_getSession()->getFormData(true);
        if (is_array($posted) && $posted) {
            $tab->addData($posted);
        }
        $this->registry->register(self::REGISTRY_KEY, $tab);

        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('SMCstylus_TabManager::tabs');
        $page->getConfig()->getTitle()->prepend(
            $tab->getId() ? __('Edit Tab "%1"', $tab->getData('identifier')) : __('New Tab')
        );
        return $page;
    }
}
