<?php

namespace Ecentura\FutterDashboard\Cron;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\Product\Attribute\Source\Status as CatalogStatus;
use Magento\Framework\Stdlib\StringUtils;
use Psr\Log\LoggerInterface;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as FutterProductCollectionFactory;

class SyncFutterProductCron
{
    protected $logger;
    protected $productRepository;
    protected $productFactory;
    protected $productCollectionFactory;
    protected $futterProductCollectionFactory;
    protected $stringUtils;

    public function __construct(
        LoggerInterface $logger,
        ProductRepositoryInterface $productRepository,
        ProductFactory $productFactory,
        ProductCollectionFactory $productCollectionFactory,
        FutterProductCollectionFactory $futterProductCollectionFactory,
        StringUtils $stringUtils
    ) {
        $this->logger = $logger;
        $this->productRepository = $productRepository;
        $this->productFactory = $productFactory;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->futterProductCollectionFactory = $futterProductCollectionFactory;
        $this->stringUtils = $stringUtils;
    }

    public function execute()
    {
        try {
            $this->logger->info("FutterDashboard SyncFutterProductCron Run");

            // Get products that need to be synced (status = 'pending' or 'syncing')
            $futterProducts = $this->futterProductCollectionFactory->create()
                ->addFieldToFilter('sync_status', ['in' => ['pending', 'syncing']])
                ->setPageSize(50); // Process in batches

            if ($futterProducts->count() == 0) {
                $this->logger->info("No products to sync");
                return;
            }

            $syncedCount = 0;
            $failedCount = 0;

            /** @var \Ecentura\FutterDashboard\Model\Product $futterProduct */
            foreach ($futterProducts as $futterProduct) {
                try {
                    $this->syncSingleProduct($futterProduct);
                    $syncedCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    $this->logger->error("Error syncing product {$futterProduct->getSku()}: " . $e->getMessage());

                    // Update sync status to failed
                    $futterProduct->setSyncStatus('failed');
                    $futterProduct->setSyncMessage($e->getMessage());
                    $futterProduct->setLastSyncAt(date('Y-m-d H:i:s'));
                    $futterProduct->save();
                }
            }

            $this->logger->info("FutterDashboard Sync completed. Synced: $syncedCount, Failed: $failedCount");

        } catch (\Exception $exception) {
            $this->logger->error('Error during FutterDashboard SyncProduct execution: ' . $exception->getMessage());
        }
    }

    private function syncSingleProduct($futterProduct)
    {
        // Mark as syncing
        $futterProduct->setSyncStatus('syncing');
        $futterProduct->setLastSyncAt(date('Y-m-d H:i:s'));
        $futterProduct->save();

        $sku = $futterProduct->getSku();
        $ean = $futterProduct->getEan();

        // Find existing Magento product by SKU or EAN
        $magentoProduct = null;
        $productId = null;

        try {
            $magentoProduct = $this->productRepository->get($sku, false, null, true);
            $productId = (int)$magentoProduct->getId();
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            // Try to find by EAN if SKU not found
            if ($ean) {
                $productCollection = $this->productCollectionFactory->create();
                $productCollection->addAttributeToSelect('*');
                $productCollection->addAttributeToFilter('ean_code', $ean);
                $productCollection->setPageSize(1);

                if ($productCollection->count() > 0) {
                    $magentoProduct = $productCollection->getFirstItem();
                    $productId = (int)$magentoProduct->getId();
                }
            }
        }

        $isNew = false;
        if (!$magentoProduct || !$magentoProduct->getId()) {
            $isNew = true;
            /** @var \Magento\Catalog\Model\Product $magentoProduct */
            $magentoProduct = $this->productFactory->create();
            $magentoProduct->setTypeId('simple');
            $magentoProduct->setAttributeSetId(4); // Default attribute set
            $magentoProduct->setSku($sku);
        }

        // Map fields from ec_futter_product to Magento product
        $magentoProduct->setName($futterProduct->getName());
        $magentoProduct->setPrice($futterProduct->getPrice());
        $magentoProduct->setWeight($futterProduct->getWeight());
        $magentoProduct->setEanCode($ean); // Map ean to ean_code

        // Set status
        $status = $futterProduct->getStatus() ? CatalogStatus::STATUS_ENABLED : CatalogStatus::STATUS_DISABLED;
        $magentoProduct->setStatus($status);

        // Set visibility
        $magentoProduct->setVisibility(Visibility::VISIBILITY_BOTH);

        // Set custom attributes
        if ($futterProduct->getCost()) {
            $magentoProduct->setCost($futterProduct->getCost());
        }

        if ($futterProduct->getLogisticCost()) {
            $magentoProduct->setLogisticCost($futterProduct->getLogisticCost());
        }

        if ($futterProduct->getSalePrice()) {
            $magentoProduct->setSalePrice($futterProduct->getSalePrice());
        }

        if ($futterProduct->getSaleFrom()) {
            $magentoProduct->setSaleFromDate($futterProduct->getSaleFrom());
        }

        if ($futterProduct->getSaleTo()) {
            $magentoProduct->setSaleToDate($futterProduct->getSaleTo());
        }

        if ($futterProduct->getOutletPrice()) {
            $magentoProduct->setOutletPrice($futterProduct->getOutletPrice());
        }

        if ($futterProduct->getOutletFrom()) {
            $magentoProduct->setOutletFromDate($futterProduct->getOutletFrom());
        }

        if ($futterProduct->getOutletTo()) {
            $magentoProduct->setOutletToDate($futterProduct->getOutletTo());
        }

        // Save product
        $magentoProduct = $this->productRepository->save($magentoProduct, true);

        // Update mapping in ec_futter_product
        if ($isNew || !$productId) {
            $futterProduct->setProductId((int)$magentoProduct->getId());
        }

        // Mark as synced
        $futterProduct->setSyncStatus('synced');
        $futterProduct->setLastSyncAt(date('Y-m-d H:i:s'));
        $futterProduct->setSyncMessage(null);
        $futterProduct->save();

        $this->logger->info("Successfully synced product: {$sku}");
    }
}
