# Real-Time Sending & Cron Status Features

## Overview

Two new features have been added to the eSauti PrestaShop module to improve flexibility and monitoring:

1. **Real-Time Event Sending** - Send events immediately to eSauti instead of queuing
2. **Cron Status Display** - Visual indicator showing if the cron job is working correctly

---

## Feature 1: Real-Time Event Sending

### What It Does

By default, the module queues all events and processes them via a cron job. With real-time sending enabled, events are sent immediately to eSauti when they occur (e.g., when an order is placed, customer registers, etc.).

### When to Use Real-Time Sending

✅ **Recommended for:**
- Low-traffic stores (< 100 orders/day)
- Development and testing environments
- Stores where immediate event delivery is critical
- Stores without reliable cron job access

❌ **Not recommended for:**
- High-traffic stores (> 100 orders/day)
- Stores with performance concerns
- Production sites during peak traffic
- Sites with slow eSauti API response times

### How It Works

**With Real-Time Disabled (Default - Queue Mode):**
1. Event occurs (order placed, customer registered, etc.)
2. Event is added to database queue
3. Cron job processes queue every 5 minutes
4. Events are sent in batches to eSauti
5. Failed events are automatically retried with exponential backoff

**With Real-Time Enabled:**
1. Event occurs (order placed, customer registered, etc.)
2. Event is sent immediately to eSauti API
3. If send succeeds → Event is logged
4. If send fails → Event is queued for retry via cron
5. Cron job still processes any failed events

### Configuration

#### Enable Real-Time Sending

1. Go to: **Marketing → eSauti → Configure**
2. Scroll to: **Queue & Reliability** section
3. Find: **Real-Time Event Sending**
4. Toggle: **Enabled**
5. Click: **Save**

#### Important Notes

⚠️ **Performance Impact:**
- Real-time sending adds a small delay to checkout/registration processes
- Delay depends on eSauti API response time (typically 100-300ms)
- For high-traffic stores, this can impact user experience

⚠️ **Reliability:**
- If eSauti is down, events will be queued automatically
- Failed real-time sends are still retried via cron
- You still need a cron job for retry logic

⚠️ **Best Practice:**
- Start with queue mode (real-time disabled)
- Monitor queue statistics and cron status
- Only enable real-time if needed for your use case

### Technical Details

When real-time sending is enabled, the module:
- Attempts to send each event immediately using `Dispatcher::sendEvent()`
- Logs success/failure for each attempt
- Falls back to queue mode if sending fails
- Still respects all consent and configuration settings

The `handleEvent()` method in `ps_esauti.php` handles the logic:

```php
protected function handleEvent(array $event, $eventType = 'event')
{
    $realtimeEnabled = (bool)$this->getConfigValue('ESAUTI_REALTIME_SEND');
    
    if ($realtimeEnabled) {
        // Send immediately
        try {
            $dispatcher = new \PsEsauti\Service\Dispatcher($this);
            $result = $dispatcher->sendEvent($event);
            
            if ($result['success']) {
                // Success - log it
            } else {
                // Failed - queue for retry
                $this->queueRepository->enqueue($event);
            }
        } catch (Exception $e) {
            // Exception - queue for retry
            $this->queueRepository->enqueue($event);
        }
    } else {
        // Queue for cron processing (default)
        $this->queueRepository->enqueue($event);
    }
}
```

---

## Feature 2: Cron Status Display

### What It Does

The module now displays a visual indicator showing whether the cron job is properly configured and running.

### Status Indicators

The cron status panel shows one of these states:

#### ✅ **Cron Job Working** (Green)
- Cron has run within the last 10 minutes
- Events are being processed automatically
- Everything is working correctly

#### ⚠️ **Cron Job Warning** (Yellow)
- Cron last ran 10-60 minutes ago
- Cron may not be running frequently enough
- Check your crontab configuration

#### ❌ **Cron Job Not Running** (Red)
- Cron hasn't run in over 1 hour
- Cron job may be misconfigured or stopped
- Events are accumulating in queue

#### ⓘ **Real-Time Mode Enabled** (Blue)
- Real-time sending is enabled
- Cron job is optional (but recommended for retries)
- Events are sent immediately

#### ⚠️ **Cron Job Not Configured** (Red)
- Cron has never run
- You need to set up the cron job
- Events are queuing but not being processed

### Information Displayed

The cron status panel shows:

1. **Current Status** - Visual indicator with color-coded alert
2. **Status Message** - Explanation of current state
3. **Cron Job Setup Instructions** - Copy-paste commands for crontab
4. **Cron URL** - The full URL to call for queue processing
5. **Cron Token** - Your unique authentication token
6. **Last Successful Run** - Timestamp of last cron execution
7. **Alternative Option** - Information about real-time mode

### How It Works

#### Cron Execution Tracking

When the cron job runs successfully, it records the execution time:

```php
// In cron.php
Configuration::updateValue('PS_ESAUTI_CRON_LAST_RUN', date('Y-m-d H:i:s'));
```

#### Status Calculation

The `displayCronStatus()` method checks:
- Is real-time mode enabled? → Show info message
- Has cron never run? → Show not configured error
- Time since last run < 10 min? → Show working status
- Time since last run < 60 min? → Show warning
- Time since last run > 60 min? → Show error

### Location

The cron status panel appears:
- **Admin Panel**: Marketing → eSauti → Configure
- **Position**: Above the Queue Statistics panel
- **Visibility**: Always visible when viewing module configuration

### Cron Setup Instructions

The panel provides ready-to-use commands:

**Using curl:**
```bash
*/5 * * * * curl -s "https://yourstore.com/modules/ps_esauti/cron.php?token=YOUR_TOKEN" > /dev/null 2>&1
```

**Using wget:**
```bash
*/5 * * * * wget -q -O - "https://yourstore.com/modules/ps_esauti/cron.php?token=YOUR_TOKEN" > /dev/null 2>&1
```

Copy the command, replace `YOUR_TOKEN` with your actual token, and add to your server's crontab.

---

## Configuration Reference

### New Configuration Options

| Setting | Location | Default | Description |
|---------|----------|---------|-------------|
| **Real-Time Event Sending** | Queue & Reliability | Disabled | Send events immediately instead of queuing |
| **Cron Last Run** | (Hidden) | Empty | Timestamp of last successful cron execution |
| **Cron Token** | (Auto-generated) | Random | Authentication token for cron endpoint |

### Database Configuration Keys

```php
PS_ESAUTI_ESAUTI_REALTIME_SEND  // 0 or 1
PS_ESAUTI_CRON_LAST_RUN         // 'Y-m-d H:i:s' or empty
PS_ESAUTI_CRON_TOKEN            // md5 hash
```

---

## Testing

### Test Real-Time Sending

1. **Enable real-time mode** in settings
2. **Place a test order** in your store
3. **Check immediately** in eSauti for the event
4. **Verify** in module logs that event was sent in real-time

### Test Cron Status

1. **Set up cron job** using the provided command
2. **Wait 5 minutes** for first cron run
3. **Refresh module config page**
4. **Verify** status shows "Cron Job Working" (green)
5. **Check** "Last Successful Run" timestamp is recent

### Test Fallback Behavior

1. **Enable real-time mode**
2. **Temporarily disable eSauti** (or use wrong credentials)
3. **Place a test order**
4. **Verify** event is queued (not sent immediately)
5. **Fix credentials** and run cron
6. **Verify** event is delivered via cron

---

## Troubleshooting

### Real-Time Sending Issues

**Problem:** Orders taking longer to process
- **Solution:** Disable real-time sending, use queue mode

**Problem:** Events not sending in real-time
- **Solution:** Check eSauti API is accessible, verify credentials

**Problem:** Some events sent real-time, others queued
- **Solution:** This is normal behavior when API fails - queued events will be retried

### Cron Status Issues

**Problem:** Status shows "Not Configured" but cron is set up
- **Solution:** Wait for next cron run (up to 5 minutes)
- **Solution:** Manually trigger: Visit cron URL in browser
- **Solution:** Check cron token matches your crontab command

**Problem:** Status shows "Warning" or "Error"
- **Solution:** Check crontab is correct
- **Solution:** Verify cron service is running: `service cron status`
- **Solution:** Check cron logs: `/var/log/cron` or `/var/log/syslog`

**Problem:** Cron token not showing
- **Solution:** Save configuration once to generate token
- **Solution:** Check database: `SELECT value FROM ps_configuration WHERE name = 'PS_ESAUTI_CRON_TOKEN'`

---

## Best Practices

### Recommended Setup

For most stores:
1. ✅ Keep real-time sending **disabled** (default)
2. ✅ Set up cron job to run **every 5 minutes**
3. ✅ Monitor cron status panel regularly
4. ✅ Check queue statistics for backlog
5. ✅ Enable debug logging temporarily if issues occur

### When to Use Real-Time

Only enable real-time if:
- Your store has low traffic (< 100 orders/day)
- Immediate event delivery is critical
- You've tested performance impact
- You understand the tradeoffs

### Monitoring

Check these regularly:
- **Cron Status Panel** - Is cron running?
- **Queue Statistics** - Any backlog building up?
- **Recent Events Table** - Any persistent failures?
- **Module Logs** - Any error patterns?

---

## Files Modified

### Core Module
- `ps_esauti.php` - Added real-time handling logic and cron status method

### Templates
- `views/templates/admin/cron_status.tpl` - New cron status display panel

### Cron Script
- `cron.php` - Now records last successful run timestamp

### Configuration
- Added `ESAUTI_REALTIME_SEND` option
- Added `CRON_LAST_RUN` tracking
- Added `CRON_TOKEN` for authentication

---

## Support

If you encounter issues:
1. Check the troubleshooting section above
2. Review module logs (set Log Level to Debug)
3. Check PrestaShop error logs
4. Contact: support@esauti.com

---

## Version

**Features added in:** Version 1.0.1 (December 29, 2025)
**Requires:** eSauti PrestaShop Module 1.0.0+
**Compatible with:** PrestaShop 1.7.6+ and 8.x

---

## Summary

These two new features provide:
- ✅ Flexibility to choose between queue and real-time sending
- ✅ Visual confirmation that cron job is working
- ✅ Better monitoring and troubleshooting capabilities
- ✅ Improved reliability with automatic fallback
- ✅ Clear setup instructions for cron configuration

Both features work together to give you full control over how events are sent to eSauti while providing visibility into the system's health.

