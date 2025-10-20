<?php

namespace Ecentura\FutterDashboard\Controller\Supplier;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Customer\Model\Session as CustomerSession;
use Ecentura\FutterDashboard\Model\SupplierFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier as SupplierResource;

class Update extends Action
{
    protected $resultJsonFactory;
    protected $customerSession;
    protected $supplierFactory;
    protected $supplierResource;

    public function __construct(
        Context          $context,
        JsonFactory      $resultJsonFactory,
        CustomerSession  $customerSession,
        SupplierFactory  $supplierFactory,
        SupplierResource $supplierResource
    )
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->customerSession = $customerSession;
        $this->supplierFactory = $supplierFactory;
        $this->supplierResource = $supplierResource;
    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();
        try {
            $params = $this->getRequest()->getPostValue();
            $entityId = isset($params['id']) ? (int)$params['id'] : 0;
            if ($entityId <= 0) {
                return $result->setData(['success' => false, 'message' => __('Invalid ID')]);
            }

            $customerId = (int)$this->customerSession->getCustomerId();
            if (!$customerId) {
                return $result->setData(['success' => false, 'message' => __('Unauthorized')]);
            }

            $supplier = $this->supplierFactory->create();
            $this->supplierResource->load($supplier, $entityId);
            if (!$supplier->getId()) {
                return $result->setData(['success' => false, 'message' => __('Supplier not found')]);
            }

            // Validate email if provided
            if (isset($params['email'])) {
                $email = trim($params['email']);
                if ($email === '') {
                    return $result->setData(['success' => false, 'message' => __('Email is required.')]);
                }

                // Validate email format
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return $result->setData(['success' => false, 'message' => __('Invalid email format.')]);
                }

                // Check for duplicate email (excluding current supplier)
                $existingSupplier = $this->supplierFactory->create();
                $this->supplierResource->load($existingSupplier, $email, 'email');
                if ($existingSupplier->getId() && $existingSupplier->getId() != $entityId) {
                    return $result->setData(['success' => false, 'message' => __('Email already exists.')]);
                }

                $supplier->setData('email', $email);
            }

            $supplier->setData('name', $params['name'] ?? null);
            $supplier->setData('sku', $params['sku'] ?? null);
            $supplier->setData('product_id', null);
            $supplier->setData('notice', $params['notice'] ?? null);
            $supplier->setData('reviewed_by', $customerId);

            $this->supplierResource->save($supplier);
            return $result->setData(['success' => true]);
        } catch (\Throwable $e) {
            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}


