# Feature: Manual Queue Processing Button

## Overview
Added a new button "Process Queue Now" next to the "Resend Failed Events" button in the admin configuration page to allow administrators to manually trigger queue processing without waiting for the cron job.

## Changes Made

### 1. Added Button Handler (Line ~320)
Added a new handler in the `getContent()` method to detect when the "Process Queue Now" button is clicked:

```php
// Handle manual queue processing
if (Tools::isSubmit('processQueue')) {
    $output .= $this->processQueueManually();
}
```

### 2. Added Processing Method (Lines ~403-424)
Created a new method `processQueueManually()` that:
- Checks if the module is configured
- Creates a Dispatcher instance
- Processes the queue
- Returns appropriate feedback messages

```php
protected function processQueueManually()
{
    try {
        if (!$this->isConfigured()) {
            return $this->displayError($this->l('Module not configured...'));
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
```

### 3. Added Button to Form (Lines ~687-693)
Added the button in the form configuration buttons array:

```php
[
    'type' => 'submit',
    'title' => $this->l('Process Queue Now'),
    'icon' => 'process-icon-next',
    'name' => 'processQueue',
    'class' => 'btn btn-info pull-right',
],
```

## Button Layout (Right to Left)

Now the admin page has three action buttons in this order:

1. **Test Connection** (Gray/Default) - Tests eSauti API connection
2. **Process Queue Now** (Blue/Info) - NEW - Manually processes pending events
3. **Resend Failed Events** (Orange/Warning) - Resets failed events for retry

## Functionality

### What It Does
- Processes pending events in the queue immediately
- Uses the configured batch size (default: 20 events)
- Respects all queue settings (retry logic, max attempts, etc.)
- Shows how many events were processed
- Displays appropriate messages based on results

### Feedback Messages

**Success:**
```
✓ X event(s) processed successfully.
```

**No Events:**
```
⚠ No pending events to process.
```

**Not Configured:**
```
✗ Module not configured. Please configure eSauti connection first.
```

**Error:**
```
✗ Error processing queue: [error message]
```

## Use Cases

### When to Use This Button

1. **Testing** - After creating test orders, process them immediately without waiting for cron
2. **Debugging** - Trigger processing manually to see errors in real-time
3. **Urgent Events** - Process important events immediately rather than waiting 5 minutes for cron
4. **Queue Backed Up** - Manually help clear a backlog of pending events
5. **Development** - Test event delivery during development without cron setup

### Difference from "Resend Failed Events"

| Feature | Process Queue Now | Resend Failed Events |
|---------|------------------|---------------------|
| Purpose | Process pending events | Reset failed events to pending |
| Events Affected | Status = pending | Status = failed |
| Action | Sends events to eSauti | Marks for retry, doesn't send |
| When to Use | Process backlog now | Give failed events another chance |

## Technical Details

### Processing Logic
1. Checks module configuration (base URL, token, enabled)
2. Creates Dispatcher instance
3. Calls `processQueue()` method
4. Processes up to batch_size events (default: 20)
5. Each event:
   - Marked as "processing"
   - Sent to eSauti API
   - Marked as "delivered" on success
   - Marked as "failed" with retry schedule on failure
6. Returns count of successfully processed events

### Configuration Respected
- Batch Size (ESAUTI_BATCH_SIZE) - limits events per run
- Max Retry Attempts (ESAUTI_RETRY_MAX)
- Consent Requirements (ESAUTI_REQUIRE_CONSENT_*)
- Event Type Toggles (ESAUTI_ORDER_EVENTS, etc.)

### Safety Features
- Configuration check before processing
- Exception handling with user-friendly messages
- No double-processing (uses "processing" status)
- Respects queue retry logic
- Doesn't affect cron job operation

## Testing

### Test Scenarios

1. **With Pending Events:**
   - Create a test order
   - Click "Process Queue Now"
   - Should show: "1 event(s) processed successfully."
   - Check queue table - status should be "delivered"

2. **Without Pending Events:**
   - Click "Process Queue Now" when queue is empty
   - Should show: "No pending events to process."

3. **Module Not Configured:**
   - Disable integration or clear credentials
   - Click "Process Queue Now"
   - Should show: "Module not configured..."

4. **API Error:**
   - Configure with wrong credentials
   - Create test event
   - Click "Process Queue Now"
   - Should show error message with details

## Files Modified
- `/Users/hachther/Code/ps_esauti/ps_esauti.php`

## Version
- Added in: December 29, 2025
- Feature: Manual queue processing button

## Related Documentation
- See `DEVELOPER_GUIDE.md` for queue processing details
- See `README_INSTALL.md` for cron setup instructions

