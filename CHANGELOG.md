# eSauti PrestaShop Module - Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2025-12-28

### Added - Core Features
- Initial release of eSauti for PrestaShop
- Connection to eSauti via Bearer Token authentication
- Test Connection functionality in admin
- Customer lifecycle event tracking (created, updated, subscribed)
- Order lifecycle event tracking (created, paid, fulfilled, cancelled, refunded, failed)
- Complete order context (items, totals, coupons, categories, billing address)
- Product details in events (categories, tags, SKU, pricing)
- Cart event tracking (updated, checkout started)
- Persistent event queue with database storage
- Exponential backoff retry logic for failed events
- Dead letter queue for events exceeding max attempts
- Comprehensive admin dashboard with queue statistics
- Event log viewer in admin interface

### Added - Advanced Features
- Browse event tracking via JavaScript (product viewed, category viewed, search, add-to-cart)
- AJAX endpoint for front-office event capture
- Consent management (marketing and analytics toggles)
- IP address privacy controls (never/hash/store)
- GDPR/Law 25 compliance features
- Multi-shop support (PrestaShop multi-store compatible)
- UTM parameter tracking and persistence
- Visitor ID tracking for anonymous sessions
- Postcode masking in billing addresses

### Added - Reliability & Performance
- Action queue with configurable batch processing
- Automatic cleanup of old delivered events (30 days)
- Automatic marking of old pending events as dead (7 days)
- HTTP client with configurable timeouts (30s total, 10s connect)
- Retry only on appropriate HTTP status codes (avoid 4xx except 429)
- Database indexes for efficient queue queries
- Non-blocking event capture (never delays checkout)

### Added - Administration & Diagnostics
- Comprehensive settings page with organized sections
- Queue statistics display (pending, processing, delivered, failed, dead)
- Recent events table with status and error display
- Resend failed events functionality
- Configurable log levels (error, warning, info, debug)
- Database-backed logging system with event correlation
- Configuration validation and test connection

### Added - Developer Features
- PSR-4 autoloading with Composer
- Guzzle HTTP client for reliable API communication
- Modular architecture (EventBuilder, Dispatcher, QueueRepository, Logger)
- Extensible hook system for custom events
- Comprehensive code documentation
- Security files (index.php) in all directories

### Added - Documentation
- README_INSTALL.md - End-user installation guide
- DEVELOPER_GUIDE.md - Complete technical documentation
- IMPLEMENTATION_SUMMARY.md - Project overview
- README_MODULE.md - Module README for GitHub
- Inline code comments and PHPDoc blocks

### Technical Specifications
- PHP 8.0+ compatibility
- PrestaShop 1.7.6+ and 8.x compatibility
- MySQL/MariaDB support via PrestaShop DB layer
- Guzzle HTTP 7.x for API requests
- Vanilla JavaScript (no jQuery dependency)

### Database Schema
- `ps_esauti_queue` - Event queue with retry logic
- `ps_esauti_contact_link` - Customer to eSauti contact mapping
- `ps_esauti_logs` - Module logs for debugging

### Hooks Implemented
- Order: actionValidateOrder, actionOrderStatusPostUpdate, actionPaymentConfirmation
- Customer: actionCustomerAccountAdd, actionCustomerAccountUpdate, actionNewsletterRegistration
- Cart: actionCartSave, actionCartUpdate, displayBeforeCarrier
- Frontend: displayHeader
- Admin: displayBackOfficeHeader, displayAdminOrder
- Cron: actionCronJob

### Configuration Options
- Connection: Base URL, Auth Mode, Bearer Token, Enable Integration
- Data & Tracking: Order/Customer/Cart/Browse event toggles, Categories toggle, IP handling
- Consent & Compliance: Marketing consent, Analytics consent
- Queue & Reliability: Max retries, Batch size, Max age
- Logs: Log level

### Security Features
- SQL injection prevention (pSQL sanitization)
- XSS prevention (Smarty escape filters)
- CSRF protection (PrestaShop tokens)
- Cron endpoint authentication
- Directory listing prevention
- Consent enforcement

## [Unreleased]

### Planned for v1.1
- OAuth2 authentication support
- Custom field mapping UI
- Webhook receiver for bidirectional sync
- Advanced abandoned cart rules
- Product recommendation events

### Under Consideration
- Integration with PrestaShop GDPR module
- Visual event timeline in admin
- Export/import configuration
- Multi-language admin UI
- A/B test event variants
- Real-time event preview
- GraphQL API support
- Klaviyo-style product feed

---

## Version History

- **1.0.0** (2025-12-28) - Initial release with full feature set

## Support

For questions or issues:
- Email: support@esauti.com
- Documentation: https://docs.esauti.com/prestashop
- GitHub: https://github.com/esauti/ps_esauti

---

**Note**: This module is under active development. Please report any bugs or feature requests through the appropriate channels.

