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
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ProductFactory;
use Magento\Framework\Exception\LocalizedException;

class ProductSyncService
{
    /**
     * Configuration paths for sync settings
     */
    private const CONFIG_SYNC_ENABLED = 'futter_dashboard/product_sync/enabled';
    private const CONFIG_SYNC_EXTERNAL_SYSTEMS = 'futter_dashboard/product_sync/external_systems';

    /**
     * Sync strategies
     */
    private const SYNC_STRATEGIES = [
        'full_sync',     // Complete product data sync
        'partial_sync',  // Only sync changed fields
        'create_only',   // Only sync new products
        'update_only'    // Only update existing products
    ];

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
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var ProductFactory
     */
    private $productFactory;

    /**
     * @var WebhookService
     */
    private $webhookService;

    /**
     * Constructor
     *
     * @param Curl $curl
     * @param SerializerInterface $serializer
     * @param ScopeConfigInterface $scopeConfig
     * @param EventLogger $eventLogger
     * @param WriterInterface $configWriter
     * @param ProductRepositoryInterface $productRepository
     * @param ProductFactory $productFactory
     * @param WebhookService $webhookService
     */
    public function __construct(
        Curl $curl,
        SerializerInterface $serializer,
        ScopeConfigInterface $scopeConfig,
        EventLogger $eventLogger,
        WriterInterface $configWriter,
        ProductRepositoryInterface $productRepository,
        ProductFactory $productFactory,
        WebhookService $webhookService
    ) {
        $this->curl = $curl;
        $this->serializer = $serializer;
        $this->scopeConfig = $scopeConfig;
        $this->eventLogger = $eventLogger;
        $this->configWriter = $configWriter;
        $this->productRepository = $productRepository;
        $this->productFactory = $productFactory;
        $this->webhookService = $webhookService;
    }

    /**
     * Check if product sync is enabled
     *
     * @return bool
     */
    public function isSyncEnabled()
    {
        return $this->scopeConfig->getValue(self::CONFIG_SYNC_ENABLED) === '1';
    }

    /**
     * Get configured external sync systems
     *
     * @return array
     */
    public function getExternalSystems()
    {
        $systems = $this->scopeConfig->getValue(self::CONFIG_SYNC_EXTERNAL_SYSTEMS);
        return $systems ? explode(',', $systems) : [];
    }

    /**
     * Add a new external sync system
     *
     * @param string $systemUrl Sync system URL
     * @param string $syncStrategy Sync strategy
     * @return bool
     */
    public function addExternalSystem($systemUrl, $syncStrategy = 'partial_sync')
    {
        if (!filter_var($systemUrl, FILTER_VALIDATE_URL)) {
            $this->eventLogger->logSystemError('Invalid sync system URL', ['url' => $systemUrl]);
            return false;
        }

        if (!in_array($syncStrategy, self::SYNC_STRATEGIES)) {
            $this->eventLogger->logSystemError('Invalid sync strategy', ['strategy' => $syncStrategy]);
            return false;
        }

        $systems = $this->getExternalSystems();
        $systemConfig = [
            'url' => $systemUrl,
            'strategy' => $syncStrategy
        ];

        if (!in_array($systemUrl, array_column($systems, 'url'))) {
            $systems[] = $systemConfig;
            $this->configWriter->save(
                self::CONFIG_SYNC_EXTERNAL_SYSTEMS,
                $this->serializer->serialize($systems)
            );

            $this->eventLogger->logSecurity(
                'product_sync_management',
                'External sync system added',
                ['url' => $systemUrl, 'strategy' => $syncStrategy]
            );

            return true;
        }

        return false;
    }

    /**
     * Sync product to external systems
     *
     * @param int $productId Product ID to sync
     * @throws LocalizedException
     */
    public function syncProduct($productId)
    {
        if (!$this->isSyncEnabled()) {
            return;
        }

        $product = $this->productRepository->getById($productId);
        $externalSystems = $this->getExternalSystems();

        foreach ($externalSystems as $systemConfig) {
            try {
                $this->sendProductToExternalSystem(
                    $systemConfig['url'],
                    $systemConfig['strategy'],
                    $product
                );
            } catch (\Exception $e) {
                $this->eventLogger->logSystemError(
                    'Product sync failed',
                    [
                        'product_id' => $productId,
                        'system_url' => $systemConfig['url'],
                        'error_message' => $e->getMessage()
                    ]
                );
            }
        }
    }

    /**
     * Send product to an external system
     *
     * @param string $systemUrl External system URL
     * @param string $syncStrategy Sync strategy
     * @param \Magento\Catalog\Api\Data\ProductInterface $product Product to sync
     */
    private function sendProductToExternalSystem($systemUrl, $syncStrategy, $product)
    {
        // Prepare product data based on sync strategy
        $productData = $this->prepareProductData($product, $syncStrategy);

        $this->curl->setOption(CURLOPT_TIMEOUT, 10);
        $this->curl->setOption(CURLOPT_SSL_VERIFYPEER, false);
        $this->curl->addHeader('Content-Type', 'application/json');

        $this->curl->post($systemUrl, $this->serializer->serialize($productData));

        $responseCode = $this->curl->getStatus();

        if ($responseCode >= 200 && $responseCode < 300) {
            $this->eventLogger->logPerformance(
                'product_sync',
                "Product {$product->getId()} synced successfully",
                [
                    'system_url' => $systemUrl,
                    'sync_strategy' => $syncStrategy,
                    'response_code' => $responseCode
                ]
            );

            // Send webhook notification
            $this->webhookService->sendWebhook(
                'product_sync',
                [
                    'product_id' => $product->getId(),
                    'system_url' => $systemUrl,
                    'sync_strategy' => $syncStrategy
                ]
            );
        } else {
            throw new LocalizedException(
                __("Sync failed with status code %1", $responseCode)
            );
        }
    }

    /**
     * Prepare product data based on sync strategy
     *
     * @param \Magento\Catalog\Api\Data\ProductInterface $product
     * @param string $syncStrategy
     * @return array
     */
    private function prepareProductData($product, $syncStrategy)
    {
        $baseData = [
            'id' => $product->getId(),
            'sku' => $product->getSku(),
            'name' => $product->getName(),
            'price' => $product->getPrice(),
            'status' => $product->getStatus()
        ];

        switch ($syncStrategy) {
            case 'full_sync':
                return array_merge($baseData, [
                    'description' => $product->getDescription(),
                    'weight' => $product->getWeight(),
                    'attributes' => $product->getAttributes()
                ]);

            case 'partial_sync':
                // Add only recently changed attributes
                return $baseData;

            case 'create_only':
                // Minimal data for new product creation
                return [
                    'sku' => $product->getSku(),
                    'name' => $product->getName(),
                    'price' => $product->getPrice()
                ];

            case 'update_only':
                // Only send data for updates
                return $baseData;

            default:
                return $baseData;
        }
    }
}
