<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Mass Status Controller
 * ============================================================
 *
 * Enables/disables the tabs selected in the grid. Disabling every
 * managed tab hands the product page back to the theme, since
 * exclusive mode only applies while an active tab exists.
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

class MassStatus extends Action implements HttpPostActionInterface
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
        $ids = array_filter(array_map('intval', (array)$this->getRequest()->getParam('tab_ids')));
        $status = (int)(bool)$this->getRequest()->getParam('status');

        if (!$ids) {
            $this->messageManager->addErrorMessage(__('Please select at least one tab.'));
            return $redirect;
        }

        try {
            $collection = $this->collectionFactory->create()->addFieldToFilter('tab_id', ['in' => $ids]);
            $changed = 0;
            foreach ($collection as $tab) {
                $tab->setData('is_active', $status)->save();
                $changed++;
            }
            $this->messageManager->addSuccessMessage(__('A total of %1 tab(s) have been updated.', $changed));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Could not update the tabs: %1', $e->getMessage()));
        }

        return $redirect;
    }
}
