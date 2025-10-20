<?php

namespace Ecentura\FutterDashboard\Controller\Supplier;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Ecentura\FutterDashboard\Model\SupplierFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier as SupplierResource;

class Delete extends Action
{
    protected $resultJsonFactory;
    protected $supplierFactory;
    protected $supplierResource;

    public function __construct(
        Context          $context,
        JsonFactory      $resultJsonFactory,
        SupplierFactory  $supplierFactory,
        SupplierResource $supplierResource
    )
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->supplierFactory = $supplierFactory;
        $this->supplierResource = $supplierResource;
    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        try {
            $entityId = (int)$this->getRequest()->getPost('id');
            if ($entityId <= 0) {
                return $result->setData(['success' => false, 'message' => __('Invalid ID')]);
            }
            $supplier = $this->supplierFactory->create();
            $this->supplierResource->load($supplier, $entityId);
            if (!$supplier->getId()) {
                return $result->setData(['success' => false, 'message' => __('Supplier not found')]);
            }
            $this->supplierResource->delete($supplier);
            return $result->setData(['success' => true]);
        } catch (\Throwable $e) {
            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}


