<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Display Condition Builder Block
 * ============================================================
 *
 * Supplies the vocabulary the client-side rule builder needs
 * (fields, operators, product types, category tree, attribute
 * list) as JSON. The builder itself is progressive enhancement:
 * it mounts onto the hidden "display_conditions" form field the
 * edit form already renders and serializes the rule group back
 * into it, so the classic form save path is untouched.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block\Adminhtml\Tab\Edit;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory as GroupCollectionFactory;
use Magento\Framework\Serialize\Serializer\Json;
use SMCstylus\TabManager\Model\Config\Source\ProductAttributes;

class ConditionBuilder extends Template
{
    /**
     * @var Json
     */
    private Json $json;

    /**
     * @var CategoryCollectionFactory
     */
    private CategoryCollectionFactory $categoryCollectionFactory;

    /**
     * @var ProductAttributes
     */
    private ProductAttributes $attributeSource;

    /**
     * @var GroupCollectionFactory
     */
    private GroupCollectionFactory $groupCollectionFactory;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        Json $json,
        CategoryCollectionFactory $categoryCollectionFactory,
        ProductAttributes $attributeSource,
        GroupCollectionFactory $groupCollectionFactory,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->json = $json;
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->attributeSource = $attributeSource;
        $this->groupCollectionFactory = $groupCollectionFactory;
    }

    /**
     * The whole vocabulary as a JSON blob for the builder script.
     */
    public function getConfigJson(): string
    {
        return $this->json->serialize([
            'fields' => [
                ['value' => 'category', 'label' => (string)__('Category')],
                ['value' => 'attribute', 'label' => (string)__('Attribute')],
                ['value' => 'product_type', 'label' => (string)__('Product type')],
                ['value' => 'sku', 'label' => (string)__('SKU')],
                ['value' => 'entity_id', 'label' => (string)__('Product ID')],
                ['value' => 'customer_group', 'label' => (string)__('Customer group')],
            ],
            'operators' => [
                ['value' => 'includes', 'label' => (string)__('is any of')],
                ['value' => 'not_includes', 'label' => (string)__('is none of')],
                ['value' => 'equals', 'label' => (string)__('equals')],
                ['value' => 'not_equals', 'label' => (string)__('does not equal')],
                ['value' => 'contains', 'label' => (string)__('contains')],
                ['value' => 'exists', 'label' => (string)__('has a value')],
                ['value' => 'not_exists', 'label' => (string)__('has no value')],
            ],
            'productTypes' => [
                ['value' => 'simple', 'label' => 'Simple'],
                ['value' => 'configurable', 'label' => 'Configurable'],
                ['value' => 'grouped', 'label' => 'Grouped'],
                ['value' => 'virtual', 'label' => 'Virtual'],
                ['value' => 'bundle', 'label' => 'Bundle'],
                ['value' => 'downloadable', 'label' => 'Downloadable'],
            ],
            'categories' => $this->categoryOptions(),
            'attributes' => $this->attributeSource->toOptionArray(),
            'customerGroups' => $this->customerGroupOptions(),
            'i18n' => [
                'showEverywhere' => (string)__('Show on every product'),
                'showWhen' => (string)__('Show only when it matches the rules below'),
                'matchAll' => (string)__('Match ALL rules'),
                'matchAny' => (string)__('Match ANY rule'),
                'addRule' => (string)__('+ Add rule'),
                'remove' => (string)__('Remove'),
                'pickAttribute' => (string)__('— attribute —'),
                'valuePlaceholder' => (string)__('value'),
                'idsPlaceholder' => (string)__('comma-separated'),
            ],
        ]);
    }

    /**
     * Categories as value/label, each label a shallow "Parent / Child" path so
     * same-named leaves stay distinguishable. Root and the store root are
     * skipped; disabled categories are still listed (a tab may target them).
     *
     * @return array<int,array{value:string,label:string}>
     */
    private function categoryOptions(): array
    {
        $collection = $this->categoryCollectionFactory->create();
        $collection->addAttributeToSelect('name')
            ->addFieldToFilter('level', ['gteq' => 2])
            ->setOrder('path', 'ASC');

        $names = [];
        foreach ($collection as $category) {
            $names[(int)$category->getId()] = trim((string)$category->getName());
        }

        $options = [];
        foreach ($collection as $category) {
            $id = (int)$category->getId();
            $parts = [];
            foreach (explode('/', (string)$category->getPath()) as $ancestorId) {
                $ancestorId = (int)$ancestorId;
                if (isset($names[$ancestorId])) {
                    $parts[] = $names[$ancestorId];
                }
            }
            $label = $parts ? implode(' / ', $parts) : ($names[$id] ?? (string)$id);
            $options[] = ['value' => (string)$id, 'label' => $label . ' (' . $id . ')'];
        }
        return $options;
    }

    /**
     * Customer groups as value(id)/label(code). Group 0 is "NOT LOGGED IN"
     * (guests), so "logged in only" is expressed as "group is none of [0]".
     *
     * @return array<int,array{value:string,label:string}>
     */
    private function customerGroupOptions(): array
    {
        $options = [];
        $collection = $this->groupCollectionFactory->create();
        foreach ($collection as $group) {
            $options[] = [
                'value' => (string)(int)$group->getId(),
                'label' => trim((string)$group->getCode()) . ' (' . (int)$group->getId() . ')',
            ];
        }
        return $options;
    }
}
