<?php
/**
 * eSauti Cron Controller
 * Can be called externally via: /modules/ps_esauti/cron.php?token=YOUR_SECURE_TOKEN
 */

require_once dirname(__FILE__) . '/../../config/config.inc.php';
require_once dirname(__FILE__) . '/../../init.php';
require_once dirname(__FILE__) . '/ps_esauti.php';

// Simple authentication via token
$secureToken = Configuration::get('PS_ESAUTI_CRON_TOKEN');
$providedToken = Tools::getValue('token');

// Generate token if it doesn't exist
if (empty($secureToken)) {
    $secureToken = md5(uniqid(rand(), true));
    Configuration::updateValue('PS_ESAUTI_CRON_TOKEN', $secureToken);
}

// Verify token
if ($providedToken !== $secureToken) {
    header('HTTP/1.1 403 Forbidden');
    die(json_encode([
        'success' => false,
        'error' => 'Invalid token',
        'hint' => 'Add ?token=' . $secureToken . ' to your cron URL'
    ]));
}

try {
    $module = Module::getInstanceByName('ps_esauti');

    if (!$module || !$module->active) {
        throw new Exception('Module not active');
    }

    $dispatcher = new \PsEsauti\Service\Dispatcher($module);
    $processed = $dispatcher->processQueue();

    // Record successful cron execution
    Configuration::updateValue('PS_ESAUTI_CRON_LAST_RUN', date('Y-m-d H:i:s'));

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'processed' => $processed,
        'timestamp' => date('c'),
    ]);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ]);
}

