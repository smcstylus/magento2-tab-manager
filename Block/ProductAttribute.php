<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Product Attribute Directive Block
 * ============================================================
 *
 * Prints ONE attribute of the product currently being viewed,
 * so per-product data can be written directly in the WYSIWYG /
 * a CMS block — without creating any template file in the theme.
 *
 * Magento has no built-in directive for "current product's
 * attribute" in CMS content; this block fills that gap using the
 * native {{block}} directive, so it works in TabManager tabs,
 * CMS blocks and CMS pages alike.
 *
 * Usage (inside any WYSIWYG / CMS block content):
 *
 *   {{block class="SMCstylus\TabManager\Block\ProductAttribute" code="ean_code"}}
 *   {{block class="SMCstylus\TabManager\Block\ProductAttribute" code="flat_thickness" suffix=" cm"}}
 *   {{block class="SMCstylus\TabManager\Block\ProductAttribute" code="reaction_to_fire" default="-"}}
 *
 * Parameters:
 *   • code    (required) attribute code; several comma-separated codes may
 *             be given and the first one with a value wins, so a single tab
 *             can serve product families that store the same fact under
 *             different attributes (flat_thickness vs corner_thickness)
 *   • default (optional) text rendered when the value is empty
 *   • prefix  (optional) text prepended to a non-empty value
 *   • suffix  (optional) text appended to a non-empty value
 *
 * Output follows the attribute's own configuration, through the
 * same helper the catalog templates use: attributes flagged
 * "HTML allowed on front" (description, short_description) are
 * printed as markup, everything else is escaped, plain textareas
 * get their line breaks kept. Returns '' outside a product page.
 *
 * @package   SMCstylus_TabManager
 * @category  Block
 * @version   1.1.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Block;

use Magento\Catalog\Helper\Output as OutputHelper;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;

class ProductAttribute extends AbstractBlock
{
    /**
     * @var Registry
     */
    private Registry $registry;

    /**
     * @var OutputHelper
     */
    private OutputHelper $outputHelper;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        Registry $registry,
        OutputHelper $outputHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->registry = $registry;
        $this->outputHelper = $outputHelper;
    }

    /**
     * === SECTION: Render
     *
     * @return string
     */
    protected function _toHtml()
    {
        $code = trim((string)$this->getData('code'));
        if ($code === '') {
            return '';
        }

        $product = $this->registry->registry('product');
        if (!$product) {
            return ''; // Not a product page.
        }

        // First code that yields a value wins.
        $value = '';
        $used = '';
        foreach (array_filter(array_map('trim', explode(',', $code))) as $candidate) {
            $value = $this->resolveValue($product, $candidate);
            if ($value !== '') {
                $used = $candidate;
                break;
            }
        }

        if ($value === '') {
            return $this->escapeHtml((string)$this->getData('default'));
        }

        // The helper decides escaping per attribute config: markup stays
        // markup for description/short_description, everything else is
        // escaped. Prefix/suffix are admin-authored decorations, escaped
        // separately so they can never smuggle markup in.
        $html = $this->outputHelper->productAttribute($product, $value, $used);

        return $this->escapeHtml((string)$this->getData('prefix'))
            . $html
            . $this->escapeHtml((string)$this->getData('suffix'));
    }

    /**
     * Resolve the human-readable value of an attribute.
     *
     * Select/multiselect attributes store option ids, so the option
     * label is resolved the same way the theme templates do.
     *
     * @param \Magento\Catalog\Model\Product $product
     */
    private function resolveValue($product, string $code): string
    {
        try {
            $attribute = $product->getResource()->getAttribute($code);
            if ($attribute && in_array($attribute->getFrontendInput(), ['select', 'multiselect', 'boolean'], true)) {
                $text = $product->getAttributeText($code);
                if (is_array($text)) {
                    $text = implode(', ', $text);
                }
                return trim((string)$text);
            }
        } catch (\Throwable $e) {
            // Fall through to the raw value below.
        }

        $raw = $product->getData($code);
        if (is_array($raw)) {
            $raw = implode(', ', $raw);
        }
        return trim((string)$raw);
    }
}
