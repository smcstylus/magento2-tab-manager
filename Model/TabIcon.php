<?php
/**
 * SMCstylus_TabManager – Tab Icon.
 *
 * Turns a tab's stored icon value into markup and names the stylesheets a page needs for it. Values of MainCore's
 * isolated icon libraries print as they are; a legacy Font Awesome value ("fa fa-truck", "fa-truck") prints as the
 * scoped Font Awesome 4.7, so tabs saved earlier look the same on any theme; anything else (a theme's own icon
 * font) prints as before and the theme provides it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Model;

use Magento\Framework\Escaper;
use SMCstylus\MainCore\Model\IconFontProvider;

class TabIcon
{
    /**
     * @param IconFontProvider $icons
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly IconFontProvider $icons,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * Classes to print for a stored value, '' when nothing usable is left.
     *
     * Anything that is not a library or legacy Font Awesome value is cut down to what an icon font can legitimately
     * use, so a value typed in the admin can never inject markup into the tab title (which the theme prints
     * unescaped).
     *
     * @param string $value
     * @return string
     */
    public function iconClass(string $value): string
    {
        $value = trim((string)preg_replace('/\s+/', ' ', $value));
        if ($this->icons->libraryOf($value) !== null) {
            return $value;
        }
        $legacy = $this->icons->fromLegacy($value);
        if ($legacy !== null) {
            return $legacy;
        }
        return trim((string)preg_replace('/\s+/', ' ', (string)preg_replace('/[^A-Za-z0-9 _-]/', '', $value)));
    }

    /**
     * Icon markup to place before the tab label, or '' when unset.
     *
     * @param string $value
     * @return string
     */
    public function html(string $value): string
    {
        $class = $this->iconClass($value);
        if ($class === '') {
            return '';
        }
        return '<i class="' . $this->escaper->escapeHtml($class)
            . ' smctm-tab-icon" aria-hidden="true" style="margin-right:6px"></i>';
    }

    /**
     * Stylesheets (asset ids) the given stored values need, each once; none for theme fonts.
     *
     * @param string[] $values
     * @return string[]
     */
    public function cssAssets(array $values): array
    {
        return $this->icons->cssAssets(array_map(fn ($value) => $this->iconClass((string)$value), $values));
    }
}
