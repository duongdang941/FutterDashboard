<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Product as ProductResource;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\InventoryApi\Api\GetSourceItemsBySkuInterface;
use Psr\Log\LoggerInterface;

class SyncQtyObserver implements ObserverInterface
{
    private ProductFactory $productFactory;
    private ProductResource $productResource;
    private ProductRepositoryInterface $productRepository;
    private GetSourceItemsBySkuInterface $getSourceItemsBySku;
    private LoggerInterface $logger;

    public function __construct(
        ProductFactory $productFactory,
        ProductResource $productResource,
        ProductRepositoryInterface $productRepository,
        GetSourceItemsBySkuInterface $getSourceItemsBySku,
        LoggerInterface $logger
    ) {
        $this->productFactory = $productFactory;
        $this->productResource = $productResource;
        $this->productRepository = $productRepository;
        $this->getSourceItemsBySku = $getSourceItemsBySku;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        try {
            $eventName = $observer->getEvent()->getName();

            switch ($eventName) {
                case 'sales_order_shipment_save_after':
                    $items = $observer->getEvent()->getShipment()?->getAllItems() ?? [];
                    $sign = -1;
                    break;
                case 'sales_order_cancel_after':
                    $items = $observer->getEvent()->getOrder()?->getAllVisibleItems() ?? [];
                    $sign = +1;
                    break;
                case 'sales_order_creditmemo_save_after':
                    $items = $observer->getEvent()->getCreditmemo()?->getAllItems() ?? [];
                    $sign = +1;
                    break;
                default:
                    return;
            }

            foreach ($items as $item) {
                $productId = (int)$item->getProductId();
                if (!$productId) continue;

                $qtyChange = $sign * (float)$item->getQty();
                $this->updateFutterProductQty($productId, $qtyChange);
            }

        } catch (\Throwable $e) {
            $this->logger->error('FutterDashboard qty observer error: ' . $e->getMessage());
        }
    }

    private function updateFutterProductQty(int $productId, float $qtyChange): void
    {
        $product = $this->productRepository->getById($productId);
        $sku = $product->getSku();

        // 🟢 Lấy tồn thật từ tất cả source của SKU
        $sourceItems = $this->getSourceItemsBySku->execute($sku);
        $currentQty = 0.0;
        foreach ($sourceItems as $sourceItem) {
            $currentQty += (float)$sourceItem->getQuantity();
        }

        $newQty = max(0, $currentQty + $qtyChange);

        // 🟢 Cập nhật qua bảng ec_futter_product
        $futterProduct = $this->productFactory->create();
        $this->productResource->load($futterProduct, $productId, 'product_id');

        if (!$futterProduct->getId()) {
            $this->logger->warning("Futter product not found for product_id {$productId}");
            return;
        }

        $futterProduct->setQty((int)$newQty);
        $this->productResource->save($futterProduct);

        $this->logger->info("Updated ec_futter_product for SKU {$sku}: real_stock={$currentQty}, new_qty={$newQty}");
    }
}
