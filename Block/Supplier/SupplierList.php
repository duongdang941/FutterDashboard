<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Block\Supplier;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Psr\Log\LoggerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Customer\Model\Session;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;

/**
 * Supplier List Block
 */
class SupplierList extends Template
{
    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var SupplierCollectionFactory
     */
    protected $supplierCollectionFactory;

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @var \Ecentura\FutterDashboard\Model\ResourceModel\Supplier\Collection
     */
    protected $supplierCollection;


    /**
     * Constructor
     *
     * @param Context $context
     * @param RoleHelper $roleHelper
     * @param Session $customerSession
     * @param SupplierCollectionFactory $supplierCollectionFactory
     * @param LoggerInterface $logger
     * @param array $data
     */
    public function __construct(
        Context $context,
        RoleHelper $roleHelper,
        Session $customerSession,
        SupplierCollectionFactory $supplierCollectionFactory,
        LoggerInterface $logger,
        array $data = []
    ) {
        $this->roleHelper = $roleHelper;
        $this->customerSession = $customerSession;
        $this->supplierCollectionFactory = $supplierCollectionFactory;
        $this->logger = $logger;
        parent::__construct($context, $data);
    }


    public function getCreateUrl(): string
    {
        return $this->getUrl('dashboard/supplier/create');
    }

    public function getUpdateUrl(): string
    {
        return $this->getUrl('dashboard/supplier/update');
    }

    public function getDeleteUrl(): string
    {
        return $this->getUrl('dashboard/supplier/delete');
    }

    public function getTemplateUrl(): string
    {
        return $this->getUrl('dashboard/supplier/template');
    }

    /**
     * Get supplier collection with pagination
     *
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\Supplier\Collection
     */
    public function getSupplierCollection()
    {
        if (!$this->supplierCollection) {
            $collection = $this->supplierCollectionFactory->create();

            // Set pagination: 10 suppliers per page
            $collection->setPageSize(10);
            $currentPage = (int) ($this->getData('page') ?: $this->getRequest()->getParam('p', 1));
            $collection->setCurPage($currentPage);

            // Order by created_at DESC (newest first)
            $collection->setOrder('created_at', 'DESC');

            $this->supplierCollection = $collection;
        }
        return $this->supplierCollection;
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
            $breadcrumbs->addCrumb('supplier', [
                'label' => __('Supplier'),
                'title' => __('Supplier'),
            ]);
        }

        if ($this->getSupplierCollection()) {
            /** @var \Magento\Theme\Block\Html\Pager $pager */
            $pager = $this->getLayout()->createBlock(
                \Magento\Theme\Block\Html\Pager::class,
                'supplier.list.pager'
            );

            $pager->setAvailableLimit([10 => 10])
                ->setShowPerPage(false)
                ->setShowAmounts(false)
                ->setCollection($this->getSupplierCollection())
                ->setTemplate('Ecentura_FutterDashboard::html/pager.phtml');

            $this->setChild('pager', $pager);
        }

        return $this;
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
     * Get orders block HTML
     *
     * @return string
     */
    public function getOrdersBlockHtml()
    {
        try {
            // Create orders block with proper template
            $ordersBlock = $this->getLayout()->createBlock(
                \Ecentura\FutterDashboard\Block\Supplier\Orders::class,
                'supplier.orders'
            )->setTemplate('Ecentura_FutterDashboard::supplier/orders.phtml');

            $html = $ordersBlock->toHtml();
            $this->logger->info('Orders block rendered successfully, HTML length: ' . strlen($html));
            return $html;
        } catch (\Exception $e) {
            $this->logger->error('Error rendering orders block: ' . $e->getMessage());
            return '<!-- Error rendering orders block: ' . $e->getMessage() . ' -->';
        }
    }
}
