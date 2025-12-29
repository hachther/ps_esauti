<?php
/**
 * eSauti Event Builder
 * Builds standardized event payloads for eSauti
 */

namespace PsEsauti\Service;

use Cart;
use Context;
use Customer;
use Order;
use Product;
use Configuration;
use Currency;
use Language;
use ToolsCore as Tools;

class EventBuilder
{
    /**
     * @var \Ps_Esauti
     */
    protected $module;

    /**
     * @var Context
     */
    protected $context;

    public function __construct($module)
    {
        $this->module = $module;
        $this->context = Context::getContext();
    }

    /**
     * Build order event payload
     */
    public function buildOrderEvent($eventType, Order $order)
    {
        $customer = new Customer($order->id_customer);
        $currency = new Currency($order->id_currency);
        $orderDetails = $order->getProducts();

        $items = [];
        foreach ($orderDetails as $detail) {
            $product = new Product($detail['product_id'], false, $this->context->language->id);
            $categories = $this->getProductCategories($detail['product_id']);

            $items[] = [
                'product_id' => $detail['product_id'],
                'variation_id' => $detail['product_attribute_id'],
                'sku' => $detail['product_reference'],
                'name' => $detail['product_name'],
                'qty' => $detail['product_quantity'],
                'price' => (float)$detail['total_price_tax_incl'],
                'categories' => $categories,
                'tags' => $this->getProductTags($detail['product_id']),
                'product_url' => $this->context->link->getProductLink($detail['product_id']),
            ];
        }

        $address = new \Address($order->id_address_invoice);

        $data = [
            'order' => [
                'id' => $order->id,
                'number' => $order->reference,
                'status' => $this->getOrderStatusName($order->current_state),
                'created_at' => $order->date_add,
                'paid_at' => $order->invoice_date ?: null,
                'currency' => $currency->iso_code,
                'totals' => [
                    'subtotal' => (float)$order->total_products,
                    'discount' => (float)$order->total_discounts,
                    'shipping' => (float)$order->total_shipping,
                    'tax' => (float)$order->total_paid_tax_incl - $order->total_paid_tax_excl,
                    'total' => (float)$order->total_paid,
                ],
                'payment' => [
                    'method' => $order->payment,
                    'title' => $order->payment,
                ],
                'coupons' => $this->getOrderCoupons($order),
                'items' => $items,
                'billing' => [
                    'first_name' => $address->firstname,
                    'last_name' => $address->lastname,
                    'company' => $address->company,
                    'address1' => $address->address1,
                    'address2' => $address->address2,
                    'city' => $address->city,
                    'region' => $this->getStateName($address->id_state),
                    'country' => $this->getCountryIsoCode($address->id_country),
                    'postcode' => $this->maskPostcode($address->postcode),
                    'phone' => $address->phone,
                ],
            ],
        ];

        return $this->buildEnvelope($eventType, $customer, $data, [
            'order_id' => $order->id,
        ]);
    }

    /**
     * Build customer event payload
     */
    public function buildCustomerEvent($eventType, Customer $customer)
    {
        $data = [
            'customer' => [
                'id' => $customer->id,
                'email' => $customer->email,
                'first_name' => $customer->firstname,
                'last_name' => $customer->lastname,
                'birthday' => $customer->birthday !== '0000-00-00' ? $customer->birthday : null,
                'newsletter' => (bool)$customer->newsletter,
                'optin' => (bool)$customer->optin,
                'active' => (bool)$customer->active,
                'created_at' => $customer->date_add,
                'updated_at' => $customer->date_upd,
            ],
        ];

        return $this->buildEnvelope($eventType, $customer, $data);
    }

    /**
     * Build cart event payload
     */
    public function buildCartEvent($eventType, Cart $cart)
    {
        $customer = $cart->id_customer ? new Customer($cart->id_customer) : null;
        $products = $cart->getProducts();
        $currency = new Currency($cart->id_currency);

        $items = [];
        foreach ($products as $product) {
            $categories = $this->getProductCategories($product['id_product']);

            $items[] = [
                'product_id' => $product['id_product'],
                'variation_id' => $product['id_product_attribute'],
                'sku' => $product['reference'],
                'name' => $product['name'],
                'qty' => $product['cart_quantity'],
                'price' => (float)$product['price_wt'],
                'categories' => $categories,
                'tags' => $this->getProductTags($product['id_product']),
                'product_url' => $this->context->link->getProductLink($product['id_product']),
            ];
        }

        $data = [
            'cart' => [
                'id' => $cart->id,
                'currency' => $currency->iso_code,
                'items' => $items,
                'totals' => [
                    'subtotal' => (float)$cart->getOrderTotal(false, Cart::ONLY_PRODUCTS),
                    'discount' => (float)$cart->getOrderTotal(true, Cart::ONLY_DISCOUNTS),
                    'shipping' => (float)$cart->getOrderTotal(true, Cart::ONLY_SHIPPING),
                    'tax' => (float)($cart->getOrderTotal(true) - $cart->getOrderTotal(false)),
                    'total' => (float)$cart->getOrderTotal(true),
                ],
                'created_at' => $cart->date_add,
                'updated_at' => $cart->date_upd,
            ],
        ];

        return $this->buildEnvelope($eventType, $customer, $data, [
            'cart_id' => $cart->id,
        ]);
    }

    /**
     * Build newsletter event payload
     */
    public function buildNewsletterEvent($eventType, $email)
    {
        $data = [
            'newsletter' => [
                'email' => $email,
                'source' => 'prestashop_newsletter',
                'subscribed_at' => date('c'),
            ],
        ];

        // Try to find customer by email
        $customer = null;
        $customerId = Customer::customerExists($email, true);
        if ($customerId) {
            $customer = new Customer($customerId);
        }

        return $this->buildEnvelope($eventType, $customer, $data);
    }

    /**
     * Build common event envelope
     */
    protected function buildEnvelope($eventType, $customer, $data, $externalIds = [])
    {
        $eventId = 'evt_' . time() . '_' . uniqid();
        $shopUrl = $this->context->shop->getBaseURL(true);
        $currency = new Currency(Configuration::get('PS_CURRENCY_DEFAULT'));
        $timezone = Configuration::get('PS_TIMEZONE');

        $identity = [
            'email' => $customer ? $customer->email : null,
            'phone' => $customer ? $customer->phone : null,
            'first_name' => $customer ? $customer->firstname : null,
            'last_name' => $customer ? $customer->lastname : null,
            'customer_id' => $customer ? $customer->id : null,
            'external_ids' => $externalIds,
        ];

        // Get consent status
        $consent = $this->getConsent($customer);

        // Get context (UTM, referrer, etc.)
        $context = $this->getContext();

        return [
            'spec_version' => '1.0.1',
            'source' => 'prestashop',
            'source_version' => \Ps_Esauti::VERSION,
            'event_name' => $eventType,
            'event_id' => $eventId,
            'occurred_at' => date('c'),
            'store' => [
                'store_id' => 'ps-shop-' . $this->context->shop->id,
                'store_url' => $shopUrl,
                'currency' => $currency->iso_code,
                'timezone' => $timezone ?: 'UTC',
            ],
            'identity' => $identity,
            'consent' => $consent,
            'context' => $context,
            'data' => $data,
        ];
    }

    /**
     * Get customer consent status
     */
    protected function getConsent($customer)
    {
        $consent = [
            'marketing' => false,
            'analytics' => false,
            'source' => 'default',
            'timestamp' => null,
        ];

        if ($customer && $customer->id) {
            // Check newsletter subscription (marketing consent)
            $consent['marketing'] = (bool)$customer->newsletter || (bool)$customer->optin;

            // Check if consent is required
            $requireMarketing = $this->module->getConfigValue('ESAUTI_REQUIRE_CONSENT_MARKETING');
            $requireAnalytics = $this->module->getConfigValue('ESAUTI_REQUIRE_CONSENT_ANALYTICS');

            // If consent not required, assume true
            if (!$requireMarketing) {
                $consent['marketing'] = true;
            }
            if (!$requireAnalytics) {
                $consent['analytics'] = true;
            }

            $consent['source'] = 'customer_profile';
            $consent['timestamp'] = $customer->date_upd;
        }

        return $consent;
    }

    /**
     * Get request context (UTM, referrer, etc.)
     */
    protected function getContext()
    {
        $context = [
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : null,
            'ip' => $this->handleIpAddress(),
            'page_url' => $this->getCurrentUrl(),
            'referrer' => isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : null,
            'utm' => $this->getUtmParams(),
        ];

        return $context;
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
     * Get current URL
     */
    protected function getCurrentUrl()
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        return $protocol . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    }

    /**
     * Get UTM parameters from request or cookie
     */
    protected function getUtmParams()
    {
        $utm = [];
        $utmParams = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

        foreach ($utmParams as $param) {
            $key = str_replace('utm_', '', $param);
            if (isset($_GET[$param])) {
                $utm[$key] = $_GET[$param];
            } elseif (isset($_COOKIE['esauti_' . $param])) {
                $utm[$key] = $_COOKIE['esauti_' . $param];
            }
        }

        return !empty($utm) ? $utm : null;
    }

    /**
     * Get product categories
     */
    protected function getProductCategories($productId)
    {
        $categories = Product::getProductCategoriesFull($productId, $this->context->language->id);
        return array_column($categories, 'name');
    }

    /**
     * Get product tags
     */
    protected function getProductTags($productId)
    {
        $tags = \Tag::getProductTags($productId);
        return isset($tags[$this->context->language->id]) ? $tags[$this->context->language->id] : [];
    }

    /**
     * Get order coupons
     */
    protected function getOrderCoupons(Order $order)
    {
        $cartRules = $order->getCartRules();
        return array_column($cartRules, 'name');
    }

    /**
     * Get order status name
     */
    protected function getOrderStatusName($stateId)
    {
        $orderState = new \OrderState($stateId, $this->context->language->id);
        return $orderState->name;
    }

    /**
     * Get state name
     */
    protected function getStateName($stateId)
    {
        if (!$stateId) {
            return null;
        }
        $state = new \State($stateId);
        return $state->name;
    }

    /**
     * Get country ISO code
     */
    protected function getCountryIsoCode($countryId)
    {
        $country = new \Country($countryId);
        return $country->iso_code;
    }

    /**
     * Mask postcode for privacy
     */
    protected function maskPostcode($postcode)
    {
        if (strlen($postcode) > 3) {
            return substr($postcode, 0, -3) . '***';
        }
        return $postcode;
    }
}

