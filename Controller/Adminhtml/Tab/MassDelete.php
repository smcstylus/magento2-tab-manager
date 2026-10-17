<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Mass Delete Controller
 * ============================================================
 *
 * Deletes the tabs selected in the grid (per-store rows cascade
 * via the foreign key).
 *
 * @package   SMCstylus_TabManager
 * @category  Controller
 * @version   1.2.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Controller\Adminhtml\Tab;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use SMCstylus\TabManager\Model\ResourceModel\Tab\CollectionFactory;

class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_TabManager::tabs';

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * === SECTION: Constructor
     */
    public function __construct(Context $context, CollectionFactory $collectionFactory)
    {
        parent::__construct($context);
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * === SECTION: Execute
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create()->setPath('*/*/');
        $ids = (array)$this->getRequest()->getParam('tab_ids');
        $ids = array_filter(array_map('intval', $ids));

        if (!$ids) {
            $this->messageManager->addErrorMessage(__('Please select at least one tab.'));
            return $redirect;
        }

        try {
            $collection = $this->collectionFactory->create()->addFieldToFilter('tab_id', ['in' => $ids]);
            $deleted = 0;
            foreach ($collection as $tab) {
                $tab->delete();
                $deleted++;
            }
            $this->messageManager->addSuccessMessage(__('A total of %1 tab(s) have been deleted.', $deleted));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Could not delete the tabs: %1', $e->getMessage()));
        }

        return $redirect;
    }
}
