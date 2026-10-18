<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Porto Custom Tabs Suppression
 * ============================================================
 *
 * Porto renders its own "custom CMS/attribute tabs" (from
 * porto_settings/product config) directly in details.phtml,
 * OUTSIDE the detailed_info group — the layout observer cannot
 * hide those. This plugin empties that list whenever Tab
 * Manager is actively managing tabs for the current store, so
 * the exclusive-mode contract holds: only Tab Manager tabs show.
 *
 * Nothing is deleted: disable this module (or remove all
 * managed tabs) and Porto's custom tabs render again.
 *
 * @package   SMCstylus_TabManager
 * @category  Plugin
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Plugin;

use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\TabManager\Model\TabProvider;

class SuppressPortoCustomTabs
{
    /**
     * @var TabProvider
     */
    private TabProvider $tabProvider;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var Registry
     */
    private Registry $registry;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        TabProvider $tabProvider,
        StoreManagerInterface $storeManager,
        Registry $registry,
        private readonly LoggerManager $loggerManager
    ) {
        $this->tabProvider = $tabProvider;
        $this->storeManager = $storeManager;
        $this->registry = $registry;
    }

    /**
     * === SECTION: After getCustomTabs
     *
     * Suppression follows the same product-aware rule as the layout observer:
     * Porto's own custom tabs are emptied only when Tab Manager actually shows
     * a managed tab on THIS product. If display conditions leave a product with
     * no managed tab, Porto's tabs render as usual for it.
     *
     * @param \Smartwave\Porto\Helper\Customtabs $subject
     * @param array|mixed $result
     * @return array|mixed
     */
    public function afterGetCustomTabs($subject, $result)
    {
        try {
            $storeId = (int)$this->storeManager->getStore()->getId();
            $product = $this->registry->registry('current_product');
            $managing = ($product instanceof \Magento\Catalog\Api\Data\ProductInterface)
                ? $this->tabProvider->isManagingProduct($storeId, $product)
                : $this->tabProvider->isManaging($storeId);
            if ($managing) {
                return [];
            }
        } catch (\Throwable $e) {
            // Never break the product page; fall through to Porto's result.
            $this->loggerManager->getForModule('SMCstylus_TabManager')
                ->error('Porto custom tabs shown: the tab check failed', ['error' => $e->getMessage()]);
        }
        return $result;
    }
}
