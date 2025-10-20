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
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Framework\App\Action\HttpPostActionInterface;

class RejectAll extends Action implements HttpPostActionInterface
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
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param RequestInterface $request
     * @param CustomerSession $customerSession
     * @param ProductUpdateFactory $productUpdateFactory
     * @param RoleHelper $roleHelper
     */
    public function __construct(
        Context              $context,
        JsonFactory          $jsonFactory,
        RequestInterface     $request,
        CustomerSession      $customerSession,
        ProductUpdateFactory $productUpdateFactory,
        RoleHelper           $roleHelper
    )
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->request = $request;
        $this->customerSession = $customerSession;
        $this->productUpdateFactory = $productUpdateFactory;
        $this->roleHelper = $roleHelper;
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

            // Get parameters from request (Ajax sends as form-data)
            $requestId = (int)$this->getRequest()->getParam('request_id');
            $comment = (string)$this->getRequest()->getParam('comment', '');

            if (!$requestId) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request ID is required.'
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
            if (!in_array($productUpdate->getUpdateStatus(), ['new', 'pending'])) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request is not in a valid status for rejection.'
                ]);
            }

            $customerId = $this->customerSession->getCustomerId();

            // Get all edited fields
            $editedFields = $productUpdate->getEditedFields();
            $approvedFields = $productUpdate->getApprovedFields();

            // Reject remaining fields (edited_fields - approved_fields)
            $fieldsToReject = array_diff($editedFields, $approvedFields);

            foreach ($fieldsToReject as $field) {
                $productUpdate->rejectField($field);
            }

            // Set admin comment if provided
            if ($comment) {
                $productUpdate->setAdminComment($comment);
            }

            $productUpdate->save();

            // Check if request is completed
            $isCompleted = !in_array($productUpdate->getUpdateStatus(), ['pending', 'new']);

            return $resultJson->setData([
                'success' => true,
                'message' => 'Request rejected successfully.',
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
}
