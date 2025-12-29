/<?php
/**
 * eSauti Queue Repository
 * Manages event queue storage and retrieval
 */

namespace PsEsauti\Repository;

use Db;
use DbQuery;

class QueueRepository
{
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_DELIVERED = 'delivered';
    const STATUS_FAILED = 'failed';
    const STATUS_DEAD = 'dead';

    /**
     * Enqueue an event
     */
    public function enqueue(array $event)
    {
        $eventId = $event['event']['id'];
        $eventType = $event['event']['type'];
        $payload = json_encode($event);

        $data = [
            'event_id' => pSQL($eventId),
            'event_type' => pSQL($eventType),
            'payload' => pSQL($payload),
            'status' => self::STATUS_PENDING,
            'attempts' => 0,
            'next_attempt_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        return Db::getInstance()->insert('esauti_queue', $data, false, true, Db::INSERT_IGNORE);
    }

    /**
     * Get pending events ready to be sent
     */
    public function getPendingEvents($limit = 20)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('esauti_queue');
        $sql->where('status = "' . self::STATUS_PENDING . '"');
        $sql->where('next_attempt_at <= "' . date('Y-m-d H:i:s') . '"');
        $sql->orderBy('created_at ASC');
        $sql->limit($limit);

        return Db::getInstance()->executeS($sql);
    }

    /**
     * Mark event as processing
     */
    public function markProcessing($eventId)
    {
        return Db::getInstance()->update(
            'esauti_queue',
            [
                'status' => self::STATUS_PROCESSING,
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            'event_id = "' . pSQL($eventId) . '"'
        );
    }

    /**
     * Mark event as delivered
     */
    public function markDelivered($eventId)
    {
        return Db::getInstance()->update(
            'esauti_queue',
            [
                'status' => self::STATUS_DELIVERED,
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            'event_id = "' . pSQL($eventId) . '"'
        );
    }

    /**
     * Mark event as failed and schedule retry
     */
    public function markFailed($eventId, $error, $maxAttempts = 10)
    {
        $sql = new DbQuery();
        $sql->select('attempts');
        $sql->from('esauti_queue');
        $sql->where('event_id = "' . pSQL($eventId) . '"');

        $result = Db::getInstance()->getRow($sql);
        $attempts = $result ? (int)$result['attempts'] + 1 : 1;

        // Calculate next attempt with exponential backoff
        $backoffMinutes = min(pow(2, $attempts), 1440); // Max 24 hours
        $nextAttempt = date('Y-m-d H:i:s', strtotime("+{$backoffMinutes} minutes"));

        $status = $attempts >= $maxAttempts ? self::STATUS_DEAD : self::STATUS_FAILED;

        return Db::getInstance()->update(
            'esauti_queue',
            [
                'status' => $status,
                'attempts' => (int)$attempts,
                'next_attempt_at' => $nextAttempt,
                'last_error' => pSQL($error),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            'event_id = "' . pSQL($eventId) . '"'
        );
    }

    /**
     * Reset failed events to pending for retry
     */
    public function resetFailedEvents()
    {
        $result = Db::getInstance()->update(
            'esauti_queue',
            [
                'status' => self::STATUS_PENDING,
                'next_attempt_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            'status = "' . self::STATUS_FAILED . '"'
        );

        if ($result) {
            $sql = new DbQuery();
            $sql->select('COUNT(*)');
            $sql->from('esauti_queue');
            $sql->where('status = "' . self::STATUS_PENDING . '"');

            return (int)Db::getInstance()->getValue($sql);
        }

        return 0;
    }

    /**
     * Get queue statistics
     */
    public function getStats()
    {
        $sql = new DbQuery();
        $sql->select('status, COUNT(*) as count');
        $sql->from('esauti_queue');
        $sql->groupBy('status');

        $results = Db::getInstance()->executeS($sql);

        $stats = [
            'pending' => 0,
            'processing' => 0,
            'delivered' => 0,
            'failed' => 0,
            'dead' => 0,
        ];

        foreach ($results as $row) {
            $stats[$row['status']] = (int)$row['count'];
        }

        return $stats;
    }

    /**
     * Get recent events for display
     */
    public function getRecentEvents($limit = 50)
    {
        $sql = new DbQuery();
        $sql->select('id_queue, event_id, event_type, status, attempts, last_error, created_at, updated_at');
        $sql->from('esauti_queue');
        $sql->orderBy('created_at DESC');
        $sql->limit($limit);

        return Db::getInstance()->executeS($sql);
    }

    /**
     * Get event by ID
     */
    public function getEventById($eventId)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('esauti_queue');
        $sql->where('event_id = "' . pSQL($eventId) . '"');

        return Db::getInstance()->getRow($sql);
    }

    /**
     * Delete old delivered events (cleanup)
     */
    public function cleanupOldEvents($daysOld = 30)
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$daysOld} days"));

        return Db::getInstance()->delete(
            'esauti_queue',
            'status = "' . self::STATUS_DELIVERED . '" AND updated_at < "' . $cutoffDate . '"'
        );
    }

    /**
     * Delete events older than max age
     */
    public function deleteOldPendingEvents($maxAgeDays = 7)
    {
        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$maxAgeDays} days"));

        return Db::getInstance()->update(
            'esauti_queue',
            ['status' => self::STATUS_DEAD],
            'status IN ("' . self::STATUS_PENDING . '", "' . self::STATUS_FAILED . '") 
             AND created_at < "' . $cutoffDate . '"'
        );
    }
}

