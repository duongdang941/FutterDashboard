<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Block\Notification;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Filesystem;
use Magento\Catalog\Helper\Image;

class Detail extends Template
{
    /**
     * @var ProductCollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @var ProductUpdateCollectionFactory
     */
    private $productUpdateCollectionFactory;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var \Ecentura\FutterDashboard\Model\ProductUpdate
     */
    private $requestData;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var Filesystem
     */
    private $filesystem;

    /**
     * @var Image
     */
    private $imageHelper;

    /**
     * @param Context $context
     * @param ProductCollectionFactory $productCollectionFactory
     * @param ProductUpdateCollectionFactory $productUpdateCollectionFactory
     * @param CustomerRepositoryInterface $customerRepository
     * @param StoreManagerInterface $storeManager
     * @param Filesystem $filesystem
     * @param Image $imageHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        ProductCollectionFactory $productCollectionFactory,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        CustomerRepositoryInterface $customerRepository,
        StoreManagerInterface $storeManager,
        Filesystem $filesystem,
        Image $imageHelper,
        array $data = []
    ) {
        $this->productCollectionFactory = $productCollectionFactory;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->customerRepository = $customerRepository;
        $this->storeManager = $storeManager;
        $this->filesystem = $filesystem;
        $this->imageHelper = $imageHelper;
        parent::__construct($context, $data);
    }

    /**
     * Get request data
     *
     * @return \Ecentura\FutterDashboard\Model\ProductUpdate|null
     */
    public function getRequestData()
    {
        if (!$this->requestData) {
            $requestId = $this->getData('request_id');
            if ($requestId) {
                $collection = $this->productUpdateCollectionFactory->create();
                $this->requestData = $collection->addFieldToFilter('update_id', $requestId)->getFirstItem();
            }
        }
        return $this->requestData;
    }

    /**
     * Get original product data
     *
     * @return array|null
     */
    public function getOriginalProduct()
    {
        $requestData = $this->getRequestData();
        if (!$requestData || !$requestData->getOriginalId()) {
            return null;
        }

        $originalCollection = $this->productCollectionFactory->create();
        $originalProduct = $originalCollection->addFieldToFilter('entity_id', $requestData->getOriginalId())->getFirstItem();

        return $originalProduct;
    }

    /**
     * Get customer name by ID
     *
     * @param int $customerId
     * @return string
     */
    public function getCustomerName($customerId): string
    {
        try {
            $customer = $this->customerRepository->getById($customerId);
            return $customer->getFirstname() . ' ' . $customer->getLastname();
        } catch (\Exception $e) {
            return 'Unknown User';
        }
    }

    /**
     * Format date for display with full format
     *
     * @param string $date
     * @return string
     */
    public function formatDateForDisplay($date): string
    {
        if (empty($date) || $date === '0000-00-00 00:00:00') {
            return '-';
        }

        try {
            $dateTime = new \DateTime($date);
            return $dateTime->format('d.m.Y H:i');
        } catch (\Exception $e) {
            return '-';
        }
    }

    /**
     * Format price for display
     *
     * @param mixed $price
     * @return string
     */
    public function formatPrice($price): string
    {
        if (empty($price) && $price !== '0' && $price !== 0 && $price !== '0.0000') {
            return '-';
        }

        try {
            $formattedPrice = number_format((float)$price, 2, '.', ',');
            return $formattedPrice;
        } catch (\Exception $e) {
            return '-';
        }
    }

    /**
     * Get priority text
     *
     * @param string $priority
     * @return string
     */
    public function getPriorityText($priority): string
    {
        switch ($priority) {
            case 'high':
                return (string)__('High');
            case 'medium':
                return (string)__('Medium');
            case 'low':
                return (string)__('Low');
            default:
                return (string)__('Medium');
        }
    }

    /**
     * Check if it's a new product
     *
     * @return bool
     */
    public function isNewProduct(): bool
    {
        $requestData = $this->getRequestData();
        return $requestData && $requestData->getUpdateStatus() === 'new';
    }

    /**
     * Get section title
     *
     * @return string
     */
    public function getSectionTitle(): string
    {
        return (string)($this->isNewProduct() ? __('Product Information') : __('Changes Information'));
    }

    /**
     * Get product image URL
     *
     * @param string $imagePath
     * @return string
     */
    public function getProductImageUrl($imagePath): string
    {
        try {
            $imagePath = ltrim((string) $imagePath, '/');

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
     * Get edited fields as array
     *
     * @return array
     */
    public function getEditedFields(): array
    {
        $requestData = $this->getRequestData();
        return $requestData ? $requestData->getEditedFields() : [];
    }

    /**
     * Get approved fields as array
     *
     * @return array
     */
    public function getApprovedFields(): array
    {
        $requestData = $this->getRequestData();
        return $requestData ? $requestData->getApprovedFields() : [];
    }

    /**
     * Get rejected fields as array
     *
     * @return array
     */
    public function getRejectedFields(): array
    {
        $requestData = $this->getRequestData();
        return $requestData ? $requestData->getRejectedFields() : [];
    }
}
