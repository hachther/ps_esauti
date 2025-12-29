# Fix: Settings Not Persisted on Save

## Problem
Settings were not being saved when submitting the configuration form in the PrestaShop admin panel.

## Root Cause
The `postProcess()` method had a mismatch between:
- **Form field names**: Used full prefix (e.g., `PS_ESAUTI_ESAUTI_BASE_URL`)
- **Value retrieval**: Was looking for unprefixed keys (e.g., `ESAUTI_BASE_URL`)

This caused `Tools::getValue($key)` to return `null` for all fields, so empty values were being saved.

## Fix Applied

### Changed in `postProcess()` method:

**Before:**
```php
foreach ($form_values as $key) {
    $value = Tools::getValue($key);  // Wrong: looking for 'ESAUTI_BASE_URL'
    Configuration::updateValue(self::CONFIG_PREFIX . $key, $value);
}
```

**After:**
```php
foreach ($form_values as $key) {
    // Form field names include the prefix, so we need to use the full key
    $fullKey = self::CONFIG_PREFIX . $key;  // Creates 'PS_ESAUTI_ESAUTI_BASE_URL'
    $value = Tools::getValue($fullKey);     // Now retrieves the correct value
    Configuration::updateValue($fullKey, $value);
}
```

## Additional Fix

Also fixed `uninstallConfig()` method which was calling `Configuration::getMultiple()` without the required `$keys` parameter.

**Before:**
```php
$configs = Configuration::getMultiple(); // Missing required parameter
foreach ($configs as $key => $value) {
    if (strpos($key, self::CONFIG_PREFIX) === 0) {
        Configuration::deleteByName($key);
    }
}
```

**After:**
```php
$configs = [
    'ESAUTI_BASE_URL',
    'ESAUTI_AUTH_MODE',
    // ... all config keys
];

foreach ($configs as $key) {
    Configuration::deleteByName(self::CONFIG_PREFIX . $key);
}
```

## Testing

After this fix:
1. ✅ Configuration values are now correctly retrieved from the form
2. ✅ Settings are properly saved to the database
3. ✅ Values persist after page refresh
4. ✅ Form displays saved values correctly

## Files Modified
- `/Users/hachther/Code/ps_esauti/ps_esauti.php`

## Date
December 29, 2025

