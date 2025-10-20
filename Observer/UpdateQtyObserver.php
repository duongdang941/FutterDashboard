<?php

namespace Ecentura\FutterDashboard\Observer;

use Ecentura\FutterDashboard\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Catalog\Model\ProductFactory;
use Magento\InventoryApi\Api\GetSourceItemsBySkuInterface;
use Magento\InventoryApi\Api\SourceRepositoryInterface;
use Psr\Log\LoggerInterface;

class UpdateQtyObserver implements ObserverInterface
{
    protected $productFactory;
    protected $sourceRepository;
    private $getSourceItemsBySku;
    private $productResource;
    private $logger;

    public function __construct(
        ProductResource              $productResource,
        ProductFactory               $productFactory,
        SourceRepositoryInterface    $sourceRepository,
        GetSourceItemsBySkuInterface $getSourceItemsBySku,
        LoggerInterface              $logger
    )
    {
        $this->productResource = $productResource;
        $this->productFactory = $productFactory;
        $this->sourceRepository = $sourceRepository;
        $this->getSourceItemsBySku = $getSourceItemsBySku;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        /** @var \Magento\Catalog\Model\Product $product */
        $product = $observer->getProduct();

        if ($product && $product->getId()) {
            $this->getSourceInventory($product);
        }
    }

    private function getSourceInventory($product)
    {
        $sourceItems = $this->getSourceItemsBySku->execute($product->getSku());

        $totalQty = 0.0;

        if (!empty($sourceItems)) {
            foreach ($sourceItems as $sourceItem) {
                $totalQty += (float)$sourceItem->getQuantity();
            }

            $this->updateFutterProductQty($product->getId(), $totalQty);
        }
    }

    private function updateFutterProductQty(int $productId, float $newQty): void
    {
        $futterProduct = $this->productFactory->create();
        $this->productResource->load($futterProduct, $productId, 'product_id');

        if (!$futterProduct->getId()) {
            $this->logger->warning("Futter product not found for product_id {$productId}");
            return;
        }

        $futterProduct->setQty((int)$newQty);
        $this->productResource->save($futterProduct);
    }
}
