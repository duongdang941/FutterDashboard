<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Block\Dashboard\Component;

use Magento\Framework\View\Element\Template;
use Magento\Framework\App\RequestInterface;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class Header extends Template
{
    protected $request;
    protected $productUpdateCollectionFactory;
    protected $roleHelper;

    public function __construct(
        Template\Context               $context,
        RequestInterface               $request,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        RoleHelper                     $roleHelper,
        array                          $data = []
    )
    {
        parent::__construct($context, $data);
        $this->request = $request;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->roleHelper = $roleHelper;
    }

    public function getNotificationUrl()
    {
        return $this->getUrl('dashboard/notification/index');
    }

    /**
     * Check if current user is super admin
     *
     * @return bool
     */
    public function isSuperAdmin()
    {
        return $this->roleHelper->isSuperAdmin();
    }

    /**
     * Get count of unread notifications
     *
     * @return int
     */
    public function getUnreadNotificationsCount(): int
    {
        try {
            $collection = $this->productUpdateCollectionFactory->create();
            $collection->addFieldToFilter('update_status', ['neq' => 'draft']);
            $collection->addFieldToFilter('is_viewed', 0);

            // Super Admin should only count unread notifications from other users, not their own
            if ($this->roleHelper->isSuperAdmin()) {
                $currentCustomerId = $this->roleHelper->getCurrentCustomerId();
                if ($currentCustomerId) {
                    $collection->addFieldToFilter('requested_by', ['neq' => $currentCustomerId]);
                }
            }

            return $collection->getSize();
        } catch (\Exception $e) {
            return 0;
        }
    }
}

