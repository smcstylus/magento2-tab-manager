<?php
/**
 * SMCstylus_TabManager – Delete Tab Controller.
 *
 * Deletes a managed tab (per-store rows cascade via FK).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Controller\Adminhtml\Tab;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use SMCstylus\TabManager\Model\TabFactory;

class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_TabManager::tabs';

    /**
     * @var TabFactory
     */
    private TabFactory $tabFactory;

    /**
     * === SECTION: Constructor
     */
    public function __construct(Context $context, TabFactory $tabFactory)
    {
        parent::__construct($context);
        $this->tabFactory = $tabFactory;
    }

    /**
     * === SECTION: Execute
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create();
        $tabId = (int)$this->getRequest()->getParam('tab_id');
        try {
            $tab = $this->tabFactory->create()->load($tabId);
            if (!$tab->getId()) {
                throw new \Magento\Framework\Exception\LocalizedException(__('This tab no longer exists.'));
            }
            $identifier = (string)$tab->getData('identifier');
            $tab->delete();
            $this->messageManager->addSuccessMessage(__('Tab "%1" has been deleted.', $identifier));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Could not delete the tab: %1', $e->getMessage()));
        }
        return $redirect->setPath('*/*/');
    }
}
