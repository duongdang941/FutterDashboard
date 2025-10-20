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
use Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\CollectionFactory as SupplierOrderCollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;

/**
 * Order History Block
 */
class OrderHistory extends Template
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
     * @var SupplierOrderCollectionFactory
     */
    protected $supplierOrderCollectionFactory;

    /**
     * @var SupplierCollectionFactory
     */
    protected $supplierCollectionFactory;

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @var \Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\Collection
     */
    protected $supplierOrderCollection;

    /**
     * Constructor
     *
     * @param Context $context
     * @param RoleHelper $roleHelper
     * @param Session $customerSession
     * @param SupplierOrderCollectionFactory $supplierOrderCollectionFactory
     * @param LoggerInterface $logger
     * @param array $data
     */
    public function __construct(
        Context $context,
        RoleHelper $roleHelper,
        Session $customerSession,
        SupplierOrderCollectionFactory $supplierOrderCollectionFactory,
        SupplierCollectionFactory $supplierCollectionFactory,
        LoggerInterface $logger,
        array $data = []
    ) {
        $this->roleHelper = $roleHelper;
        $this->customerSession = $customerSession;
        $this->supplierOrderCollectionFactory = $supplierOrderCollectionFactory;
        $this->supplierCollectionFactory = $supplierCollectionFactory;
        $this->logger = $logger;
        parent::__construct($context, $data);
    }

    /**
     * Get supplier order collection with pagination and filters
     *
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\Collection
     */
    public function getSupplierOrderCollection()
    {
        if (!$this->supplierOrderCollection) {
            $collection = $this->supplierOrderCollectionFactory->create();

            // Filter by current customer
            $customerId = (int)$this->customerSession->getCustomerId();
            if ($customerId) {
                $collection->addFieldToFilter('request_by', $customerId);
            }

            // Apply filters and sorting
            $this->applyFilters($collection);
            $this->applySorting($collection);

            // Set pagination: 10 orders per page
            $collection->setPageSize(10);
            $currentPage = (int) $this->getRequest()->getParam('p', 1);
            $collection->setCurPage($currentPage);

            $this->supplierOrderCollection = $collection;
        }
        return $this->supplierOrderCollection;
    }

    /**
     * Apply filters to the collection
     *
     * @param \Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\Collection $collection
     * @return void
     */
    private function applyFilters($collection)
    {
        $request = $this->getRequest();

        // Date range filter
        $dateFrom = $request->getParam('date_from');
        $dateTo = $request->getParam('date_to');
        if ($dateFrom && $dateTo) {
            $collection->addFieldToFilter('date', ['from' => $dateFrom, 'to' => $dateTo]);
        } elseif ($dateFrom) {
            $collection->addFieldToFilter('date', ['gteq' => $dateFrom]);
        } elseif ($dateTo) {
            $collection->addFieldToFilter('date', ['lteq' => $dateTo]);
        }

        // SKU filter
        $sku = $request->getParam('sku');
        if ($sku) {
            $collection->addFieldToFilter('sku', ['like' => '%' . $sku . '%']);
        }

        // Supplier name filter
        $supplierName = $request->getParam('supplier_name');
        if ($supplierName) {
            $this->ensureSupplierJoin($collection);
            $collection->getSelect()->where('supplier.name LIKE ?', '%' . $supplierName . '%');
        }

        // Delivered date range filter
        $deliveredFrom = $request->getParam('delivered_from');
        $deliveredTo = $request->getParam('delivered_to');
        if ($deliveredFrom && $deliveredTo) {
            $collection->addFieldToFilter('delivered_date', ['from' => $deliveredFrom, 'to' => $deliveredTo]);
        } elseif ($deliveredFrom) {
            $collection->addFieldToFilter('delivered_date', ['gteq' => $deliveredFrom]);
        } elseif ($deliveredTo) {
            $collection->addFieldToFilter('delivered_date', ['lteq' => $deliveredTo]);
        }
    }

    private function applySorting($collection): void
    {
        $request = $this->getRequest();
        $sort = (string)$request->getParam('sort', 'entity_id');
        $dir = strtolower((string)$request->getParam('dir', 'desc')) === 'asc' ? 'ASC' : 'DESC';

        // Whitelist sort fields
        switch ($sort) {
            case 'date':
            case 'sku':
            case 'qty':
            case 'delivered_date':
            case 'entity_id':
                $collection->setOrder($sort, $dir);
                break;
            case 'supplier_name':
                $this->ensureSupplierJoin($collection);
                $collection->getSelect()->order('supplier.name ' . $dir);
                break;
            default:
                $collection->setOrder('entity_id', 'DESC');
        }
    }

    private function ensureSupplierJoin($collection): void
    {
        $select = $collection->getSelect();
        $from = $select->getPart(\Zend_Db_Select::FROM);
        if (!isset($from['supplier'])) {
            $select->joinLeft(
                ['supplier' => $collection->getTable('ec_supplier')],
                'main_table.supplier_id = supplier.entity_id',
                []
            );
        }
    }

    /**
     * Prepare layout with pager
     *
     * @return $this
     */
    protected function _prepareLayout()
    {
        parent::_prepareLayout();

        if ($this->getSupplierOrderCollection()) {
            /** @var \Magento\Theme\Block\Html\Pager $pager */
            $pager = $this->getLayout()->createBlock(
                \Magento\Theme\Block\Html\Pager::class,
                'order.history.pager'
            );

            $pager->setAvailableLimit([10 => 10])
                ->setShowPerPage(false)
                ->setShowAmounts(false)
                ->setCollection($this->getSupplierOrderCollection())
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
     * Get supplier name by ID
     *
     * @param int $supplierId
     * @return string
     */
    public function getSupplierName($supplierId)
    {
        if (!$supplierId) {
            return '';
        }

        try {
            $supplier = $this->supplierCollectionFactory->create()
                ->addFieldToFilter('entity_id', $supplierId)
                ->getFirstItem();

            return $supplier->getData('name') ?: '';
        } catch (\Exception $e) {
            $this->logger->error('Error getting supplier name: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Strict date formatter to dd.MM.yyyy without time, independent of locale/timezone.
     */
    public function formatDateDMY($value): string
    {
        if (!$value) {
            return '';
        }
        try {
            // Try common formats first (Y-m-d), then fallback to strtotime
            $dt = \DateTime::createFromFormat('Y-m-d', (string)$value) ?: new \DateTime((string)$value);
            return $dt->format('d.m.Y');
        } catch (\Throwable $e) {
            return (string)$value;
        }
    }
}
