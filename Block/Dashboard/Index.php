<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Block\Dashboard;

use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Pricing\Helper\Data as PriceHelper;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as FutterProductCollectionFactory;

class Index extends Template
{
    /**
     * @var CollectionFactory
     */
    protected $productCollectionFactory;

    /**
     * @var FutterProductCollectionFactory
     */
    protected $futterProductCollectionFactory;

    /**
     * @var PriceHelper
     */
    protected $priceHelper;

    /**
     * @var FormKey
     */
    protected $formKey;

    /**
     * @param Context $context
     * @param CollectionFactory $productCollectionFactory
     * @param FutterProductCollectionFactory $futterProductCollectionFactory
     * @param PriceHelper $priceHelper
     * @param FormKey $formKey
     * @param array $data
     */
    public function __construct(
        Context $context,
        CollectionFactory $productCollectionFactory,
        FutterProductCollectionFactory $futterProductCollectionFactory,
        PriceHelper $priceHelper,
        FormKey $formKey,
        array $data = []
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->futterProductCollectionFactory = $futterProductCollectionFactory;
        $this->priceHelper = $priceHelper;
        $this->formKey = $formKey;
        parent::__construct($context, $data);
    }


    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        /** @var \Magento\Theme\Block\Html\Breadcrumbs $breadcrumbs */
        $breadcrumbs = $this->getLayout()->getBlock('breadcrumbs');
        if ($breadcrumbs) {
            $breadcrumbs->addCrumb('home', [
                'label' => __('Home'),
                'title' => __('Go to Home Page'),
                'link' => $this->getUrl('/')
            ]);
            $breadcrumbs->addCrumb('dashboard', [
                'label' => __('Dashboard'),
                'title' => __('Dashboard'),
            ]);
        }

        return $this;
    }

    /**
     * Get dashboard URL
     *
     * @return string
     */
    public function getDashboardUrl()
    {
        return $this->getUrl('futter/dashboard');
    }

    /**
     * Get product list URL
     *
     * @return string
     */
    public function getProductListUrl()
    {
        return $this->getUrl('futter/dashboard/product');
    }

    /**
     * Get product edit URL
     *
     * @param int $productId
     * @return string
     */
    public function getEditProductUrl($productId = null)
    {
        return $this->getUrl('futter/dashboard/edit', ['id' => $productId]);
    }

    /**
     * Get create product URL
     *
     * @return string
     */
    public function getCreateProductUrl()
    {
        return $this->getUrl('futter/dashboard/create');
    }

    /**
     * Get product statistics
     *
     * @return array
     */
    public function getProductStats()
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect('status');
        $collection->addAttributeToSelect('quantity_and_stock_status');

        $total = $collection->getSize();

        $enabledCollection = clone $collection;
        $enabledCollection->addAttributeToFilter('status', 1);
        $enabled = $enabledCollection->getSize();

        $disabledCollection = clone $collection;
        $disabledCollection->addAttributeToFilter('status', 2);
        $disabled = $disabledCollection->getSize();

        $outOfStockCollection = clone $collection;
        $outOfStockCollection->addAttributeToFilter('quantity_and_stock_status', ['eq' => 0]);
        $outOfStock = $outOfStockCollection->getSize();

        return [
            'total' => $total,
            'enabled' => $enabled,
            'disabled' => $disabled,
            'out_of_stock' => $outOfStock
        ];
    }

    /**
     * Get recent products
     *
     * @return \Magento\Catalog\Model\ResourceModel\Product\Collection
     */
    public function getRecentProducts()
    {
        $collection = $this->productCollectionFactory->create();
        $collection->addAttributeToSelect(['name', 'sku', 'price', 'status']);
        $collection->setOrder('created_at', 'DESC');
        $collection->setPageSize(10);

        return $collection;
    }

    /**
     * Get futter products from ec_futter_product table
     *
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\Product\Collection
     */
    public function getFutterProducts()
    {
        $collection = $this->futterProductCollectionFactory->create();
        $this->applyFilters($collection);
        $this->applySorting($collection);

        // Pagination
        $page = (int) $this->getRequest()->getParam('p', 1);
        $pageSize = (int) $this->getRequest()->getParam('limit', 12);
        $collection->setPageSize($pageSize);
        $collection->setCurPage($page);

        // Load the collection to ensure pagination works
        $collection->load();

        return $collection;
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
        $collection->setOrder('created_at', 'DESC');
    }

    /**
     * Convert request filters to normalized array
     */
    private function getFilterParams(): array
    {
        static $filterParams = null;

        if ($filterParams !== null) {
            return $filterParams;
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
            'filter_outlet_to' => ''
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

        $filterParams = $params;

        return $filterParams;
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
     * Get total number of futter products
     *
     * @return int
     */
    public function getTotalFutterProducts()
    {
        $collection = $this->futterProductCollectionFactory->create();
        $this->applyFilters($collection);

        return $collection->getSize();
    }

    /**
     * Get total weight of all futter products
     *
     * @return float
     */
    public function getTotalWeight()
    {
        $collection = $this->futterProductCollectionFactory->create();
        $collection->addFieldToFilter('status', 1);

        $totalWeight = 0;
        foreach ($collection as $product) {
            $weight = $product->getWeight();
            if ($weight !== null && $weight !== '' && is_numeric($weight)) {
                $totalWeight += (float) $weight;
            }
        }
        return $totalWeight;
    }

    /**
     * Get total sales value of all futter products (price * qty)
     *
     * @return float
     */
    public function getTotalSales()
    {
        $collection = $this->futterProductCollectionFactory->create();
        $collection->addFieldToFilter('status', 1);

        $totalSales = 0;
        foreach ($collection as $product) {
            $price = $product->getPrice();
            $qty = $product->getQty();
            if ($price !== null && $price !== '' && is_numeric($price) &&
                $qty !== null && $qty !== '' && is_numeric($qty)) {
                $totalSales += (float) $price * (float) $qty;
            }
        }
        return $totalSales;
    }

    /**
     * Get total quantity of all futter products
     *
     * @return float
     */
    public function getTotalQty()
    {
        $collection = $this->futterProductCollectionFactory->create();
        $collection->addFieldToFilter('status', 1);

        $totalQty = 0;
        foreach ($collection as $product) {
            $qty = $product->getQty();
            if ($qty !== null && $qty !== '' && is_numeric($qty)) {
                $totalQty += (float) $qty;
            }
        }
        return $totalQty;
    }

    /**
     * Get pagination data
     *
     * @return array
     */
    public function getPaginationData()
    {
        $pageSize = (int) $this->getRequest()->getParam('limit', 12);
        $totalItems = $this->getTotalFutterProducts();
        $totalPages = ceil($totalItems / $pageSize);
        $currentPage = (int) $this->getRequest()->getParam('p', 1);

        return [
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'current_page' => $currentPage,
            'page_size' => $pageSize,
            'has_next' => $currentPage < $totalPages,
            'has_prev' => $currentPage > 1,
            'next_page' => $currentPage < $totalPages ? $currentPage + 1 : null,
            'prev_page' => $currentPage > 1 ? $currentPage - 1 : null
        ];
    }

    /**
     * Format price
     *
     * @param float $price
     * @return string
     */
    public function formatPrice($price)
    {
        return $this->priceHelper->currency($price, true, false);
    }

    /**
     * Get filter value from request
     *
     * @param string $key
     * @return string
     */
    public function getFilterValue(string $key): string
    {
        return (string) $this->getRequest()->getParam($key, '');
    }

    /**
     * Get limit for pagination
     *
     * @return int
     */
    public function getLimit()
    {
        return (int) $this->getRequest()->getParam('limit', 12);
    }

    /**
     * Reset filters URL
     */
    public function getResetUrl(): string
    {
        return $this->getUrl('*/*/*', ['_current' => false, '_use_rewrite' => true]);
    }

    /**
     * Get form key
     *
     * @return string
     */
    public function getFormKey()
    {
        return $this->formKey->getFormKey();
    }

    /**
     * Get image upload configuration from backend
     * All config validation is retrieved from PHP, not hardcoded in JS
     */
    public function getImageUploadConfig()
    {
        return [
            'maxFileSize' => $this->getMaxFileSize(),
            'allowedTypes' => $this->getAllowedImageTypes(),
            'uploadUrl' => $this->getUrl('dashboard/upload/tempimage'),
            'updateImageUrl' => $this->getUrl('dashboard/product/updateimage'),
            'previewWidth' => $this->getPreviewWidth(),
            'previewHeight' => $this->getPreviewHeight(),
            'showRemoveButton' => $this->getShowRemoveButton(),
            'dragDropEnabled' => $this->getDragDropEnabled(),
            'multipleFiles' => $this->getMultipleFiles(),
            'autoUpload' => $this->getAutoUpload(),
            'validateBeforeUpload' => $this->getValidateBeforeUpload(),
            'errorMessages' => $this->getErrorMessages(),
            'successMessages' => $this->getSuccessMessages()
        ];
    }

    /**
     * Get maximum file size in bytes
     * Can be retrieved from config or hardcoded
     */
    public function getMaxFileSize()
    {
        // TODO: Get from system config if needed
        return 5 * 1024 * 1024; // 5MB
    }

    /**
     * Get allowed image types
     * Can be retrieved from config or hardcoded
     */
    public function getAllowedImageTypes()
    {
        // TODO: Get from system config if needed
        return ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    }

    /**
     * Get preview width
     */
    public function getPreviewWidth()
    {
        return 100;
    }

    /**
     * Get preview height
     */
    public function getPreviewHeight()
    {
        return 100;
    }

    /**
     * Get show remove button setting
     */
    public function getShowRemoveButton()
    {
        return true;
    }

    /**
     * Get drag drop enabled setting
     */
    public function getDragDropEnabled()
    {
        return true;
    }

    /**
     * Get multiple files setting
     */
    public function getMultipleFiles()
    {
        return false;
    }

    /**
     * Get auto upload setting
     */
    public function getAutoUpload()
    {
        return false;
    }

    /**
     * Get validate before upload setting
     */
    public function getValidateBeforeUpload()
    {
        return true;
    }

    /**
     * Get error messages
     * Can be retrieved from translation or config
     */
    public function getErrorMessages()
    {
        return [
            'invalidFileType' => __('Invalid file type. Please select an image file.'),
            'fileTooLarge' => __('File size too large. Please select a file smaller than {maxSize}MB.'),
            'uploadFailed' => __('Upload failed. Please try again.'),
            'networkError' => __('Network error. Please check your connection.')
        ];
    }

    /**
     * Get success messages
     * Can be retrieved from translation or config
     */
    public function getSuccessMessages()
    {
        return [
            'uploadSuccess' => __('Image uploaded successfully.'),
            'updateSuccess' => __('Image updated successfully.')
        ];
    }
}
