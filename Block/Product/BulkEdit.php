<?php

/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Block\Product;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Filesystem;
use Magento\Catalog\Helper\Image;
use Magento\Framework\UrlInterface;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class BulkEdit extends Template
{
    /**
     * @var Registry
     */
    protected $_coreRegistry;

    /**
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var Filesystem
     */
    protected $filesystem;

    /**
     * @var Image
     */
    protected $imageHelper;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * @param Context $context
     * @param Registry $coreRegistry
     * @param ProductFactory $productFactory
     * @param StoreManagerInterface $storeManager
     * @param Filesystem $filesystem
     * @param Image $imageHelper
     * @param RoleHelper $roleHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $coreRegistry,
        ProductFactory $productFactory,
        StoreManagerInterface $storeManager,
        Filesystem $filesystem,
        Image $imageHelper,
        RoleHelper $roleHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->_coreRegistry = $coreRegistry;
        $this->productFactory = $productFactory;
        $this->storeManager = $storeManager;
        $this->filesystem = $filesystem;
        $this->imageHelper = $imageHelper;
        $this->roleHelper = $roleHelper;
    }

    /**
     * Prepare layout with breadcrumbs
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
                'link'  => $this->getUrl('dashboard/product')
            ]);
            $breadcrumbs->addCrumb('bulk-edit', [
                'label' => __('Bulk Edit Products'),
                'title' => __('Bulk Edit Products'),
            ]);
        }

        return $this;
    }

    /**
     * Get products collection from registry
     *
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\Product\Collection|null
     */
    public function getProductsCollection()
    {
        return $this->_coreRegistry->registry('bulk_edit_products');
    }

    /**
     * Get form action URL
     *
     * @return string
     */
    public function getFormAction()
    {
        return $this->getUrl('dashboard/product/bulksave');
    }

    /**
     * Get product list URL
     *
     * @return string
     */
    public function getProductListUrl()
    {
        return $this->getUrl('dashboard/product/index');
    }

    public function getDashboardUrl()
    {
        return $this->getUrl('dashboard');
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
            $imagePath = ltrim((string) $product->getImage(), '/');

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
     * Format price for display
     *
     * @param float $price
     * @return string
     */
    public function formatPrice($price)
    {
        return number_format($price, 2) . ' €';
    }

    /**
     * Check if current user is super admin
     *
     * @return bool
     */
    public function isSuperAdmin()
    {
        $currentRole = $this->roleHelper->getCurrentCustomerRole();
        return $currentRole === 'super_admin';
    }

    /**
     * Get submit button text based on user role
     *
     * @return string
     */
    public function getSubmitButtonText()
    {
        return $this->isSuperAdmin() ? __('Update Products') : __('Send Bulk Update Request');
    }

    /**
     * Get field config for bulk edit (only common fields)
     *
     * @return array
     */
    public function getFieldConfig()
    {
        return [
            'ean' => [
                'type' => 'text',
                'label' => __('EAN'),
                'required' => false,
                'maxlength' => 64
            ],
            'status' => [
                'type' => 'select',
                'label' => __('Active Status'),
                'required' => false,
                'default' => ''
            ],
            'price' => [
                'type' => 'number',
                'label' => __('Price'),
                'required' => false,
                'min' => 0,
                'step' => 0.01
            ],
            'sale_price' => [
                'type' => 'number',
                'label' => __('Sale Price'),
                'required' => false,
                'min' => 0,
                'step' => 0.01
            ],
            'sale_from' => [
                'type' => 'date',
                'label' => __('Sale From'),
                'required' => false
            ],
            'sale_to' => [
                'type' => 'date',
                'label' => __('Sale To'),
                'required' => false
            ],
            'outlet_price' => [
                'type' => 'number',
                'label' => __('Outlet Price'),
                'required' => false,
                'min' => 0,
                'step' => 0.01
            ],
            'outlet_from' => [
                'type' => 'date',
                'label' => __('Outlet From'),
                'required' => false
            ],
            'outlet_to' => [
                'type' => 'date',
                'label' => __('Outlet To'),
                'required' => false
            ],
            'cost' => [
                'type' => 'number',
                'label' => __('Cost'),
                'required' => false,
                'min' => 0,
                'step' => 0.01
            ],
            'logistic_cost' => [
                'type' => 'number',
                'label' => __('Logistic Cost'),
                'required' => false,
                'min' => 0,
                'step' => 0.01
            ],
            'weight' => [
                'type' => 'number',
                'label' => __('Weight'),
                'required' => false,
                'min' => 0,
                'step' => 0.01
            ],
            'qty' => [
                'type' => 'number',
                'label' => __('Quantity'),
                'required' => false,
                'min' => 0,
                'step' => 1
            ]
        ];
    }

    /**
     * Get JSON encoded field configuration
     *
     * @return string
     */
    public function getFieldConfigJson()
    {
        return json_encode($this->getFieldConfig());
    }
}
