<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Tab Model
 * ============================================================
 *
 * Represents one managed product tab. Global settings live on
 * the main table; per-store title/content live in the store
 * table and are exposed via the 'store_data' data key:
 *   [ store_id => ['title' => ..., 'content' => ...], ... ]
 * Store 0 is the default/fallback scope (same role English
 * played in the WP plugin).
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model;

use Magento\Framework\Model\AbstractModel;

class Tab extends AbstractModel
{
    public const TYPE_TEXT = 'text';
    public const TYPE_CMS_BLOCK = 'cms_block';
    public const TYPE_THEME = 'theme';

    /**
     * === SECTION: Init
     */
    protected function _construct()
    {
        $this->_init(\SMCstylus\TabManager\Model\ResourceModel\Tab::class);
    }

    /**
     * Icon markup to place before the tab label, or '' when unset.
     *
     * The class is filtered down to what an icon library can legitimately
     * use, so a value typed in the admin can never inject markup into the
     * tab title (which the theme prints unescaped).
     */
    public function getIconHtml(): string
    {
        $class = (string)preg_replace('/[^A-Za-z0-9 _-]/', '', (string)$this->getData('icon_class'));
        $class = trim((string)preg_replace('/\s+/', ' ', $class));
        if ($class === '') {
            return '';
        }
        return '<i class="' . $class . ' smctm-tab-icon" aria-hidden="true" style="margin-right:6px"></i>';
    }

    /**
     * Resolve title for a store view with fallback to store 0.
     */
    public function getStoreTitle(int $storeId): string
    {
        $data = (array)$this->getData('store_data');
        $title = trim((string)($data[$storeId]['title'] ?? ''));
        if ($title === '') {
            $title = trim((string)($data[0]['title'] ?? ''));
        }
        return $title;
    }

    /**
     * Resolve content for a store view with fallback to store 0.
     */
    public function getStoreContent(int $storeId): string
    {
        $data = (array)$this->getData('store_data');
        $content = trim((string)($data[$storeId]['content'] ?? ''));
        if ($content === '') {
            $content = trim((string)($data[0]['content'] ?? ''));
        }
        return $content;
    }

    /**
     * Decoded display-condition group, or an empty group ("show everywhere").
     *
     * @return array{match:string,rules:array<int,array<string,mixed>>}
     */
    public function getDisplayConditions(): array
    {
        $raw = trim((string)$this->getData('display_conditions'));
        if ($raw === '') {
            return ['match' => 'all', 'rules' => []];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['match' => 'all', 'rules' => []];
        }
        return [
            'match' => ($decoded['match'] ?? 'all') === 'any' ? 'any' : 'all',
            'rules' => isset($decoded['rules']) && is_array($decoded['rules']) ? $decoded['rules'] : [],
        ];
    }
}
