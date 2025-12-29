<?php
/**
 * eSauti Logger
 * Handles logging to database
 */

namespace PsEsauti\Service;

use Db;

class Logger
{
    const LEVEL_ERROR = 'error';
    const LEVEL_WARNING = 'warning';
    const LEVEL_INFO = 'info';
    const LEVEL_DEBUG = 'debug';

    /**
     * @var \Ps_Esauti
     */
    protected $module;

    protected $levels = [
        self::LEVEL_ERROR => 0,
        self::LEVEL_WARNING => 1,
        self::LEVEL_INFO => 2,
        self::LEVEL_DEBUG => 3,
    ];

    public function __construct($module)
    {
        $this->module = $module;
    }

    /**
     * Log an error message
     */
    public function error($message, array $context = [])
    {
        $this->log(self::LEVEL_ERROR, $message, $context);
    }

    /**
     * Log a warning message
     */
    public function warning($message, array $context = [])
    {
        $this->log(self::LEVEL_WARNING, $message, $context);
    }

    /**
     * Log an info message
     */
    public function info($message, array $context = [])
    {
        $this->log(self::LEVEL_INFO, $message, $context);
    }

    /**
     * Log a debug message
     */
    public function debug($message, array $context = [])
    {
        $this->log(self::LEVEL_DEBUG, $message, $context);
    }

    /**
     * Log a message
     */
    protected function log($level, $message, array $context = [])
    {
        $configuredLevel = $this->module->getConfigValue('ESAUTI_LOG_LEVEL', self::LEVEL_ERROR);

        // Check if we should log this level
        if ($this->levels[$level] > $this->levels[$configuredLevel]) {
            return;
        }

        $eventId = isset($context['event_id']) ? $context['event_id'] : null;
        $contextJson = !empty($context) ? json_encode($context) : null;

        $data = [
            'level' => pSQL($level),
            'message' => pSQL($message),
            'context' => pSQL($contextJson),
            'event_id' => $eventId ? pSQL($eventId) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        try {
            Db::getInstance()->insert('esauti_logs', $data);
        } catch (\Exception $e) {
            // Fail silently - don't break functionality if logging fails
            error_log('eSauti Logger error: ' . $e->getMessage());
        }
    }

    /**
     * Get recent logs
     */
    public function getRecentLogs($limit = 100, $level = null)
    {
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . 'esauti_logs`';

        if ($level) {
            $sql .= ' WHERE level = "' . pSQL($level) . '"';
        }

        $sql .= ' ORDER BY created_at DESC LIMIT ' . (int)$limit;

        return Db::getInstance()->executeS($sql);
    }

    /**
     * Clear old logs
     */
    public function clearOldLogs($daysOld = 30)
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));

        return Db::getInstance()->delete(
            'esauti_logs',
            'created_at < "' . $cutoffDate . '"'
        );
    }
}

