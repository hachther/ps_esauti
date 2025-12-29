<?php
/**
 * eSauti for PrestaShop
 *
 * @author    eSauti Team
 * @copyright 2025 eSauti
 * @license   Proprietary
 * @version   1.0.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

// Autoload classes
require_once __DIR__ . '/vendor/autoload.php';

class Ps_Esauti extends Module
{
    const VERSION = '1.0.0';
    const CONFIG_PREFIX = 'PS_ESAUTI_';

    protected $config_form = false;

    /**
     * @var \PsEsauti\Service\Logger
     */
    protected $logger;

    /**
     * @var \PsEsauti\Service\EventBuilder
     */
    protected $eventBuilder;

    /**
     * @var \PsEsauti\Repository\QueueRepository
     */
    protected $queueRepository;

    public function __construct()
    {
        $this->name = 'ps_esauti';
        $this->tab = 'advertising_marketing';
        $this->version = self::VERSION;
        $this->author = 'eSauti Team';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7.6.0',
            'max' => _PS_VERSION_
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('eSauti Marketing Automation');
        $this->description = $this->l('Connect your PrestaShop store to eSauti for advanced marketing automation, customer lifecycle tracking, and abandoned cart recovery.');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall eSauti? All queued events and configuration will be lost.');

        // Initialize services
        $this->logger = new \PsEsauti\Service\Logger($this);
        $this->eventBuilder = new \PsEsauti\Service\EventBuilder($this);
        $this->queueRepository = new \PsEsauti\Repository\QueueRepository();
    }

    /**
     * Install module
     */
    public function install()
    {
        if (Shop::isFeatureActive()) {
            Shop::setContext(Shop::CONTEXT_ALL);
        }

        return parent::install() &&
            $this->installDb() &&
            $this->registerHooks() &&
            $this->installDefaultConfig() &&
            $this->installTab();
    }

    /**
     * Uninstall module
     */
    public function uninstall()
    {
        return parent::uninstall() &&
            $this->uninstallDb() &&
            $this->uninstallTab() &&
            $this->uninstallConfig();
    }

    /**
     * Install database tables
     */
    protected function installDb()
    {
        $sql_file = dirname(__FILE__) . '/sql/install.sql';
        if (!file_exists($sql_file)) {
            return false;
        }

        $sql = file_get_contents($sql_file);
        $sql = str_replace(['PREFIX_', 'ENGINE_TYPE'], [_DB_PREFIX_, _MYSQL_ENGINE_], $sql);
        $sql = preg_split("/;\s*[\r\n]+/", $sql);

        foreach ($sql as $query) {
            $query = trim($query);
            if (!empty($query)) {
                if (!Db::getInstance()->execute($query)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Uninstall database tables
     */
    protected function uninstallDb()
    {
        $sql = "DROP TABLE IF EXISTS 
            `" . _DB_PREFIX_ . "esauti_queue`,
            `" . _DB_PREFIX_ . "esauti_contact_link`,
            `" . _DB_PREFIX_ . "esauti_logs`";

        return Db::getInstance()->execute($sql);
    }

    /**
     * Register all hooks
     */
    protected function registerHooks()
    {
        $hooks = [
            // Order lifecycle
            'actionValidateOrder',
            'actionOrderStatusPostUpdate',
            'actionPaymentConfirmation',
            'actionOrderEdited',

            // Customer lifecycle
            'actionCustomerAccountAdd',
            'actionCustomerAccountUpdate',
            'actionAuthentication',
            'actionNewsletterRegistration',

            // Cart events
            'actionCartSave',
            'actionCartUpdate',
            'displayBeforeCarrier', // Checkout started detection

            // Product/browse events
            'actionProductCancel',
            'displayHeader', // For JS tracking
            'displayBackOfficeHeader',

            // Admin
            'displayAdminOrder',

            // Cron
            'actionCronJob'
        ];

        foreach ($hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Install default configuration
     */
    protected function installDefaultConfig()
    {
        $configs = [
            'ESAUTI_BASE_URL' => '',
            'ESAUTI_AUTH_MODE' => 'bearer',
            'ESAUTI_API_KEY' => '',
            'ESAUTI_ENABLED' => '0',
            'ESAUTI_ORDER_EVENTS' => '1',
            'ESAUTI_CUSTOMER_EVENTS' => '1',
            'ESAUTI_CART_EVENTS' => '1',
            'ESAUTI_BROWSE_EVENTS' => '1',
            'ESAUTI_INCLUDE_CATEGORIES' => '1',
            'ESAUTI_IP_HANDLING' => 'store', // never, hash, store
            'ESAUTI_REQUIRE_CONSENT_MARKETING' => '1',
            'ESAUTI_REQUIRE_CONSENT_ANALYTICS' => '1',
            'ESAUTI_DEFAULT_CONSENT' => '0',
            'ESAUTI_REALTIME_SEND' => '1', // real-time sending disabled by default
            'ESAUTI_RETRY_MAX' => '10',
            'ESAUTI_RETRY_BACKOFF' => 'exponential',
            'ESAUTI_BATCH_SIZE' => '20',
            'ESAUTI_MAX_AGE_DAYS' => '7',
            'ESAUTI_LOG_LEVEL' => 'error', // error, warning, info, debug
            'CRON_LAST_RUN' => '', // timestamp of last cron execution
        ];

        foreach ($configs as $key => $value) {
            if (!Configuration::updateValue(self::CONFIG_PREFIX . $key, $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Uninstall configuration
     */
    protected function uninstallConfig()
    {
        $configs = [
            'ESAUTI_BASE_URL',
            'ESAUTI_AUTH_MODE',
            'ESAUTI_API_KEY',
            'ESAUTI_ENABLED',
            'ESAUTI_ORDER_EVENTS',
            'ESAUTI_CUSTOMER_EVENTS',
            'ESAUTI_CART_EVENTS',
            'ESAUTI_BROWSE_EVENTS',
            'ESAUTI_INCLUDE_CATEGORIES',
            'ESAUTI_IP_HANDLING',
            'ESAUTI_REQUIRE_CONSENT_MARKETING',
            'ESAUTI_REQUIRE_CONSENT_ANALYTICS',
            'ESAUTI_DEFAULT_CONSENT',
            'ESAUTI_RETRY_MAX',
            'ESAUTI_RETRY_BACKOFF',
            'ESAUTI_BATCH_SIZE',
            'ESAUTI_MAX_AGE_DAYS',
            'ESAUTI_LOG_LEVEL',
            'CRON_TOKEN',
        ];

        foreach ($configs as $key) {
            Configuration::deleteByName(self::CONFIG_PREFIX . $key);
        }

        return true;
    }

    /**
     * Install admin tab
     */
    protected function installTab()
    {
        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminEsauti';
        $tab->name = [];
        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = 'eSauti';
        }
        // Place under Marketing menu
        $tab->id_parent = (int)Tab::getIdFromClassName('AdminParentMarketing');
        $tab->module = $this->name;

        return $tab->add();
    }

    /**
     * Uninstall admin tab
     */
    protected function uninstallTab()
    {
        $id_tab = (int)Tab::getIdFromClassName('AdminEsauti');
        if ($id_tab) {
            $tab = new Tab($id_tab);
            return $tab->delete();
        }
        return true;
    }

    /**
     * Get configuration value
     */
    public function getConfigValue($key, $default = null)
    {
        $value = Configuration::get(self::CONFIG_PREFIX . $key);
        return $value !== false ? $value : $default;
    }

    /**
     * Set configuration value
     */
    public function setConfigValue($key, $value)
    {
        return Configuration::updateValue(self::CONFIG_PREFIX . $key, $value);
    }

    /**
     * Check if module is enabled and configured
     */
    public function isConfigured()
    {
        return $this->getConfigValue('ESAUTI_ENABLED') == '1' &&
               !empty($this->getConfigValue('ESAUTI_BASE_URL')) &&
               !empty($this->getConfigValue('ESAUTI_API_KEY'));
    }

    /**
     * Load the configuration form
     */
    public function getContent()
    {
        $output = '';

        // Handle form submission
        if (Tools::isSubmit('submit' . $this->name)) {
            $output .= $this->postProcess();
        }

        // Handle test connection
        if (Tools::isSubmit('testConnection')) {
            $output .= $this->testConnection();
        }

        // Handle resend failed events
        if (Tools::isSubmit('resendFailed')) {
            $output .= $this->resendFailedEvents();
        }

        // Handle manual queue processing
        if (Tools::isSubmit('processQueue')) {
            $output .= $this->processQueueManually();
        }

        // Display cron status
        $output .= $this->displayCronStatus();

        // Display stats
        $output .= $this->displayStats();

        // Display form
        $output .= $this->renderForm();

        // Display queue table
        $output .= $this->renderQueueTable();

        return $output;
    }

    /**
     * Process form submission
     */
    protected function postProcess()
    {
        $form_values = [
            'ESAUTI_BASE_URL',
            'ESAUTI_AUTH_MODE',
            'ESAUTI_API_KEY',
            'ESAUTI_ENABLED',
            'ESAUTI_ORDER_EVENTS',
            'ESAUTI_CUSTOMER_EVENTS',
            'ESAUTI_CART_EVENTS',
            'ESAUTI_BROWSE_EVENTS',
            'ESAUTI_INCLUDE_CATEGORIES',
            'ESAUTI_IP_HANDLING',
            'ESAUTI_REQUIRE_CONSENT_MARKETING',
            'ESAUTI_REQUIRE_CONSENT_ANALYTICS',
            'ESAUTI_DEFAULT_CONSENT',
            'ESAUTI_REALTIME_SEND',
            'ESAUTI_RETRY_MAX',
            'ESAUTI_BATCH_SIZE',
            'ESAUTI_MAX_AGE_DAYS',
            'ESAUTI_LOG_LEVEL',
        ];

        foreach ($form_values as $key) {
            // Form field names include the prefix, so we need to use the full key
            $fullKey = self::CONFIG_PREFIX . $key;
            $value = Tools::getValue($fullKey);
            Configuration::updateValue($fullKey, $value);
        }

        return $this->displayConfirmation($this->l('Settings updated successfully.'));
    }

    /**
     * Test connection to eSauti
     */
    protected function testConnection()
    {
        try {
            $dispatcher = new \PsEsauti\Service\Dispatcher($this);
            $result = $dispatcher->testConnection();

            if ($result['success']) {
                return $this->displayConfirmation($this->l('Connection successful!'));
            } else {
                return $this->displayError($this->l('Connection failed: ') . $result['error']);
            }
        } catch (Exception $e) {
            return $this->displayError($this->l('Connection error: ') . $e->getMessage());
        }
    }

    /**
     * Resend failed events
     */
    protected function resendFailedEvents()
    {
        try {
            $count = $this->queueRepository->resetFailedEvents();
            return $this->displayConfirmation(sprintf($this->l('%d events marked for retry.'), $count));
        } catch (Exception $e) {
            return $this->displayError($this->l('Error: ') . $e->getMessage());
        }
    }

    /**
     * Process queue manually
     */
    protected function processQueueManually()
    {
        try {
            if (!$this->isConfigured()) {
                return $this->displayError($this->l('Module not configured. Please configure eSauti connection first.'));
            }

            $dispatcher = new \PsEsauti\Service\Dispatcher($this);
            $processed = $dispatcher->processQueue();

            if ($processed > 0) {
                return $this->displayConfirmation(sprintf($this->l('%d event(s) processed successfully.'), $processed));
            } else {
                return $this->displayWarning($this->l('No pending events to process.'));
            }
        } catch (Exception $e) {
            return $this->displayError($this->l('Error processing queue: ') . $e->getMessage());
        }
    }

    /**
     * Display cron status information
     */
    protected function displayCronStatus()
    {
        $cronToken = $this->getConfigValue('CRON_TOKEN');
        if (empty($cronToken)) {
            $cronToken = md5(uniqid(rand(), true));
            $this->setConfigValue('CRON_TOKEN', $cronToken);
        }

        $lastRun = $this->getConfigValue('CRON_LAST_RUN');
        $realtimeEnabled = (bool)$this->getConfigValue('ESAUTI_REALTIME_SEND');

        $cronUrl = $this->context->shop->getBaseURL(true) . 'modules/ps_esauti/cron.php?token=' . $cronToken;

        // Check if cron is working
        $cronStatus = 'unknown';
        $cronMessage = '';
        $timeSinceLastRun = null;

        if ($realtimeEnabled) {
            $cronStatus = 'not_needed';
            $cronMessage = $this->l('Real-time sending is enabled. Cron job is not required but can still be used for retrying failed events.');
        } elseif (empty($lastRun)) {
            $cronStatus = 'not_configured';
            $cronMessage = $this->l('Cron job has never run. Please set up the cron job to process events automatically.');
        } else {
            $lastRunTime = strtotime($lastRun);
            $timeSinceLastRun = time() - $lastRunTime;

            if ($timeSinceLastRun < 600) { // Less than 10 minutes
                $cronStatus = 'working';
                $cronMessage = sprintf($this->l('Cron job is working correctly. Last run: %s ago.'), $this->formatTimeAgo($timeSinceLastRun));
            } elseif ($timeSinceLastRun < 3600) { // Less than 1 hour
                $cronStatus = 'warning';
                $cronMessage = sprintf($this->l('Cron job may not be running frequently enough. Last run: %s ago.'), $this->formatTimeAgo($timeSinceLastRun));
            } else {
                $cronStatus = 'error';
                $cronMessage = sprintf($this->l('Cron job appears to have stopped. Last run: %s ago.'), $this->formatTimeAgo($timeSinceLastRun));
            }
        }

        $this->context->smarty->assign([
            'cron_status' => $cronStatus,
            'cron_message' => $cronMessage,
            'cron_url' => $cronUrl,
            'cron_token' => $cronToken,
            'last_run' => $lastRun,
            'realtime_enabled' => $realtimeEnabled,
            'module_dir' => $this->_path,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/cron_status.tpl');
    }

    /**
     * Format time ago in human-readable format
     */
    protected function formatTimeAgo($seconds)
    {
        if ($seconds < 60) {
            return sprintf($this->l('%d seconds'), $seconds);
        } elseif ($seconds < 3600) {
            $minutes = floor($seconds / 60);
            return sprintf($this->l('%d minutes'), $minutes);
        } elseif ($seconds < 86400) {
            $hours = floor($seconds / 3600);
            return sprintf($this->l('%d hours'), $hours);
        } else {
            $days = floor($seconds / 86400);
            return sprintf($this->l('%d days'), $days);
        }
    }

    /**
     * Display queue statistics
     */
    protected function displayStats()
    {
        $stats = $this->queueRepository->getStats();

        $this->context->smarty->assign([
            'stats' => $stats,
            'module_dir' => $this->_path,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/stats.tpl');
    }

    /**
     * Render configuration form
     */
    protected function renderForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submit' . $this->name;
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = [
            'fields_value' => $this->getConfigFieldsValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$this->getConfigForm()]);
    }

    /**
     * Get configuration form structure
     */
    protected function getConfigForm()
    {
        return [
            'form' => [
                'legend' => [
                    'title' => $this->l('eSauti Configuration'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    // Connection settings
                    [
                        'type' => 'html',
                        'name' => 'connection_header',
                        'html_content' => '<h4>' . $this->l('Connection Settings') . '</h4>',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('eSauti Base URL'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_BASE_URL',
                        'size' => 50,
                        'required' => true,
                        'desc' => $this->l('The base URL of your eSauti instance (e.g., https://esauti.example.com)'),
                    ],
//                    [
//                        'type' => 'select',
//                        'label' => $this->l('Authentication Mode'),
//                        'name' => self::CONFIG_PREFIX . 'ESAUTI_AUTH_MODE',
//                        'options' => [
//                            'query' => [
//                                ['id' => 'bearer', 'name' => $this->l('Bearer Token')],
//                                ['id' => 'oauth2', 'name' => $this->l('OAuth2 (Coming Soon)')],
//                            ],
//                            'id' => 'id',
//                            'name' => 'name',
//                        ],
//                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Bearer Token'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_API_KEY',
                        'size' => 50,
                        'required' => true,
                        'desc' => $this->l('Your eSauti integration token'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Integration'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_ENABLED',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Enabled')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->l('Disabled')],
                        ],
                    ],

                    // Data & Tracking
                    [
                        'type' => 'html',
                        'name' => 'tracking_header',
                        'html_content' => '<h4>' . $this->l('Data & Tracking') . '</h4>',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Order Events'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_ORDER_EVENTS',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'order_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'order_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Customer Events'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_CUSTOMER_EVENTS',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'customer_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'customer_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Cart Events'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_CART_EVENTS',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'cart_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'cart_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                        'desc' => $this->l('Track cart updates and abandoned carts'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable Browse Tracking'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_BROWSE_EVENTS',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'browse_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'browse_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                        'desc' => $this->l('Track product views, category views, searches'),
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Include Product Categories'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_INCLUDE_CATEGORIES',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'cat_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'cat_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('IP Address Handling'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_IP_HANDLING',
                        'options' => [
                            'query' => [
                                ['id' => 'never', 'name' => $this->l('Never Send')],
                                ['id' => 'hash', 'name' => $this->l('Hash')],
                                ['id' => 'store', 'name' => $this->l('Store Full IP')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],

                    // Consent & Compliance
                    [
                        'type' => 'html',
                        'name' => 'consent_header',
                        'html_content' => '<h4>' . $this->l('Consent & Compliance') . '</h4>',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Require Marketing Consent'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_REQUIRE_CONSENT_MARKETING',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'consent_m_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'consent_m_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Require Analytics Consent'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_REQUIRE_CONSENT_ANALYTICS',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'consent_a_on', 'value' => 1, 'label' => $this->l('Yes')],
                            ['id' => 'consent_a_off', 'value' => 0, 'label' => $this->l('No')],
                        ],
                    ],

                    // Queue & Reliability
                    [
                        'type' => 'html',
                        'name' => 'queue_header',
                        'html_content' => '<h4>' . $this->l('Queue & Reliability') . '</h4>',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Real-Time Event Sending'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_REALTIME_SEND',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'realtime_on', 'value' => 1, 'label' => $this->l('Enabled')],
                            ['id' => 'realtime_off', 'value' => 0, 'label' => $this->l('Disabled')],
                        ],
                        'desc' => $this->l('When enabled, events are sent immediately to eSauti instead of being queued. Recommended only for low-traffic stores. Disable this if you experience checkout delays.'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Max Retry Attempts'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_RETRY_MAX',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Number of times to retry failed events'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Batch Size'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_BATCH_SIZE',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('Number of events to process per cron run'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Max Event Age (days)'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_MAX_AGE_DAYS',
                        'class' => 'fixed-width-sm',
                        'desc' => $this->l('How long to keep retrying old events'),
                    ],

                    // Logs
                    [
                        'type' => 'html',
                        'name' => 'logs_header',
                        'html_content' => '<h4>' . $this->l('Logs') . '</h4>',
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('Log Level'),
                        'name' => self::CONFIG_PREFIX . 'ESAUTI_LOG_LEVEL',
                        'options' => [
                            'query' => [
                                ['id' => 'error', 'name' => $this->l('Error')],
                                ['id' => 'warning', 'name' => $this->l('Warning')],
                                ['id' => 'info', 'name' => $this->l('Info')],
                                ['id' => 'debug', 'name' => $this->l('Debug')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                ],
                'buttons' => [
                    [
                        'type' => 'submit',
                        'title' => $this->l('Test Connection'),
                        'icon' => 'process-icon-refresh',
                        'name' => 'testConnection',
                        'class' => 'btn btn-default pull-right',
                    ],
                    [
                        'type' => 'submit',
                        'title' => $this->l('Process Queue Now'),
                        'icon' => 'process-icon-next',
                        'name' => 'processQueue',
                        'class' => 'btn btn-info pull-right',
                    ],
                    [
                        'type' => 'submit',
                        'title' => $this->l('Resend Failed Events'),
                        'icon' => 'process-icon-refresh',
                        'name' => 'resendFailed',
                        'class' => 'btn btn-warning pull-right',
                    ],
                ],
            ],
        ];
    }

    /**
     * Get current config values
     */
    protected function getConfigFieldsValues()
    {
        $values = [];
        $configs = [
            'ESAUTI_BASE_URL',
            'ESAUTI_AUTH_MODE',
            'ESAUTI_API_KEY',
            'ESAUTI_ENABLED',
            'ESAUTI_ORDER_EVENTS',
            'ESAUTI_CUSTOMER_EVENTS',
            'ESAUTI_CART_EVENTS',
            'ESAUTI_BROWSE_EVENTS',
            'ESAUTI_INCLUDE_CATEGORIES',
            'ESAUTI_IP_HANDLING',
            'ESAUTI_REQUIRE_CONSENT_MARKETING',
            'ESAUTI_REQUIRE_CONSENT_ANALYTICS',
            'ESAUTI_DEFAULT_CONSENT',
            'ESAUTI_REALTIME_SEND',
            'ESAUTI_RETRY_MAX',
            'ESAUTI_BATCH_SIZE',
            'ESAUTI_MAX_AGE_DAYS',
            'ESAUTI_LOG_LEVEL',
        ];

        foreach ($configs as $key) {
            $values[self::CONFIG_PREFIX . $key] = Configuration::get(self::CONFIG_PREFIX . $key);
        }

        return $values;
    }

    /**
     * Render queue table
     */
    protected function renderQueueTable()
    {
        $events = $this->queueRepository->getRecentEvents(50);

        $this->context->smarty->assign([
            'events' => $events,
            'module_dir' => $this->_path,
        ]);

        return $this->display(__FILE__, 'views/templates/admin/queue.tpl');
    }

    // ==================== EVENT HANDLING ====================

    /**
     * Handle event: queue or send in real-time based on configuration
     */
    protected function handleEvent(array $event, $eventType = 'event')
    {
        $realtimeEnabled = (bool)$this->getConfigValue('ESAUTI_REALTIME_SEND');

        if ($realtimeEnabled) {
            // Send immediately in real-time mode
            try {
                $dispatcher = new \PsEsauti\Service\Dispatcher($this);
                $result = $dispatcher->sendEvent($event);

                if ($result['success']) {
                    $this->logger->info("Event sent in real-time: {$eventType}", [
                        'event_id' => $event['event_id']
                    ]);
                } else {
                    // If real-time send fails, queue it for retry
                    $this->queueRepository->enqueue($event);
                    $this->logger->warning("Real-time send failed, event queued: {$eventType}", [
                        'event_id' => $event['event_id'],
                        'error' => $result['error']
                    ]);
                }
            } catch (Exception $e) {
                // If exception occurs, queue it for retry
                $this->queueRepository->enqueue($event);
                $this->logger->error("Real-time send exception, event queued: {$eventType}", [
                    'event_id' => $event['event_id'],
                    'error' => $e->getMessage()
                ]);
            }
        } else {
            // Queue for cron processing
            $this->queueRepository->enqueue($event);
            $this->logger->debug("Event queued: {$eventType}", [
                'event_id' => $event['event_id']
            ]);
        }
    }

    // ==================== HOOKS ====================

    /**
     * Hook: Order validated (order created)
     */
    public function hookActionValidateOrder($params)
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_ORDER_EVENTS')) {
            return;
        }

        try {
            $order = $params['order'];
            $event = $this->eventBuilder->buildOrderEvent('order.created', $order);
            $this->handleEvent($event, 'order.created');
        } catch (Exception $e) {
            $this->logger->error('Failed to handle order.created event', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Hook: Order status changed
     */
    public function hookActionOrderStatusPostUpdate($params)
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_ORDER_EVENTS')) {
            return;
        }

        try {
            $order = new Order($params['id_order']);
            $newOrderStatus = $params['newOrderStatus'];

            $eventType = $this->mapOrderStatusToEvent($newOrderStatus->id);
            if ($eventType) {
                $event = $this->eventBuilder->buildOrderEvent($eventType, $order);
                $this->handleEvent($event, $eventType);
            }
        } catch (Exception $e) {
            $this->logger->error('Failed to handle order status event', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Map PrestaShop order status to eSauti event type
     */
    protected function mapOrderStatusToEvent($statusId)
    {
        $mapping = [
            Configuration::get('PS_OS_PAYMENT') => 'order.paid',
            Configuration::get('PS_OS_DELIVERED') => 'order.fulfilled',
            Configuration::get('PS_OS_CANCELED') => 'order.cancelled',
            Configuration::get('PS_OS_REFUND') => 'order.refunded',
            Configuration::get('PS_OS_ERROR') => 'order.failed',
        ];

        return isset($mapping[$statusId]) ? $mapping[$statusId] : null;
    }

    /**
     * Hook: Customer account created
     */
    public function hookActionCustomerAccountAdd($params)
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_CUSTOMER_EVENTS')) {
            return;
        }

        try {
            $customer = $params['newCustomer'];
            $event = $this->eventBuilder->buildCustomerEvent('customer.created', $customer);
            $this->handleEvent($event, 'customer.created');
        } catch (Exception $e) {
            $this->logger->error('Failed to handle customer.created event', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Hook: Customer account updated
     */
    public function hookActionCustomerAccountUpdate($params)
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_CUSTOMER_EVENTS')) {
            return;
        }

        try {
            $customer = $params['customer'];
            $event = $this->eventBuilder->buildCustomerEvent('customer.updated', $customer);
            $this->handleEvent($event, 'customer.updated');
        } catch (Exception $e) {
            $this->logger->error('Failed to handle customer.updated event', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Hook: Cart saved/updated
     */
    public function hookActionCartSave($params)
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_CART_EVENTS')) {
            return;
        }

        try {
            $cart = $params['cart'];
            if ($cart->nbProducts() > 0) {
                $event = $this->eventBuilder->buildCartEvent('cart.updated', $cart);
                $this->handleEvent($event, 'cart.updated');
            }
        } catch (Exception $e) {
            $this->logger->error('Failed to handle cart.updated event', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Hook: Display before carrier (checkout started detection)
     */
    public function hookDisplayBeforeCarrier($params)
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_CART_EVENTS')) {
            return;
        }

        try {
            $cart = $this->context->cart;
            if ($cart && $cart->nbProducts() > 0) {
                // Check if we already tracked checkout.started for this cart
                if (!isset($_SESSION['esauti_checkout_started_' . $cart->id])) {
                    $event = $this->eventBuilder->buildCartEvent('checkout.started', $cart);
                    $this->queueRepository->enqueue($event);
                    $_SESSION['esauti_checkout_started_' . $cart->id] = true;
                    $this->logger->debug('Checkout started event queued', ['cart_id' => $cart->id]);
                }
            }
        } catch (Exception $e) {
            $this->logger->error('Failed to queue checkout.started event', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Hook: Newsletter registration
     */
    public function hookActionNewsletterRegistration($params)
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_CUSTOMER_EVENTS')) {
            return;
        }

        try {
            $email = $params['email'];
            $event = $this->eventBuilder->buildNewsletterEvent('customer.subscribed', $email);
            $this->queueRepository->enqueue($event);
            $this->logger->info('Newsletter subscription event queued', ['email' => $email]);
        } catch (Exception $e) {
            $this->logger->error('Failed to queue newsletter event', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Hook: Add JS tracking to front office
     */
    public function hookDisplayHeader()
    {
        if (!$this->isConfigured() || !$this->getConfigValue('ESAUTI_BROWSE_EVENTS')) {
            return;
        }

        // Add tracking JavaScript
        $this->context->controller->addJS($this->_path . 'views/js/tracking.js');

        // Pass config to JavaScript
        Media::addJsDef([
            'esauti_ajax_url' => $this->context->link->getModuleLink($this->name, 'ajax'),
            'esauti_track_browse' => true,
        ]);
    }

    /**
     * Hook: Cron job
     */
    public function hookActionCronJob()
    {
        try {
            $dispatcher = new \PsEsauti\Service\Dispatcher($this);
            $processed = $dispatcher->processQueue();
            $this->logger->info("Cron processed {$processed} events");
        } catch (Exception $e) {
            $this->logger->error('Cron job failed', ['error' => $e->getMessage()]);
        }
    }
}

