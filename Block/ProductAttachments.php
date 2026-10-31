<?php
/**
 * SMCstylus_TabManager – Product Attachments Directive Block.
 *
 * Renders the product's downloadable files inside tab content, with a
 * heading that appears only when the product actually has files. The
 * files come from whichever attachments module the shop runs:
 *
 *   1. SMCstylus_ProductAttachments, when enabled: its own block, the
 *      title becomes its heading (it prints the heading only when there
 *      are files);
 *   2. else Amasty_ProductAttachment, when enabled: its block, with the
 *      title printed above it by this block;
 *   3. else nothing, silently.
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
 *   • tag   (optional) heading tag, default h3 (Amasty path only: the
 *     SMCstylus block prints its heading as h3)
 *
 * Renders '' when the product has no attachments, when no attachment
 * module is enabled, or outside a product page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Block;

use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use SMCstylus\MainCore\Logger\LoggerManager;

class ProductAttachments extends AbstractBlock
{
    private const SMC_MODULE = 'SMCstylus_ProductAttachments';
    private const SMC_BLOCK = 'SMCstylus\\ProductAttachments\\Block\\Product\\Attachments';
    private const AMASTY_MODULE = 'Amasty_ProductAttachment';
    private const AMASTY_BLOCK = 'Amasty\\ProductAttachment\\Block\\Product\\AttachmentsTab';
    private const AMASTY_TEMPLATE = 'Amasty_ProductAttachment::attachments.phtml';

    public function __construct(
        Context $context,
        private readonly LoggerManager $loggerManager,
        private readonly ModuleManager $moduleManager,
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
        $title = trim((string)$this->getData('title'));

        if ($this->isUsable(self::SMC_MODULE, self::SMC_BLOCK)) {
            // the SMCstylus block prints the heading itself, and only when it has files
            return $this->renderBlock(self::SMC_BLOCK, null, $title !== '' ? ['heading' => $title] : []);
        }
        if (!$this->isUsable(self::AMASTY_MODULE, self::AMASTY_BLOCK)) {
            return '';
        }

        $files = $this->renderBlock(self::AMASTY_BLOCK, self::AMASTY_TEMPLATE, []);
        if ($files === '' || $title === '') {
            return $files;
        }

        $tag = preg_replace('/[^a-z0-9]/', '', strtolower((string)($this->getData('tag') ?: 'h3')));
        $tag = $tag !== '' ? $tag : 'h3';

        return '<' . $tag . '>' . $this->escapeHtml($title) . '</' . $tag . '>' . $files;
    }

    /**
     * Whether an attachments module is enabled and its block class exists.
     */
    private function isUsable(string $module, string $class): bool
    {
        return $this->moduleManager->isEnabled($module) && class_exists($class);
    }

    /**
     * Ask the attachment module's block for this product's files.
     *
     * Wrapped because the module is a separate dependency: if it fails, the
     * tab should lose this section rather than take the product page down
     * with it.
     *
     * @param array<string,mixed> $data
     */
    private function renderBlock(string $class, ?string $template, array $data): string
    {
        try {
            $block = $this->getLayout()->createBlock($class, '', ['data' => $data]);
            if ($template !== null) {
                $block->setTemplate($template);
            }

            return trim((string)$block->toHtml());
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_TabManager')
                ->error('Attachments section left out', ['error' => $e->getMessage()]);
            return '';
        }
    }
}
