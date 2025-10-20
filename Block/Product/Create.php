<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Block\Product;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Customer\Model\Session;
use Magento\Framework\Session\SessionManagerInterface;
use Ecentura\FutterDashboard\Model\ProductFactory;

class Create extends Template
{
    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var SessionManagerInterface
     */
    protected $sessionManager;

    /**
     * @param Context $context
     * @param Session $customerSession
     * @param ProductFactory $productFactory
     * @param SessionManagerInterface $sessionManager
     * @param array $data
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        ProductFactory $productFactory,
        SessionManagerInterface $sessionManager,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->customerSession = $customerSession;
        $this->productFactory = $productFactory;
        $this->sessionManager = $sessionManager;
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
            $breadcrumbs->addCrumb('create', [
                'label' => __('Create Product'),
                'title' => __('Create Product'),
            ]);
        }

        return $this;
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
     * Get auto-save URL
     *
     * @return string
     */
    public function getAutoSaveUrl()
    {
        return $this->getUrl('dashboard/product/savedraft');
    }

    /**
     * Get draft data URL
     *
     * @return string
     */
    public function getDraftDataUrl()
    {
        return $this->getUrl('dashboard/product/loaddraft');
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
     * Get default values for form
     *
     * @return array
     */
    public function getDefaultValues()
    {
        $values = [];
        $values['status'] = 1;
        $values['cost'] = 0;
        $values['logistic_cost'] = 0;
        $values['weight'] = 0;
        $values['qty'] = 1;

        return $values;
    }

    /**
     * Get draft data from session
     *
     * @return array
     */
    public function getDraftData()
    {
        // Try to get from customer session first
        $customerData = $this->customerSession->getProductDraftData();
        if ($customerData) {
            return $customerData;
        }

        // Fallback to general session
        $sessionData = $this->sessionManager->getProductDraftData();
        return $sessionData ?: [];
    }

    /**
     * Get form data (draft data merged with defaults)
     *
     * @return array
     */
    public function getFormData()
    {
        $defaults = $this->getDefaultValues();
        $draftData = $this->getDraftData();

        return array_merge($defaults, $draftData);
    }

    /**
     * Get JSON encoded form data
     *
     * @return string
     */
    public function getFormDataJson()
    {
        return json_encode($this->getFormData());
    }

    /**
     * Check if form has draft data
     *
     * @return bool
     */
    public function hasDraftData()
    {
        return !empty($this->getDraftData());
    }

    /**
     * Get form field configuration
     *
     * @return array
     */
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
