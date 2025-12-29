<?php
/**
 * eSauti AJAX Controller
 * Handles front-office AJAX tracking requests
 */

use ToolsCore as Tools;

class Ps_EsautiAjaxModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();

        // Handle AJAX tracking request
        if (Tools::getValue('action') === 'track') {
            $this->processTrackingEvent();
        }

        die();
    }

    /**
     * Process tracking event from JavaScript
     */
    protected function processTrackingEvent()
    {
        if (!$this->module->isConfigured() || !$this->module->getConfigValue('ESAUTI_BROWSE_EVENTS')) {
            die(json_encode(['success' => false, 'error' => 'Tracking not enabled']));
        }

        try {
            $eventType = Tools::getValue('event_type');
            $visitorId = Tools::getValue('visitor_id');
            $data = Tools::getValue('data');
            $url = Tools::getValue('url');
            $referrer = Tools::getValue('referrer');

            // Parse data if it's JSON string
            if (is_string($data)) {
                $data = json_decode($data, true);
            }

            // Get customer if logged in
            $customer = null;
            if ($this->context->customer && $this->context->customer->isLogged()) {
                $customer = $this->context->customer;
            }

            // Build event based on type
            $event = $this->buildBrowseEvent($eventType, $customer, $data, $visitorId, $url, $referrer);

            if ($event) {
                $queueRepository = new \PsEsauti\Repository\QueueRepository();
                $queueRepository->enqueue($event);

                die(json_encode(['success' => true]));
            } else {
                die(json_encode(['success' => false, 'error' => 'Invalid event type']));
            }
        } catch (Exception $e) {
            die(json_encode(['success' => false, 'error' => $e->getMessage()]));
        }
    }

    /**
     * Build browse event payload
     */
    protected function buildBrowseEvent($eventType, $customer, $data, $visitorId, $url, $referrer)
    {
        $eventId = 'evt_' . time() . '_' . uniqid();
        $shopUrl = $this->context->shop->getBaseURL(true);
        $currency = new Currency(Configuration::get('PS_CURRENCY_DEFAULT'));
        $timezone = Configuration::get('PS_TIMEZONE');

        $identity = [
            'email' => $customer ? $customer->email : null,
            'ps_customer_id' => $customer ? $customer->id : null,
            'visitor_id' => $visitorId,
            'external_ids' => [],
        ];

        // Get consent
        $consent = [
            'marketing' => false,
            'analytics' => !$this->module->getConfigValue('ESAUTI_REQUIRE_CONSENT_ANALYTICS'),
            'source' => 'tracking',
            'timestamp' => date('c'),
        ];

        if ($customer && $customer->id) {
            $consent['marketing'] = (bool)$customer->newsletter || (bool)$customer->optin;
        }

        // Get context
        $context = [
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'ip' => $this->handleIpAddress(),
            'page_url' => $url,
            'referrer' => $referrer,
            'utm' => $this->getUtmParams(),
        ];

        // Event-specific data
        $eventData = [];
        switch ($eventType) {
            case 'product.viewed':
                $eventData = [
                    'product' => [
                        'id' => $data['product_id'] ?? null,
                        'name' => $data['product_name'] ?? null,
                    ],
                ];
                break;

            case 'category.viewed':
                $eventData = [
                    'category' => [
                        'id' => $data['category_id'] ?? null,
                        'name' => $data['category_name'] ?? null,
                    ],
                ];
                break;

            case 'search.performed':
                $eventData = [
                    'search' => [
                        'query' => $data['query'] ?? null,
                    ],
                ];
                break;

            case 'product.added_to_cart':
                $eventData = [
                    'product' => [
                        'id' => $data['product_id'] ?? null,
                    ],
                ];
                break;

            default:
                return null;
        }

        return [
            'source' => 'prestashop',
            'source_version' => Ps_Esauti::VERSION,
            'store' => [
                'store_id' => 'ps-shop-' . $this->context->shop->id,
                'store_url' => $shopUrl,
                'currency' => $currency->iso_code,
                'timezone' => $timezone ?: 'UTC',
            ],
            'event' => [
                'type' => $eventType,
                'id' => $eventId,
                'occurred_at' => date('c'),
            ],
            'identity' => $identity,
            'consent' => $consent,
            'context' => $context,
            'data' => $eventData,
        ];
    }

    /**
     * Handle IP address based on configuration
     */
    protected function handleIpAddress()
    {
        $ipHandling = $this->module->getConfigValue('ESAUTI_IP_HANDLING', 'hash');
        $ip = Tools::getRemoteAddr();

        switch ($ipHandling) {
            case 'never':
                return null;
            case 'hash':
                return hash('sha256', $ip);
            case 'store':
                return $ip;
            default:
                return null;
        }
    }

    /**
     * Get UTM parameters from cookies
     */
    protected function getUtmParams()
    {
        $utm = [];
        $utmParams = ['source', 'medium', 'campaign', 'term', 'content'];

        foreach ($utmParams as $param) {
            $cookieName = 'esauti_utm_' . $param;
            if (isset($_COOKIE[$cookieName])) {
                $utm[$param] = $_COOKIE[$cookieName];
            }
        }

        return !empty($utm) ? $utm : null;
    }
}

