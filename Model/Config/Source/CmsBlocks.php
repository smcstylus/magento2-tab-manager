<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – CMS Blocks Source
 * ============================================================
 *
 * Admin dropdown of CMS block identifiers. The identifier (not
 * the numeric block_id) is stored, so Magento resolves the
 * store-specific block row natively at render time — this is
 * what makes CMS-block tabs multistore-correct.
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model\Config\Source;

use Magento\Cms\Model\ResourceModel\Block\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

class CmsBlocks implements OptionSourceInterface
{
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
        $options = [['value' => '', 'label' => (string)__('-- Select CMS block --')]];
        $seen = [];
        $collection = $this->collectionFactory->create();
        $collection->setOrder('title', 'ASC');
        foreach ($collection as $block) {
            $identifier = (string)$block->getIdentifier();
            if ($identifier === '' || isset($seen[$identifier])) {
                continue;
            }
            $seen[$identifier] = true;
            $options[] = [
                'value' => $identifier,
                'label' => $block->getTitle() . ' (' . $identifier . ')',
            ];
        }
        return $options;
    }
}
