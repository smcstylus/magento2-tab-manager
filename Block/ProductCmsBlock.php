<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Conditional CMS Block Directive
 * ============================================================
 *
 * Renders the first CMS block whose conditions match the product
 * being viewed, so a tab can show different content per product
 * family without a theme template holding the if/else chain.
 *
 * Usage (inside any WYSIWYG / CMS block content):
 *
 *   {{block class="SMCstylus\TabManager\Block\ProductCmsBlock" rules="
 *       easyfix -> video_easyfix;
 *       interior_icon & exterior_icon & easyblock -> video_easyblock_interior_exterior;
 *       interior_icon & !exterior_icon & grout_icon -> video_interior_only_with_grout
 *   "}}
 *
 * Rule syntax — rules are separated by ";", the first match wins:
 *
 *   <condition> [& <condition>…] -> <cms block identifier>
 *
 * A condition is an attribute code, optionally negated with "!".
 * An attribute counts as true when it has a value other than
 * empty, "0" or "No".
 *
 * Parameters:
 *   • rules   (required) the rule list
 *   • default (optional) identifier used when no rule matches
 *
 * The CMS block is resolved by identifier, so every store view
 * gets its own version. Renders '' when nothing matches, when the
 * chosen block is missing or disabled, or outside a product page.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   2.2.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block;

use Magento\Cms\Block\BlockByIdentifier;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;

class ProductCmsBlock extends AbstractBlock
{
    /**
     * @var Registry
     */
    private Registry $registry;

    /**
     * === SECTION: Constructor
     */
    public function __construct(Context $context, Registry $registry, array $data = [])
    {
        parent::__construct($context, $data);
        $this->registry = $registry;
    }

    /**
     * === SECTION: Render
     *
     * @return string
     */
    protected function _toHtml()
    {
        $product = $this->registry->registry('product');
        if (!$product) {
            return '';
        }

        $identifier = $this->matchIdentifier($product, (string)$this->getData('rules'))
            ?: trim((string)$this->getData('default'));

        return $identifier !== '' ? $this->renderCmsBlock($identifier) : '';
    }

    /**
     * First rule whose conditions all hold, or '' when none does.
     *
     * @param \Magento\Catalog\Model\Product $product
     */
    private function matchIdentifier($product, string $rules): string
    {
        foreach (explode(';', $rules) as $rule) {
            $parts = explode('->', $rule);
            if (count($parts) !== 2) {
                continue;
            }

            $identifier = trim($parts[1]);
            if ($identifier === '') {
                continue;
            }

            $matches = true;
            foreach (explode('&', $parts[0]) as $condition) {
                $condition = trim($condition);
                if ($condition === '') {
                    continue;
                }
                $negated = strpos($condition, '!') === 0;
                $code = trim(ltrim($condition, '!'));

                if ($this->isTrue($product, $code) === $negated) {
                    $matches = false;
                    break;
                }
            }

            if ($matches) {
                return $identifier;
            }
        }

        return '';
    }

    /**
     * @param \Magento\Catalog\Model\Product $product
     */
    private function isTrue($product, string $code): bool
    {
        $value = $product->getData($code);
        if (is_array($value)) {
            return $value !== [];
        }
        $value = trim((string)$value);

        return $value !== '' && $value !== '0' && strcasecmp($value, 'no') !== 0;
    }

    /**
     * Resolved by identifier so each store view gets its own version.
     */
    private function renderCmsBlock(string $identifier): string
    {
        try {
            return (string)$this->getLayout()
                ->createBlock(BlockByIdentifier::class, '', ['data' => ['identifier' => $identifier]])
                ->toHtml();
        } catch (\Throwable $e) {
            // A missing or disabled block drops the section, it never breaks the page.
            return '';
        }
    }
}
