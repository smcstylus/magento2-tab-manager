<?php
/**
 * SMCstylus_TabManager – Theme Tabs Source.
 *
 * Admin dropdown of the product tabs already defined by the
 * theme/core layout (detailed_info group), detected by the
 * ThemeTabScanner.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use SMCstylus\TabManager\Model\ThemeTabScanner;

class ThemeTabs implements OptionSourceInterface
{
    /**
     * @var ThemeTabScanner
     */
    private ThemeTabScanner $scanner;

    /**
     * === SECTION: Constructor
     */
    public function __construct(ThemeTabScanner $scanner)
    {
        $this->scanner = $scanner;
    }

    /**
     * @return array<int,array{value:string,label:string}>
     */
    public function toOptionArray()
    {
        $options = [['value' => '', 'label' => (string)__('-- Select theme tab --')]];
        foreach ($this->scanner->getThemeTabs() as $alias => $label) {
            $options[] = ['value' => $alias, 'label' => $label];
        }
        return $options;
    }
}
