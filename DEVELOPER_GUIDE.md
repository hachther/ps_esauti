# eSauti for PrestaShop - Developer Documentation

## Architecture Overview

The eSauti PrestaShop module follows PrestaShop's module architecture patterns and implements the event payload specification from the original WooCommerce documentation.

### Directory Structure

```
ps_esauti/
├── ps_esauti.php              # Main module class
├── config.xml                  # Module metadata
├── composer.json               # PHP dependencies
├── cron.php                    # Cron endpoint for queue processing
├── index.php                   # Security (prevent directory listing)
├── README_INSTALL.md           # User installation guide
├── controllers/
│   ├── front/
│   │   ├── ajax.php           # AJAX controller for browse tracking
│   │   └── index.php          # Security file
│   └── index.php              # Security file
├── sql/
│   └── install.sql            # Database schema
├── src/
│   ├── Service/
│   │   ├── EventBuilder.php   # Builds event payloads
│   │   ├── Dispatcher.php     # Sends events to eSauti
│   │   ├── Logger.php         # Logging service
│   │   └── index.php          # Security file
│   ├── Repository/
│   │   ├── QueueRepository.php # Queue data access
│   │   └── index.php          # Security file
│   └── index.php              # Security file
└── views/
    ├── templates/
    │   └── admin/
    │       ├── stats.tpl      # Queue statistics display
    │       └── queue.tpl      # Event queue table
    └── js/
        └── tracking.js        # Front-end tracking script
```

## Core Components

### 1. Main Module Class (`ps_esauti.php`)

The `Ps_Esauti` class extends PrestaShop's `Module` class and handles:

- Module installation/uninstallation
- Database table creation
- Hook registration
- Configuration form rendering
- Event capture from PrestaShop hooks

**Key Methods:**

- `install()`: Installs module, creates tables, registers hooks
- `uninstall()`: Removes module, drops tables, cleans configuration
- `getContent()`: Renders admin configuration page
- `hookActionValidateOrder()`: Captures order.created events
- `hookActionOrderStatusPostUpdate()`: Captures order status changes
- `hookActionCustomerAccountAdd()`: Captures customer.created events
- `hookActionCartSave()`: Captures cart.updated events

### 2. EventBuilder Service (`src/Service/EventBuilder.php`)

Responsible for building standardized event payloads according to the eSauti specification.

**Key Methods:**

- `buildOrderEvent($eventType, Order $order)`: Builds order event payloads
- `buildCustomerEvent($eventType, Customer $customer)`: Builds customer event payloads
- `buildCartEvent($eventType, Cart $cart)`: Builds cart event payloads
- `buildEnvelope($eventType, $customer, $data, $externalIds)`: Builds common event envelope

**Event Structure:**

All events follow this envelope structure:

```php
[
    'source' => 'prestashop',
    'source_version' => '1.0.0',
    'event_name' => 'event.type',
    'event_id' => 'unique-event-id',
    'store' => [...],
    'identity' => [...],
    'consent' => [...],
    'context' => [...],
    'data' => [...]
]
```

### 3. QueueRepository (`src/Repository/QueueRepository.php`)

Manages the event queue in the database with retry logic.

**Key Methods:**

- `enqueue(array $event)`: Adds event to queue
- `getPendingEvents($limit)`: Gets events ready to send
- `markDelivered($eventId)`: Marks event as successfully sent
- `markFailed($eventId, $error, $maxAttempts)`: Marks event as failed with exponential backoff
- `getStats()`: Returns queue statistics (pending, delivered, failed, dead)

**Status Flow:**

```
pending → processing → delivered
                    ↓
                  failed → (retry) → pending
                    ↓
                  dead (max retries exceeded)
```

### 4. Dispatcher Service (`src/Service/Dispatcher.php`)

Sends events from the queue to eSauti via HTTP.

**Key Methods:**

- `processQueue()`: Main queue processing loop
- `sendEvent(array $payload)`: Sends single event via HTTP POST
- `testConnection()`: Tests eSauti connectivity
- `checkConsent(array $payload)`: Validates consent before sending

**HTTP Configuration:**

- Uses Guzzle HTTP client
- Bearer token authentication
- 30s timeout, 10s connect timeout
- Retry logic for 429, 500, 502, 503, 504 errors
- No retry for 4xx client errors (except 429)

### 5. Logger Service (`src/Service/Logger.php`)

Database-backed logging system with configurable log levels.

**Log Levels:**

- `error`: Critical errors only
- `warning`: Warnings and errors
- `info`: Informational messages
- `debug`: Verbose debugging output

## PrestaShop Hook Mapping

### Order Hooks

| PrestaShop Hook | eSauti Event | Description |
|-----------------|--------------|-------------|
| `actionValidateOrder` | `order.created` | Order placed |
| `actionOrderStatusPostUpdate` | `order.paid` | Payment completed (status: PS_OS_PAYMENT) |
| `actionOrderStatusPostUpdate` | `order.fulfilled` | Order delivered (status: PS_OS_DELIVERED) |
| `actionOrderStatusPostUpdate` | `order.cancelled` | Order cancelled (status: PS_OS_CANCELED) |
| `actionOrderStatusPostUpdate` | `order.refunded` | Order refunded (status: PS_OS_REFUND) |
| `actionOrderStatusPostUpdate` | `order.failed` | Payment failed (status: PS_OS_ERROR) |

### Customer Hooks

| PrestaShop Hook | eSauti Event | Description |
|-----------------|--------------|-------------|
| `actionCustomerAccountAdd` | `customer.created` | New customer registered |
| `actionCustomerAccountUpdate` | `customer.updated` | Customer profile updated |
| `actionNewsletterRegistration` | `customer.subscribed` | Newsletter subscription |

### Cart Hooks

| PrestaShop Hook | eSauti Event | Description |
|-----------------|--------------|-------------|
| `actionCartSave` | `cart.updated` | Cart contents changed |
| `displayBeforeCarrier` | `checkout.started` | Customer reaches checkout |

### Browse Tracking (JavaScript)

| Event | Trigger | Description |
|-------|---------|-------------|
| `product.viewed` | Product page load | Product detail view |
| `category.viewed` | Category page load | Category browsing |
| `search.performed` | Search submitted | Store search |
| `product.added_to_cart` | Add to cart click | Product added via JS |

## Database Schema

### `ps_esauti_queue`

Stores events pending delivery to eSauti.

| Column | Type | Description |
|--------|------|-------------|
| `id_queue` | bigint | Primary key |
| `event_id` | varchar(64) | Unique event identifier |
| `event_type` | varchar(64) | Event type (e.g., 'order.paid') |
| `payload` | longtext | JSON event payload |
| `status` | enum | pending, processing, delivered, failed, dead |
| `attempts` | int | Number of send attempts |
| `next_attempt_at` | datetime | When to retry |
| `last_error` | text | Last error message |
| `created_at` | datetime | Event creation time |
| `updated_at` | datetime | Last update time |

### `ps_esauti_contact_link`

Links PrestaShop customers to eSauti contacts (for future use).

| Column | Type | Description |
|--------|------|-------------|
| `id_link` | bigint | Primary key |
| `id_customer` | bigint | PrestaShop customer ID |
| `email` | varchar(190) | Customer email |
| `esauti_contact_id` | varchar(64) | eSauti contact ID |
| `created_at` | datetime | Link creation time |
| `updated_at` | datetime | Last update time |

### `ps_esauti_logs`

Stores module logs for debugging.

| Column | Type | Description |
|--------|------|-------------|
| `id_log` | bigint | Primary key |
| `level` | varchar(20) | Log level |
| `message` | text | Log message |
| `context` | longtext | JSON context data |
| `event_id` | varchar(64) | Related event ID (if applicable) |
| `created_at` | datetime | Log creation time |

## Configuration Options

All configuration is stored in PrestaShop's `ps_configuration` table with the prefix `PS_ESAUTI_`.

### Connection

- `ESAUTI_BASE_URL`: eSauti instance URL
- `ESAUTI_AUTH_MODE`: Authentication mode (bearer)
- `ESAUTI_API_KEY`: Integration token
- `ESAUTI_ENABLED`: Master enable/disable (0/1)

### Data & Tracking

- `ESAUTI_ORDER_EVENTS`: Enable order events (0/1)
- `ESAUTI_CUSTOMER_EVENTS`: Enable customer events (0/1)
- `ESAUTI_CART_EVENTS`: Enable cart events (0/1)
- `ESAUTI_BROWSE_EVENTS`: Enable browse tracking (0/1)
- `ESAUTI_INCLUDE_CATEGORIES`: Include product categories (0/1)
- `ESAUTI_IP_HANDLING`: IP handling mode (never/hash/store)

### Consent & Compliance

- `ESAUTI_REQUIRE_CONSENT_MARKETING`: Require marketing consent (0/1)
- `ESAUTI_REQUIRE_CONSENT_ANALYTICS`: Require analytics consent (0/1)
- `ESAUTI_DEFAULT_CONSENT`: Default consent state (0/1)

### Queue & Reliability

- `ESAUTI_RETRY_MAX`: Max retry attempts (default: 10)
- `ESAUTI_RETRY_BACKOFF`: Backoff strategy (exponential)
- `ESAUTI_BATCH_SIZE`: Events per cron run (default: 20)
- `ESAUTI_MAX_AGE_DAYS`: Max event age to retry (default: 7)

### Logs

- `ESAUTI_LOG_LEVEL`: Log verbosity (error/warning/info/debug)

## Cron Setup

The module requires a cron job to process the event queue.

### Endpoint

```
https://yourstore.com/modules/ps_esauti/cron.php?token=YOUR_TOKEN
```

### Getting the Token

The cron token is auto-generated and stored in `PS_ESAUTI_CRON_TOKEN`. To retrieve it:

1. Visit the cron endpoint with an invalid token
2. The response will show the correct token
3. Or query the database: `SELECT value FROM ps_configuration WHERE name = 'PS_ESAUTI_CRON_TOKEN'`

### Example Crontab Entry

```bash
*/5 * * * * curl -s "https://yourstore.com/modules/ps_esauti/cron.php?token=abc123" > /dev/null 2>&1
```

## Testing

### Manual Testing Checklist

1. **Installation**
   - [ ] Module installs without errors
   - [ ] Database tables created
   - [ ] Configuration page loads

2. **Connection**
   - [ ] Test Connection returns success
   - [ ] Invalid credentials fail properly

3. **Order Events**
   - [ ] Place test order → order.created queued
   - [ ] Mark as paid → order.paid queued
   - [ ] Mark as delivered → order.fulfilled queued
   - [ ] Cancel order → order.cancelled queued
   - [ ] Refund order → order.refunded queued

4. **Customer Events**
   - [ ] Register new customer → customer.created queued
   - [ ] Update profile → customer.updated queued
   - [ ] Subscribe to newsletter → customer.subscribed queued

5. **Cart Events**
   - [ ] Add product to cart → cart.updated queued
   - [ ] Reach checkout → checkout.started queued

6. **Browse Tracking**
   - [ ] View product → product.viewed queued
   - [ ] View category → category.viewed queued
   - [ ] Perform search → search.performed queued

7. **Queue Processing**
   - [ ] Cron processes pending events
   - [ ] Failed events retry with backoff
   - [ ] Old events marked as dead

8. **Consent**
   - [ ] Events respect consent settings
   - [ ] Non-consented events not sent

### Debugging

1. **Enable Debug Logging**
   - Set Log Level to "Debug"
   - Check queue table for errors
   - Review `ps_esauti_logs` table

2. **Common Issues**
   - **Events not queued**: Check hooks are registered
   - **Events not sent**: Verify cron is running
   - **Authentication fails**: Check bearer token
   - **Network errors**: Verify eSauti URL is accessible

## Extending the Module

### Adding New Event Types

1. Register the hook in `ps_esauti.php`:

```php
$this->registerHook('actionProductUpdate');
```

2. Add hook handler:

```php
public function hookActionProductUpdate($params)
{
    if (!$this->isConfigured()) {
        return;
    }
    
    $product = $params['product'];
    $event = $this->eventBuilder->buildProductEvent('product.updated', $product);
    $this->queueRepository->enqueue($event);
}
```

3. Create event builder method in `EventBuilder.php`:

```php
public function buildProductEvent($eventType, Product $product)
{
    $data = [
        'product' => [
            'id' => $product->id,
            'name' => $product->name,
            // ... more fields
        ],
    ];
    
    return $this->buildEnvelope($eventType, null, $data);
}
```

### Custom Consent Logic

Modify `EventBuilder::getConsent()` to integrate with custom consent modules:

```php
protected function getConsent($customer)
{
    // Check custom consent module
    if (Module::isInstalled('my_consent_module')) {
        $consentModule = Module::getInstanceByName('my_consent_module');
        return $consentModule->getCustomerConsent($customer->id);
    }
    
    // Fallback to default logic
    return parent::getConsent($customer);
}
```

## Security Considerations

1. **Bearer Token Storage**: Stored in database, consider encryption
2. **Cron Token**: Auto-generated, secured via URL parameter
3. **IP Address**: Configurable handling (never/hash/store)
4. **SQL Injection**: All queries use `pSQL()` sanitization
5. **XSS Prevention**: All template output uses `escape` filter
6. **CSRF Protection**: Uses PrestaShop's token system

## Performance Considerations

1. **Async Processing**: Events never block checkout
2. **Batch Processing**: Configurable batch size for cron
3. **Exponential Backoff**: Failed events retry with increasing delays
4. **Queue Cleanup**: Old events automatically removed
5. **Database Indexes**: Optimized for queue queries

## Multi-Shop Support

The module is multi-shop compatible:

- Configuration can be per-shop or global
- `store_id` in payload differentiates shops
- Queue is shared across shops
- Hooks fire for active shop context

## License

Proprietary - © 2025 eSauti Team

## Version History

### 1.0.0 (2025-12-28)
- Initial release
- Order, customer, and cart tracking
- Browse event tracking
- Queue system with retry logic
- Consent management
- Admin configuration interface

