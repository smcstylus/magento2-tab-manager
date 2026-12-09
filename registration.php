<?php
/**
 * SMCstylus_TabManager – Module Registration.
 *
 * Registers the module within Magento's component registrar.
 * Magento port of the WordPress "SMCstylus WOO Product Tab
 * Manager" plugin: manages product page tabs per store view.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'SMCstylus_TabManager',
    __DIR__
);
