<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Product;

use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Customer\Model\Session as CustomerSession;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Psr\Log\LoggerInterface;

class SubmitRequest extends Action implements HttpPostActionInterface
{
    private RequestInterface $request;
    private JsonFactory $jsonFactory;
    private ProductUpdateCollectionFactory $productUpdateCollectionFactory;
    private CustomerSession $customerSession;
    private RoleHelper $roleHelper;
    private LoggerInterface $logger;

    public function __construct(
        Context                        $context,
        RequestInterface               $request,
        JsonFactory                    $jsonFactory,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        CustomerSession                $customerSession,
        RoleHelper                     $roleHelper,
        LoggerInterface                $logger
    )
    {
        parent::__construct($context);
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->customerSession = $customerSession;
        $this->roleHelper = $roleHelper;
        $this->logger = $logger;
    }

    public function execute()
    {
        $resultJson = $this->jsonFactory->create();

        try {
            $productIds = $this->request->getParam('product_ids');

            if (!$productIds || !is_array($productIds)) {
                throw new LocalizedException(__('No product IDs provided.'));
            }

            $userId = $this->getCurrentUserId();
            $userRole = $this->roleHelper->getCurrentCustomerRole();

            // Check role permissions using switch case
            switch ($userRole) {
                case 'super_admin':
                    throw new LocalizedException(__('Super Admin cannot submit requests through this endpoint.'));
                    break;
                case 'admin':
                    // Admin can submit requests
                    $result = $this->processSubmitRequest($productIds, $userId);
                    $successfulItems = $result['successful'];
                    $failedItems = $result['failed'];
                    break;
                case 'logistic':
                    // Logistic can submit requests
                    $result = $this->processSubmitRequest($productIds, $userId);
                    $successfulItems = $result['successful'];
                    $failedItems = $result['failed'];
                    break;
                case 'supplier':
                    throw new LocalizedException(__('Supplier role cannot submit product update requests.'));
                    break;
                default:
                    throw new LocalizedException(__('Invalid user role or insufficient permissions.'));
                    break;
            }

            $message = '';
            if (count($successfulItems) > 0 && count($failedItems) === 0) {
                $message = __('Request submitted successfully! %1 products have been sent.', [count($successfulItems)]);
            } elseif (count($successfulItems) > 0 && count($failedItems) > 0) {
                $message = __('Request submitted partially successfully! %1 products successful, %2 products failed.', [count($successfulItems), count($failedItems)]);
            } else {
                $message = __('No products were sent successfully.');
            }

            return $resultJson->setData([
                'success' => count($successfulItems) > 0,
                'message' => $message,
                'successful_items' => $successfulItems,
                'failed_items' => $failedItems,
                'total_submitted' => count($successfulItems),
                'total_failed' => count($failedItems)
            ]);

        } catch (LocalizedException $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while sending the request.')
            ]);
        }
    }

    private function getCurrentUserId(): int
    {
        return (int)$this->customerSession->getCustomerId();
    }

    /**
     * Process submit request for admin and logistic roles
     *
     * @param array $productIds
     * @param int $userId
     * @return array
     */
    private function processSubmitRequest(array $productIds, int $userId): array
    {
        $successfulItems = [];
        $failedItems = [];

        foreach ($productIds as $productId) {
            try {
                // Find draft records for this product and user
                $draftRecords = $this->productUpdateCollectionFactory->create()
                    ->addFieldToFilter('original_id', (string)$productId)
                    ->addFieldToFilter('requested_by', (string)$userId)
                    ->addFieldToFilter('update_status', 'draft');

                if ($draftRecords->getSize() > 0) {
                    // Update draft records to pending status for admin and logistic
                    foreach ($draftRecords as $draftRecord) {
                        $draftRecord->setData('update_status', 'pending');
                        $draftRecord->setData('updated_at', date('Y-m-d H:i:s'));
                        $draftRecord->save();
                    }

                    $successfulItems[] = $productId;
                } else {
                    $failedItems[] = [
                        'product_id' => $productId,
                        'error' => 'No draft records found for this product'
                    ];
                }

            } catch (\Exception $e) {
                $failedItems[] = [
                    'product_id' => $productId,
                    'error' => $e->getMessage()
                ];
            }
        }

        return [
            'successful' => $successfulItems,
            'failed' => $failedItems
        ];
    }

}
