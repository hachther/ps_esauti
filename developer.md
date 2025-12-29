eSauti for WooCommerce (WordPress Plugin) — Developer README

1) Goal

eSauti for WooCommerce connects a WordPress + WooCommerce store to eSauti (Mautic-based marketing automation) to:
•	capture key e-commerce + customer lifecycle events
•	enrich contacts inside eSauti
•	trigger segments, campaigns, scoring, and automations
•	optionally track website behavior (views, cart, checkout) with consent controls

This README is a functional + technical spec that developers can use to implement the plugin.

⸻

2) Features

2.1 Core (must-have)
•	Connect store to eSauti (base URL + credentials)
•	Sync customers as contacts (create/update)
•	Send order events (create, paid, fulfilled, refunded, cancelled)
•	Send product & cart context with orders (items, totals, coupons, categories)
•	Retry/queue (don’t lose events if eSauti is down)
•	Logs & diagnostics in WP Admin

2.2 Recommended (high value)
•	Abandoned cart tracking (cart updated + checkout started + recovered)
•	Website event tracking (product viewed, category viewed, search, add-to-cart)
•	Consent mode (Law 25 / GDPR-style toggles + suppression until consent)
•	Mapping UI (choose which Woo fields map to which eSauti contact fields)
•	Multi-store / multi-site support (WordPress multisite compatible)

⸻

3) Compatibility & Requirements
   •	WordPress: 6.x+
   •	WooCommerce: 7.x+ (or latest stable)
   •	PHP: 8.0+
   •	MySQL/MariaDB compatible with WP
   •	Requires outbound HTTPS access to eSauti

Queue engine (recommended):
•	Use Action Scheduler (bundled with WooCommerce) for background jobs + retries.

⸻

4) Data Flow Overview
    1.	Plugin listens to WooCommerce hooks (order/customer/cart lifecycle).
    2.	It builds a normalized Event Payload (JSON).
    3.	Payload goes into a local queue table (status: pending).
    4.	Background runner sends payload to eSauti:
          •	if success → mark delivered
          •	if failure → retry with backoff, keep last_error

Important: “Capture” should never block checkout. Always enqueue first, send async.

⸻

5) eSauti Integration Modes

Mode A (preferred): eSauti “Events Ingest API”

Implement an endpoint in eSauti that accepts ecommerce events in a single format:
•	POST {ESAUTI_BASE}/api/integrations/woocommerce/events
•	Auth: Bearer token (integration token) OR HMAC signature header
•	Response: 202 Accepted + { "received": true, "event_id": "..." }

Why best: simplest, stable, avoids using many Mautic endpoints.

Mode B (fallback): Mautic REST API + Custom “Ecommerce” plugin in eSauti

If eSauti exposes only Mautic-like API:
•	Create/update contact via /api/contacts/new or /api/contacts/{id}/edit
•	Store ecommerce events as:
•	custom objects (preferred if eSauti adds them)
•	or Contact Notes / Timeline events
•	or custom tables managed by an eSauti plugin

⸻

6) Events to Capture

6.1 Customer events

Event Key	When it triggers	Notes
customer.created	new WP user OR Woo customer created	include marketing opt-in
customer.updated	billing/shipping/profile updated	diff optional
customer.logged_in	login event (optional)	only if consent
customer.subscribed / customer.unsubscribed	marketing status change	from WP/checkout checkbox

6.2 Order events

Event Key	Trigger	Woo Hook Examples
order.created	order placed	woocommerce_checkout_order_processed
order.updated	totals/items/status changed	woocommerce_update_order
order.paid	payment completed	woocommerce_payment_complete
order.fulfilled	status completed	woocommerce_order_status_completed
order.cancelled	status cancelled	woocommerce_order_status_cancelled
order.refunded	refund created	woocommerce_order_refunded
order.failed	payment failed	woocommerce_order_status_failed

6.3 Cart / funnel events (recommended)

Event Key	Trigger
cart.updated	items added/removed/qty changed
checkout.started	user reaches checkout
cart.abandoned	no activity after X minutes/hours
cart.recovered	abandoned cart later converts to order

6.4 Product / browse events (optional but powerful)

Event Key	Trigger
product.viewed	product page view
category.viewed	category/archive view
search.performed	store search
coupon.applied	coupon applied in cart/checkout


⸻

7) Event Payload Specification

All events share a common envelope:

{
"source": "woocommerce",
"source_version": "1.0.0",
"store": {
"store_id": "wp-site-1",
"store_url": "https://examplestore.com",
"currency": "CAD",
"timezone": "America/Toronto"
},
"event": {
"type": "order.paid",
"id": "evt_1735329472_12345",
"occurred_at": "2025-12-27T15:12:10-05:00"
},
"identity": {
"email": "alice@example.com",
"phone": "+14165551234",
"wp_user_id": 88,
"wc_customer_id": 88,
"external_ids": {
"order_id": 12345
}
},
"consent": {
"marketing": true,
"analytics": true,
"source": "checkout",
"timestamp": "2025-12-27T15:10:00-05:00"
},
"context": {
"user_agent": "Mozilla/5.0...",
"ip": "hashed_or_removed",
"page_url": "https://examplestore.com/checkout",
"referrer": "https://google.com",
"utm": { "source": "google", "medium": "cpc", "campaign": "winter" }
},
"data": {}
}

7.1 Example: order.paid data

{
"data": {
"order": {
"id": 12345,
"number": "WC-12345",
"status": "processing",
"created_at": "2025-12-27T15:08:10-05:00",
"paid_at": "2025-12-27T15:12:10-05:00",
"currency": "CAD",
"totals": {
"subtotal": 120.00,
"discount": 10.00,
"shipping": 12.00,
"tax": 18.00,
"total": 140.00
},
"payment": {
"method": "stripe",
"title": "Credit Card"
},
"coupons": ["WINTER10"],
"items": [
{
"product_id": 501,
"variation_id": 0,
"sku": "TSHIRT-BLK-M",
"name": "T-Shirt Black M",
"qty": 2,
"price": 60.00,
"categories": ["Apparel"],
"tags": ["Winter"],
"product_url": "https://examplestore.com/product/t-shirt-black"
}
],
"billing": {
"first_name": "Alice",
"last_name": "Doe",
"city": "Québec",
"region": "QC",
"country": "CA",
"postcode": "G1X***"
}
}
}
}


⸻

8) Contact Mapping (Woo → eSauti)

Minimum recommended fields in eSauti contact:
•	email (primary identifier)
•	firstname, lastname
•	phone (optional)
•	country, state, city
•	preferred_language (if available)
•	woocommerce_customer_id (custom field)
•	last_order_date, total_orders, lifetime_value (can be computed or stored)

Mapping UI: Provide a settings page where admin can map:
•	Woo billing fields → eSauti contact fields
•	Custom checkout fields/meta → eSauti custom fields

⸻

9) WordPress Admin Settings (UI Spec)

Create a menu entry:

WooCommerce → Settings → Integrations → eSauti

9.1 Connection
•	eSauti Base URL (required)
•	Auth Mode:
•	Bearer Token
•	OAuth2 Client Credentials (optional)
•	HMAC Signature (advanced)
•	Test Connection button

9.2 Data & Tracking
•	Enable order events (on/off)
•	Enable customer sync (on/off)
•	Enable cart events (on/off)
•	Enable browse tracking (on/off)
•	Include product categories/tags (on/off)
•	Include IP address: Never / Hash / Store (default: Hash or Never)

9.3 Consent & Compliance
•	Require consent before sending:
•	Marketing events
•	Analytics/browse events
•	Default consent state (unset/false)
•	Map consent source:
•	Woo checkout checkbox field key
•	WP cookie consent plugin integration (optional)

9.4 Queue & Reliability
•	Queue mode: Action Scheduler (recommended) / WP Cron
•	Retry policy:
•	max attempts (default 10)
•	backoff strategy (exponential)
•	Batch size (default 20)
•	Max event age to retry (default 7 days)

9.5 Logs
•	Log level: Error / Warning / Info / Debug
•	Download logs (or view table)
•	Re-send failed events button

⸻

10) Storage (Database Tables)

Use dbDelta() on activation.

10.1 Queue table

wp_esauti_queue
•	id bigint PK
•	event_id varchar(64) unique
•	event_type varchar(64)
•	payload longtext (json)
•	status enum(pending,processing,delivered,failed,dead)
•	attempts int default 0
•	next_attempt_at datetime
•	last_error text
•	created_at datetime
•	updated_at datetime

10.2 Optional: customer linkage table

wp_esauti_contact_link
•	id bigint PK
•	wp_user_id bigint null
•	email varchar(190)
•	esauti_contact_id varchar(64)
•	created_at, updated_at

⸻

11) Key WooCommerce Hooks (Implementation Notes)

Orders
•	woocommerce_checkout_order_processed → enqueue order.created
•	woocommerce_payment_complete → enqueue order.paid
•	woocommerce_order_status_changed → map status transitions to events
•	woocommerce_order_refunded → enqueue order.refunded

Customers
•	user_register / woocommerce_created_customer → customer.created
•	profile_update / woocommerce_customer_save_address → customer.updated

Cart / checkout (recommended)
•	woocommerce_add_to_cart → cart.updated (+ item delta)
•	woocommerce_cart_item_removed / qty update → cart.updated
•	Detect checkout start via template hook or JS beacon → checkout.started

⸻

12) Tracking Identity (Very Important)

To connect anonymous browsing → known customer:
•	If you use JS tracking, store a first-party cookie with a generated visitor_id
•	Send that visitor_id inside events until you know the email
•	When an order happens, send both:
•	visitor_id
•	email
So eSauti can merge timelines.

If eSauti uses Mautic-style tracking: optionally load the tracking script and keep the Mautic cookie (mtc_*). If not available, use your own cookie.

⸻

13) Sending Strategy (HTTP + Security)

13.1 Recommended auth
•	Bearer token (integration token) stored in WP options (encrypted if possible)
•	Force HTTPS, validate host, set timeouts

13.2 Headers
•	Authorization: Bearer <token>
•	Content-Type: application/json
•	X-eSauti-Source: woocommerce
•	X-eSauti-Signature: sha256=<hmac> (optional)

13.3 Error handling
•	Retry on: 429, 500, 502, 503, 504, network errors
•	Do not retry on: 400/401/403 (mark failed + show admin notice)

⸻

14) Background Jobs

Option A: Action Scheduler (preferred)
•	Schedule recurring job every 1–5 minutes to flush queue
•	Process N items per run, lock rows with status=processing

Option B: WP-Cron
•	Less reliable; document limitations; still acceptable for MVP

⸻

15) Developer Structure (Suggested Plugin Layout)

esauti-woocommerce/
esauti-woocommerce.php
/includes/
class-admin-settings.php
class-event-builder.php
class-queue-repository.php
class-dispatcher.php
class-wc-hooks.php
class-consent.php
class-logger.php
/assets/
admin.js
admin.css
/languages/
readme.md


⸻

16) Testing Checklist

Unit/Integration
•	Build payload correctly for each event type
•	Consent suppression works (events not sent until allowed)
•	Queue retries + backoff works
•	Duplicate protection: same event_id not reinserted

Manual QA
•	Place test order (COD + Stripe)
•	Refund an order
•	Change order status to completed
•	Update customer address
•	Simulate eSauti downtime (events should remain queued)

⸻

17) Observability & Diagnostics

Provide:
•	“Test Connection” with detailed response
•	“Send Test Event”
•	Queue stats: pending / failed / delivered
•	Last 50 logs (with correlation id = event_id)

⸻

18) Privacy, Law 25 / GDPR-style Guidance (Practical)
    •	Default to data minimization
    •	Do not send analytics/browse events without analytics consent
    •	If you store IP, prefer hashing or truncation
    •	Provide “Delete customer data” helper:
    •	on WP personal data export/erase hooks, also erase plugin linkage + queued personal payloads (where possible)
    •	Keep configurable retention for logs and queue payloads

⸻

19) Versioning
    •	Use SemVer: MAJOR.MINOR.PATCH
    •	Include source_version in payload so eSauti can handle migrations.

⸻

20) Deliverables Expected from Developers
    1.	Working WP plugin with settings UI
    2.	Implemented event capture hooks
    3.	Persistent queue + background dispatcher
    4.	Payloads match this spec
    5.	Basic documentation + screenshots of settings
    6.	Minimal automated tests (optional but recommended)

⸻

If you want, I can also generate:
•	the eSauti-side ingest endpoint spec (validation rules + DB schema + campaign triggers),
•	and a developer task breakdown (tickets, estimates, acceptance criteria) for the plugin implementation.