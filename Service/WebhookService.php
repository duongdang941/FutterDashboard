<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Service;

use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Ecentura\FutterDashboard\Helper\EventLogger;
use Magento\Framework\App\Config\Storage\WriterInterface;

class WebhookService
{
    /**
     * Configuration paths for webhook settings
     */
    private const CONFIG_WEBHOOK_ENABLED = 'futter_dashboard/webhook/enabled';
    private const CONFIG_WEBHOOK_URLS = 'futter_dashboard/webhook/urls';

    /**
     * @var Curl
     */
    private $curl;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var EventLogger
     */
    private $eventLogger;

    /**
     * @var WriterInterface
     */
    private $configWriter;

    /**
     * Webhook event types
     */
    private const EVENT_TYPES = [
        'product_update',
        'product_create',
        'product_delete',
        'inventory_change',
        'order_status_change'
    ];

    /**
     * Constructor
     *
     * @param Curl $curl
     * @param SerializerInterface $serializer
     * @param ScopeConfigInterface $scopeConfig
     * @param EventLogger $eventLogger
     * @param WriterInterface $configWriter
     */
    public function __construct(
        Curl $curl,
        SerializerInterface $serializer,
        ScopeConfigInterface $scopeConfig,
        EventLogger $eventLogger,
        WriterInterface $configWriter
    ) {
        $this->curl = $curl;
        $this->serializer = $serializer;
        $this->scopeConfig = $scopeConfig;
        $this->eventLogger = $eventLogger;
        $this->configWriter = $configWriter;
    }

    /**
     * Check if webhooks are enabled
     *
     * @return bool
     */
    public function isEnabled()
    {
        return $this->scopeConfig->getValue(self::CONFIG_WEBHOOK_ENABLED) === '1';
    }

    /**
     * Get configured webhook URLs
     *
     * @return array
     */
    public function getWebhookUrls()
    {
        $urls = $this->scopeConfig->getValue(self::CONFIG_WEBHOOK_URLS);
        return $urls ? explode(',', $urls) : [];
    }

    /**
     * Add a new webhook URL
     *
     * @param string $url Webhook URL to add
     * @return bool
     */
    public function addWebhookUrl($url)
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $this->eventLogger->logSystemError('Invalid webhook URL', ['url' => $url]);
            return false;
        }

        $urls = $this->getWebhookUrls();
        if (!in_array($url, $urls)) {
            $urls[] = $url;
            $this->configWriter->save(
                self::CONFIG_WEBHOOK_URLS,
                implode(',', $urls)
            );

            $this->eventLogger->logSecurity(
                'webhook_management',
                'Webhook URL added',
                ['url' => $url]
            );

            return true;
        }

        return false;
    }

    /**
     * Remove a webhook URL
     *
     * @param string $url Webhook URL to remove
     * @return bool
     */
    public function removeWebhookUrl($url)
    {
        $urls = $this->getWebhookUrls();
        $filteredUrls = array_filter($urls, function($existingUrl) use ($url) {
            return $existingUrl !== $url;
        });

        if (count($urls) !== count($filteredUrls)) {
            $this->configWriter->save(
                self::CONFIG_WEBHOOK_URLS,
                implode(',', $filteredUrls)
            );

            $this->eventLogger->logSecurity(
                'webhook_management',
                'Webhook URL removed',
                ['url' => $url]
            );

            return true;
        }

        return false;
    }

    /**
     * Send webhook notification
     *
     * @param string $eventType Event type
     * @param array $payload Payload data
     * @param int $timeout Timeout in seconds
     */
    public function sendWebhook($eventType, $payload, $timeout = 5)
    {
        // Validate event type
        if (!in_array($eventType, self::EVENT_TYPES)) {
            $this->eventLogger->logSystemError(
                'Invalid webhook event type',
                ['event_type' => $eventType]
            );
            return;
        }

        // Check if webhooks are enabled
        if (!$this->isEnabled()) {
            return;
        }

        $urls = $this->getWebhookUrls();
        if (empty($urls)) {
            return;
        }

        // Prepare payload
        $webhookPayload = [
            'event_type' => $eventType,
            'timestamp' => time(),
            'data' => $payload
        ];

        $jsonPayload = $this->serializer->serialize($webhookPayload);

        // Send to each webhook URL
        foreach ($urls as $url) {
            try {
                $this->curl->setOption(CURLOPT_TIMEOUT, $timeout);
                $this->curl->setOption(CURLOPT_SSL_VERIFYPEER, false);
                $this->curl->addHeader('Content-Type', 'application/json');

                $this->curl->post($url, $jsonPayload);

                $responseCode = $this->curl->getStatus();

                if ($responseCode >= 200 && $responseCode < 300) {
                    $this->eventLogger->logPerformance(
                        'webhook_notification',
                        "Webhook sent successfully to {$url}",
                        [
                            'event_type' => $eventType,
                            'response_code' => $responseCode
                        ]
                    );
                } else {
                    $this->eventLogger->logSystemError(
                        'Webhook notification failed',
                        [
                            'url' => $url,
                            'event_type' => $eventType,
                            'response_code' => $responseCode,
                            'response_body' => $this->curl->getBody()
                        ]
                    );
                }
            } catch (\Exception $e) {
                $this->eventLogger->logSystemError(
                    'Webhook notification error',
                    [
                        'url' => $url,
                        'event_type' => $eventType,
                        'error_message' => $e->getMessage()
                    ]
                );
            }
        }
    }
}
