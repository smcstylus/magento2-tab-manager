<?php
/**
 * ============================================================
 *  SMCstylus_TabManager – Module Registration
 * ============================================================
 *
 * Registers the module within Magento's component registrar.
 * Magento port of the WordPress "SMCstylus WOO Product Tab
 * Manager" plugin: manages product page tabs per store view.
 *
 * @package   SMCstylus_TabManager
 * @category  Registration
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'SMCstylus_TabManager',
    __DIR__
);
