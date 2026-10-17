<?php
declare(strict_types=1);

/**
 * ============================================================
 *  SMCstylus_TabManager – Save Tab Controller
 * ============================================================
 *
 * Validates and persists a managed tab plus its per-store
 * title/content rows ('store_data' from the form fieldsets).
 *
 * Validation:
 *  • identifier: required, [a-z0-9_-], unique (DB constraint)
 *  • type text/cms_block: default-scope title required
 *  • type theme: theme_child required
 *  • type cms_block: cms_block identifier required
 *
 * @package   SMCstylus_TabManager
 * @category  Controller
 * @version   1.0.0
 * @license   MIT
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com>
 * @author    SMCstylus Dev Team <https://www.smcstylus.com/>
 */

namespace SMCstylus\TabManager\Controller\Adminhtml\Tab;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;
use SMCstylus\TabManager\Model\Tab;
use SMCstylus\TabManager\Model\TabFactory;

class Save extends Action implements HttpPostActionInterface
{
    /**
     * Column sizes (etc/db_schema.xml). MySQL runs here without strict
     * mode and would cut longer values silently; a cut condition group is
     * invalid JSON and would show the tab everywhere.
     */
    private const MAX_IDENTIFIER = 120;
    private const MAX_TITLE = 255;
    private const MAX_TEXT = 65000;
    private const MAX_RULES = 50;
    private const MAX_RULE_VALUES = 500;

    public const ADMIN_RESOURCE = 'SMCstylus_TabManager::tabs';

    /**
     * @var TabFactory
     */
    private TabFactory $tabFactory;

    /**
     * @var \Monolog\Logger
     */
    private \Monolog\Logger $logger;

    /**
     * @var StoreManagerInterface
     */
    private StoreManagerInterface $storeManager;

    /**
     * === SECTION: Constructor
     */
    public function __construct(
        Context $context,
        TabFactory $tabFactory,
        LoggerManager $loggerManager,
        StoreManagerInterface $storeManager
    ) {
        parent::__construct($context);
        $this->tabFactory = $tabFactory;
        $this->logger = $loggerManager->getForModule('SMCstylus_TabManager');
        $this->storeManager = $storeManager;
    }

    /**
     * === SECTION: Execute
     */
    public function execute()
    {
        $redirect = $this->resultRedirectFactory->create();
        $data = $this->getRequest()->getPostValue();
        if (!$data) {
            return $redirect->setPath('*/*/');
        }

        $tabId = (int)($data['tab_id'] ?? 0);
        try {
            $tab = $this->tabFactory->create();
            if ($tabId) {
                $tab->load($tabId);
                if (!$tab->getId()) {
                    throw new \Magento\Framework\Exception\LocalizedException(__('This tab no longer exists.'));
                }
            }

            // === SECTION: Validate
            $identifier = strtolower(trim((string)($data['identifier'] ?? '')));
            if (!preg_match('/^[a-z0-9_-]+$/', $identifier)) {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Identifier is required and may only contain a-z, 0-9, "_" and "-".')
                );
            }
            if (strlen($identifier) > self::MAX_IDENTIFIER) {
                throw new LocalizedException(__('The identifier may be at most %1 characters long.', self::MAX_IDENTIFIER));
            }
            $type = (string)($data['type'] ?? Tab::TYPE_TEXT);
            if (!in_array($type, [Tab::TYPE_TEXT, Tab::TYPE_CMS_BLOCK, Tab::TYPE_THEME], true)) {
                throw new LocalizedException(__('Choose a valid tab type.'));
            }
            $storeData = $this->storeData($data['store_data'] ?? null);
            $defaultTitle = trim((string)($storeData[0]['title'] ?? ''));
            foreach (['custom_css' => __('Custom CSS'), 'custom_js' => __('Custom JavaScript')] as $field => $label) {
                if (strlen((string)($data[$field] ?? '')) > self::MAX_TEXT) {
                    throw new LocalizedException(__('%1 may be at most %2 characters long.', $label, self::MAX_TEXT));
                }
            }
            if ($type === Tab::TYPE_THEME && trim((string)($data['theme_child'] ?? '')) === '') {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Select which theme tab this entry manages.')
                );
            }
            if ($type === Tab::TYPE_CMS_BLOCK && trim((string)($data['cms_block'] ?? '')) === '') {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('Select the CMS block to render.')
                );
            }
            if ($type !== Tab::TYPE_THEME && $defaultTitle === '') {
                throw new \Magento\Framework\Exception\LocalizedException(
                    __('The default-scope title is required (it is the fallback for every store view).')
                );
            }

            // === SECTION: Persist
            $tab->addData([
                'identifier' => $identifier,
                'type' => $type,
                'theme_child' => trim((string)($data['theme_child'] ?? '')),
                'cms_block' => trim((string)($data['cms_block'] ?? '')),
                'sort_order' => (int)($data['sort_order'] ?? 10),
                'is_active' => (int)(bool)($data['is_active'] ?? 1),
                'icon_class' => (string)($data['icon_class'] ?? ''),
                'custom_css' => (string)($data['custom_css'] ?? ''),
                'custom_js' => (string)($data['custom_js'] ?? ''),
                'display_conditions' => $this->normalizeConditions((string)($data['display_conditions'] ?? '')),
            ]);
            $tab->setData('store_data', $storeData);
            $tab->save();

            $this->messageManager->addSuccessMessage(__('Tab "%1" has been saved.', $identifier));
            $this->logger->info('Tab saved', [
                'module' => 'SMCstylus_TabManager',
                'tab_id' => (int)$tab->getId(),
                'identifier' => $identifier,
            ]);

            if ($this->getRequest()->getParam('back')) {
                return $redirect->setPath('*/*/edit', ['tab_id' => $tab->getId()]);
            }
            return $redirect->setPath('*/*/');
        } catch (AlreadyExistsException $e) {
            $this->messageManager->addErrorMessage(__('Another tab already uses the identifier "%1".', $identifier ?? ''));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage(__('Could not save the tab. The error was written to the module log.'));
            $this->logger->error('Tab save failed', [
                'module' => 'SMCstylus_TabManager',
                'error' => $e->getMessage(),
            ]);
        }
        // Keep what was typed: the edit page fills the form from it once.
        $this->_getSession()->setFormData($data);
        return $tabId
            ? $redirect->setPath('*/*/edit', ['tab_id' => $tabId])
            : $redirect->setPath('*/*/new');
    }

    /**
     * Per-store titles and contents, kept only for the default scope (0)
     * and the store views that exist, with lengths checked.
     *
     * @param mixed $posted
     * @return array<int,array{title:string,content:string}>
     * @throws LocalizedException
     */
    private function storeData($posted): array
    {
        if (!is_array($posted)) {
            return [];
        }
        $allowed = array_map('intval', array_keys($this->storeManager->getStores()));
        $allowed[] = 0;

        $clean = [];
        foreach ($posted as $storeId => $row) {
            if (!is_numeric($storeId) || !in_array((int)$storeId, $allowed, true) || !is_array($row)) {
                continue;
            }
            $title = (string)($row['title'] ?? '');
            $content = (string)($row['content'] ?? '');
            if (mb_strlen($title) > self::MAX_TITLE) {
                throw new LocalizedException(__('A tab title may be at most %1 characters long.', self::MAX_TITLE));
            }
            if (strlen($content) > self::MAX_TEXT) {
                throw new LocalizedException(__('Tab content may be at most %1 characters long.', self::MAX_TEXT));
            }
            $clean[(int)$storeId] = ['title' => $title, 'content' => $content];
        }

        return $clean;
    }

    /**
     * Re-encode the posted condition group after whitelisting fields and
     * operators, so only a well-formed rule group can reach the database —
     * never an arbitrary blob. Empty / invalid input stores '' (= show
     * everywhere), matching the evaluator's default.
     */
    private function normalizeConditions(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['rules']) || !is_array($decoded['rules'])) {
            return '';
        }

        $fields = ['category', 'attribute', 'product_type', 'sku', 'entity_id', 'customer_group'];
        $operators = ['equals', 'not_equals', 'includes', 'not_includes', 'contains', 'exists', 'not_exists'];

        $rules = [];
        foreach ($decoded['rules'] as $rule) {
            if (!is_array($rule)) {
                continue;
            }
            $field = (string)($rule['field'] ?? '');
            $operator = (string)($rule['operator'] ?? '');
            if (!in_array($field, $fields, true) || !in_array($operator, $operators, true)) {
                continue;
            }
            $clean = ['field' => $field, 'operator' => $operator];
            if ($field === 'attribute') {
                $clean['attribute'] = (string)preg_replace('/[^a-z0-9_]/', '', strtolower((string)($rule['attribute'] ?? '')));
                if ($clean['attribute'] === '') {
                    continue; // An attribute rule without an attribute can never match.
                }
            }
            if ($operator !== 'exists' && $operator !== 'not_exists') {
                $value = $rule['value'] ?? '';
                $clean['value'] = is_array($value)
                    ? array_slice(array_values(array_filter(array_map('trim', array_map('strval', $value)), static fn ($v) => $v !== '')), 0, self::MAX_RULE_VALUES)
                    : trim((string)$value);
                if ($clean['value'] === '' || $clean['value'] === []) {
                    continue; // An empty value would hide the tab everywhere in "all" mode.
                }
            }
            $rules[] = $clean;
            if (count($rules) >= self::MAX_RULES) {
                break;
            }
        }
        if (!$rules) {
            return '';
        }

        return json_encode([
            'match' => ($decoded['match'] ?? 'all') === 'any' ? 'any' : 'all',
            'rules' => $rules,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
