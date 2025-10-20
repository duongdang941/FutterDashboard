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

class MarkViewed extends Action implements HttpPostActionInterface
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

            // Get request_id from param (Ajax sends as form-data)
            $requestId = (int)$this->getRequest()->getParam('request_id');

            if (!$requestId) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request ID is required.'
                ]);
            }

            // Load and update the request
            $productUpdate = $this->productUpdateFactory->create()->load($requestId);

            if (!$productUpdate->getId()) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request not found.'
                ]);
            }

            // Mark as viewed
            $customerId = $this->customerSession->getCustomerId();
            $currentTime = date('Y-m-d H:i:s');
            $productUpdate->setIsViewed(true);
            $productUpdate->setViewedAt($currentTime);
            $productUpdate->setViewedBy($customerId);
            $productUpdate->save();
            $productUpdate->save();

            return $resultJson->setData([
                'success' => true,
                'message' => 'Request marked as viewed successfully.'
            ]);

        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }
}
