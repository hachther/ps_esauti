<?php
/**
 * eSauti Dispatcher
 * Sends events from queue to eSauti API
 */

namespace PsEsauti\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use PsEsauti\Repository\QueueRepository;

class Dispatcher
{
    /**
     * @var \Ps_Esauti
     */
    protected $module;

    /**
     * @var QueueRepository
     */
    protected $queueRepository;

    /**
     * @var Logger
     */
    protected $logger;

    /**
     * @var Client
     */
    protected $httpClient;

    public function __construct($module)
    {
        $this->module = $module;
        $this->queueRepository = new QueueRepository();
        $this->logger = new Logger($module);

        $this->httpClient = new Client([
            'timeout' => 30,
            'connect_timeout' => 10,
            'verify' => false,  // Disable SSL certificate verification (use for dev/testing only)
        ]);
    }

    /**
     * Process queue and send events
     */
    public function processQueue()
    {
        if (!$this->module->isConfigured()) {
            $this->logger->warning('Module not configured, skipping queue processing');
            return 0;
        }

        $batchSize = (int)$this->module->getConfigValue('ESAUTI_BATCH_SIZE', 20);
        $maxAttempts = (int)$this->module->getConfigValue('ESAUTI_RETRY_MAX', 10);

        $events = $this->queueRepository->getPendingEvents($batchSize);
        $processed = 0;

        foreach ($events as $event) {
            try {
                $this->queueRepository->markProcessing($event['event_id']);

                $payload = json_decode($event['payload'], true);

                // Check consent before sending
                if (!$this->checkConsent($payload)) {
                    $this->logger->info('Event skipped due to consent requirements', [
                        'event_id' => $event['event_id'],
                        'event_type' => $event['event_type'],
                    ]);
                    $this->queueRepository->markDelivered($event['event_id']);
                    $processed++;
                    continue;
                }

                $result = $this->sendEvent($payload);

                if ($result['success']) {
                    $this->queueRepository->markDelivered($event['event_id']);
                    $this->logger->info('Event delivered', [
                        'event_id' => $event['event_id'],
                        'event_type' => $event['event_type'],
                    ]);
                    $processed++;
                } else {
                    $this->queueRepository->markFailed(
                        $event['event_id'],
                        $result['error'],
                        $maxAttempts
                    );
                    $this->logger->error('Event delivery failed', [
                        'event_id' => $event['event_id'],
                        'error' => $result['error'],
                        'attempts' => $event['attempts'] + 1,
                    ]);
                }
            } catch (\Exception $e) {
                $this->queueRepository->markFailed(
                    $event['event_id'],
                    $e->getMessage(),
                    $maxAttempts
                );
                $this->logger->error('Exception processing event', [
                    'event_id' => $event['event_id'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Cleanup old events
        $maxAgeDays = (int)$this->module->getConfigValue('ESAUTI_MAX_AGE_DAYS', 7);
        $this->queueRepository->deleteOldPendingEvents($maxAgeDays);
        $this->queueRepository->cleanupOldEvents(30);

        return $processed;
    }

    /**
     * Send event to eSauti
     */
    public function sendEvent(array $payload)
    {
        $baseUrl = rtrim($this->module->getConfigValue('ESAUTI_BASE_URL'), '/');
        $token = $this->module->getConfigValue('ESAUTI_API_KEY');
        $endpoint = $baseUrl . '/api/integrations/prestashop/events';

        try {
            $response = $this->httpClient->post($endpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Content-Type' => 'application/json',
                    'X-eSauti-Source' => 'prestashop',
                    'X-eSauti-Version' => \Ps_Esauti::VERSION,
                ],
                'json' => $payload,
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode >= 200 && $statusCode < 300) {
                return ['success' => true];
            } else {
                return [
                    'success' => false,
                    'error' => 'HTTP ' . $statusCode . ': ' . $response->getReasonPhrase(),
                ];
            }
        } catch (RequestException $e) {
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;

            // Don't retry on client errors (4xx except 429)
            if ($statusCode >= 400 && $statusCode < 500 && $statusCode != 429) {
                return [
                    'success' => false,
                    'error' => 'Client error ' . $statusCode . ': ' . $e->getMessage(),
                    'no_retry' => true,
                ];
            }

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Test connection to eSauti
     */
    public function testConnection()
    {
        $baseUrl = rtrim($this->module->getConfigValue('ESAUTI_BASE_URL'), '/');
        $token = $this->module->getConfigValue('ESAUTI_API_KEY');

        if (empty($baseUrl) || empty($token)) {
            return [
                'success' => false,
                'error' => 'Base URL and token are required',
            ];
        }

        // Try to hit a test endpoint or the events endpoint with a test payload
        $endpoint = $baseUrl . '/api/v1/inbound/ping';

        try {
            $response = $this->httpClient->get($endpoint, [
                'headers' => [
                    'X-eSauti-Api-Key' => $token,
                    'X-eSauti-Source' => 'prestashop',
                ],
                'timeout' => 10,
            ]);

            return ['success' => true];
        } catch (RequestException $e) {
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;

            // 404 is okay - endpoint may not exist but auth worked
            if ($statusCode == 404) {
                return ['success' => true];
            }

            return [
                'success' => false,
                'error' => 'HTTP ' . $statusCode . ': ' . $e->getMessage(),
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check if event should be sent based on consent
     */
    protected function checkConsent(array $payload)
    {
        $eventType = $payload['event']['type'];
        $consent = $payload['consent'];

        // Determine if this is a marketing or analytics event
        $marketingEvents = [
            'customer.created',
            'customer.updated',
            'customer.subscribed',
            'order.created',
            'order.paid',
            'cart.abandoned',
        ];

        $analyticsEvents = [
            'product.viewed',
            'category.viewed',
            'search.performed',
            'cart.updated',
        ];

        $requireMarketingConsent = $this->module->getConfigValue('ESAUTI_REQUIRE_CONSENT_MARKETING');
        $requireAnalyticsConsent = $this->module->getConfigValue('ESAUTI_REQUIRE_CONSENT_ANALYTICS');

        // Check marketing consent
        if ($requireMarketingConsent && in_array($eventType, $marketingEvents)) {
            if (!$consent['marketing']) {
                return false;
            }
        }

        // Check analytics consent
        if ($requireAnalyticsConsent && in_array($eventType, $analyticsEvents)) {
            if (!$consent['analytics']) {
                return false;
            }
        }

        return true;
    }
}

