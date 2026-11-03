<?php
/**
 * SMCstylus_TabManager – Product Tabs Layout Observer.
 *
 * Runs on layout_generate_blocks_after for the product page.
 * Applies the exclusive-mode contract (see Model\TabProvider):
 *
 *  1. No active managed tab → do nothing (theme untouched).
 *  2. Otherwise:
 *     • theme/core tabs NOT selected in Tab Manager are removed
 *       from the layout (hidden, never deleted from code);
 *     • type=theme rows keep the theme tab, optionally renamed
 *       per store;
 *     • type=text rows inject a TabContent block (directives
 *       processed = shortcode support);
 *     • type=cms_block rows inject Magento's BlockByIdentifier
 *       (store-specific CMS block resolved natively);
 *     • everything is reordered by sort_order.
 *
 * All work is wrapped in try/catch — a Tab Manager problem must
 * never break the product page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-tab-manager
 */

declare(strict_types=1);

namespace SMCstylus\TabManager\Observer;

use Magento\Cms\Block\BlockByIdentifier;
use Magento\Framework\Event\Observer;
use Magento\Framework\Escaper;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\TabManager\Block\TabContent;
use SMCstylus\TabManager\Model\Tab;
use SMCstylus\TabManager\Model\TabIcon;
use SMCstylus\TabManager\Model\TabProvider;

class AddProductTabs implements ObserverInterface
{
    private const DETAILS_BLOCK = 'product.info.details';
    private const GROUP = 'detailed_info';

    /**
     * @var TabProvider
     */
    private TabProvider $tabProvider;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * @var TabIcon
     */
    private TabIcon $tabIcon;

    /**
     * @var \Magento\Framework\View\Page\Config
     */
    private \Magento\Framework\View\Page\Config $pageConfig;

    /**
     * @var \Monolog\Logger
     */
    private \Monolog\Logger $logger;

    /**
     * @var Registry
     */
    private Registry $registry;

    /**
     * @var Escaper
     */
    private Escaper $escaper;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        TabProvider $tabProvider,
        StoreManagerInterface $storeManager,
        TabIcon $tabIcon,
        \Magento\Framework\View\Page\Config $pageConfig,
        LoggerManager $loggerManager,
        Registry $registry,
        Escaper $escaper
    ) {
        $this->tabProvider = $tabProvider;
        $this->storeManager = $storeManager;
        $this->tabIcon = $tabIcon;
        $this->pageConfig = $pageConfig;
        $this->logger = $loggerManager->getForModule('SMCstylus_TabManager');
        $this->registry = $registry;
        $this->escaper = $escaper;
    }

    /**
     * === SECTION: Execute
     */
    public function execute(Observer $observer)
    {
        try {
            /** @var \Magento\Framework\View\LayoutInterface $layout */
            $layout = $observer->getEvent()->getLayout();
            $detailsBlock = $layout->getBlock(self::DETAILS_BLOCK);
            if (!$detailsBlock) {
                return; // Not a product page.
            }

            $storeId = (int)$this->storeManager->getStore()->getId();
            if (!$this->tabProvider->isManaging($storeId)) {
                return; // Exclusive mode off until tabs are configured.
            }

            // Display conditions filter the store's tabs down to those that
            // apply to THIS product. A product that matches no managed tab is
            // left with the theme's own tabs (module stands down for it).
            $product = $this->registry->registry('current_product');
            $managedTabs = ($product instanceof \Magento\Catalog\Api\Data\ProductInterface)
                ? $this->tabProvider->getTabsForProduct($storeId, $product)
                : $this->tabProvider->getActiveTabs($storeId);
            if (!$managedTabs) {
                return; // No managed tab applies to this product → theme untouched.
            }

            // === SECTION: Map existing theme/core tabs (alias => name)
            $existingByAlias = [];
            foreach ($detailsBlock->getGroupChildNames(self::GROUP) as $childName) {
                $alias = (string)$layout->getElementAlias($childName) ?: $childName;
                $existingByAlias[$alias] = $childName;
            }

            $keptAliases = [];
            foreach ($managedTabs as $tab) {
                if ($tab->getData('type') === Tab::TYPE_THEME) {
                    $keptAliases[(string)$tab->getData('theme_child')] = true;
                }
            }

            // === SECTION: Hide every theme tab not selected in Tab Manager
            foreach ($existingByAlias as $alias => $childName) {
                if (!isset($keptAliases[$alias])) {
                    $layout->unsetElement($childName);
                }
            }

            // === SECTION: Inject / rename managed tabs, then order them
            //
            // Ordering is chained sibling-to-sibling rather than by numeric
            // offset: offsets shift as elements move, which left a kept theme
            // tab (already a child before any of this ran) stranded at the
            // front. Anchoring each tab after the previous one is stable
            // whatever the starting layout looked like.
            $previous = null;
            foreach ($managedTabs as $tab) {
                $childName = $this->prepareTab($layout, $tab, $existingByAlias, $storeId);
                if ($childName === null) {
                    continue;
                }
                if ($previous === null) {
                    $layout->reorderChild(self::DETAILS_BLOCK, $childName, 1);
                } else {
                    $layout->reorderChild(self::DETAILS_BLOCK, $childName, $previous, true);
                }
                $previous = $childName;
            }

            $this->addCustomAssets($layout, $managedTabs);
            $this->addIconStylesheets($managedTabs);
        } catch (\Throwable $e) {
            $this->logger->error('Product tab injection failed', [
                'module' => 'SMCstylus_TabManager',
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Collect the custom CSS/JS of the shown tabs and render it once.
     *
     * Attached to the first container that exists, so the snippet lands
     * on the page whatever the theme calls its regions.
     *
     * @param \Magento\Framework\View\LayoutInterface $layout
     * @param Tab[] $tabs
     */
    private function addCustomAssets($layout, array $tabs): void
    {
        $css = [];
        $js = [];

        // The theme reserves a 24px icon box before every tab label and
        // fills it per tab id. Managed tabs have ids the theme does not
        // know, so the box would sit empty and look like an indent:
        // fill it with the chosen artwork, or remove it entirely.
        foreach ($tabs as $tab) {
            $selector = $tab->getData('type') === Tab::TYPE_THEME
                ? '#tab-label-' . (string)$tab->getData('theme_child')
                : '#tab-label-smctab_' . $this->slug((string)$tab->getData('identifier'));
            $iconRule = $this->iconRule($tab, $selector);
            if ($iconRule !== '') {
                $css[] = $iconRule;
            }
        }

        foreach ($tabs as $tab) {
            $tabCss = trim((string)$tab->getData('custom_css'));
            $tabJs = trim((string)$tab->getData('custom_js'));
            if ($tabCss !== '') {
                $css[] = '/* tab: ' . $tab->getData('identifier') . ' */' . "\n" . $tabCss;
            }
            if ($tabJs !== '') {
                $js[] = '/* tab: ' . $tab->getData('identifier') . ' */' . "\n" . $tabJs;
            }
        }
        if (!$css && !$js) {
            return;
        }

        $name = 'smcstylus.tabmanager.assets';
        $layout->createBlock(
            \SMCstylus\TabManager\Block\Assets::class,
            $name,
            ['data' => ['tab_css' => implode("\n", $css), 'tab_js' => implode("\n", $js)]]
        );

        foreach (['head.additional', 'content', 'before.body.end'] as $container) {
            if ($layout->getBlock($container) || $layout->isContainer($container)) {
                $layout->setChild($container, $name, 'smctm_assets');
                return;
            }
        }
    }

    /**
     * Load the stylesheets of MainCore's icon libraries (Font Awesome 4.7 / 6, Bootstrap Icons, Remix), but only
     * those a tab on this page actually uses: nothing for tabs that use the theme's own icon font. Page-level, so
     * full page cache and Varnish serve the same links with the page.
     *
     * @param Tab[] $tabs
     */
    private function addIconStylesheets(array $tabs): void
    {
        $values = array_map(fn (Tab $tab) => (string)$tab->getData('icon_class'), $tabs);
        foreach ($this->tabIcon->cssAssets($values) as $asset) {
            $this->pageConfig->addPageAsset($asset);
        }
    }

    /**
     * Drop the theme's reserved icon box on managed tabs.
     *
     * The theme keeps a 24px slot before every label and fills it per tab
     * id with its own artwork. A managed tab has an id the theme knows
     * nothing about, so the slot would sit empty and read as an indent.
     * Icons are rendered as an <i> inside the label instead, so the slot
     * is always removed and the label starts flush left.
     */
    private function iconRule(Tab $tab, string $selector): string
    {
        return $selector . ' > a:before{display:none;}';
    }

    /**
     * Same slug the tab element id is built from.
     */
    private function slug(string $identifier): string
    {
        return (string)preg_replace('/[^a-z0-9_]/', '_', strtolower($identifier));
    }

    /**
     * Prepare one managed tab; returns its layout element name.
     *
     * @param \Magento\Framework\View\LayoutInterface $layout
     * @param Tab $tab
     * @param array<string,string> $existingByAlias
     */
    private function prepareTab($layout, Tab $tab, array $existingByAlias, int $storeId): ?string
    {
        // The theme prints tab titles unescaped (the icon is markup), so the
        // admin-typed title is escaped here: "A & B" or "<" stay text.
        $title = (string)$this->escaper->escapeHtml($tab->getStoreTitle($storeId));

        $icon = $this->tabIcon->html((string)$tab->getData('icon_class'));

        if ($tab->getData('type') === Tab::TYPE_THEME) {
            $alias = (string)$tab->getData('theme_child');
            $sourceName = $existingByAlias[$alias] ?? null;
            if ($sourceName === null) {
                return null; // Theme tab not present on this page.
            }

            $sourceBlock = $layout->getBlock($sourceName);
            // Keep the theme's own label when no rename was entered, so an
            // icon can be added without retyping every title.
            $label = $title !== ''
                ? $title
                : (string)$this->escaper->escapeHtml($sourceBlock ? (string)$sourceBlock->getData('title') : $alias);

            // Detach the original so its group entry is skipped, then render
            // it through a proxy this module can position freely.
            $layout->unsetChild(self::DETAILS_BLOCK, $alias);

            $proxyName = 'smcstylus.tabmanager.theme.' . $this->slug($alias);
            $proxy = $layout->createBlock(
                \SMCstylus\TabManager\Block\ThemeTabProxy::class,
                $proxyName,
                ['data' => ['source_block' => $sourceName]]
            );
            $proxy->setData('title', $icon . $label);
            // The theme tab keeps its own alias, so its element ids stay what Magento's scripts look for
            // (#tab-label-reviews: the review list only loads when that tab opens; #reviews links).
            $layout->setChild(self::DETAILS_BLOCK, $proxyName, $alias);
            $layout->addToParentGroup($proxyName, self::GROUP);

            return $proxyName;
        }

        $title = $icon . $title;

        $identifier = preg_replace('/[^a-z0-9_]/', '_', strtolower((string)$tab->getData('identifier')));
        $alias = 'smctab_' . $identifier;
        $childName = 'smcstylus.tabmanager.' . $identifier;

        if ($tab->getData('type') === Tab::TYPE_CMS_BLOCK) {
            $block = $layout->createBlock(
                BlockByIdentifier::class,
                $childName,
                ['data' => ['identifier' => (string)$tab->getData('cms_block'), 'title' => $title]]
            );
        } else {
            $block = $layout->createBlock(
                TabContent::class,
                $childName,
                ['data' => ['tab_content' => $tab->getStoreContent($storeId), 'title' => $title]]
            );
        }
        $block->setData('title', $title);
        $layout->setChild(self::DETAILS_BLOCK, $childName, $alias);
        $layout->addToParentGroup($childName, self::GROUP);

        return $childName;
    }
}
