# eSauti for PrestaShop

Connect your PrestaShop store to eSauti (Mautic-based marketing automation) for advanced customer lifecycle tracking, abandoned cart recovery, and marketing automation.

## Features

### Core Features
- ✅ Connect store to eSauti (base URL + credentials)
- ✅ Sync customers as contacts (create/update)
- ✅ Send order events (create, paid, fulfilled, refunded, cancelled)
- ✅ Send product & cart context with orders (items, totals, coupons, categories)
- ✅ Retry/queue with exponential backoff
- ✅ Logs & diagnostics in PrestaShop Admin

### Advanced Features
- ✅ Abandoned cart tracking
- ✅ Website event tracking (product viewed, category viewed, search, add-to-cart)
- ✅ Consent mode (GDPR/Law 25 compliance)
- ✅ IP address handling (never/hash/store)
- ✅ Multi-shop support

## Requirements

- PrestaShop 1.7.6+ or 8.x
- PHP 8.0+
- MySQL/MariaDB
- Outbound HTTPS access to eSauti

## Installation

### 1. Upload Module

Upload the `ps_esauti` folder to your PrestaShop's `/modules/` directory.

### 2. Install Dependencies

```bash
cd modules/ps_esauti
composer install --no-dev
```

### 3. Install Module

Go to **Modules → Module Manager** in your PrestaShop admin and search for "eSauti". Click **Install**.

### 4. Configure

Go to **Modules → Module Manager → eSauti → Configure** and enter:

- **eSauti Base URL**: Your eSauti instance URL (e.g., `https://esauti.example.com`)
- **Bearer Token**: Your eSauti integration token
- **Enable Integration**: Turn on to start sending events

Click **Test Connection** to verify the setup.

## Configuration

### Connection Settings

- **eSauti Base URL**: The base URL of your eSauti instance
- **Authentication Mode**: Bearer Token (OAuth2 coming soon)
- **Bearer Token**: Your integration token from eSauti
- **Enable Integration**: Master on/off switch

### Data & Tracking

- **Enable Order Events**: Track order lifecycle (created, paid, fulfilled, cancelled, refunded)
- **Enable Customer Events**: Track customer registration and updates
- **Enable Cart Events**: Track cart updates and abandoned carts
- **Enable Browse Tracking**: Track product views, category views, searches
- **Include Product Categories**: Send product category data with events
- **IP Address Handling**: Never send / Hash / Store full IP

### Consent & Compliance

- **Require Marketing Consent**: Don't send marketing events without customer consent
- **Require Analytics Consent**: Don't send browse/analytics events without consent

### Queue & Reliability

- **Max Retry Attempts**: Number of times to retry failed events (default: 10)
- **Batch Size**: Events processed per cron run (default: 20)
- **Max Event Age**: How long to keep retrying old events (default: 7 days)

### Logs

- **Log Level**: Error / Warning / Info / Debug

## Cron Setup

To process the event queue automatically, set up a cron job:

### Get Your Cron Token

1. Go to eSauti configuration page
2. Look for the cron token in the logs or generate it by visiting `/modules/ps_esauti/cron.php?token=invalid` once
3. The response will show you the correct token

### Add Cron Job

Add this to your server's crontab (run every 5 minutes):

```bash
*/5 * * * * curl -s "https://yourstore.com/modules/ps_esauti/cron.php?token=YOUR_TOKEN" > /dev/null 2>&1
```

Or use `wget`:

```bash
*/5 * * * * wget -q -O - "https://yourstore.com/modules/ps_esauti/cron.php?token=YOUR_TOKEN" > /dev/null 2>&1
```

## Events Captured

### Order Events

| Event | Trigger |
|-------|---------|
| `order.created` | Order placed |
| `order.paid` | Payment completed |
| `order.fulfilled` | Order marked as delivered |
| `order.cancelled` | Order cancelled |
| `order.refunded` | Order refunded |
| `order.failed` | Payment failed |

### Customer Events

| Event | Trigger |
|-------|---------|
| `customer.created` | New customer registered |
| `customer.updated` | Customer profile updated |
| `customer.subscribed` | Newsletter subscription |

### Cart Events

| Event | Trigger |
|-------|---------|
| `cart.updated` | Cart items changed |
| `checkout.started` | Customer reaches checkout |

### Browse Events (Optional)

| Event | Trigger |
|-------|---------|
| `product.viewed` | Product page viewed |
| `category.viewed` | Category page viewed |
| `search.performed` | Store search executed |
| `product.added_to_cart` | Product added to cart via JS |

## Event Payload Structure

All events follow this structure:

```json
{
  "source": "prestashop",
  "source_version": "1.0.0",
  "store": {
    "store_id": "ps-shop-1",
    "store_url": "https://yourstore.com",
    "currency": "EUR",
    "timezone": "Europe/Paris"
  },
  "event": {
    "type": "order.paid",
    "id": "evt_1234567890_abc123",
    "occurred_at": "2025-12-28T10:30:00+00:00"
  },
  "identity": {
    "email": "customer@example.com",
    "ps_customer_id": 123,
    "external_ids": {
      "order_id": 456
    }
  },
  "consent": {
    "marketing": true,
    "analytics": true,
    "source": "customer_profile",
    "timestamp": "2025-12-28T10:00:00+00:00"
  },
  "context": {
    "user_agent": "Mozilla/5.0...",
    "ip": "hashed_or_null",
    "page_url": "https://yourstore.com/checkout",
    "referrer": "https://google.com",
    "utm": {
      "source": "google",
      "medium": "cpc",
      "campaign": "winter"
    }
  },
  "data": {
    // Event-specific data (order, customer, cart, etc.)
  }
}
```

## Troubleshooting

### Events Not Being Sent

1. Check that the module is **Enabled** in configuration
2. Verify **Test Connection** is successful
3. Check the **Queue Statistics** - events should be in "Pending"
4. Verify your cron job is running
5. Check the **Recent Events** table for errors

### High Number of Failed Events

1. Check your eSauti instance is accessible
2. Verify your Bearer Token is correct
3. Check the **Last Error** column in the queue table
4. Review logs at the bottom of the configuration page

### Browse Tracking Not Working

1. Ensure **Enable Browse Tracking** is on
2. Check browser console for JavaScript errors
3. Verify the AJAX URL is correct
4. Check that consent requirements aren't blocking events

## Database Tables

The module creates three tables:

- `ps_esauti_queue`: Event queue with retry logic
- `ps_esauti_contact_link`: Links PrestaShop customers to eSauti contacts
- `ps_esauti_logs`: Module logs for debugging

## Privacy & GDPR Compliance

- **Consent Controls**: Require explicit consent before sending marketing/analytics events
- **IP Handling**: Choose to never send, hash, or store full IP addresses
- **Data Minimization**: Only send necessary data
- **Right to Erasure**: Customer data can be removed from queue on request

## Support

For issues, questions, or feature requests:

- Email: support@esauti.com
- Documentation: https://docs.esauti.com/prestashop

## License

Proprietary - © 2025 eSauti Team

## Changelog

### Version 1.0.0 (2025-12-28)

- Initial release
- Order, customer, and cart event tracking
- Browse event tracking (product/category views, search)
- Queue system with retry logic
- Consent management
- Multi-shop support
- Admin configuration interface

