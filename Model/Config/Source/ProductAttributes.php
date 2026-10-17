<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Product Attributes Source
 * ============================================================
 *
 * Lists product attributes for the "Insert attribute" dropdown
 * in the tab edit form, so the admin can drop a value directive
 * into the content without knowing attribute codes by heart.
 *
 * Only attributes that make sense inside a tab are listed:
 * user-defined ones plus the visible-on-front system ones,
 * excluding media/price/internal codes.
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.1.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

class ProductAttributes implements OptionSourceInterface
{
    /**
     * Codes that never make sense as a printed value inside a tab.
     */
    private const EXCLUDED = [
        'image', 'small_image', 'thumbnail', 'swatch_image', 'media_gallery',
        'gallery', 'tier_price', 'price', 'special_price', 'cost',
        'quantity_and_stock_status', 'category_ids', 'options_container',
        'custom_design', 'custom_layout', 'custom_layout_update', 'page_layout',
    ];

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * === SECTION: Constructor
     */
    public function __construct(CollectionFactory $collectionFactory)
    {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @return array<int,array{value:string,label:string}>
     */
    public function toOptionArray()
    {
        $options = [];
        $collection = $this->collectionFactory->create();
        $collection->addFieldToSelect(['attribute_code', 'frontend_label']);
        $collection->setOrder('attribute_code', 'ASC');

        foreach ($collection as $attribute) {
            $code = (string)$attribute->getAttributeCode();
            if ($code === '' || in_array($code, self::EXCLUDED, true)) {
                continue;
            }
            $label = trim((string)$attribute->getDefaultFrontendLabel());
            $options[] = [
                'value' => $code,
                'label' => $label !== '' && $label !== $code ? $label . ' — ' . $code : $code,
            ];
        }
        return $options;
    }
}
