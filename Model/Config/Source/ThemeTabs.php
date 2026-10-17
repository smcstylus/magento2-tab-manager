<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Theme Tabs Source
 * ============================================================
 *
 * Admin dropdown of the product tabs already defined by the
 * theme/core layout (detailed_info group), detected by the
 * ThemeTabScanner.
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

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
