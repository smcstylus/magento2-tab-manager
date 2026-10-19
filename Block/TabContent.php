<?php
/**
 * SMCstylus_TabManager – Text Tab Content Block.
 *
 * Renders the stored HTML content of a "text" tab through the
 * CMS block template filter, so Magento directives — {{widget}},
 * {{block}}, {{store url}}, {{media}} — are processed. This is
 * the Magento equivalent of WP shortcode support.
 *
 * Expects data:
 *   • tab_content → raw HTML/directives string
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Block;

use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use Magento\Store\Model\StoreManagerInterface;

class TabContent extends AbstractBlock
{
    /**
     * @var FilterProvider
     */
    private FilterProvider $filterProvider;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        FilterProvider $filterProvider,
        StoreManagerInterface $storeManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->filterProvider = $filterProvider;
        $this->storeManager = $storeManager;
    }

    /**
     * === SECTION: Render
     *
     * @return string
     */
    protected function _toHtml()
    {
        $content = trim((string)$this->getData('tab_content'));
        if ($content === '') {
            return '';
        }
        $storeId = (int)$this->storeManager->getStore()->getId();
        return $this->filterProvider->getBlockFilter()
            ->setStoreId($storeId)
            ->filter($content);
    }
}
