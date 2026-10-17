<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Theme Tab Proxy
 * ============================================================
 *
 * Renders an existing theme/core tab block under a name this
 * module controls, so a kept theme tab can be placed anywhere in
 * the tab order.
 *
 * Why a proxy is needed: the product page renders its tabs in the
 * order blocks were added to the `detailed_info` group, not in
 * layout child order. Group membership is keyed by child id and
 * there is no API to drop or move an entry, so a tab that was
 * already in the group before this module ran (Reviews, for
 * example) stays wherever the theme put it — reordering the
 * layout children has no effect on it at all.
 *
 * Detaching the original child makes its stale group entry be
 * skipped, and this proxy is then appended to the group at the
 * position the administrator asked for. The original block object
 * is untouched and still renders itself, so reviews keep their
 * list, pagination and form.
 *
 * Data:
 *   • source_block — name of the block to render
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   2.3.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block;

use Magento\Framework\View\Element\AbstractBlock;

class ThemeTabProxy extends AbstractBlock
{
    /**
     * === SECTION: Render
     *
     * Rendered lazily, so the proxied block still builds its output at the
     * usual point in the page lifecycle.
     *
     * @return string
     */
    protected function _toHtml()
    {
        $name = trim((string)$this->getData('source_block'));
        if ($name === '') {
            return '';
        }

        $block = $this->getLayout()->getBlock($name);

        return $block ? (string)$block->toHtml() : '';
    }
}
