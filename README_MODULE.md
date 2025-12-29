# eSauti for PrestaShop

[![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)](https://github.com/esauti/ps_esauti)
[![PrestaShop](https://img.shields.io/badge/PrestaShop-1.7.6%2B%20%7C%208.x-green.svg)](https://www.prestashop.com)
[![PHP](https://img.shields.io/badge/PHP-8.0%2B-purple.svg)](https://www.php.net)
[![License](https://img.shields.io/badge/license-Proprietary-red.svg)](LICENSE)

Connect your PrestaShop store to eSauti (Mautic-based marketing automation) for advanced customer lifecycle tracking, abandoned cart recovery, and marketing automation.

## 🚀 Quick Start

1. **Upload** the `ps_esauti` folder to your PrestaShop's `/modules/` directory
2. **Install dependencies**: `cd modules/ps_esauti && composer install --no-dev`
3. **Install** via Modules → Module Manager in your PrestaShop admin
4. **Configure** with your eSauti Base URL and Bearer Token
5. **Set up cron** to process the event queue (see [Installation Guide](README_INSTALL.md))

## ✨ Features

### Core Features
- ✅ **Customer Lifecycle Tracking** - Sync customer registrations, updates, and newsletter subscriptions
- ✅ **Order Events** - Track order creation, payment, fulfillment, cancellation, and refunds
- ✅ **Product Context** - Rich product data including categories, tags, and pricing
- ✅ **Abandoned Cart Recovery** - Track cart updates and checkout abandonment
- ✅ **Reliable Queue System** - Exponential backoff retry logic ensures no data loss
- ✅ **Admin Dashboard** - View queue statistics, recent events, and diagnostics

### Advanced Features
- 🔒 **GDPR/Law 25 Compliance** - Consent management for marketing and analytics
- 🌐 **Multi-Store Support** - Compatible with PrestaShop multi-shop setups
- 📊 **Browse Tracking** - Product views, category views, search tracking (optional)
- 🔐 **Privacy Controls** - IP address handling (never/hash/store)
- 📝 **Comprehensive Logging** - Debug mode with configurable log levels
- ⚡ **Non-Blocking** - Events queued asynchronously, never delay checkout

## 📋 Requirements

- PrestaShop 1.7.6+ or 8.x
- PHP 8.0 or higher
- MySQL/MariaDB
- Outbound HTTPS access to your eSauti instance
- Composer (for dependency installation)

## 📦 Installation

See the complete [Installation Guide](README_INSTALL.md) for detailed instructions.

### Quick Install

```bash
# 1. Navigate to your PrestaShop modules directory
cd /path/to/prestashop/modules/

# 2. Clone or upload this repository
git clone https://github.com/esauti/ps_esauti.git
# OR upload the ps_esauti folder via FTP

# 3. Install dependencies
cd ps_esauti
composer install --no-dev

# 4. Install via PrestaShop Admin
# Go to: Modules → Module Manager → Search "eSauti" → Install

# 5. Configure
# Go to: Modules → Module Manager → eSauti → Configure
# Enter your eSauti Base URL and Bearer Token

# 6. Set up cron job (example)
# */5 * * * * curl -s "https://yourstore.com/modules/ps_esauti/cron.php?token=YOUR_TOKEN"
```

## 🎯 Events Captured

| Event Type | Description | PrestaShop Hook |
|------------|-------------|-----------------|
| `order.created` | Order placed | `actionValidateOrder` |
| `order.paid` | Payment completed | `actionOrderStatusPostUpdate` |
| `order.fulfilled` | Order delivered | `actionOrderStatusPostUpdate` |
| `order.cancelled` | Order cancelled | `actionOrderStatusPostUpdate` |
| `order.refunded` | Order refunded | `actionOrderStatusPostUpdate` |
| `customer.created` | New customer registered | `actionCustomerAccountAdd` |
| `customer.updated` | Customer profile updated | `actionCustomerAccountUpdate` |
| `customer.subscribed` | Newsletter subscription | `actionNewsletterRegistration` |
| `cart.updated` | Cart contents changed | `actionCartSave` |
| `checkout.started` | Customer reaches checkout | `displayBeforeCarrier` |
| `product.viewed` | Product page viewed | JavaScript tracking |
| `category.viewed` | Category browsed | JavaScript tracking |
| `search.performed` | Store search executed | JavaScript tracking |

## 🔧 Configuration

### Connection Settings
- **eSauti Base URL**: Your eSauti instance URL
- **Bearer Token**: Integration token from eSauti
- **Enable Integration**: Master on/off switch

### Data & Tracking
- Enable/disable order, customer, cart, and browse events
- Include product categories and tags
- IP address handling (never/hash/store)

### Consent & Compliance
- Require marketing consent before sending events
- Require analytics consent for browse tracking
- GDPR/Law 25 compliant

### Queue & Reliability
- Configurable retry attempts (default: 10)
- Exponential backoff strategy
- Batch processing (default: 20 events per run)
- Automatic cleanup of old events

## 📊 Event Payload Structure

All events follow a standardized envelope format:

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
    "ps_customer_id": 123
  },
  "consent": {
    "marketing": true,
    "analytics": true
  },
  "context": {
    "user_agent": "...",
    "ip": "hashed_or_null",
    "utm": { ... }
  },
  "data": {
    // Event-specific data
  }
}
```

## 🔍 Troubleshooting

### Events Not Being Sent

1. ✅ Verify module is **Enabled** in configuration
2. ✅ Test connection is successful
3. ✅ Check **Queue Statistics** for pending events
4. ✅ Verify cron job is running
5. ✅ Review error messages in **Recent Events** table

### High Number of Failed Events

1. ✅ Verify eSauti instance is accessible
2. ✅ Check Bearer Token is correct
3. ✅ Review error messages in queue table
4. ✅ Check eSauti logs for rejected requests

### Browse Tracking Not Working

1. ✅ Enable **Browse Tracking** in settings
2. ✅ Check browser console for JavaScript errors
3. ✅ Verify AJAX endpoint is accessible
4. ✅ Check consent settings aren't blocking events

## 📚 Documentation

- **[Installation Guide](README_INSTALL.md)** - Complete installation and configuration instructions
- **[Developer Guide](DEVELOPER_GUIDE.md)** - Technical documentation for developers
- **[Implementation Summary](IMPLEMENTATION_SUMMARY.md)** - Project overview and architecture

## 🔐 Security

- SQL injection prevention via `pSQL()` sanitization
- XSS prevention with Smarty escape filters
- CSRF protection using PrestaShop tokens
- Secure cron endpoint with authentication token
- Configurable IP address privacy (hash/anonymize)
- Consent-based event filtering

## 🤝 Support

- 📧 Email: support@esauti.com
- 📖 Documentation: https://docs.esauti.com/prestashop
- 🐛 Issues: [GitHub Issues](https://github.com/esauti/ps_esauti/issues)

## 📝 License

Proprietary - © 2025 eSauti Team. All rights reserved.

## 🙏 Credits

Built with ❤️ by the eSauti Team

Based on the eSauti WooCommerce plugin specification, adapted for PrestaShop.

---

**Version**: 1.0.0 | **Last Updated**: December 28, 2025

