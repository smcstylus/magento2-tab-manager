<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Product Attachments Directive Block
 * ============================================================
 *
 * Renders the product's downloadable files (Amasty Product
 * Attachment) inside tab content, with a heading that appears
 * only when the product actually has files.
 *
 * The theme's own data sheet template prints its
 * "Download product documentation…" heading unconditionally, so
 * products with no attachment show a heading followed by
 * nothing. Here the heading is tied to the output.
 *
 * Usage (inside any WYSIWYG / CMS block content):
 *
 *   {{block class="SMCstylus\TabManager\Block\ProductAttachments" title="Documentation"}}
 *
 * Parameters:
 *   • title (optional) heading printed above the file list
 *   • tag   (optional) heading tag, default h3
 *
 * Renders '' when the product has no attachments, when the
 * attachment module is unavailable, or outside a product page.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   2.1.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block;

use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use SMCstylus\MainCore\Logger\LoggerManager;

class ProductAttachments extends AbstractBlock
{
    private const ATTACHMENTS_BLOCK = \Amasty\ProductAttachment\Block\Product\AttachmentsTab::class;
    private const ATTACHMENTS_TEMPLATE = 'Amasty_ProductAttachment::attachments.phtml';

    public function __construct(
        Context $context,
        private readonly LoggerManager $loggerManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * === SECTION: Render
     *
     * @return string
     */
    protected function _toHtml()
    {
        $files = $this->renderAttachments();
        if ($files === '') {
            return '';
        }

        $title = trim((string)$this->getData('title'));
        if ($title === '') {
            return $files;
        }

        $tag = preg_replace('/[^a-z0-9]/', '', strtolower((string)($this->getData('tag') ?: 'h3')));
        $tag = $tag !== '' ? $tag : 'h3';

        return '<' . $tag . '>' . $this->escapeHtml($title) . '</' . $tag . '>' . $files;
    }

    /**
     * Ask the attachment module for this product's files.
     *
     * Wrapped because the module is a third-party dependency: if it is
     * disabled or removed, the tab should lose this section rather than
     * take the product page down with it.
     */
    private function renderAttachments(): string
    {
        try {
            if (!class_exists(self::ATTACHMENTS_BLOCK)) {
                return '';
            }
            $block = $this->getLayout()->createBlock(self::ATTACHMENTS_BLOCK);
            $block->setTemplate(self::ATTACHMENTS_TEMPLATE);

            return trim((string)$block->toHtml());
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_TabManager')
                ->error('Attachments section left out', ['error' => $e->getMessage()]);
            return '';
        }
    }
}
