<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Order;

use Ecentura\FutterDashboard\Controller\AbstractDashboard;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Ecentura\FutterDashboard\Model\SupplierOrderFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Model\ProductFactory as EcProductFactory;
use Ecentura\FutterDashboard\Model\ProductUpdateFactory as EcProductUpdateFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

class UpdateStatus extends AbstractDashboard implements HttpPostActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * @var SupplierOrderFactory
     */
    protected $supplierOrderFactory;

    protected $ecProductFactory;

    /**
     * @var EcProductUpdateFactory
     */
    protected $productUpdateFactory;

    /**
     * @var ProductRepositoryInterface
     */
    protected $productRepository;

    /**
     * @var StockRegistryInterface
     */
    protected $stockRegistry;

    /**
     * @var LoggerInterface
     */
    protected $_logger;

    /**
     * Constructor
     *
     * @param \\Magento\\Framework\\App\\Action\\Context $context
     * @param \\Magento\\Customer\\Model\\Session $customerSession
     * @param RedirectFactory $resultRedirectFactory
     * @param PageFactory $resultPageFactory
     * @param ManagerInterface $messageManager
     * @param RoleHelper $roleHelper
     * @param JsonFactory $resultJsonFactory
     * @param SupplierOrderFactory $supplierOrderFactory
     * @param EcProductFactory $ecProductFactory
     * @param EcProductUpdateFactory $productUpdateFactory
     * @param ProductRepositoryInterface $productRepository
     * @param StockRegistryInterface $stockRegistry
     * @param CacheInterface $cache
     * @param SerializerInterface $serializer
     * @param LoggerInterface $logger
     */
    /**
     * @var CacheInterface
     */
    private $cache;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Customer\Model\Session       $customerSession,
        RedirectFactory                       $resultRedirectFactory,
        PageFactory                           $resultPageFactory,
        ManagerInterface                      $messageManager,
        RoleHelper                            $roleHelper,
        JsonFactory                           $resultJsonFactory,
        SupplierOrderFactory                  $supplierOrderFactory,
        EcProductFactory                      $ecProductFactory,
        EcProductUpdateFactory                $productUpdateFactory,
        ProductRepositoryInterface            $productRepository,
        StockRegistryInterface                $stockRegistry,
        CacheInterface                        $cache,
        SerializerInterface                   $serializer,
        LoggerInterface                       $logger
    )
    {
        $this->resultJsonFactory = $resultJsonFactory;
        $this->supplierOrderFactory = $supplierOrderFactory;
        $this->ecProductFactory = $ecProductFactory;
        $this->productUpdateFactory = $productUpdateFactory;
        $this->productRepository = $productRepository;
        $this->stockRegistry = $stockRegistry;
        $this->cache = $cache;
        $this->serializer = $serializer;
        $this->_logger = $logger;
        parent::__construct($context, $customerSession, $resultRedirectFactory, $resultPageFactory, $messageManager, $roleHelper);
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->resultJsonFactory->create();

        try {
            // Check access permissions - logistic only
            $this->checkOrderStatusUpdatePermission();

            $orderId = $this->getRequest()->getParam('order_id');
            $status = $this->getRequest()->getParam('status');

            if (!$orderId) {
                throw new LocalizedException(__('Order ID is required.'));
            }

            $supplierOrder = $this->supplierOrderFactory->create()->load($orderId);
            if (!$supplierOrder->getId()) {
                throw new LocalizedException(__('Order not found.'));
            }

            if ($status !== null && $status == '1') {
                $newStatus = 'complete';
                $this->applyReceiptIncrease((int)$supplierOrder->getOriginalId(), (int)$supplierOrder->getQty());
                $supplierOrder->setDeliveredDate(date('Y-m-d H:i:s'));
            } else {
                $newStatus = 'pending';
                $this->applyDeliveredDecrease((int)$supplierOrder->getOriginalId(), (int)$supplierOrder->getQty());
            }

            $supplierOrder->setStatus($newStatus);
            $supplierOrder->save();

            // Log order status change
            $this->logOrderStatusChange($supplierOrder, $newStatus);

            $resultJson->setData([
                'success' => true,
                'message' => __('Order status updated successfully.'),
                'new_status' => $newStatus
            ]);

        } catch (LocalizedException $e) {
            $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            $this->_logger->error('Error updating order status: ' . $e->getMessage());
            $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while updating order status.')
            ]);
        }

        return $resultJson;
    }

    /**
     * Check general permissions to update order status
     *
     * @throws \\Magento\\Framework\\Exception\\AuthorizationException
     */
    private function checkOrderStatusUpdatePermission()
    {
        $userId = $this->customerSession->getCustomerId();
        if (!$userId) {
            throw new \Magento\Framework\Exception\AuthorizationException(__('Unauthorized access. Please log in.'));
        }

        $userRole = $this->roleHelper->getCurrentCustomerRole();
        $allowedRoles = ['logistic']; // Logistic only

        if (!in_array($userRole, $allowedRoles)) {
            throw new \Magento\Framework\Exception\AuthorizationException(__('You do not have permission to update order status.'));
        }
    }

    /**
     * Check permission to update a specific order status
     *
     * @param \\Ecentura\\FutterDashboard\\Model\\SupplierOrder $supplierOrder
     * @throws \\Magento\\Framework\\Exception\\AuthorizationException
     */
    private function validateOrderStatusUpdatePermission($supplierOrder)
    {
        $userId = $this->customerSession->getCustomerId();
        $userRole = $this->roleHelper->getCurrentCustomerRole();

        // Logistic can only update their own orders
        if ($userRole === 'logistic' && $supplierOrder->getRequestBy() !== $userId) {
            throw new \Magento\Framework\Exception\AuthorizationException(__('You can only update your own order status.'));
        }
    }

    /**
     * Log order status change
     *
     * @param \\Ecentura\\FutterDashboard\\Model\\SupplierOrder $supplierOrder
     * @param string $newStatus
     */
    private function logOrderStatusChange($supplierOrder, $newStatus)
    {
        $userId = $this->customerSession->getCustomerId();
        $userRole = $this->roleHelper->getCurrentCustomerRole();

        $this->_logger->info('Order status updated', [
            'order_id' => $supplierOrder->getId(),
            'old_status' => $supplierOrder->getStatus(),
            'new_status' => $newStatus,
            'updated_by_user_id' => $userId,
            'updated_by_user_role' => $userRole
        ]);
    }

    /**
     * Update quantity for product in both custom table and Magento 2
     * Ensures synchronization between Magento 2 and custom table
     *
     * @param int $originalId
     * @param float $qty
     */
    /**
     * Update quantity for product in both custom table and Magento 2
     * Ensures synchronization between Magento 2 and custom table
     *
     * @param int $originalId
     * @param float $qty
     * @throws \Exception
     */
    public function updateQtyForProduct($originalId, $qty = 0)
    {
        // Validate and sanitize inputs
        list($originalId, $qty) = $this->validateInputs($originalId, $qty);

        // Load product and check access permissions
        $product = $this->loadCustomProduct($originalId);
        $magentoProductId = $product->getProductId();
        $magentoUpdated = false;

        try {
            // Update Magento product quantity if mapped
            $newProductQty = (int)$product->getQty() + (int)$qty;
            $newInvLogiQty = (int)$product->getInvLogiQty() + (int)$qty;
            $stockItem = $this->stockRegistry->getStockItem($magentoProductId);
            $magentoQty = 0;

            if ($magentoProductId && $stockItem) {
                $magentoQty = $stockItem->getQty();
                $magentoNewQty = max(0, $magentoQty + $qty);
                $newProductQty = $magentoNewQty;
                $stockItem->setQty($magentoNewQty);
                $stockItem->setIsInStock($magentoNewQty > 0);
                $this->stockRegistry->updateStockItemBySku(
                    $this->productRepository->getById($magentoProductId)->getSku(),
                    $stockItem
                );

                $this->_logger->info('Magento product quantity updated safely', [
                    'product_id' => $magentoProductId,
                    'old_qty' => $stockItem->getQty(),
                    'new_qty' => $magentoNewQty,
                ]);

                $magentoUpdated = true;
            }

            $product->setQty(max(0, $newProductQty));
            $product->setInvLogiQty(max(0, $newInvLogiQty));
            $product->setSyncStatus('pending');
            $product->save();

        } catch (\Exception $e) {
            $this->handleQuantityUpdateError($e, $magentoUpdated, $originalId, (int)$magentoProductId, $magentoQty, $qty);
            throw $e;
        }
    }

    /**
     * Validate input parameters
     *
     * @param int $originalId
     * @param float $qty
     * @throws \InvalidArgumentException
     */
    private function validateInputs($originalId, $qty)
    {
        // Validate product ID
        if (!is_numeric($originalId) || $originalId <= 0) {
            throw new \InvalidArgumentException(__('Invalid product ID: %1', $originalId));
        }

        // Validate quantity
        if (!is_numeric($qty)) {
            throw new \InvalidArgumentException(__('Invalid quantity: %1', $qty));
        }

        // Sanitize and convert inputs
        $originalId = (int)$originalId;
        $qty = (float)abs($qty);  // Ensure positive quantity

        // Additional validation for quantity
        if ($qty > 1000) {  // Prevent unreasonably large quantity updates
            throw new \InvalidArgumentException(__('Quantity exceeds maximum allowed limit: %1', $qty));
        }

        return [$originalId, $qty];
    }

    /**
     * Load custom product
     *
     * @param int $originalId
     * @return \Ecentura\FutterDashboard\Model\Product
     * @throws \Exception
     */
    private function loadCustomProduct($originalId)
    {
        $product = $this->ecProductFactory->create()->load($originalId);

        if (!$product->getId()) {
            throw new \Exception(__('Custom product not found with ID: %1', $originalId));
        }

        return $product;
    }


    /**
     * Handle quantity update errors
     *
     * @param \Exception $e
     * @param bool $magentoUpdated
     * @param int $originalId
     * @param int $magentoProductId
     * @param float $originalMagentoQty
     * @param float $qty
     */
    private function handleQuantityUpdateError($e, $magentoUpdated, $originalId, $magentoProductId, $originalMagentoQty, $qty)
    {
        if ($magentoUpdated) {
            $this->rollbackMagentoQuantity($originalId, $magentoProductId, $originalMagentoQty);
        }

        $this->_logger->error(__('Error updating product quantity: %1', $e->getMessage()), [
            'original_id' => $originalId,
            'qty' => $qty,
            'magento_updated' => $magentoUpdated
        ]);
    }

    /**
     * Rollback Magento product quantity
     *
     * @param int $originalId
     * @param int $magentoProductId
     * @param float $originalMagentoQty
     */
    private function rollbackMagentoQuantity($originalId, $magentoProductId, $originalMagentoQty)
    {
        try {
            $stockItem = $this->stockRegistry->getStockItem($magentoProductId);
            $magentoProduct = $this->productRepository->getById($magentoProductId);

            $stockItem->setQty($originalMagentoQty);
            $this->stockRegistry->updateStockItemBySku($magentoProduct->getSku(), $stockItem);

            $this->_logger->info(__('Rolled back Magento quantity to: %1', $originalMagentoQty), [
                'original_id' => $originalId,
                'magento_product_id' => $magentoProductId
            ]);
        } catch (\Exception $rollbackException) {
            $this->_logger->error(__('Failed to rollback Magento quantity: %1', $rollbackException->getMessage()), [
                'original_id' => $originalId,
                'magento_product_id' => $magentoProductId,
                'original_qty' => $originalMagentoQty
            ]);
        }
    }
    /**
     * Receipt increase logic for order_in_progress card
     * Add qty to both Magento 2 and custom product table with synchronization
     */
    private function applyReceiptIncrease(int $originalId, int $qty): void
    {
        // Update both custom and Magento (if mapped) with synchronization
        $this->updateQtyForProduct($originalId, $qty);
    }

    /**
     * Delivered decrease logic for order_delivered card
     * - Decrease qty: only update inv_logi_qty immediately and create a pending request for super admin approval to decrease qty
     */
    private function applyDeliveredDecrease(int $originalId, int $qty): void
    {
        // Load product
        $product = $this->loadCustomProduct($originalId);

        // Only inv_logi_qty is decreased immediately
        $product->setInvLogiQty((int)$product->getQtyAdjustment() - $qty);
        $product->save();

        // Create a pending ProductUpdate request to decrease qty (absolute target value)
        try {
            $newQtyAdjustment = (int)$product->getQtyAdjustment() - $qty;

            $update = $this->productUpdateFactory->create();
            $update->setData([
                'original_id'   => $product->getId(),
                'name'          => $product->getName(),
                'sku'           => $product->getSku(),
                'ean'           => $product->getEan(),
                'status'        => $product->getStatus(),
                'price'         => $product->getPrice(),
                'sale_price'    => $product->getSalePrice(),
                'sale_from'     => $product->getSaleFrom(),
                'sale_to'       => $product->getSaleTo(),
                'outlet_price'  => $product->getOutletPrice(),
                'outlet_from'   => $product->getOutletFrom(),
                'outlet_to'     => $product->getOutletTo(),
                'cost'          => $product->getCost(),
                'logistic_cost' => $product->getLogisticCost(),
                'weight'        => $product->getWeight(),
                'qty'           => $product->getQty(),
                'qty_adjustment' => -$qty,
                'image'         => $product->getImage(),
                'update_status' => 'pending',
                'requested_by'  => (int)$this->customerSession->getCustomerId(),
                'priority'      => 'medium',
            ]);

            $update->setEditedFields(['qty_adjustment']);

            $update->save();

            if ($this->_logger) {
                $this->_logger->info('Created pending qty decrease request', [
                    'original_id' => $originalId,
                    'target_qty_adjustment'  => $newQtyAdjustment,
                ]);
            }
        } catch (\Exception $e) {
            if ($this->_logger) {
                $this->_logger->error('Failed to create qty decrease request: ' . $e->getMessage(), [
                    'original_id' => $originalId,
                ]);
            }
        }
    }
}
