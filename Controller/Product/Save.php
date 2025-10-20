<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Product;

use Psr\Log\LoggerInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\File\UploaderFactory;
use Ecentura\FutterDashboard\Helper\Upload as UploadHelper;
use Magento\Framework\Filesystem;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\UrlInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as MagentoProductCollectionFactory;
use Magento\Catalog\Model\Product\Gallery\Processor as GalleryProcessor;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Customer\Model\Session as CustomerSession;
use Ecentura\FutterDashboard\Model\ProductUpdateFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Magento\Framework\App\Action\Context;
use Magento\Framework\View\Result\PageFactory;
use Ecentura\FutterDashboard\Model\Config\Source\FutterRole;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;

class Save extends \Ecentura\FutterDashboard\Controller\AbstractDashboard implements HttpPostActionInterface
{
    /**
     */

    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var RedirectFactory
     */
    private $redirectFactory;

    /**
     * @var ManagerInterface
     */
    protected $messageManager;

    /**
     * @var ProductFactory
     */
    private $productFactory;

    /**
     * @var ProductCollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @var UploaderFactory
     */
    private $uploaderFactory;

    /**
     * @var UploadHelper
     */
    private $uploadHelper;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @var UrlInterface
     */
    private $urlBuilder;

    /**
     */

    /**
     * @var ProductRepositoryInterface
     */
    private $productRepository;

    /**
     * @var StockRegistryInterface
     */
    private $stockRegistry;

    /**
     * @var SearchCriteriaBuilder
     */
    private $searchCriteriaBuilder;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var MagentoProductCollectionFactory
     */
    private $magentoProductCollectionFactory;

    /**
     * @var GalleryProcessor
     */
    private $galleryProcessor;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * @var CustomerSession
     */
    protected $customerSession;

    /**
     * @var ProductUpdateFactory
     */
    private $productUpdateFactory;

    /**
     * @var ProductUpdateCollectionFactory
     */
    private $productUpdateCollectionFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var FormKeyValidator
     */
    private $_formKeyValidator;

    /**
     * @param RequestInterface $request
     * @param JsonFactory $jsonFactory
     * @param RedirectFactory $redirectFactory
     * @param ManagerInterface $messageManager
     * @param ProductFactory $productFactory
     * @param ProductCollectionFactory $productCollectionFactory
     * @param UploaderFactory $uploaderFactory
     * @param UploadHelper $uploadHelper
     * @param Filesystem $filesystem
     * @param UrlInterface $urlBuilder
     * @param ProductRepositoryInterface $productRepository
     * @param StockRegistryInterface $stockRegistry
     * @param \Magento\Catalog\Model\ProductFactory $magentoProductFactory
     * @param SearchCriteriaBuilder $searchCriteriaBuilder
     * @param StoreManagerInterface $storeManager
     * @param MagentoProductCollectionFactory $magentoProductCollectionFactory
     * @param GalleryProcessor $galleryProcessor
     * @param RoleHelper $roleHelper
     * @param CustomerSession $customerSession
     * @param ProductUpdateFactory $productUpdateFactory
     * @param ProductUpdateCollectionFactory $productUpdateCollectionFactory
     */
    public function __construct(
        Context                         $context,
        CustomerSession                 $customerSession,
        RedirectFactory                 $resultRedirectFactory,
        PageFactory                     $resultPageFactory,
        ManagerInterface                $messageManager,
        RoleHelper                      $roleHelper,
        RequestInterface                $request,
        JsonFactory                     $jsonFactory,
        ProductFactory                  $productFactory,
        ProductCollectionFactory        $productCollectionFactory,
        UploaderFactory                 $uploaderFactory,
        UploadHelper                    $uploadHelper,
        Filesystem                      $filesystem,
        UrlInterface                    $urlBuilder,
        ProductRepositoryInterface      $productRepository,
        StockRegistryInterface          $stockRegistry,
        SearchCriteriaBuilder           $searchCriteriaBuilder,
        StoreManagerInterface           $storeManager,
        MagentoProductCollectionFactory $magentoProductCollectionFactory,
        GalleryProcessor                $galleryProcessor,
        ProductUpdateFactory            $productUpdateFactory,
        ProductUpdateCollectionFactory  $productUpdateCollectionFactory,
        LoggerInterface                 $logger,
        FormKeyValidator                $formKeyValidator
    )
    {
        parent::__construct(
            $context,
            $customerSession,
            $resultRedirectFactory,
            $resultPageFactory,
            $messageManager,
            $roleHelper
        );
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->redirectFactory = $resultRedirectFactory;
        $this->messageManager = $messageManager;
        $this->productFactory = $productFactory;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->uploaderFactory = $uploaderFactory;
        $this->uploadHelper = $uploadHelper;
        $this->filesystem = $filesystem;
        $this->urlBuilder = $urlBuilder;
        $this->productRepository = $productRepository;
        $this->stockRegistry = $stockRegistry;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->storeManager = $storeManager;
        $this->magentoProductCollectionFactory = $magentoProductCollectionFactory;
        $this->galleryProcessor = $galleryProcessor;
        $this->roleHelper = $roleHelper;
        $this->customerSession = $customerSession;
        $this->productUpdateFactory = $productUpdateFactory;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->logger = $logger;
        $this->_formKeyValidator = $formKeyValidator;
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json|\Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $redirectResult = $this->checkCreateAccessAndRedirect();
        if ($redirectResult !== null) {
            return $redirectResult;
        }

        $request = $this->request;

        try {
            $data = [
                'name' => $request->getParam('name', ''),
                'sku' => $request->getParam('sku', ''),
                'price' => (float)$request->getParam('price', 0),
                'weight' => (float)$request->getParam('weight', 0),
                'qty' => (int)$request->getParam('qty', 0),
                'status' => (int)$request->getParam('status', 1),
                'image' => $request->getParam('image', ''),
                'ean' => $request->getParam('ean', ''),
                'qty_adjustment' => $request->getParam('qty_adjustment', 0),
                'sale_price' => $request->getParam('sale_price', ''),
                'sale_from' => $request->getParam('sale_from', ''),
                'sale_to' => $request->getParam('sale_to', ''),
                'outlet_price' => $request->getParam('outlet_price', ''),
                'outlet_from' => $request->getParam('outlet_from', ''),
                'outlet_to' => $request->getParam('outlet_to', ''),
                'cost' => (float)$request->getParam('cost', 0),
                'logistic_cost' => (float)$request->getParam('logistic_cost', 0),
                'inv_logi_qty' => (int)$request->getParam('qty', 0),
            ];

            foreach (['sale_from', 'sale_to', 'outlet_from', 'outlet_to'] as $dateField) {
                $data[$dateField] = $this->normalizeDate($data[$dateField]);
            }

            if (empty($data['name']) && empty($data['sku'])) {
                $this->messageManager->addErrorMessage(__('No data provided.'));
                $pathRedirect = '*/*/index';
                return $this->redirectFactory->create()->setPath($pathRedirect);
            }

            $this->validateRequiredFields($data);
            $this->validateDateFields($data);
            $userRole = $this->getUserRole();
            $userId = $this->getCurrentUserId();

            $productFactory = $this->productFactory->create();
            $productUpdate = $this->productUpdateFactory->create();

            if ($request->getParam('entity_id')) {
                $data['entity_id'] = $request->getParam('entity_id');
                $result = $this->handleProductUpdate($data, $userId, $userRole);
            } else {
                if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                    $data['image'] = $this->handleImageUpload();
                }

                switch ($userRole) {
                    case 'super_admin':
                        $validationResult = $this->validateSkuForNewProduct($data['sku'], $userRole);
                        $data['product_id'] = $validationResult['magento_product_id'];
                        $data['sync_status'] = 'pending';
                        $data['request_by'] = $userId;
                        $productFactory->setData($data);
                        $productFactory->save();

                        break;
                    case 'admin':
                        $validationResult = $this->validateSkuForNewProduct($data['sku'], $userRole);
                        $data['product_id'] = $validationResult['magento_product_id'];
                        $data['update_status'] = 'new';
                        $productUpdate->addData($data);
                        $productUpdate->save();
                    case 'logistic':
                    case 'supplier':
                    default:
                        break;
                }

                $result = [
                    'message' => __('Product created successfully.'),
                    'redirect_path' => '*/*/index'
                ];
            }

            $this->messageManager->addSuccessMessage($result['message']);
            $pathRedirect = $result['redirect_path'];

        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->logger->error('Product save error: ' . $e->getMessage());
            $entityId = $request->getParam('entity_id', '');
            $pathRedirect = (!empty($entityId))
                ? '*/*/edit/id/' . $entityId
                : '*/*/create';
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('An error occurred while saving the product.'));
            $this->logger->error('Product save error: ' . $e->getMessage());
            $entityId = $request->getParam('entity_id', '');
            $pathRedirect = (!empty($entityId))
                ? '*/*/edit/id/' . $entityId
                : '*/*/create';
        }

        return $this->redirectFactory->create()->setPath($pathRedirect);
    }


    /**
     * Validate required fields
     *
     * @param array $data
     * @throws LocalizedException
     */
    private function validateRequiredFields($data)
    {
        if (empty($data['name'])) {
            throw new LocalizedException(__('Product name is required.'));
        }
        if (empty($data['sku'])) {
            throw new LocalizedException(__('Product SKU is required.'));
        }
        if (empty($data['price']) || $data['price'] <= 0) {
            throw new LocalizedException(__('Product price is required and must be greater than 0.'));
        }
    }

    /**
     * Validate date fields
     *
     * @param array $data
     * @throws LocalizedException
     */
    private function validateDateFields($data)
    {
        if (!empty($data['sale_from']) && !empty($data['sale_to'])) {
            $fromDate = strtotime($data['sale_from']);
            $toDate = strtotime($data['sale_to']);

            if ($fromDate >= $toDate) {
                throw new LocalizedException(__('Sale "From Date" must be earlier than "To Date".'));
            }
        }

        if (!empty($data['outlet_from']) && !empty($data['outlet_to'])) {
            $fromDate = strtotime($data['outlet_from']);
            $toDate = strtotime($data['outlet_to']);

            if ($fromDate >= $toDate) {
                throw new LocalizedException(__('Outlet "From Date" must be earlier than "To Date".'));
            }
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

    /**
     * Handle product update for all roles
     *
     * @param array $data
     * @param int $userId
     * @param string $userRole
     * @return array
     * @throws LocalizedException
     */
    private function handleProductUpdate(array $data, int $userId, string $userRole): array
    {
        $productId = (int)$data['entity_id'];

        $product = $this->productFactory->create()->load($productId);
        if (!$product->getId()) {
            throw new LocalizedException(__('Product not found.'));
        }

        if ($data['sku'] !== $product->getSku()) {
            $validationResult = $this->validateSkuForUpdate($data['sku'], $productId);
            $data['product_id'] = $validationResult['magento_product_id'];
        }

        $imageData = $this->handleImageForUpdate($data, $product);

        if ($userRole === 'super_admin') {
            return $this->handleSuperAdminUpdate($product, $data, $imageData, $userId);
        } else {
            return $this->handleOtherRolesUpdate($product, $data, $imageData, $userId);
        }
    }

    /**
     * Validate SKU for new product creation and handle Magento mapping
     *
     * @param string $sku
     * @param string $userRole
     * @return array Returns ['magento_product_id' => int|null, 'should_create_new' => bool]
     * @throws LocalizedException
     */
    private function validateSkuForNewProduct(string $sku, string $userRole = 'admin'): array
    {
        $magentoProductId = null;
        $shouldCreateNew = true;

        try {
            $existingMagentoProduct = $this->productRepository->get($sku);
            if ($existingMagentoProduct->getId()) {
                $magentoProductId = $existingMagentoProduct->getId();
                $shouldCreateNew = false;

                // Check if this Magento product is already mapped to another Futter product
                $existingMapping = $this->productCollectionFactory->create()
                    ->addFieldToFilter('product_id', $magentoProductId)
                    ->getFirstItem();

                if ($existingMapping->getId()) {
                    // Product already mapped, set product_id to null to avoid duplicate mapping
                    $magentoProductId = null;
                    $this->logger->warning(
                        sprintf(
                            'Magento product ID %d (SKU: %s) is already mapped to Futter product ID %d. Setting product_id to null.',
                            $existingMagentoProduct->getId(),
                            $sku,
                            $existingMapping->getId()
                        )
                    );
                }
            }
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            // SKU does not exist in Magento - OK to create new
        }

        // Check if SKU exists in custom product table
        $existingProduct = $this->productCollectionFactory->create()
            ->addFieldToFilter('sku', $sku)
            ->getFirstItem();

        if ($existingProduct->getId()) {
            throw new LocalizedException(__('SKU "%1" already exists in custom product table.', $sku));
        }

        return [
            'magento_product_id' => $magentoProductId,
            'should_create_new' => $shouldCreateNew
        ];
    }

    /**
     * Handle image upload
     *
     * @return string|null
     * @throws LocalizedException
     */
    private function handleImageUpload()
    {
        try {
            $uploader = $this->uploaderFactory->create(['fileId' => 'image']);

            $uploader->setAllowedExtensions($this->uploadHelper->getAllowedExtensions());
            $uploader->setAllowRenameFiles(UploadHelper::ALLOW_RENAME_FILES);
            $uploader->setFilesDispersion(UploadHelper::FILES_DISPERSION);

            $mediaDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
            $uploadPath = $this->uploadHelper->getProductImagesPath();
            $path = $mediaDirectory->getAbsolutePath($uploadPath);

            $result = $uploader->save($path);

            if ($result['file']) {
                return $uploadPath . $result['file'];
            }
        } catch (\Exception $e) {
            if ($e->getCode() != \Magento\Framework\File\Uploader::TMP_NAME_EMPTY) {
                throw new LocalizedException(__('Image upload failed: %1', $e->getMessage()));
            }
        }

        return null;
    }

    /**
     * Handle image logic for update
     *
     * @param array $data
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return string|null
     * @throws LocalizedException
     */
    private function handleImageForUpdate(array $data, $product)
    {
        $removeImage = $this->request->getParam('remove_image', '0');

        if ($removeImage === '1') {
            return null;
        }

        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            return $this->handleImageUpload();
        }

        return $product->getImage();
    }

    /**
     * Handle super admin update (direct update to main table)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @param array $data
     * @param string|null $imageData
     * @param int $userId
     * @return array
     * @throws LocalizedException
     */
    private function handleSuperAdminUpdate($product, array $data, $imageData, int $userId): array
    {
        $product->setProductId($data['product_id'] ?? $product->getProductId());
        $product->setName($data['name']);
        $product->setSku($data['sku']);
        $product->setPrice($data['price']);
        $product->setWeight($data['weight']);
        $product->setQty($data['qty']);
        $product->setStatus($data['status']);
        $product->setImage($imageData);
        $product->setEan($data['ean']);
        $product->setSalePrice($data['sale_price']);
        $product->setSaleFrom($data['sale_from']);
        $product->setSaleTo($data['sale_to']);
        $product->setOutletPrice($data['outlet_price']);
        $product->setOutletFrom($data['outlet_from']);
        $product->setOutletTo($data['outlet_to']);
        $product->setCost($data['cost']);
        $product->setLogisticCost($data['logistic_cost']);
        $product->setSyncStatus('pending');

        try {
            $product->save();

            return [
                'message' => __('Product updated successfully!'),
                'redirect_path' => '*/*/index'
            ];
        } catch (\Exception $e) {
            throw new LocalizedException(__('Failed to update product: %1', $e->getMessage()));
        }
    }

    /**
     * Handle other roles update (save to update table for approval)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @param array $data
     * @param string|null $imageData
     * @param int $userId
     * @return array
     * @throws LocalizedException
     */
    private function handleOtherRolesUpdate($product, array $data, $imageData, int $userId): array
    {
        // Determine which fields have been edited
        $editedFields = $this->getEditedFields($product, $data, $imageData);

        $productUpdate = $this->productUpdateFactory->create();
        $productUpdate->setData([
            'original_id' => $product->getId(),
            'product_id' => $data['product_id'] ?? $product->getProductId(),
            'name' => $data['name'],
            'sku' => $data['sku'],
            'price' => $data['price'],
            'weight' => $data['weight'] ?? 0,
            'qty' => $data['qty'] ?? 1,
            'status' => $data['status'] ?? 1,
            'image' => $imageData,
            'ean' => $data['ean'] ?? null,
            'sale_price' => $data['sale_price'] ?? null,
            'sale_from' => $data['sale_from'] ?? null,
            'sale_to' => $data['sale_to'] ?? null,
            'outlet_price' => $data['outlet_price'] ?? null,
            'outlet_from' => $data['outlet_from'] ?? null,
            'outlet_to' => $data['outlet_to'] ?? null,
            'cost' => $data['cost'] ?? 0,
            'logistic_cost' => $data['logistic_cost'] ?? 0,
            'update_status' => 'pending',
            'requested_by' => $userId,
            'edited_fields' => json_encode($editedFields),
        ]);

        try {
            $productUpdate->save();

            return [
                'message' => __('Product update request submitted successfully. Waiting for super admin approval.'),
                'redirect_path' => '*/*/index'
            ];
        } catch (\Exception $e) {
            throw new LocalizedException(__('Failed to submit update request: %1', $e->getMessage()));
        }
    }

    /**
     * Get list of edited fields by comparing with original product
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @param array $data
     * @param string|null $imageData
     * @return array
     */
    private function getEditedFields($product, array $data, $imageData): array
    {
        $editedFields = [];

        $fieldMappings = [
            'name' => 'name',
            'sku' => 'sku',
            'ean' => 'ean',
            'status' => 'status',
            'price' => 'price',
            'sale_price' => 'sale_price',
            'sale_from' => 'sale_from',
            'sale_to' => 'sale_to',
            'outlet_price' => 'outlet_price',
            'outlet_from' => 'outlet_from',
            'outlet_to' => 'outlet_to',
            'cost' => 'cost',
            'logistic_cost' => 'logistic_cost',
            'weight' => 'weight',
            'qty' => 'qty',
        ];

        foreach ($fieldMappings as $fieldName => $productField) {
            $originalValue = $product->getData($productField);
            $newValue = $data[$fieldName] ?? null;

            // Handle special cases
            if ($fieldName === 'status') {
                $originalValue = (int)$originalValue;
                $newValue = (int)$newValue;
            }

            // For image, compare with imageData
            if ($fieldName === 'image') {
                $originalValue = $product->getImage();
                $newValue = $imageData;
            }

            // Check if values are different
            if ($originalValue != $newValue) {
                $editedFields[] = $fieldName;
            }
        }

        return $editedFields;
    }

    /**
     * Get user role
     *
     * @return string
     */
    private function getUserRole(): string
    {
        $currentRole = $this->roleHelper->getCurrentCustomerRole();
        return $currentRole ?: 'admin';
    }

    /**
     * Get current user ID
     *
     * @return int
     */
    private function getCurrentUserId(): int
    {
        if ($this->customerSession->isLoggedIn()) {
            return (int)$this->customerSession->getCustomerId();
        }
        return 0;
    }


    /**
     * Generate unique URL key for product
     *
     * @param string $name
     * @return string
     */
    private function generateUniqueUrlKey($name)
    {
        // Convert name to URL-friendly format
        $urlKey = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

        // Check if URL key already exists and make it unique
        $originalUrlKey = $urlKey;
        $counter = 1;

        while ($this->isUrlKeyExists($urlKey)) {
            $urlKey = $originalUrlKey . '-' . $counter;
            $counter++;
        }

        return $urlKey;
    }

    /**
     * Check if URL key already exists in catalog for current store
     *
     * @param string $urlKey
     * @return bool
     */
    private function isUrlKeyExists($urlKey)
    {
        try {
            $storeId = $this->storeManager->getStore()->getId();

            $collection = $this->magentoProductCollectionFactory->create();
            $collection->addAttributeToFilter('url_key', $urlKey)
                ->addStoreFilter($storeId)
                ->setPageSize(1);

            return $collection->getSize() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Validate SKU for update and handle Magento mapping
     *
     * @param string $sku
     * @param int $excludeProductId
     * @return array Returns ['magento_product_id' => int|null]
     * @throws LocalizedException
     */
    private function validateSkuForUpdate($sku, $excludeProductId): array
    {
        $magentoProductId = null;

        // Check if SKU exists in Magento catalog
        try {
            $existingMagentoProduct = $this->productRepository->get($sku);
            if ($existingMagentoProduct->getId()) {
                $magentoProductId = $existingMagentoProduct->getId();

                // Check if this Magento product is already mapped to another Futter product (excluding current)
                $existingMapping = $this->productCollectionFactory->create()
                    ->addFieldToFilter('product_id', $magentoProductId)
                    ->addFieldToFilter('entity_id', ['neq' => $excludeProductId])
                    ->getFirstItem();

                if ($existingMapping->getId()) {
                    // Product already mapped to another Futter product, set product_id to null
                    $magentoProductId = null;
                    $this->logger->warning(
                        sprintf(
                            'Magento product ID %d (SKU: %s) is already mapped to another Futter product ID %d. Setting product_id to null for update.',
                            $existingMagentoProduct->getId(),
                            $sku,
                            $existingMapping->getId()
                        )
                    );
                }
            }
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            // SKU does not exist in Magento - OK
        }

        // Check if SKU exists in other Futter products (excluding current)
        $existingProduct = $this->productFactory->create()->getCollection()
            ->addFieldToFilter('sku', $sku)
            ->addFieldToFilter('entity_id', ['neq' => $excludeProductId])
            ->getFirstItem();

        if ($existingProduct->getId()) {
            throw new LocalizedException(__("SKU '%1' already exists in product ID %2", $sku, $existingProduct->getId()));
        }

        return ['magento_product_id' => $magentoProductId];
    }
}
