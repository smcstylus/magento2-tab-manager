<?php
/**
 * SMCstylus_TabManager – Form Enhancements Block.
 *
 * Thin subclass of the shared SMCstylus_MainCore form widgets
 * block: supplies the product attribute list for the "Insert
 * attribute" dropdown and this module's directive template. The
 * icon picker, icon browser and collapsible fieldsets come from
 * the parent unmodified.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Block\Adminhtml\Tab\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Framework\Serialize\Serializer\Json;
use SMCstylus\MainCore\Block\Adminhtml\FormWidgets;
use SMCstylus\MainCore\Model\IconFontProvider;
use SMCstylus\TabManager\Model\Config\Source\ProductAttributes;

class FormEnhancements extends FormWidgets
{
    /**
     * Directive inserted into the editor; %code% is replaced client-side.
     */
    private const DIRECTIVE = '{{block class="SMCstylus\TabManager\Block\ProductAttribute" code="%code%"}}';

    /**
     * @var ProductAttributes
     */
    private ProductAttributes $attributeSource;

    /**
     * @var IconFontProvider
     */
    private IconFontProvider $icons;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        Json $json,
        IconFontProvider $iconProvider,
        ProductAttributes $attributeSource,
        array $data = []
    ) {
        parent::__construct($context, $json, $iconProvider, $data);
        $this->icons = $iconProvider;
        $this->attributeSource = $attributeSource;
    }

    /**
     * The icon browser offers MainCore's bundled libraries (Font Awesome 4.7 / 6, Bootstrap Icons, Remix), then the
     * theme's own icon fonts. The theme's Font Awesome and Remix lists are left out: the bundled ones replace them
     * (a theme "fa fa-x" value still renders, as the scoped Font Awesome 4.7).
     *
     * @inheritDoc
     */
    public function getJsConfigJson(): string
    {
        $config = json_decode(parent::getJsConfigJson(), true);
        $theme = array_filter(
            $this->icons->getFontLibraries(),
            static fn (array $lib) => !in_array($lib['label'], ['Remix Icon', 'Font Awesome'], true)
        );
        $config['fontLibraries'] = array_merge($this->icons->getLibraries(), array_values($theme));
        return (string)json_encode($config);
    }

    /**
     * @inheritDoc
     */
    protected function getInserterItems(): array
    {
        return $this->attributeSource->toOptionArray();
    }

    /**
     * @inheritDoc
     */
    protected function getInserterDirective(): string
    {
        return self::DIRECTIVE;
    }
}
