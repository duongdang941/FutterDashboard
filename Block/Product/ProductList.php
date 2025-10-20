<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Block\Product;

use Magento\Catalog\Helper\Image;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as FutterProductCollectionFactory;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Filesystem;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Helper\Upload as UploadHelper;
use Ecentura\FutterDashboard\Model\Config\Source\FutterRole;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\InventoryLogi\CollectionFactory as InventoryLogiCollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\CollectionFactory as SupplierOrderCollectionFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;

/**
 * Product List Block
 */
class ProductList extends Template
{
    public $cellEnableEditorForLogistic = [
        'ean',
        'inventory_logi',
        'order_in_progress',
        'order_delivered',
        'inv_logi_qty'
    ];

    public $cellEnableEditorForAdmin = [
        'image',
        'name',
        'sku',
        'price',
        'weight',
        'qty',
        'qty_adjustment',
        'ean',
        'status',
        'sale_price',
        'sale_from',
        'sale_to',
        'outlet_price',
        'outlet_from',
        'outlet_to',
        'cost',
        'logistic_cost',
    ];

    public $cellEnableEditMode = [
        'name',
        'sku',
        'price',
        'weight',
        'qty',
        'qty_adjustment',
        'status',
        'ean',
        'sale_price',
        'sale_from',
        'sale_to',
        'outlet_price',
        'outlet_from',
        'outlet_to',
        'cost',
        'logistic_cost',
        'inv_shop_unit',
        'inv_shop_kg',
        'inv_logi_qty',
        'inv_logi_kg',
        'reserved',
        'inventory_logi',
    ];

    public $cellMarkEditedForAdmin = [
        'image',
        'name',
        'sku',
        'price',
        'weight',
        'qty',
        'qty_adjustment',
        'ean',
        'status',
        'sale_price',
        'sale_from',
        'sale_to',
        'outlet_price',
        'outlet_from',
        'outlet_to',
        'cost',
        'logistic_cost',
    ];

    public $cellMarkEditedForLogistic = [
        'ean'
    ];


    /**
     * @var CollectionFactory
     */
    protected $productCollectionFactory;

    /**
     * @var FutterProductCollectionFactory
     */
    protected $futterProductCollectionFactory;

    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var Filesystem
     */
    protected $filesystem;

    /**
     * @var \Ecentura\FutterDashboard\Model\ResourceModel\Product\Collection
     */
    protected $futterCollection;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * @var FutterRole
     */
    protected $futterRole;

    /**
     * @var ProductUpdateCollectionFactory
     */
    protected $productUpdateCollectionFactory;

    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var UploadHelper
     */
    protected $uploadHelper;

    /**
     * @var InventoryLogiCollectionFactory
     */
    protected $inventoryLogiCollectionFactory;

    /**
     * @var SupplierOrderCollectionFactory
     */
    protected $supplierOrderCollectionFactory;

    /**
     * @var array|null
     */
    private $filterParams = null;

    /**
     * @var array
     */
    private $allowedSortFields = [
        'id' => 'entity_id',
        'name' => 'name',
        'sku' => 'sku',
        'ean' => 'ean',
        'status' => 'status',
        'price' => 'price',
        'sale_price' => 'sale_price',
        'outlet_price' => 'outlet_price',
        'cost' => 'cost',
        'logistic_cost' => 'logistic_cost',
        'weight' => 'weight',
        'qty' => 'qty',
        'inv_logi_qty' => 'inv_logi_qty'
    ];

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var array
     */
    private $customerNameCache = [];

    /**
     * @var array
     */
    private $customerRoleCache = [];

    /**
     * @var array
     */
    private $pendingRequestsCache = [];


    /**
     * Constructor
     *
     * @param Context $context
     * @param CollectionFactory $productCollectionFactory
     * @param FutterProductCollectionFactory $futterProductCollectionFactory
     * @param Image $imageHelper
     * @param StoreManagerInterface $storeManager
     * @param Filesystem $filesystem
     * @param RoleHelper $roleHelper
     * @param ProductUpdateCollectionFactory $productUpdateCollectionFactory
     * @param Session $customerSession
     * @param InventoryLogiCollectionFactory $inventoryLogiCollectionFactory
     * @param SupplierOrderCollectionFactory $supplierOrderCollectionFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param FutterRole $futterRole
     * @param array $data
     */
    public function __construct(
        Context                        $context,
        CollectionFactory              $productCollectionFactory,
        FutterProductCollectionFactory $futterProductCollectionFactory,
        Image                          $imageHelper,
        StoreManagerInterface          $storeManager,
        Filesystem                     $filesystem,
        RoleHelper                     $roleHelper,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        Session                        $customerSession,
        UploadHelper                   $uploadHelper,
        InventoryLogiCollectionFactory $inventoryLogiCollectionFactory,
        SupplierOrderCollectionFactory $supplierOrderCollectionFactory,
        CustomerRepositoryInterface    $customerRepository,
        FutterRole                     $futterRole,
        array                          $data = []
    )
    {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->futterProductCollectionFactory = $futterProductCollectionFactory;
        $this->imageHelper = $imageHelper;
        $this->storeManager = $storeManager;
        $this->filesystem = $filesystem;
        $this->roleHelper = $roleHelper;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->customerSession = $customerSession;
        $this->uploadHelper = $uploadHelper;
        $this->inventoryLogiCollectionFactory = $inventoryLogiCollectionFactory;
        $this->supplierOrderCollectionFactory = $supplierOrderCollectionFactory;
        $this->customerRepository = $customerRepository;
        $this->futterRole = $futterRole;
        parent::__construct($context, $data);
    }

    /**
     * Get Futter product collection with pagination
     *
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\Product\Collection
     */
    public function getFutterProductCollection()
    {
        if (!$this->futterCollection) {
            $collection = $this->futterProductCollectionFactory->create();
            $this->applyFilters($collection);
            $this->applySorting($collection);
            $this->futterCollection = $collection;
        }
        return $this->futterCollection;
    }

    /**
     * Prepare layout with pager and breadcrumbs
     *
     * @return $this
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        /** @var \Magento\Theme\Block\Html\Breadcrumbs $breadcrumbs */
        $breadcrumbs = $this->getLayout()->getBlock('breadcrumbs');
        if ($breadcrumbs) {
            $breadcrumbs->addCrumb('home', [
                'label' => __('Home'),
                'title' => __('Go to Home Page'),
                'link'  => $this->getUrl('/')
            ]);
            $breadcrumbs->addCrumb('dashboard', [
                'label' => __('Dashboard'),
                'title' => __('Dashboard'),
                'link'  => $this->getUrl('dashboard')
            ]);
            $breadcrumbs->addCrumb('products', [
                'label' => __('Products'),
                'title' => __('Products'),
            ]);
        }

        if ($collection = $this->getFutterProductCollection()) {
            /** @var \Magento\Theme\Block\Html\Pager $pager */
            $pager = $this->getLayout()->createBlock(
                \Magento\Theme\Block\Html\Pager::class,
                'custom.product.pager'
            );

            // Get params from URL (?p=..., ?limit=...)
            $page = (int)$this->getRequest()->getParam('p') ?: 1;
            $pageSize = (int)$this->getRequest()->getParam('limit') ?: 10;

            $collection->setCurPage($page);
            $collection->setPageSize($pageSize);

            $pager->setAvailableLimit([10 => 10])
                ->setShowPerPage(true)
                ->setShowAmounts(false)
                ->setCollection($collection);

            $this->setChild('pager', $pager);
        }

        return $this;
    }

    /**
     * Apply request filters to product collection
     */
    private function applyFilters($collection): void
    {
        $filters = $this->getFilterParams();

        if (!empty($filters['filter_id'])) {
            $collection->addFieldToFilter('main_table.entity_id', (int)$filters['filter_id']);
        }

        if (!empty($filters['filter_name'])) {
            $collection->addFieldToFilter('main_table.name', ['like' => '%' . $filters['filter_name'] . '%']);
        }

        if (!empty($filters['filter_sku'])) {
            $collection->addFieldToFilter('main_table.sku', ['like' => '%' . $filters['filter_sku'] . '%']);
        }

        if (!empty($filters['filter_ean'])) {
            $collection->addFieldToFilter('main_table.ean', ['like' => '%' . $filters['filter_ean'] . '%']);
        }

        if ($filters['filter_status'] !== '') {
            $collection->addFieldToFilter('main_table.status', (int)$filters['filter_status']);
        }

        $this->applyNumericFilter($collection, 'main_table.price', $filters['filter_price']);
        $this->applyNumericFilter($collection, 'main_table.sale_price', $filters['filter_sale_price']);
        $this->applyNumericFilter($collection, 'main_table.outlet_price', $filters['filter_outlet_price']);

        $this->applyDateRangeFilter($collection, 'main_table.sale_from', $filters['filter_sale_from'], '');
        $this->applyDateRangeFilter($collection, 'main_table.sale_to', '', $filters['filter_sale_to']);
        $this->applyDateRangeFilter($collection, 'main_table.outlet_from', $filters['filter_outlet_from'], '');
        $this->applyDateRangeFilter($collection, 'main_table.outlet_to', '', $filters['filter_outlet_to']);

        // Apply has request filter
        if ($filters['filter_has_request'] !== '') {
            $this->applyHasRequestFilter($collection, $filters['filter_has_request']);
        }

        if (!empty($filters['filter_search'])) {
            $pattern = '%' . $filters['filter_search'] . '%';
            $collection->addFieldToFilter(
                ['name', 'sku', 'ean'],
                [['like' => $pattern], ['like' => $pattern], ['like' => $pattern]]
            );
        }
    }

    /**
     * Apply sorting based on request
     */
    private function applySorting($collection): void
    {
        $sortField = $this->getSortField();
        $direction = $this->getSortDirection();

        $collection->setOrder($sortField, $direction);
    }

    /**
     * Convert request filters to normalized array
     */
    private function getFilterParams(): array
    {
        if ($this->filterParams !== null) {
            return $this->filterParams;
        }

        $request = $this->getRequest();

        $defaults = [
            'filter_search' => '',
            'filter_id' => '',
            'filter_name' => '',
            'filter_sku' => '',
            'filter_ean' => '',
            'filter_status' => '',
            'filter_price' => '',
            'filter_sale_price' => '',
            'filter_outlet_price' => '',
            'filter_sale_from' => '',
            'filter_sale_to' => '',
            'filter_outlet_from' => '',
            'filter_outlet_to' => '',
            'filter_has_request' => ''
        ];

        $params = [];
        foreach ($defaults as $key => $defaultValue) {
            $value = (string)$request->getParam($key, $defaultValue);
            $value = trim($value);
            $params[$key] = $value;
        }

        // Ensure status is limited to 0/1 or empty string
        if ($params['filter_status'] !== '' && !in_array($params['filter_status'], ['0', '1'], true)) {
            $params['filter_status'] = '';
        }

        $this->filterParams = $params;

        return $this->filterParams;
    }

    /**
     * Helper to get specific filter value for templates
     */
    public function getFilterValue(string $key): string
    {
        $filters = $this->getFilterParams();
        return $filters[$key] ?? '';
    }

    /**
     * Apply numeric equals filter
     */
    private function applyNumericFilter($collection, string $field, string $value): void
    {
        if ($value === '') {
            return;
        }

        $normalized = $this->normalizeNumber($value);
        if ($normalized === null) {
            return;
        }

        $collection->addFieldToFilter($field, $normalized);
    }

    /**
     * Normalize string number to float value or null
     */
    private function normalizeNumber(string $value): ?float
    {
        $normalized = str_replace([' ', ','], ['', '.'], $value);

        if ($normalized === '') {
            return null;
        }

        if (!is_numeric($normalized)) {
            return null;
        }

        return (float)$normalized;
    }

    /**
     * Apply date range filter using from/to values
     */
    private function applyDateRangeFilter($collection, string $field, string $fromValue, string $toValue): void
    {
        $from = $this->sanitizeDate($fromValue);
        $to = $this->sanitizeDate($toValue);

        if (!$from && !$to) {
            return;
        }

        if ($from && $to) {
            $collection->addFieldToFilter($field, ['from' => $from, 'to' => $to]);
            return;
        }

        if ($from) {
            $collection->addFieldToFilter($field, ['gteq' => $from]);
        }

        if ($to) {
            $collection->addFieldToFilter($field, ['lteq' => $to]);
        }
    }

    /**
     * Apply has request filter
     */
    private function applyHasRequestFilter($collection, string $hasRequest): void
    {
        if ($hasRequest === '') {
            return;
        }

        // Join with product_update table to check for pending requests
        $collection->getSelect()->joinLeft(
            ['pu' => $collection->getTable('ec_futter_product_update')],
            'main_table.entity_id = pu.original_id AND pu.update_status = "pending"',
            []
        );

        if ($hasRequest === '1') {
            // Has request: products that have at least one pending request
            $collection->getSelect()->where('pu.update_id IS NOT NULL');
        } elseif ($hasRequest === '0') {
            // No request: products that have no pending requests
            $collection->getSelect()->where('pu.update_id IS NULL');
        }

        // Group by product ID to avoid duplicates
        $collection->getSelect()->group('main_table.entity_id');
    }

    /**
     * Sanitize date string (Y-m-d)
     */
    private function sanitizeDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $normalized = str_replace('/', '.', $value);
        $formats = ['Y-m-d', 'd.m.Y', 'd-m-Y'];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $normalized);
            if ($date instanceof \DateTimeInterface) {
                return $date->format('Y-m-d');
            }
        }

        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return null;
    }

    /**
     * Get current sort field mapping to DB field
     */
    private function getSortField(): string
    {
        $sortKey = (string)$this->getRequest()->getParam('sort', 'id');

        if (!array_key_exists($sortKey, $this->allowedSortFields)) {
            $sortKey = 'id';
        }

        return $this->allowedSortFields[$sortKey];
    }

    /**
     * Get current sort key for template use
     */
    public function getCurrentSortKey(): string
    {
        $sortKey = (string)$this->getRequest()->getParam('sort', 'id');
        return array_key_exists($sortKey, $this->allowedSortFields) ? $sortKey : 'id';
    }

    /**
     * Get current sort direction (asc|desc)
     */
    public function getSortDirection(): string
    {
        $direction = strtolower((string)$this->getRequest()->getParam('dir', 'desc'));

        return in_array($direction, ['asc', 'desc'], true) ? $direction : 'desc';
    }

    /**
     * Build CSS class for sorted column
     */
    public function getSortCssClass(string $column): string
    {
        $classes = ['is-sortable'];
        $current = $this->getCurrentSortKey();

        if ($current === $column) {
            $classes[] = 'sorted-' . $this->getSortDirection();
        }

        return implode(' ', $classes);
    }

    /**
     * Build URL for sort links, preserving current filters
     */
    public function getSortUrl(string $column): string
    {
        if (!array_key_exists($column, $this->allowedSortFields)) {
            $column = 'id';
        }

        $params = $this->getFilterParams();
        $params = array_filter($params, function ($value) {
            return $value !== '';
        });

        $currentColumn = $this->getCurrentSortKey();
        $currentDir = $this->getSortDirection();

        $params['sort'] = $column;
        $params['dir'] = ($currentColumn === $column && $currentDir === 'asc') ? 'desc' : 'asc';
        $params['p'] = 1;

        return $this->getUrl('*/*/*', ['_current' => false, '_use_rewrite' => true, '_query' => $params]);
    }

    /**
     * Form action URL for filters
     */
    public function getFormAction(): string
    {
        return $this->getUrl('*/*/*', ['_current' => false, '_use_rewrite' => true]);
    }

    /**
     * Reset filters URL
     */
    public function getResetUrl(): string
    {
        return $this->getUrl('*/*/*', ['_current' => false, '_use_rewrite' => true]);
    }

    /**
     * Get pager HTML
     *
     * @return string
     */
    public function getPagerHtml()
    {
        return $this->getChildHtml('pager');
    }

    /**
     * Get product image URL
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return string
     */
    public function getProductImageUrl($product): string
    {
        try {
            $imagePath = ltrim((string)$product->getImage(), '/');

            if ($imagePath && $imagePath !== 'no_selection') {
                $mediaUrl = $this->storeManager->getStore()
                    ->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);

                $filePath = $this->filesystem
                    ->getDirectoryRead(\Magento\Framework\App\Filesystem\DirectoryList::MEDIA)
                    ->getAbsolutePath($imagePath);

                if (is_file($filePath)) {
                    return $mediaUrl . $imagePath;
                }
            }

            return $this->imageHelper->getDefaultPlaceholderUrl('thumbnail');

        } catch (\Exception $e) {
            return $this->imageHelper->getDefaultPlaceholderUrl('thumbnail');
        }
    }

    /**
     * Get Media URL
     *
     * @return string
     */
    public function getMediaUrl()
    {
        return $this->storeManager->getStore()
            ->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
    }

    /**
     * Get Price in Shop (product price)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return float
     */
    public function getPriceInShop($product)
    {
        return (float)$product->getData('price');
    }

    /**
     * Get Unit Weight (product weight)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return float
     */
    public function getUnitWeight($product)
    {
        return (float)$product->getData('weight');
    }

    /**
     * Get Sale From
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return string|null
     */
    public function getSaleFromDate($product)
    {
        return $product->getData('sale_from');
    }

    /**
     * Get Sale To
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return string|null
     */
    public function getSaleToDate($product)
    {
        return $product->getData('sale_to');
    }

    /**
     * Get Outlet From
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return string|null
     */
    public function getOutletFromDate($product)
    {
        return $product->getData('outlet_from');
    }

    /**
     * Get Outlet To
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return string|null
     */
    public function getOutletToDate($product)
    {
        return $product->getData('outlet_to');
    }

    /**
     * Get Inventory Logi Unit (total qty from ec_inventory_logi)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return int
     */
    public function getInventoryLogiUnit($product)
    {
        $collection = $this->inventoryLogiCollectionFactory->create()
            ->addFieldToFilter('original_id', $product->getEntityId());

        $totalQty = 0;
        foreach ($collection as $item) {
            $totalQty += (int)$item->getQty();
        }

        return $totalQty;
    }

    /**
     * Get Inventory Logi Kg (Unit Weight * inv_logi_qty)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return float
     */
    public function getInventoryLogiKg($product)
    {
        return $this->getUnitWeight($product) * (float)$product->getData('inv_logi_qty');
    }

    /**
     * Format number by removing trailing zeros
     *
     * @param float $number
     * @param int $decimals
     * @return string
     */
    public function formatNumber($number, $decimals = 4)
    {
        if ($number === null || $number === '') {
            return '0';
        }

        $formatted = number_format((float)$number, $decimals);

        // Remove trailing zeros and decimal point if needed
        return rtrim(rtrim($formatted, '0'), '.');
    }


    /**
     * Format price for display
     *
     * @param float $price
     * @return string
     */
    public function formatPrice($price)
    {
        if ($price === null || $price === '') {
            return '';
        }
        // Display price with thousands separator and 2 fixed decimals (e.g., 12,345.12)
        return number_format((float)$price, 2, '.', ',');
    }

    /**
     * Get placeholder image URL
     *
     * @return string
     */
    public function getPlaceholderImageUrl()
    {
        return $this->imageHelper->getDefaultPlaceholderUrl('thumbnail');
    }

    /**
     * Check if current user is super admin
     *
     * @return bool
     */
    public function isSuperAdmin()
    {
        return $this->roleHelper->isSuperAdmin();
    }

    /**
     * Check if current user is admin
     *
     * @return bool
     */
    public function isAdmin()
    {
        return $this->roleHelper->isAdmin();
    }

    /**
     * Get current user role
     *
     * @return string
     */
    public function getUserRole()
    {
        return $this->roleHelper->getCurrentCustomerRole();
    }

    /**
     * Check if current user is logistic
     *
     * @return bool
     */
    public function isLogistic()
    {
        return $this->roleHelper->isLogistic();
    }

    /**
     * Get current user ID
     *
     * @return int
     */
    public function getCurrentUserId()
    {
        return $this->customerSession->getCustomerId();
    }

    /**
     * Get draft requests for a specific product and user
     *
     * @param int $productId
     * @param int $userId
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\Collection
     */
    public function getDraftRequestForProduct($productId)
    {
        $userId = $this->customerSession->getCustomerId();

        $draftRequestForProduct = $this->productUpdateCollectionFactory->create()
            ->addFieldToFilter('original_id', $productId)
            ->addFieldToFilter('requested_by', $userId)
            ->addFieldToFilter('update_status', 'draft')
            ->setOrder('created_at', 'DESC')->getFirstItem();

        return $draftRequestForProduct;
    }

    /**
     * Get upload configuration from Helper
     *
     * @return array
     */
    public function getUploadConfig()
    {
        return $this->uploadHelper->getUploadConfig();
    }

    /**
     * Get allowed file types for JavaScript
     *
     * @return array
     */
    public function getAllowedFileTypes()
    {
        $extensions = $this->uploadHelper->getAllowedExtensions();
        $mimeTypes = [];

        foreach ($extensions as $ext) {
            switch ($ext) {
                case 'jpg':
                case 'jpeg':
                    $mimeTypes[] = 'image/jpeg';
                    $mimeTypes[] = 'image/jpg';
                    break;
                case 'png':
                    $mimeTypes[] = 'image/png';
                    break;
                case 'gif':
                    $mimeTypes[] = 'image/gif';
                    break;
                case 'webp':
                    $mimeTypes[] = 'image/webp';
                    break;
            }
        }

        return array_unique($mimeTypes);
    }

    public function getCellEdited($draftRequestForProduct): array
    {
        $cellEdited = $draftRequestForProduct->getEditedFields() ?? [];

        return $cellEdited;
    }

    public function getCellEnableEditMode()
    {
        return $this->cellEnableEditMode ?? [];
    }

    /**
     * Get columns that show input when in edit mode
     * Can be retrieved from config or hardcoded
     */
    public function getCellEnableEditor()
    {
        $cellEnableEditor = $this->cellEnableEditorForAdmin ?? [];

        if ($this->roleHelper->isLogistic()) {
            $cellEnableEditor = $this->cellEnableEditorForLogistic ?? [];
        }

        return $cellEnableEditor;
    }

    public function getCellMarkEdited() {
        $cellCellMarkEdited = [];

        if ($this->roleHelper->isAdmin()) {
            $cellCellMarkEdited = $this->cellMarkEditedForAdmin ?? [];
        }

        if ($this->roleHelper->isLogistic()) {
            $cellCellMarkEdited = $this->cellMarkEditedForLogistic ?? [];
        }

        return $cellCellMarkEdited;
    }

    /**
     * Get order in progress collection for a product
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\Collection
     */
    public function getOrderInProgressCollection($product)
    {
        return $this->supplierOrderCollectionFactory->create()
            ->addFieldToFilter('original_id', $product->getEntityId())
            ->addFieldToFilter('status', 'pending')
            ->setOrder('created_at', 'DESC');
    }


    /**
     * Get order delivered collection for a product (last 10 completed orders)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\Collection
     */
    public function getOrderDeliveredCollection($product)
    {
        return $this->supplierOrderCollectionFactory->create()
            ->addFieldToFilter('original_id', $product->getEntityId())
            ->addFieldToFilter('status', 'complete')
            ->setOrder('delivered_date', 'DESC')
            ->setPageSize(10);
    }

    /**
     * Get inventory logi collection for a product (last 10 entries)
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\InventoryLogi\Collection
     */
    public function getInventoryLogiCollection($product)
    {
        return $this->inventoryLogiCollectionFactory->create()
            ->addFieldToFilter('original_id', $product->getEntityId())
            ->setOrder('created_at', 'DESC')
            ->setPageSize(10);
    }

    /**
     * Format order date for display
     *
     * @param string $date
     * @return string
     */
    public function formatOrderDate($date)
    {
        if (!$date) {
            return '';
        }
        return date('d.m.Y', strtotime($date));
    }

    /**
     * Retrieve pending requests for given product grouped by field
     */
    public function getPendingRequestsForProduct(int $productId): array
    {
        if (!$this->isSuperAdmin()) {
            return [];
        }

        if (isset($this->pendingRequestsCache[$productId])) {
            return $this->pendingRequestsCache[$productId];
        }

        $requests = [];

        $collection = $this->productUpdateCollectionFactory->create()
            ->addFieldToFilter('original_id', $productId)
            ->addFieldToFilter('update_status', 'pending')
            ->setOrder('created_at', 'ASC');

        foreach ($collection as $update) {
            $editedFields = $update->getEditedFields();
            $approvedFields = $update->getApprovedFields();
            $rejectedFields = $update->getRejectedFields();

            if (empty($editedFields)) {
                continue;
            }

            foreach ($editedFields as $field) {
                // Skip fields that have already been approved or rejected
                if (in_array($field, $approvedFields) || in_array($field, $rejectedFields)) {
                    continue;
                }

                $rawValue = $update->getData($field);

                $requests[$field][] = [
                    'request_id' => (int)$update->getId(),
                    'field' => $field,
                    'raw_value' => $rawValue,
                    'display_value' => $this->getFieldDisplayValue($field, $rawValue),
                    'field_label' => $this->getFieldLabel($field),
                    'is_image' => $field === 'image',
                    'image_url' => $field === 'image' ? $this->resolveImageUrl((string)$rawValue) : null,
                    'submitter_id' => (int)$update->getRequestedBy(),
                    'submitter_name' => $this->getCustomerNameById((int)$update->getRequestedBy()),
                    'submitter_role' => $this->getCustomerRoleById((int)$update->getRequestedBy())
                ];
            }
        }

        $this->pendingRequestsCache[$productId] = $requests;

        return $requests;
    }

    /**
     * Get pending requests for specific field group
     */
    public function getPendingRequestsForFields(int $productId, array $fields): array
    {
        if (!$this->isSuperAdmin()) {
            return [];
        }

        $allRequests = $this->getPendingRequestsForProduct($productId);
        $result = [];

        foreach ($fields as $field) {
            if (!empty($allRequests[$field])) {
                foreach ($allRequests[$field] as $entry) {
                    $result[] = $entry;
                }
            }
        }

        return $result;
    }

    /**
     * Render pending requests indicator for specified fields
     */
    public function renderPendingRequests(int $productId, array $fields): string
    {
        if (!$this->isSuperAdmin()) {
            return '';
        }

        $requests = $this->getPendingRequestsForFields($productId, $fields);

        if (empty($requests)) {
            return '';
        }

        $layout = $this->getLayout();
        if (!$layout) {
            return '';
        }

        $childBlock = $layout->createBlock(\Magento\Framework\View\Element\Template::class);

        if (!$childBlock) {
            return '';
        }

        $childBlock->setTemplate('Ecentura_FutterDashboard::product/components/pending_requests.phtml');
        $childBlock->setData('requests', $requests);
        $childBlock->setData('product_id', $productId);
        $childBlock->setData('field_keys', $fields);

        return $childBlock->toHtml();
    }

    private function getCustomerNameById(int $customerId): string
    {
        if ($customerId <= 0) {
            return __('Unknown User');
        }

        if (isset($this->customerNameCache[$customerId])) {
            return $this->customerNameCache[$customerId];
        }

        try {
            $customer = $this->customerRepository->getById($customerId);
            $name = trim(($customer->getFirstname() ?: '') . ' ' . ($customer->getLastname() ?: ''));
            $name = $name !== '' ? $name : (string)__('Unknown User');
        } catch (\Exception $e) {
            $name = (string)__('Unknown User');
        }

        $this->customerNameCache[$customerId] = $name;

        return $name;
    }

    private function getCustomerRoleById(int $customerId): string
    {
        if ($customerId <= 0) {
            return __('Unknown Role');
        }

        if (isset($this->customerRoleCache[$customerId])) {
            return $this->customerRoleCache[$customerId];
        }

        try {
            $role = $this->roleHelper->getCustomerRoleById($customerId);
            $roleLabel = $role ? $this->futterRole->getOptionText($role) : __('Unknown Role');
        } catch (\Exception $e) {
            $roleLabel = (string)__('Unknown Role');
        }

        $this->customerRoleCache[$customerId] = $roleLabel;

        return $roleLabel;
    }

    private function getFieldDisplayValue(string $field, $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        switch ($field) {
            case 'sale_from':
            case 'sale_to':
            case 'outlet_from':
            case 'outlet_to':
                $formattedDate = $this->formatOrderDate((string)$value);
                return $formattedDate !== '' ? $formattedDate : '-';
            case 'price':
            case 'sale_price':
            case 'outlet_price':
            case 'cost':
            case 'logistic_cost':
                return $this->formatPrice($value);
            case 'weight':
                return sprintf('%s kg', $this->formatNumber($value));
            case 'qty':
            case 'inv_logi_qty':
                return $this->formatNumber($value, 0);
            case 'status':
                return (int)$value === 1 ? (string)__('Yes') : (string)__('No');
            case 'image':
                return (string)__('View image');
            default:
                return (string)$value;
        }
    }

    private function getFieldLabel(string $field): string
    {
        $labels = [
            'image' => __('Image'),
            'name' => __('Name'),
            'sku' => __('SKU'),
            'ean' => __('EAN'),
            'status' => __('Active Status'),
            'price' => __('Price in Shop'),
            'sale_price' => __('Sale Price'),
            'sale_from' => __('Sale From'),
            'sale_to' => __('Sale To'),
            'outlet_price' => __('Outlet Price'),
            'outlet_from' => __('Outlet From'),
            'outlet_to' => __('Outlet To'),
            'cost' => __('Cost'),
            'logistic_cost' => __('Logistic Cost'),
            'weight' => __('Unit Weight'),
            'qty' => __('Inventory Shop unit'),
            'inv_logi_qty' => __('Inventory Logi unit')
        ];

        if (isset($labels[$field])) {
            return (string)$labels[$field];
        }

        return ucwords(str_replace('_', ' ', $field));
    }

    private function resolveImageUrl(?string $imagePath): ?string
    {
        if (!$imagePath || $imagePath === 'no_selection') {
            return null;
        }

        $imagePath = ltrim($imagePath, '/');

        try {
            return $this->storeManager->getStore()
                ->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA) . $imagePath;
        } catch (\Exception $e) {
            return null;
        }
    }
}
