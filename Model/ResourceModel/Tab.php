<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Resource Model
 * ============================================================
 *
 * Persists the main tab row and its per-store rows (title and
 * content). Store rows are loaded into / saved from the model
 * data key 'store_data' = [store_id => [title, content]].
 *
 * Rules:
 *  • store_id 0 row is always kept (default scope).
 *  • A store row (store_id > 0) with empty title AND content is
 *    deleted → that store falls back to the default scope.
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model\ResourceModel;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Tab extends AbstractDb
{
    public const MAIN_TABLE = 'smcstylus_tabmanager_tab';
    public const STORE_TABLE = 'smcstylus_tabmanager_tab_store';

    /**
     * === SECTION: Init
     */
    protected function _construct()
    {
        $this->_init(self::MAIN_TABLE, 'tab_id');
    }

    /**
     * === SECTION: Load store rows into 'store_data'
     */
    protected function _afterLoad(AbstractModel $object)
    {
        if ($object->getId()) {
            $connection = $this->getConnection();
            $select = $connection->select()
                ->from($this->getTable(self::STORE_TABLE), ['store_id', 'title', 'content'])
                ->where('tab_id = ?', (int)$object->getId());
            $storeData = [];
            foreach ($connection->fetchAll($select) as $row) {
                $storeData[(int)$row['store_id']] = [
                    'title' => (string)$row['title'],
                    'content' => (string)$row['content'],
                ];
            }
            $object->setData('store_data', $storeData);
        }
        return parent::_afterLoad($object);
    }

    /**
     * === SECTION: Persist 'store_data' rows
     */
    protected function _afterSave(AbstractModel $object)
    {
        $storeData = $object->getData('store_data');
        if (is_array($storeData)) {
            $connection = $this->getConnection();
            $table = $this->getTable(self::STORE_TABLE);
            foreach ($storeData as $storeId => $row) {
                $storeId = (int)$storeId;
                $title = trim((string)($row['title'] ?? ''));
                $content = trim((string)($row['content'] ?? ''));
                if ($storeId > 0 && $title === '' && $content === '') {
                    // Empty override → fall back to default scope.
                    $connection->delete($table, [
                        'tab_id = ?' => (int)$object->getId(),
                        'store_id = ?' => $storeId,
                    ]);
                    continue;
                }
                $connection->insertOnDuplicate(
                    $table,
                    [
                        'tab_id' => (int)$object->getId(),
                        'store_id' => $storeId,
                        'title' => $title,
                        'content' => $content,
                    ],
                    ['title', 'content']
                );
            }
        }
        return parent::_afterSave($object);
    }
}
