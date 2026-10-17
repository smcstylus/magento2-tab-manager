<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Collection
 * ============================================================
 *
 * Collection of managed product tabs. Includes a helper to
 * attach all per-store rows in a single query (frontend use),
 * mirroring get_frontend_tabs() from the WP plugin.
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model\ResourceModel\Tab;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use SMCstylus\TabManager\Model\ResourceModel\Tab as TabResource;
use SMCstylus\TabManager\Model\Tab;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'tab_id';

    /**
     * === SECTION: Init
     */
    protected function _construct()
    {
        $this->_init(Tab::class, TabResource::class);
    }

    /**
     * Attach per-store rows to every loaded item ('store_data').
     *
     * @return $this
     */
    public function attachStoreData()
    {
        $tabIds = array_map('intval', $this->getColumnValues('tab_id'));
        if (!$tabIds) {
            return $this;
        }
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(TabResource::STORE_TABLE), ['tab_id', 'store_id', 'title', 'content'])
            ->where('tab_id IN (?)', $tabIds);
        $storeData = [];
        foreach ($connection->fetchAll($select) as $row) {
            $storeData[(int)$row['tab_id']][(int)$row['store_id']] = [
                'title' => (string)$row['title'],
                'content' => (string)$row['content'],
            ];
        }
        foreach ($this->getItems() as $item) {
            $item->setData('store_data', $storeData[(int)$item->getId()] ?? []);
        }
        return $this;
    }
}
