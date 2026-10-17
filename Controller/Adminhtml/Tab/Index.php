<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Grid Controller
 * ============================================================
 *
 * Displays the managed product tabs grid under:
 * SMCstylus Tools > Tab Manager > Manage Tabs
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
use Magento\Framework\View\Result\PageFactory;

class Index extends Action
{
    public const ADMIN_RESOURCE = 'SMCstylus_TabManager::tabs';

    /**
     * @var PageFactory
     */
    private PageFactory $resultPageFactory;

    /**
     * === SECTION: Constructor
     */
    public function __construct(Context $context, PageFactory $resultPageFactory)
    {
        parent::__construct($context);
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * === SECTION: Execute
     *
     * @return \Magento\Framework\View\Result\Page
     */
    public function execute()
    {
        $page = $this->resultPageFactory->create();
        $page->setActiveMenu('SMCstylus_TabManager::tabs');
        $page->getConfig()->getTitle()->prepend(__('Manage Product Tabs'));
        return $page;
    }
}
