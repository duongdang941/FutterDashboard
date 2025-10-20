<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Supplier;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Customer\Model\Session;
use Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder\CollectionFactory as SupplierOrderCollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;
use Psr\Log\LoggerInterface;

class Export extends Action
{
    private FileFactory $fileFactory;
    private Session $customerSession;
    private SupplierOrderCollectionFactory $supplierOrderCollectionFactory;
    private SupplierCollectionFactory $supplierCollectionFactory;
    private LoggerInterface $logger;

    private \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory;

    public function __construct(
        Context $context,
        FileFactory $fileFactory,
        Session $customerSession,
        SupplierOrderCollectionFactory $supplierOrderCollectionFactory,
        SupplierCollectionFactory $supplierCollectionFactory,
        LoggerInterface $logger,
        \Magento\Framework\Controller\Result\JsonFactory $resultJsonFactory
    ) {
        parent::__construct($context);
        $this->fileFactory = $fileFactory;
        $this->customerSession = $customerSession;
        $this->supplierOrderCollectionFactory = $supplierOrderCollectionFactory;
        $this->supplierCollectionFactory = $supplierCollectionFactory;
        $this->logger = $logger;
        $this->resultJsonFactory = $resultJsonFactory;
    }

    public function execute()
    {
        try {
            // Log all request data for debugging
            $this->logger->info('Export controller called');
            $this->logger->info('Request method: ' . $this->getRequest()->getMethod());
            $this->logger->info('All params: ' . json_encode($this->getRequest()->getParams()));
            $this->logger->info('POST data: ' . json_encode($this->getRequest()->getPost()));

            $collection = $this->supplierOrderCollectionFactory->create();

            // Filter by current customer
            $customerId = (int)$this->customerSession->getCustomerId();
            if ($customerId) {
                $collection->addFieldToFilter('request_by', $customerId);
            }

            $selectAll = (bool)$this->getRequest()->getParam('select_all', false);
            $selectedIds = $this->getRequest()->getParam('selected_ids');
            $excludedIds = $this->getRequest()->getParam('excluded_ids');
            $this->logger->info('select_all=' . ($selectAll ? '1' : '0') . ', selected=' . $selectedIds . ', excluded=' . $excludedIds);

            if ($selectAll) {
                // Already applied filters above; exclude any IDs if provided
                if ($excludedIds) {
                    $ex = array_filter(array_map('trim', explode(',', $excludedIds)), 'strlen');
                    if (!empty($ex)) {
                        $collection->addFieldToFilter('entity_id', ['nin' => $ex]);
                    }
                }
            } elseif ($selectedIds) {
                // Export only selected IDs
                $ids = array_filter(array_map('trim', explode(',', $selectedIds)), 'strlen');
                if (!empty($ids)) {
                    $collection->addFieldToFilter('entity_id', ['in' => $ids]);
                } else {
                    // No valid IDs; return empty
                    $collection->addFieldToFilter('entity_id', ['in' => [0]]);
                }
            } else {
                // No selection flags; already filtered above
            }

            // Apply sorting if provided (default date DESC)
            $sort = (string)$this->getRequest()->getParam('sort', 'date');
            $dir = strtolower((string)$this->getRequest()->getParam('dir', 'desc')) === 'asc' ? 'ASC' : 'DESC';
            switch ($sort) {
                case 'date':
                case 'sku':
                case 'qty':
                case 'delivered_date':
                    $collection->setOrder($sort, $dir);
                    break;
                case 'supplier_name':
                    $collection->getSelect()->joinLeft(
                        ['supplier' => $collection->getTable('ec_supplier')],
                        'main_table.supplier_id = supplier.entity_id',
                        []
                    )->order('supplier.name ' . $dir);
                    break;
                default:
                    $collection->setOrder('date', 'DESC');
            }

            // Get collection size for logging
            $collectionSize = $collection->getSize();
            $this->logger->info('Collection size: ' . $collectionSize);

            // Prepare CSV content
            $csvData = $this->prepareCsvData($collection);

            // Create file response
            $filename = $selectedIds ? 'selected_supplier_orders_' : 'supplier_order_history_';
            $filename .= date('Y-m-d_H-i-s') . '.csv';

            $this->logger->info('Returning file: ' . $filename);

            return $this->fileFactory->create(
                $filename,
                $csvData,
                \Magento\Framework\App\Filesystem\DirectoryList::VAR_DIR,
                'text/csv'
            );

        } catch (\Exception $e) {
            $this->logger->error('Error exporting supplier order history: ' . $e->getMessage());
            $this->logger->error('Stack trace: ' . $e->getTraceAsString());
            $this->messageManager->addErrorMessage(__('An error occurred while exporting data.'));
            // Return JSON response for AJAX requests instead of redirect
            if ($this->getRequest()->isAjax()) {
                return $this->resultJsonFactory->create()->setData([
                    'success' => false,
                    'message' => __('An error occurred while exporting data.')
                ]);
            }
            return $this->_redirect('dashboard/index/index');
        }
    }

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

        // SKU filter
        $sku = $request->getParam('sku');
        if ($sku) {
            $collection->addFieldToFilter('sku', ['like' => '%' . $sku . '%']);
        }

        // Supplier name filter
        $supplierName = $request->getParam('supplier_name');
        if ($supplierName) {
            $collection->getSelect()->joinLeft(
                ['supplier' => $collection->getTable('ec_supplier')],
                'main_table.supplier_id = supplier.entity_id',
                []
            )->where('supplier.name LIKE ?', '%' . $supplierName . '%');
        }
    }

    private function prepareCsvData($collection): string
    {
        $csvData = [];

        // Add headers
        $csvData[] = [
            __('ID'),
            __('Date'),
            __('SKU'),
            __('Qty'),
            __('Supplier Name'),
            __('Delivered on date')
        ];

        // Add data rows
        foreach ($collection as $order) {
            $supplierName = $this->getSupplierName($order->getData('supplier_id'));
            $csvData[] = [
                $order->getData('entity_id'),
                $this->formatDate($order->getData('date')),
                $order->getData('sku'),
                $order->getData('qty'),
                $supplierName,
                $this->formatDate($order->getData('delivered_date'))
            ];
        }

        // Convert to CSV string
        $output = '';
        foreach ($csvData as $row) {
            $output .= implode(',', array_map(function($field) {
                return '"' . str_replace('"', '""', (string)$field) . '"';
            }, $row)) . "\n";
        }

        return $output;
    }

    private function getSupplierName($supplierId): string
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

    private function formatDate($date): string
    {
        if (!$date) {
            return '';
        }

        try {
            $dateTime = new \DateTime($date);
            return $dateTime->format('d.m.Y');
        } catch (\Exception $e) {
            $this->logger->error('Error formatting date: ' . $e->getMessage());
            return '';
        }
    }
}
