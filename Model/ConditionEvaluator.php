<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Display Condition Evaluator
 * ============================================================
 *
 * Decides whether a managed tab may show on a given product,
 * from a normalized rule group (Magento port of the WP plugin's
 * conditions engine):
 *
 *   {"match":"all|any","rules":[
 *      {"field":"category","operator":"includes","value":["9","15"]},
 *      {"field":"attribute","attribute":"material","operator":"equals","value":"piatra"},
 *      {"field":"product_type","operator":"not_equals","value":"grouped"},
 *      {"field":"sku","operator":"contains","value":"ADX"}
 *   ]}
 *
 * No rules → the tab shows on every product. Fields and operators
 * are whitelisted; no expression is ever executed from stored data.
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Http\Context as HttpContext;

class ConditionEvaluator
{
    public const FIELD_CATEGORY = 'category';
    public const FIELD_ATTRIBUTE = 'attribute';
    public const FIELD_PRODUCT_TYPE = 'product_type';
    public const FIELD_SKU = 'sku';
    public const FIELD_ENTITY_ID = 'entity_id';
    public const FIELD_CUSTOMER_GROUP = 'customer_group';

    private const FIELDS = [
        self::FIELD_CATEGORY,
        self::FIELD_ATTRIBUTE,
        self::FIELD_PRODUCT_TYPE,
        self::FIELD_SKU,
        self::FIELD_ENTITY_ID,
        self::FIELD_CUSTOMER_GROUP,
    ];

    /**
     * @var HttpContext
     */
    private HttpContext $httpContext;

    /**
     * The customer group is read from the HTTP context — the same source the
     * Full Page Cache varies on — so a group-based rule stays correct with FPC
     * (each group has its own cached page).
     */
    public function __construct(HttpContext $httpContext)
    {
        $this->httpContext = $httpContext;
    }

    private const OPERATORS = [
        'equals',
        'not_equals',
        'includes',
        'not_includes',
        'contains',
        'exists',
        'not_exists',
    ];

    /**
     * Whether the product satisfies the (already decoded) condition group.
     * An empty/invalid group means "no restriction" → true.
     *
     * @param array<string,mixed> $conditions
     */
    public function matches(array $conditions, ProductInterface $product): bool
    {
        $rules = isset($conditions['rules']) && is_array($conditions['rules'])
            ? $conditions['rules']
            : [];
        if (!$rules) {
            return true;
        }

        $any = (($conditions['match'] ?? 'all') === 'any');
        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                continue;
            }
            $result = $this->matchRule($rule, $product);
            if ($any && $result) {
                return true;
            }
            if (!$any && !$result) {
                return false;
            }
        }
        // all-mode reaching here = every rule passed; any-mode = none passed.
        return !$any;
    }

    /**
     * @param array<string,mixed> $rule
     */
    private function matchRule(array $rule, ProductInterface $product): bool
    {
        $field = (string)($rule['field'] ?? '');
        $operator = (string)($rule['operator'] ?? 'equals');
        $value = $rule['value'] ?? '';
        if (!in_array($field, self::FIELDS, true) || !in_array($operator, self::OPERATORS, true)) {
            return false;
        }

        $actual = $this->actualValue($field, $rule, $product); // string or string[]

        // List membership operators.
        if (in_array($operator, ['includes', 'not_includes'], true)) {
            $wanted = array_map([$this, 'norm'], $this->listValue($value));
            $have = array_map([$this, 'norm'], is_array($actual) ? $actual : [$actual]);
            $hit = (bool)array_intersect($wanted, $have);
            return $operator === 'not_includes' ? !$hit : $hit;
        }

        if ($operator === 'exists' || $operator === 'not_exists') {
            $present = is_array($actual) ? !empty($actual) : trim((string)$actual) !== '';
            return $operator === 'not_exists' ? !$present : $present;
        }

        // A value stored as a list (the builder's multi-selects) compares item
        // by item; a plain value is one item. Never cast an array to string.
        $expected = array_map([$this, 'norm'], is_array($value) ? $value : [$value]);
        $have = array_map([$this, 'norm'], is_array($actual) ? $actual : [$actual]);

        if ($operator === 'contains') {
            foreach ($expected as $needle) {
                foreach ($have as $item) {
                    if ($needle !== '' && strpos($item, $needle) !== false) {
                        return true;
                    }
                }
            }
            return false;
        }

        // equals / not_equals — any expected value equal to any actual value.
        $hit = (bool)array_intersect($expected, $have);
        return $operator === 'not_equals' ? !$hit : $hit;
    }

    /**
     * Resolve the product-side value for a field: a scalar or a list.
     *
     * @param array<string,mixed> $rule
     * @return string|string[]
     */
    private function actualValue(string $field, array $rule, ProductInterface $product)
    {
        switch ($field) {
            case self::FIELD_CATEGORY:
                return array_map('strval', (array)$product->getCategoryIds());
            case self::FIELD_PRODUCT_TYPE:
                return (string)$product->getTypeId();
            case self::FIELD_SKU:
                return (string)$product->getSku();
            case self::FIELD_ENTITY_ID:
                return (string)$product->getId();
            case self::FIELD_CUSTOMER_GROUP:
                return (string)(int)$this->httpContext->getValue(CustomerContext::CONTEXT_GROUP);
            case self::FIELD_ATTRIBUTE:
                return $this->attributeValues((string)($rule['attribute'] ?? ''), $product);
            default:
                return '';
        }
    }

    /**
     * A product attribute compared both by raw stored value(s) and, for
     * select/multiselect attributes, by option label — so an admin can match
     * on the human value ("Piatra") or the option id, whichever they typed.
     *
     * @return string[]
     */
    private function attributeValues(string $code, ProductInterface $product): array
    {
        if ($code === '') {
            return [];
        }
        $raw = $product->getData($code);
        $values = [];
        foreach (is_array($raw) ? $raw : explode(',', (string)$raw) as $part) {
            $part = trim((string)$part);
            if ($part !== '') {
                $values[] = $part;
            }
        }
        // Option label(s), when the product carries a resolvable attribute.
        if (method_exists($product, 'getResource')) {
            try {
                $attr = $product->getResource()->getAttribute($code);
                if ($attr && in_array($attr->getFrontendInput(), ['select', 'multiselect'], true)) {
                    $text = $attr->getFrontend()->getValue($product);
                    foreach (is_array($text) ? $text : [$text] as $label) {
                        $label = trim((string)$label);
                        if ($label !== '') {
                            $values[] = $label;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fall back to raw values only.
            }
        }
        return array_values(array_unique($values));
    }

    /**
     * Split a comma/newline list or pass an array through, trimmed & non-empty.
     *
     * @param mixed $value
     * @return string[]
     */
    private function listValue($value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,\n]+/', (string)$value);
        $out = [];
        foreach ((array)$items as $item) {
            $item = trim((string)$item);
            if ($item !== '') {
                $out[] = $item;
            }
        }
        return $out;
    }

    /**
     * @param mixed $value
     */
    private function norm($value): string
    {
        return is_scalar($value) ? strtolower(trim((string)$value)) : '';
    }
}
