<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Save Drag & Drop Order Controller
 * ============================================================
 *
 * Persists the order produced by dragging rows in the grid.
 * Positions are rewritten as 10, 20, 30… so later manual edits
 * still have room to slot a tab in between.
 *
 * Responds with JSON: {success: bool, order: [10,20,...]}.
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
use Magento\Framework\Controller\Result\JsonFactory;
use SMCstylus\TabManager\Model\ResourceModel\Tab\CollectionFactory;

class SaveOrder extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'SMCstylus_TabManager::tabs';

    private const STEP = 10;

    /**
     * @var JsonFactory
     */
    private JsonFactory $jsonFactory;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        CollectionFactory $collectionFactory
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * === SECTION: Execute
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();
        $ids = array_values(array_filter(array_map('intval', (array)$this->getRequest()->getParam('tab_ids'))));

        if (!$ids) {
            return $result->setData(['success' => false, 'message' => __('No tabs received.')]);
        }

        try {
            $position = [];
            foreach ($ids as $index => $id) {
                $position[$id] = ($index + 1) * self::STEP;
            }

            $collection = $this->collectionFactory->create()->addFieldToFilter('tab_id', ['in' => $ids]);
            foreach ($collection as $tab) {
                $new = $position[(int)$tab->getId()] ?? null;
                if ($new !== null && (int)$tab->getData('sort_order') !== $new) {
                    // Saving through the model keeps store rows untouched:
                    // 'store_data' is absent here, so _afterSave skips them.
                    $tab->setData('sort_order', $new)->save();
                }
            }

            return $result->setData(['success' => true, 'order' => array_values($position)]);
        } catch (\Throwable $e) {
            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
