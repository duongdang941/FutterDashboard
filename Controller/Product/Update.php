<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Product;

use Ecentura\FutterDashboard\Model\ProductUpdateFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Ecentura\FutterDashboard\Model\InventoryLogiFactory;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Customer\Model\Session as CustomerSession;
use Psr\Log\LoggerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class Update extends Action implements HttpPostActionInterface
{
    private RequestInterface $request;
    private JsonFactory $jsonFactory;
    private ProductUpdateFactory $productUpdateFactory;
    private ProductFactory $productFactory;
    private ProductCollectionFactory $productCollectionFactory;
    private ProductUpdateCollectionFactory $productUpdateCollectionFactory;
    private InventoryLogiFactory $inventoryLogiFactory;
    private CustomerSession $customerSession;
    private LoggerInterface $logger;
    private RoleHelper $roleHelper;

    /**
     * Update constructor.
     */
    public function __construct(
        Context                        $context,
        RequestInterface               $request,
        JsonFactory                    $jsonFactory,
        ProductUpdateFactory           $productUpdateFactory,
        ProductFactory                 $productFactory,
        ProductCollectionFactory       $productCollectionFactory,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        InventoryLogiFactory           $inventoryLogiFactory,
        CustomerSession                $customerSession,
        LoggerInterface                $logger,
        RoleHelper                     $roleHelper
    )
    {
        parent::__construct($context);
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->productUpdateFactory = $productUpdateFactory;
        $this->productFactory = $productFactory;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->inventoryLogiFactory = $inventoryLogiFactory;
        $this->customerSession = $customerSession;
        $this->logger = $logger;
        $this->roleHelper = $roleHelper;
    }

    /**
     * Execute action (AJAX).
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();

        try {
            $futterProductsJson = $this->request->getParam('items');

            if (!$futterProductsJson) {
                throw new LocalizedException(__('No data provided.'));
            }

            $futterProducts = json_decode($futterProductsJson, true);
            if (!is_array($futterProducts)) {
                throw new LocalizedException(__('Invalid data format.'));
            }

            $userId = $this->getCurrentUserId();

            if ($userId <= 0) {
                throw new LocalizedException(__('Please login to update products.'));
            }

            $userRole = $this->roleHelper->getCurrentCustomerRole();

            $this->validateProductData($futterProducts, $userId);

            $result = $this->handleProductUpdate($futterProducts, $userId, $userRole);

            if ($result['success']) {
                $result['message'] = __('Product changes saved successfully!')->render();
            }

            return $resultJson->setData($result);

        } catch (LocalizedException $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => 'An error occurred while updating products.'
            ]);
        }
    }

    /**
     * Validate product data before processing
     *
     * @param array $futterProducts
     * @throws LocalizedException
     */
    private function validateProductData(array $futterProducts, $userId)
    {
        $skus = [];
        $duplicateSkus = [];

        foreach ($futterProducts as $futterProduct) {
            if (!isset($futterProduct['product_id']) || !isset($futterProduct['sku'])) {
                continue;
            }

            $sku = trim((string)$futterProduct['sku']);
            if (empty($sku)) {
                continue;
            }

            if (in_array($sku, $skus)) {
                $duplicateSkus[] = $sku;
            } else {
                $skus[] = $sku;
            }
        }

        if (!empty($duplicateSkus)) {
            throw new LocalizedException(__('Duplicate SKUs found in batch: %1', [implode(', ', array_unique($duplicateSkus))]));
        }

        foreach ($futterProducts as $futterProduct) {
            if (!isset($futterProduct['product_id']) || !isset($futterProduct['sku'])) {
                continue;
            }

            $sku = trim((string)$futterProduct['sku']);
            if (empty($sku)) {
                continue;
            }

            $currentProductEntityId = $futterProduct['product_id'];

            $existingProduct = $this->productCollectionFactory->create()
                ->addFieldToFilter('sku', $sku)
                ->addFieldToFilter('entity_id', ['neq' => $currentProductEntityId]);

            $existingProduct = $existingProduct->getFirstItem();

            if ($existingProduct->getId()) {
                throw new LocalizedException(__('SKU "%1" already exists in product ID %2', [$sku, $existingProduct->getId()]));
            }

            $existingUpdate = $this->productUpdateCollectionFactory->create()
                ->addFieldToFilter('sku', $sku)
                ->addFieldToFilter('update_status', 'draft')
                ->addFieldToFilter('original_id', ['neq' => $currentProductEntityId])
                ->addFieldToFilter('requested_by', ['neq' => $userId]);

            $existingUpdate = $existingUpdate->getFirstItem();

            if ($existingUpdate->getId()) {
                throw new LocalizedException(__('SKU "%1" already exists in draft update ID %2', [$sku, $existingUpdate->getId()]));
            }
        }
    }

    /**
     * Handle product updates based on user role
     *
     * @param array $futterProducts
     * @param int $userId
     * @param string $userRole
     * @return array
     */
    private function handleProductUpdate(array $futterProducts, int $userId, string $userRole): array
    {
        $successfulItems = [];
        $failedItems = [];

        foreach ($futterProducts as $futterProduct) {
            if (!isset($futterProduct['product_id'])) {
                continue;
            }

            try {
                $productId = $futterProduct['product_id'];

                $originalProduct = $this->productCollectionFactory->create()
                    ->addFieldToFilter('entity_id', $productId)
                    ->getFirstItem();

                if (!$originalProduct->getId()) {
                    throw new \Exception("Original product with entity_id {$productId} not found in ec_futter_product table. Please create product first.");
                }

                $processedData = $this->processCompositeFields($futterProduct);

                if ($userRole === 'super_admin') {
                    $imagePath = $this->handleImageForUpdate($processedData, $originalProduct);
                    $this->handleSuperAdminUpdate($originalProduct, $processedData, $imagePath, $userId);
                } elseif ($userRole === 'admin') {
                    $imagePath = $this->handleImageForUpdate($processedData, $originalProduct);
                    $this->handleAdminUpdate($originalProduct, $processedData, $imagePath, $userId);
                } elseif ($userRole === 'logistic') {
                    $inventoryLogiData = $futterProduct['inventory_logi'] ?? [];
                    $this->handleLogisticUpdate($originalProduct, $processedData, $userId);
                    $this->handleInventoryLogiData($productId, $inventoryLogiData, $userId);
                }

                $successfulItems[] = $productId;

            } catch (\Exception $e) {
                $failedItems[] = [
                    'product_id' => $productId,
                    'error' => $e->getMessage()
                ];
            }
        }

        return [
            'success' => true,
            'message' => 'Products updated successfully.',
            'successful_items' => $successfulItems,
            'failed_items' => $failedItems
        ];
    }

    /**
     * Handle image logic for update
     *
     * @param array $processedData
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return string|null
     */
    private function handleImageForUpdate(array $processedData, $product)
    {
        $imagePath = $processedData['image'] ?? null;
        $imageStatus = $processedData['image_status'] ?? null;
        $imageTmpName = $processedData['image_tmp_name'] ?? null;

        if ($imagePath && strpos($imagePath, 'futter/temp/product/') === 0) {
            $imagePath = $this->moveTempImageToFinal($imagePath);
        } elseif ($imageStatus === 'delete') {
            $imagePath = null;
        } elseif ($imageStatus === 'update' && $imageTmpName) {
            $imagePath = $this->moveTempImageToFinal($imageTmpName);
        } elseif ($imagePath === '') {
            $imagePath = null;
        } elseif ($imagePath && $imagePath !== '') {
        } else {
            $imagePath = $product->getImage();
        }

        return $imagePath;
    }

    /**
     * Handle super admin update (direct update to main table)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @param array $data
     * @param string|null $imagePath
     * @param int $userId
     */
    private function handleSuperAdminUpdate($product, array $data, $imagePath, int $userId): void
    {
        if (isset($data['edited_fields']) && is_array($data['edited_fields'])) {
            foreach ($data['edited_fields'] as $field) {
                $product->setData($field, $data[$field]);
            }

            $product->setImage($imagePath);
            $product->setUpdateBy($userId);
            $product->setSyncStatus('pending');
            $product->setUpdatedAt(date('Y-m-d H:i:s'));

            $product->save();
        }
    }

    /**
     * Handle admin update (save to update table for approval)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @param array $data
     * @param string|null $imagePath
     * @param int $userId
     */
    private function handleAdminUpdate($product, array $data, $imagePath, int $userId): void
    {
        $existingUpdate = $this->productUpdateCollectionFactory->create()
            ->addFieldToFilter('original_id', $product->getId())
            ->addFieldToFilter('requested_by', $userId)
            ->addFieldToFilter('update_status', 'draft')
            ->getFirstItem();


        $draftDataFields = [
            'name',
            'sku',
            'ean',
            'status',
            'price',
            'sale_price',
            'sale_from',
            'sale_to',
            'outlet_price',
            'outlet_from',
            'outlet_to',
            'cost',
            'logistic_cost',
            'weight',
            'cost',
            'image',
            'qty_adjustment',
            'qty'
        ];

        $editedFields = isset($data['edited_fields']) && is_array($data['edited_fields']) ? $data['edited_fields'] : [];

        $notEditedFields = array_diff($draftDataFields, $editedFields);

        if ($existingUpdate->getId()) {
            if (!empty($editedFields)) {
                foreach ($editedFields as $field) {
                    $existingUpdate->setData($field, $data[$field]);
                }

                if (!empty($notEditedFields)) {
                    foreach ($notEditedFields as $field) {
                        $existingUpdate->setData($field, $product->getData($field));
                    }
                }

                $existingUpdate->setImage($imagePath);
                $existingUpdate->setEditedFields($editedFields);

                $existingUpdate->save();
            }

        } else {
            $productUpdate = $this->productUpdateFactory->create();

            if (!empty($editedFields)) {
                foreach ($editedFields as $field) {
                    $productUpdate->setData($field, $data[$field]);
                }

                if (!empty($notEditedFields)) {
                    foreach ($notEditedFields as $field) {
                        $productUpdate->setData($field, $product->getData($field));
                    }
                }

                $productUpdate->setData('original_id', $product->getId());
                $productUpdate->setData('update_status', 'draft');
                $productUpdate->setData('requested_by', $userId);
                $productUpdate->setData('image', $imagePath);
                $productUpdate->setEditedFields($editedFields);

                $productUpdate->save();
            }
        }
    }

    /**
     * Handle logistic update (only EAN update to update table)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @param array $data
     * @param int $userId
     */
    private function handleLogisticUpdate($product, array $data, int $userId): void
    {
        $existingUpdate = $this->productUpdateCollectionFactory->create()
            ->addFieldToFilter('original_id', $product->getId())
            ->addFieldToFilter('requested_by', $userId)
            ->addFieldToFilter('update_status', 'draft')
            ->getFirstItem();

        if (isset($data['inv_logi_qty'])) {
            $product->setData('inv_logi_qty', $data['inv_logi_qty']);
            $product->save();
        }

        // Get edited fields from request data (for logistic, usually just 'ean')
        $editedFields = isset($data['edited_fields']) ? array_diff($data['edited_fields'], ['inv_logi_qty']) : ['ean'];

        if ($existingUpdate->getId()) {
            $existingUpdate->setEan($data['ean']);

            // Update edited fields if provided
            if (!empty($editedFields)) {
                $existingUpdate->setEditedFields($editedFields);
            }

            $existingUpdate->save();
        } else {
            $productUpdate = $this->productUpdateFactory->create();
            $productUpdate->setData([
                'original_id' => $product->getId(),
                'name' => $product->getName(),
                'sku' => $product->getSku(),
                'ean' => $data['ean'],
                'status' => $product->getStatus(),
                'price' => $product->getPrice(),
                'sale_price' => $product->getSalePrice(),
                'sale_from' => $product->getSaleFrom(),
                'sale_to' => $product->getSaleTo(),
                'outlet_price' => $product->getOutletPrice(),
                'outlet_from' => $product->getOutletFrom(),
                'outlet_to' => $product->getOutletTo(),
                'cost' => $product->getCost(),
                'logistic_cost' => $product->getLogisticCost(),
                'weight' => $product->getWeight(),
                'qty' => $product->getQty(),
                'inv_logi_qty' => $data['inv_logi_qty'],
                'image' => $product->getImage(),
                'update_status' => 'draft',
                'requested_by' => $userId,
            ]);

            // Set edited fields (default to 'ean' for logistic)
            $productUpdate->setEditedFields($editedFields);

            $productUpdate->save();
        }
    }

    /**
     * Process composite fields (sale_price, outlet_price) from object format to individual fields
     *
     * @param array $futterProduct
     * @return array
     */
    private function processCompositeFields(array $futterProduct): array
    {
        $processedData = $futterProduct;

        foreach (['sale_from', 'sale_to', 'outlet_from', 'outlet_to'] as $field) {
            $processedData[$field] = $this->normalizeDate($processedData[$field] ?? '');
        }

        return $processedData;
    }

    private function getCurrentUserId(): int
    {
        return $this->customerSession->isLoggedIn()
            ? (int)$this->customerSession->getCustomerId()
            : 0;
    }

    /**
     * Handle inventory_logi data for a product
     *
     * @param int $productId
     * @param array $inventoryLogiData
     * @param int $userId
     */
    private function handleInventoryLogiData($productId, $inventoryLogiData, $userId): void
    {
        try {
            $existingItems = $this->inventoryLogiFactory->create()->getCollection()
                ->addFieldToFilter('original_id', $productId)
                ->getItems();

            $existingIds = array_map(function ($item) {
                return $item->getId();
            }, $existingItems);

            $processedIds = [];

            foreach ($inventoryLogiData as $inventoryItem) {
                $qty = isset($inventoryItem['qty']) ? (int)$inventoryItem['qty'] : 0;
                $mhd = isset($inventoryItem['mhd']) ? $this->normalizeDate($inventoryItem['mhd']) : null;
                $id = isset($inventoryItem['id']) ? (int)$inventoryItem['id'] : null;

                if (!$qty && !$mhd) {
                    continue;
                }

                if ($id && in_array($id, $existingIds)) {
                    $existingItem = $this->inventoryLogiFactory->create()->load($id);
                    if ($existingItem->getId()) {
                        $existingItem->setQty($qty);
                        $existingItem->setMhd($mhd ?: null);
                        $existingItem->setUpdateBy($userId);
                        $existingItem->setUpdatedAt(date('Y-m-d H:i:s'));
                        $existingItem->save();

                        $processedIds[] = $id;
                    }
                } else {
                    $newItem = $this->inventoryLogiFactory->create();
                    $newItem->setData([
                        'original_id' => $productId,
                        'qty' => $qty,
                        'mhd' => $mhd ?: null,
                        'request_by' => $userId,
                        'update_by' => $userId,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
                    $newItem->save();

                    $processedIds[] = $newItem->getId();
                }
            }

            $itemsToDelete = array_diff($existingIds, $processedIds);
            foreach ($itemsToDelete as $deleteId) {
                $itemToDelete = $this->inventoryLogiFactory->create()->load($deleteId);
                if ($itemToDelete->getId()) {
                    $itemToDelete->delete();
                }
            }

        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Move temp image to final location
     *
     * @param string $tmpName
     * @return string|null
     */
    private function moveTempImageToFinal(string $tmpName): ?string
    {
        try {
            $om = \Magento\Framework\App\ObjectManager::getInstance();
            $media = $om->get(\Magento\Framework\Filesystem::class)
                ->getDirectoryWrite(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA);

            $finalPath = str_replace('futter/temp/product/', 'futter/products/', $tmpName);

            if (!$media->isFile($tmpName)) {
                return null;
            }

            $media->create('futter/products/');
            $media->renameFile($tmpName, $finalPath);

            return $finalPath;

        } catch (\Exception $e) {
            return null;
        }
    }

    private function normalizeDate($value): string
    {
        if ($value === null) {
            return '';
        }

        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }

        $normalized = str_replace('/', '.', $value);
        $formats = ['Y-m-d', 'd.m.Y', 'd-m-Y'];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $normalized);
            if ($date instanceof \DateTimeInterface) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('Y-m-d H:i:s', $timestamp);
        }

        return $value;
    }
}
