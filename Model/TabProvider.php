<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Frontend Tab Provider
 * ============================================================
 *
 * Single source of truth for "which managed tabs apply to this
 * store view". Used by the layout observer (inject/hide) and by
 * the Porto custom-tabs suppression plugin.
 *
 * Exclusive mode contract:
 *   • No active managed tab → the module does nothing and the
 *     theme tabs stay untouched (safe fresh install).
 *   • At least one active managed tab → ONLY managed tabs are
 *     shown; every other theme/core tab is hidden (no code is
 *     removed, disable the module to restore everything).
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use SMCstylus\TabManager\Model\ResourceModel\Tab\CollectionFactory;

class TabProvider
{
    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * @var ConditionEvaluator
     */
    private ConditionEvaluator $conditionEvaluator;

    /**
     * @var array<int,array<int,Tab>> Cache per store id
     */
    private array $cache = [];

    /**
     * @var array<string,array<int,Tab>> Cache per "storeId:productId"
     */
    private array $productCache = [];

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        CollectionFactory $collectionFactory,
        ConditionEvaluator $conditionEvaluator
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->conditionEvaluator = $conditionEvaluator;
    }

    /**
     * Active, renderable managed tabs for a store, in sort order.
     *
     * @return Tab[]
     */
    public function getActiveTabs(int $storeId): array
    {
        if (!isset($this->cache[$storeId])) {
            $tabs = [];
            $collection = $this->collectionFactory->create();
            $collection->addFieldToFilter('is_active', 1)
                ->setOrder('sort_order', 'ASC')
                ->attachStoreData();
            foreach ($collection as $tab) {
                /** @var Tab $tab */
                if ($this->isRenderable($tab, $storeId)) {
                    $tabs[] = $tab;
                }
            }
            $this->cache[$storeId] = $tabs;
        }
        return $this->cache[$storeId];
    }

    /**
     * Active tabs that also satisfy their display conditions for this product.
     *
     * The store-level list stays condition-agnostic (and cached per store);
     * product filtering is a separate, product-keyed pass so the store cache
     * is never poisoned by one product's context.
     *
     * @return Tab[]
     */
    public function getTabsForProduct(int $storeId, ProductInterface $product): array
    {
        $key = $storeId . ':' . (int)$product->getId();
        if (!isset($this->productCache[$key])) {
            $tabs = [];
            foreach ($this->getActiveTabs($storeId) as $tab) {
                if ($this->conditionEvaluator->matches($tab->getDisplayConditions(), $product)) {
                    $tabs[] = $tab;
                }
            }
            $this->productCache[$key] = $tabs;
        }
        return $this->productCache[$key];
    }

    /**
     * Whether exclusive mode is on for this store (any managed tab).
     */
    public function isManaging(int $storeId): bool
    {
        return count($this->getActiveTabs($storeId)) > 0;
    }

    /**
     * Whether exclusive mode applies to THIS product — i.e. at least one
     * managed tab actually shows on it after display conditions. When a
     * product matches no managed tab, the module stands down and the theme
     * tabs are left in place for that product.
     */
    public function isManagingProduct(int $storeId, ProductInterface $product): bool
    {
        return count($this->getTabsForProduct($storeId, $product)) > 0;
    }

    /**
     * A tab must have the data its type needs, otherwise it is skipped.
     */
    private function isRenderable(Tab $tab, int $storeId): bool
    {
        switch ($tab->getData('type')) {
            case Tab::TYPE_THEME:
                return trim((string)$tab->getData('theme_child')) !== '';
            case Tab::TYPE_CMS_BLOCK:
                return trim((string)$tab->getData('cms_block')) !== ''
                    && $tab->getStoreTitle($storeId) !== '';
            case Tab::TYPE_TEXT:
            default:
                return $tab->getStoreTitle($storeId) !== ''
                    && $tab->getStoreContent($storeId) !== '';
        }
    }
}
