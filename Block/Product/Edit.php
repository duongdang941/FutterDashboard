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
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class Edit extends Template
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
            $breadcrumbs->addCrumb('edit', [
                'label' => __('Edit Product'),
                'title' => __('Edit Product'),
            ]);
        }

        return $this;
    }

    /**
     * Get current product from registry
     *
     * @return \Ecentura\FutterDashboard\Model\Product|null
     */
    public function getCurrentProduct()
    {
        return $this->_coreRegistry->registry('current_product');
    }

    /**
     * Get form action URL
     *
     * @return string
     */
    public function getFormAction()
    {
        return $this->getUrl('dashboard/product/save');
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
     * Get form data (for compatibility with template)
     *
     * @return array
     */
    public function getFormData()
    {
        $product = $this->getCurrentProduct();
        if (!$product) {
            return [];
        }

        return [
            'name' => $product->getName(),
            'sku' => $product->getSku(),
            'ean' => $product->getEan(),
            'status' => $product->getStatus(),
            'price' => $product->getPrice(),
            'weight' => $product->getWeight(),
            'qty' => $product->getQty(),
            'sale_price' => $product->getSalePrice(),
            'sale_from' => $product->getSaleFrom(),
            'sale_to' => $product->getSaleTo(),
            'outlet_price' => $product->getOutletPrice(),
            'outlet_from' => $product->getOutletFrom(),
            'outlet_to' => $product->getOutletTo(),
            'cost' => $product->getCost(),
            'logistic_cost' => $product->getLogisticCost()
        ];
    }

    /**
     * Get form field configuration
     *
     * @return array
     */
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
        return $this->isSuperAdmin() ? __('Update Product') : __('Send Request');
    }

    public function getFieldConfig()
    {
        return [
            'image' => [
                'type' => 'file',
                'label' => __('Product Image'),
                'required' => false,
                'accept' => 'image/*'
            ],
            'name' => [
                'type' => 'text',
                'label' => __('Product Name'),
                'required' => true,
                'maxlength' => 255
            ],
            'sku' => [
                'type' => 'text',
                'label' => __('SKU'),
                'required' => true,
                'maxlength' => 64
            ],
            'ean' => [
                'type' => 'text',
                'label' => __('EAN'),
                'required' => false,
                'maxlength' => 64
            ],
            'status' => [
                'type' => 'select',
                'label' => __('Active Status'),
                'required' => true,
                'default' => 1
            ],
            'price' => [
                'type' => 'number',
                'label' => __('Price'),
                'required' => true,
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
                'step' => 0.01,
                'default' => 0
            ],
            'logistic_cost' => [
                'type' => 'number',
                'label' => __('Logistic Cost'),
                'required' => false,
                'min' => 0,
                'step' => 0.01,
                'default' => 0
            ],
            'weight' => [
                'type' => 'number',
                'label' => __('Weight'),
                'required' => false,
                'min' => 0,
                'step' => 0.01,
                'default' => 0
            ],
            'qty' => [
                'type' => 'number',
                'label' => __('Quantity'),
                'required' => false,
                'min' => 1,
                'step' => 1,
                'default' => 1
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
