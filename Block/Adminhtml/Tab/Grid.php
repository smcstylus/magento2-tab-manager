<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tabs Grid Block
 * ============================================================
 *
 * Classic widget grid listing the managed product tabs with
 * the default-scope title joined in.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block\Adminhtml\Tab;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data as BackendHelper;
use SMCstylus\TabManager\Model\Config\Source\Type as TypeSource;
use SMCstylus\TabManager\Model\ResourceModel\Tab as TabResource;
use SMCstylus\TabManager\Model\ResourceModel\Tab\CollectionFactory;

class Grid extends Extended
{
    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * @var TypeSource
     */
    private TypeSource $typeSource;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        BackendHelper $backendHelper,
        CollectionFactory $collectionFactory,
        TypeSource $typeSource,
        array $data = []
    ) {
        $this->collectionFactory = $collectionFactory;
        $this->typeSource = $typeSource;
        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * === SECTION: Init
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('smcstylusTabManagerGrid');
        $this->setDefaultSort('sort_order');
        $this->setDefaultDir('ASC');

        // No filter row, and with it no Search / Reset Filter buttons: a shop has a
        // handful of product tabs, they all fit on one page, and a filtered list
        // would make the drag and drop ordering below it meaningless.
        // Grid state is not kept in the session either, so an old saved filter
        // cannot hide rows now that there is no control left to clear it.
        $this->setFilterVisibility(false);
        $this->setSaveParametersInSession(false);
        // Drag and drop renumbers the rows it can see: keep them on one page.
        $this->setDefaultLimit(200);
    }

    /**
     * This grid does not filter. Ignoring the values outright also neutralises a
     * filter left in the admin session by an earlier version of this screen,
     * which would otherwise keep hiding rows with no control left to clear it.
     *
     * @param mixed $data
     * @return $this
     */
    protected function _setFilterValues($data)
    {
        return $this;
    }

    /**
     * === SECTION: Collection
     */
    protected function _prepareCollection()
    {
        $collection = $this->collectionFactory->create();
        $collection->getSelect()->joinLeft(
            ['default_row' => $collection->getTable(TabResource::STORE_TABLE)],
            'default_row.tab_id = main_table.tab_id AND default_row.store_id = 0',
            ['default_title' => 'title']
        );
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    /**
     * === SECTION: Columns
     */
    protected function _prepareColumns()
    {
        $this->addColumn('tab_id', [
            'header' => __('ID'),
            'index' => 'tab_id',
            'width' => '50px',
        ]);
        $this->addColumn('identifier', [
            'header' => __('Identifier'),
            'index' => 'identifier',
        ]);
        $this->addColumn('default_title', [
            'header' => __('Default Title'),
            'index' => 'default_title',
            'filter_index' => 'default_row.title',
        ]);
        $this->addColumn('type', [
            'header' => __('Type'),
            'index' => 'type',
            'type' => 'options',
            'options' => $this->typeSource->toArray(),
        ]);
        $this->addColumn('sort_order', [
            'header' => __('Sort Order'),
            'index' => 'sort_order',
            'width' => '110px',
            'renderer' => \SMCstylus\TabManager\Block\Adminhtml\Tab\Grid\Renderer\Sort::class,
        ]);
        $this->addColumn('is_active', [
            'header' => __('Status'),
            'index' => 'is_active',
            'type' => 'options',
            'options' => [1 => __('Active'), 0 => __('Inactive')],
        ]);
        $this->addColumn('action', [
            'header' => __('Action'),
            'type' => 'action',
            'index' => 'tab_id',
            'sortable' => false,
            'filter' => false,
            'width' => '120px',
            'actions' => [
                [
                    'caption' => __('Edit'),
                    'url' => ['base' => '*/*/edit'],
                    'field' => 'tab_id',
                ],
            ],
        ]);
        return parent::_prepareColumns();
    }

    /**
     * === SECTION: Mass actions
     */
    protected function _prepareMassaction()
    {
        $this->setMassactionIdField('tab_id');
        $this->getMassactionBlock()->setFormFieldName('tab_ids');

        $this->getMassactionBlock()->addItem('delete', [
            'label' => __('Delete'),
            'url' => $this->getUrl('*/*/massDelete'),
            'confirm' => __('Delete the selected tabs?'),
        ]);
        $this->getMassactionBlock()->addItem('enable', [
            'label' => __('Enable'),
            'url' => $this->getUrl('*/*/massStatus', ['status' => 1]),
        ]);
        $this->getMassactionBlock()->addItem('disable', [
            'label' => __('Disable'),
            'url' => $this->getUrl('*/*/massStatus', ['status' => 0]),
        ]);

        return parent::_prepareMassaction();
    }

    /**
     * === SECTION: Row URL
     */
    public function getRowUrl($row)
    {
        return $this->getUrl('*/*/edit', ['tab_id' => $row->getId()]);
    }

    /**
     * Carry the row id in the class, the only row-level hook the classic
     * grid template exposes — the drag & drop JS reads it from there.
     *
     * @param \Magento\Framework\DataObject $item
     * @return string
     */
    public function getRowClass(\Magento\Framework\DataObject $item)
    {
        return 'smctm-row smctm-id-' . (int)$item->getId();
    }

}
