<?php
/**
 * SMCstylus_TabManager – Data Sheet Block.
 *
 * Block class for the theme's "Data Sheet" product tab (template
 * Magento_Catalog::product/view/datasheet.phtml). It gives the template
 * the current product and any other product by id, for the grout, spray
 * and glue columns. Replaces the former third-party block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Block\Product;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;

class Datasheet extends Template
{
    /**
     * @param Context $context
     * @param Registry $registry
     * @param ProductRepositoryInterface $productRepository
     * @param StoreManagerInterface $storeManager
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly Registry $registry,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @return Product|null the product of the page being viewed
     */
    public function getProduct()
    {
        return $this->registry->registry('product');
    }

    /**
     * Any product in the current store; never throws, so the template can call ->getData('name') on the result.
     *
     * @param mixed $id
     * @return Product|DataObject an empty DataObject when the id is empty or the product does not exist
     */
    public function getProductById($id)
    {
        if ($id === null || $id === '' || !is_numeric($id)) {
            return new DataObject();
        }
        try {
            return $this->productRepository->getById((int)$id, false, (int)$this->storeManager->getStore()->getId());
        } catch (\Throwable $e) {
            return new DataObject();
        }
    }
}
