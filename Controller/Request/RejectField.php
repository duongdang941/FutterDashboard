<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Request;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Ecentura\FutterDashboard\Model\ProductUpdateFactory;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ProductFactory as CatalogProductFactory;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\App\Action\HttpPostActionInterface;

class RejectField extends Action implements HttpPostActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $jsonFactory;

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var CustomerSession
     */
    protected $customerSession;

    /**
     * @var ProductUpdateFactory
     */
    protected $productUpdateFactory;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var ProductRepositoryInterface
     */
    protected $productRepository;

    /**
     * @var CatalogProductFactory
     */
    protected $catalogProductFactory;

    public function __construct(
        Context                    $context,
        JsonFactory                $jsonFactory,
        RequestInterface           $request,
        CustomerSession            $customerSession,
        ProductUpdateFactory       $productUpdateFactory,
        RoleHelper                 $roleHelper,
        ProductFactory             $productFactory,
        ProductRepositoryInterface $productRepository,
        CatalogProductFactory      $catalogProductFactory
    )
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->request = $request;
        $this->customerSession = $customerSession;
        $this->productUpdateFactory = $productUpdateFactory;
        $this->roleHelper = $roleHelper;
        $this->productFactory = $productFactory;
        $this->productRepository = $productRepository;
        $this->catalogProductFactory = $catalogProductFactory;
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();

        try {
            // Check if user is super admin
            if (!$this->roleHelper->isSuperAdmin()) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Access denied. Only super admin can perform this action.'
                ]);
            }

            // Check for batch reject
            $batchRejectJson = $this->getRequest()->getParam('batch_reject');
            if ($batchRejectJson) {
                return $this->executeBatchReject($batchRejectJson);
            }

            // Single field reject (existing logic)
            // Get request_id and field from param
            $requestId = (int)$this->getRequest()->getParam('request_id');
            $field = $this->getRequest()->getParam('field');

            if (!$requestId || !$field) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request ID and field are required.'
                ]);
            }

            // Load the request
            $productUpdate = $this->productUpdateFactory->create()->load($requestId);

            if (!$productUpdate->getId()) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request not found.'
                ]);
            }

            // Check if request is in valid status
            if (!in_array($productUpdate->getUpdateStatus(), ['pending', 'new'])) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request is not in a valid status for rejection.'
                ]);
            }

            // Use model methods to reject field
            $productUpdate->rejectField($field);
            $productUpdate->save();

            // Check if request is completed
            $isCompleted = !in_array($productUpdate->getUpdateStatus(), ['pending', 'new']);

            return $resultJson->setData([
                'success' => true,
                'message' => 'Field rejected successfully.',
                'is_completed' => $isCompleted,
                'status' => $productUpdate->getUpdateStatus()
            ]);

        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Execute batch reject for multiple fields
     *
     * @param string $batchRejectJson
     * @return \Magento\Framework\Controller\Result\Json
     */
    private function executeBatchReject($batchRejectJson)
    {
        $resultJson = $this->jsonFactory->create();

        try {
            $batchData = json_decode($batchRejectJson, true);
            if (!$batchData || !is_array($batchData)) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Invalid batch data format.'
                ]);
            }

            $processedRequests = [];
            $errors = [];

            // Group by request_id to process each request once
            $requestsById = [];
            foreach ($batchData as $item) {
                $requestId = $item['request_id'] ?? null;
                if ($requestId) {
                    if (!isset($requestsById[$requestId])) {
                        $requestsById[$requestId] = [];
                    }
                    $requestsById[$requestId][] = $item;
                }
            }

            // Process each request
            foreach ($requestsById as $requestId => $fields) {
                try {
                    // Load the request
                    $productUpdate = $this->productUpdateFactory->create()->load($requestId);

                    if (!$productUpdate->getId()) {
                        $errors[] = "Request {$requestId} not found.";
                        continue;
                    }

                    // Check if request is in valid status
                    if (!in_array($productUpdate->getUpdateStatus(), ['pending', 'new'])) {
                        $errors[] = "Request {$requestId} is not in a valid status for rejection.";
                        continue;
                    }

                    // Reject all fields for this request
                    foreach ($fields as $fieldData) {
                        $field = $fieldData['field'] ?? null;
                        if ($field) {
                            $productUpdate->rejectField($field);
                        }
                    }

                    $productUpdate->save();
                    $processedRequests[] = $requestId;

                } catch (\Exception $e) {
                    $errors[] = "Error processing request {$requestId}: " . $e->getMessage();
                }
            }

            if (empty($processedRequests)) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'No requests were processed successfully.',
                    'errors' => $errors
                ]);
            }

            $message = count($processedRequests) . ' request(s) rejected successfully.';
            if (!empty($errors)) {
                $message .= ' Some errors occurred: ' . implode(', ', $errors);
            }

            return $resultJson->setData([
                'success' => true,
                'message' => $message,
                'processed_requests' => $processedRequests,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => 'An error occurred during batch reject: ' . $e->getMessage()
            ]);
        }
    }
}
