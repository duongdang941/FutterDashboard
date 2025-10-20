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
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Framework\App\Action\HttpPostActionInterface;

class MarkAllRead extends Action implements HttpPostActionInterface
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
     * @var ProductUpdateCollectionFactory
     */
    protected $productUpdateCollectionFactory;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * @param Context $context
     * @param JsonFactory $jsonFactory
     * @param RequestInterface $request
     * @param CustomerSession $customerSession
     * @param ProductUpdateCollectionFactory $productUpdateCollectionFactory
     * @param RoleHelper $roleHelper
     */
    public function __construct(
        Context                        $context,
        JsonFactory                    $jsonFactory,
        RequestInterface               $request,
        CustomerSession                $customerSession,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        RoleHelper                     $roleHelper
    )
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->request = $request;
        $this->customerSession = $customerSession;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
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

            $customerId = $this->customerSession->getCustomerId();
            $currentTime = date('Y-m-d H:i:s');

            // Get all unread notifications
            $collection = $this->productUpdateCollectionFactory->create();
            $collection->addFieldToFilter('update_status', ['nin' => ['draft', 'canceled']]);

            $collection->addFieldToFilter('is_viewed', 0);

            $updatedCount = 0;

            // Mark all unread notifications as viewed
            foreach ($collection as $productUpdate) {
                $productUpdate->setIsViewed(true);
                $productUpdate->setViewedAt($currentTime);
                $productUpdate->setViewedBy($customerId);
                $productUpdate->save();
                $updatedCount++;
            }

            return $resultJson->setData([
                'success' => true,
                'message' => "Successfully marked {$updatedCount} notifications as read.",
                'updated_count' => $updatedCount
            ]);

        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }
}
