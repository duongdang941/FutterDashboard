<?php

namespace Ecentura\FutterDashboard\Controller\Supplier;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Customer\Model\Session as CustomerSession;
use Ecentura\FutterDashboard\Model\SupplierFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier as SupplierResource;

class Create extends Action
{
    /** @var JsonFactory */
    protected $resultJsonFactory;

    /** @var CustomerSession */
    protected $customerSession;

    /** @var SupplierFactory */
    protected $supplierFactory;

    /** @var SupplierResource */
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
            $email = isset($params['email']) ? trim($params['email']) : '';
            if ($email === '') {
                return $result->setData(['success' => false, 'message' => __('Email is required.')]);
            }

            // Validate email format
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $result->setData(['success' => false, 'message' => __('Invalid email format.')]);
            }

            $name = isset($params['name']) ? trim($params['name']) : '';
            if ($name === '') {
                return $result->setData(['success' => false, 'message' => __('Name is required.')]);
            }

            $customerId = (int)$this->customerSession->getCustomerId();
            if (!$customerId) {
                return $result->setData(['success' => false, 'message' => __('Unauthorized')]);
            }

            // Check for duplicate email
            $existingSupplier = $this->supplierFactory->create();
            $this->supplierResource->load($existingSupplier, $email, 'email');
            if ($existingSupplier->getId()) {
                return $result->setData(['success' => false, 'message' => __('Email already exists.')]);
            }

            $supplier = $this->supplierFactory->create();
            $supplier->setData([
                'email' => $email,
                'name' => $params['name'] ?? null,
                'sku' => $params['sku'] ?? null,
                'product_id' => null,
                'notice' => $params['notice'] ?? null,
                'created_by' => $customerId,
            ]);

            $this->supplierResource->save($supplier);

            return $result->setData(['success' => true, 'id' => (int)$supplier->getId()]);
        } catch (\Throwable $e) {
            return $result->setData(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}


