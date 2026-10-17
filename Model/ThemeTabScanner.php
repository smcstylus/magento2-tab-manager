<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Theme Tab Scanner
 * ============================================================
 *
 * Detects the product page tabs the theme/core already define,
 * so the admin can pick them from a dropdown (type "theme").
 *
 * How: loads the merged frontend layout XML for the configured
 * frontend theme (handles: default + catalog_product_view) and
 * collects every <block group="detailed_info"> — alias, name
 * and declared title. This finds core tabs (description,
 * additional, reviews) and any tab added by third-party module
 * or theme layout.
 *
 * Falls back to the three core tabs if the merged layout cannot
 * be built (e.g. broken theme), so the admin form never breaks.
 *
 * @package   SMCstylus_TabManager
 * @category  Model
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Layout\ProcessorFactory;
use SMCstylus\MainCore\Logger\LoggerManager;

class ThemeTabScanner
{
    /**
     * ponytail: scans the default-scope frontend theme only; per-store theme
     * scanning can be added if a store ever runs a different theme.
     */
    private const THEME_ID_CONFIG_PATH = 'design/theme/theme_id';

    /**
     * @var ProcessorFactory
     */
    private ProcessorFactory $processorFactory;

    /**
     * @var ThemeProviderInterface
     */
    private ThemeProviderInterface $themeProvider;

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @var \Monolog\Logger
     */
    private \Monolog\Logger $logger;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        ProcessorFactory $processorFactory,
        ThemeProviderInterface $themeProvider,
        ScopeConfigInterface $scopeConfig,
        LoggerManager $loggerManager
    ) {
        $this->processorFactory = $processorFactory;
        $this->themeProvider = $themeProvider;
        $this->scopeConfig = $scopeConfig;
        $this->logger = $loggerManager->getForModule('SMCstylus_TabManager');
    }

    /**
     * === SECTION: Scan
     *
     * @return array<string,string> [alias => "Title (alias)"]
     */
    public function getThemeTabs(): array
    {
        try {
            $themeId = (string)$this->scopeConfig->getValue(self::THEME_ID_CONFIG_PATH);
            $theme = $this->themeProvider->getThemeById($themeId);
            if (!$theme || !$theme->getId()) {
                return $this->coreFallback();
            }
            /** @var \Magento\Framework\View\Model\Layout\Merge $processor */
            $processor = $this->processorFactory->create(['theme' => $theme]);
            $processor->addHandle('default');
            $processor->addHandle('catalog_product_view');
            $processor->load();
            $xml = $processor->asSimplexml();

            $tabs = [];
            foreach ($xml->xpath('//block[@group="detailed_info"]') as $block) {
                $name = (string)$block['name'];
                $alias = (string)$block['as'] ?: $name;
                if ($alias === '') {
                    continue;
                }
                $title = '';
                foreach ($block->xpath('arguments/argument[@name="title"]') as $argument) {
                    $title = trim((string)$argument);
                }
                $tabs[$alias] = ($title !== '' ? $title : $alias) . ' (' . $alias . ')';
            }
            return $tabs ?: $this->coreFallback();
        } catch (\Throwable $e) {
            $this->logger->warning('Theme tab scan failed, using core fallback', [
                'module' => 'SMCstylus_TabManager',
                'error' => $e->getMessage(),
            ]);
            return $this->coreFallback();
        }
    }

    /**
     * Core Magento product tabs that always exist.
     *
     * @return array<string,string>
     */
    private function coreFallback(): array
    {
        return [
            'description' => __('Details') . ' (description)',
            'additional' => __('More Information') . ' (additional)',
            'reviews' => __('Reviews') . ' (reviews)',
        ];
    }
}
