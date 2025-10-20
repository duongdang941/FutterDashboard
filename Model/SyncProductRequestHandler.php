<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Model;

use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as FutterProductCollectionFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\Product\Attribute\Source\Status as CatalogStatus;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Psr\Log\LoggerInterface;

class SyncProductRequestHandler
{
    private LoggerInterface $logger;
    private ProductRepositoryInterface $productRepository;
    private EavConfig $eavConfig;
    private FutterProductCollectionFactory $futterCollectionFactory;
    private Json $jsonSerializer;
    private ProductFactory $productFactory;
    private StockRegistryInterface $stockRegistry;

    public function __construct(
        LoggerInterface                $logger,
        ProductRepositoryInterface     $productRepository,
        EavConfig                      $eavConfig,
        FutterProductCollectionFactory $futterCollectionFactory,
        Json                           $jsonSerializer,
        ProductFactory                 $productFactory,
        StockRegistryInterface         $stockRegistry
    )
    {
        $this->logger = $logger;
        $this->productRepository = $productRepository;
        $this->eavConfig = $eavConfig;
        $this->futterCollectionFactory = $futterCollectionFactory;
        $this->jsonSerializer = $jsonSerializer;
        $this->productFactory = $productFactory;
        $this->stockRegistry = $stockRegistry;
    }

    /**
     * Entry point for queue consumer
     */
    public function process(string $message): void
    {
        try {
            $data = $this->jsonSerializer->unserialize($message);
            $productIds = $data['product_ids'] ?? [];

            if (empty($productIds)) {
                $this->logger->warning('FutterDashboard: Empty product_ids in message');
                return;
            }

            $this->logger->info(sprintf('Syncing %d Futter products', count($productIds)));
            $result = $this->syncProducts($productIds);

            $this->logger->info(sprintf(
                'Sync done. Success: %d | Failed: %d',
                $result['success_count'],
                $result['failed_count']
            ));

            if (!empty($result['failed_list'])) {
                $this->logger->error('Failed products: ' . implode(', ', $result['failed_list']));
            }
        } catch (\Throwable $e) {
            $this->logger->error('FutterDashboard queue error: ' . $e->getMessage());
        }
    }

    /**
     * Loop through and sync each product
     */
    private function syncProducts(array $ids): array
    {
        $summary = [
            'success_count' => 0,
            'failed_count' => 0,
            'failed_list' => []
        ];

        foreach ($ids as $id) {
            try {
                $res = $this->syncSingle((int)$id);
                if ($res['success']) {
                    $summary['success_count']++;
                } else {
                    $summary['failed_count']++;
                    $summary['failed_list'][] = $id;
                }
            } catch (\Throwable $e) {
                $this->logger->error("Unexpected error syncing product ID {$id}: " . $e->getMessage());
                $summary['failed_count']++;
                $summary['failed_list'][] = $id;
                continue;
            }
        }

        return $summary;
    }

    /**
     * Sync a single product record
     */
    private function syncSingle(int $id): array
    {
        $productFutter = $this->futterCollectionFactory->create()
            ->addFieldToFilter('entity_id', $id)
            ->getFirstItem();

        if (!$productFutter->getId()) {
            return $this->fail($productFutter, 'Record not found');
        }

        try {
            $productFutter->setSyncStatus('syncing')
                ->setLastSyncAt(date('Y-m-d H:i:s'))
                ->save();

            $catalogProduct = $this->loadOrCreateCatalogProduct($productFutter);
            $this->mapProductData($catalogProduct, $productFutter);

            $saved = $this->productRepository->save($catalogProduct, true);

            // Update stock quantity
            $qty = (float)$productFutter->getData('qty');
            $stockItem = $this->stockRegistry->getStockItemBySku($saved->getSku());
            $stockItem->setQty($qty);
            $stockItem->setIsInStock($qty > 0);
            $this->stockRegistry->updateStockItemBySku($saved->getSku(), $stockItem);

            $productFutter->setData('product_id', $saved->getId())
                ->setSyncStatus('synced')
                ->setSyncMessage(null)
                ->setLastSyncAt(date('Y-m-d H:i:s'))
                ->save();

            return ['success' => true, 'message' => 'OK'];
        } catch (\Throwable $e) {
            return $this->fail($productFutter, $e->getMessage());
        }
    }

    /**
     * Find Magento product by ID or SKU, otherwise create new
     */
    private function loadOrCreateCatalogProduct($productFutter): Product
    {
        $productId = (int)$productFutter->getData('product_id');
        $sku = (string)$productFutter->getData('sku');

        if ($productId > 0) {
            try {
                return $this->productRepository->getById($productId, false, null, true);
            } catch (NoSuchEntityException $e) {
                // ignore
            }
        }

        if ($sku) {
            try {
                $product = $this->productRepository->get($sku, false, null, true);
                $magentoProductId = (int)$product->getId();

                $existingFutter = $this->futterCollectionFactory->create()
                    ->addFieldToFilter('product_id', $magentoProductId)
                    ->addFieldToFilter('entity_id', ['neq' => $productFutter->getId()])
                    ->getFirstItem();

                if ($existingFutter->getId()) {
                    $newSku = $sku . '-F' . $productFutter->getId();
                    $this->logger->warning(sprintf(
                        'Magento SKU "%s" already linked to Futter #%d → creating new product with SKU "%s"',
                        $sku,
                        $existingFutter->getId(),
                        $newSku
                    ));

                    $product = $this->productFactory->create();
                    $product->setTypeId('simple');
                    $product->setAttributeSetId(
                        (int)$this->eavConfig->getEntityType('catalog_product')->getDefaultAttributeSetId()
                    );
                    $product->setSku($newSku);
                    return $product;
                }

                return $product;

            } catch (NoSuchEntityException $e) {

            }
        }


        $product = $this->productFactory->create();
        $product->setTypeId('simple');
        $product->setAttributeSetId(
            (int)$this->eavConfig->getEntityType('catalog_product')->getDefaultAttributeSetId()
        );
        $product->setSku($sku);

        return $product;
    }

    /**
     * Map Futter table fields → Magento product attributes
     */
    private function mapProductData(Product $catalog, $productFutter): void
    {
        $catalog->setName((string)$productFutter->getData('name'));
        $catalog->setPrice((float)$productFutter->getData('price'));
        $catalog->setWeight((float)$productFutter->getData('weight'));
        $catalog->setVisibility(Visibility::VISIBILITY_BOTH);
        $catalog->setStatus(
                $productFutter->getData('status')
                    ? CatalogStatus::STATUS_ENABLED
                    : CatalogStatus::STATUS_DISABLED
            );

        $catalog->setStoreId(0);
        $catalog->setData('ean', $productFutter->getData('ean'));
        $catalog->setData('cost', $productFutter->getData('cost'));
        $catalog->setData('logistic_cost', $productFutter->getData('logistic_cost'));
        $catalog->setData('sale_price', $productFutter->getData('sale_price'));
        $catalog->setData('sale_from', $productFutter->getData('sale_from'));
        $catalog->setData('sale_to', $productFutter->getData('sale_to'));
        $catalog->setData('outlet_price', $productFutter->getData('outlet_price'));
        $catalog->setData('outlet_from', $productFutter->getData('outlet_from'));
        $catalog->setData('outlet_to', $productFutter->getData('outlet_to'));
    }

    /**
     * Handle failed sync
     */
    private function fail($productFutter, string $msg): array
    {
        if ($productFutter && $productFutter->getId()) {
            $productFutter->setSyncStatus('failed')
                ->setSyncMessage($msg)
                ->setLastSyncAt(date('Y-m-d H:i:s'))
                ->save();
        }

        $this->logger->error("Sync failed for record {$productFutter->getId()}: {$msg}");
        return ['success' => false, 'message' => $msg];
    }
}
