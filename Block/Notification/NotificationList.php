<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Block\Notification;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Customer\Api\CustomerRepositoryInterface;

class NotificationList extends Template
{
    /**
     * @var ProductUpdateCollectionFactory
     */
    private $productUpdateCollectionFactory;

    /**
     * @var RoleHelper
     */
    private $roleHelper;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @param Context $context
     * @param ProductUpdateCollectionFactory $productUpdateCollectionFactory
     * @param RoleHelper $roleHelper
     * @param CustomerRepositoryInterface $customerRepository
     * @param array $data
     */
    public function __construct(
        Context $context,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        RoleHelper $roleHelper,
        CustomerRepositoryInterface $customerRepository,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->roleHelper = $roleHelper;
        $this->customerRepository = $customerRepository;
    }

    /**
     * Get all requests with pagination
     *
     * @param int $page
     * @param int $pageSize
     * @return \Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\Collection
     */
    public function getAllRequests($page = 1, $pageSize = 20)
    {
        $collection = $this->productUpdateCollectionFactory->create();
        $collection->addFieldToFilter('update_status', ['nin' => ['draft', 'canceled']]);

        if ($this->roleHelper->isSuperAdmin()) {
            $currentCustomerId = $this->roleHelper->getCurrentCustomerId();
            $collection->addFieldToFilter('requested_by', ['neq' => $currentCustomerId]);
        }

        $collection->clear()
            ->setPageSize($pageSize)
            ->setCurPage($page)
            ->setOrder('created_at', 'DESC')
            ->load();

        return $collection;
    }

    /**
     * Get customer name by ID
     *
     * @param int $customerId
     * @return string
     */
    public function getCustomerName($customerId): string
    {
        try {
            $customer = $this->customerRepository->getById($customerId);
            return $customer->getFirstname() . ' ' . $customer->getLastname();
        } catch (\Exception $e) {
            return 'Unknown User';
        }
    }

    /**
     * Get request changes information
     *
     * @param int $requestId
     * @return array
     */
    public function getRequestChanges($requestId): array
    {
        try {
            $collection = $this->productUpdateCollectionFactory->create();
            $item = $collection->addFieldToFilter('update_id', (string)$requestId)->getFirstItem();

            if ($item->getId()) {
                return $item->getChangesInformation();
            }
        } catch (\Exception $e) {
            // Log error if needed
        }

        return [];
    }

    /**
     * Get formatted request title
     *
     * @param array $request
     * @return string
     */
    public function getFormattedRequestTitle($request): string
    {
        $status = ucfirst($request['update_status']);
        $customerName = $request['customer_name'];
        $productName = $request['name'];

        if ($request['original_id']) {
            return sprintf(
                '%s - Request by %s - Status %s',
                $productName,
                $customerName,
                $status
            );
        } else {
            return sprintf(
                '%s - Request by %s - Status %s (New Product)',
                $productName,
                $customerName,
                $status
            );
        }
    }

    /**
     * Check if current user is super admin
     *
     * @return bool
     */
    public function isSuperAdmin(): bool
    {
        return $this->roleHelper->isSuperAdmin();
    }

    /**
     * Get current customer role
     *
     * @return string|null
     */
    public function getCurrentCustomerRole(): ?string
    {
        return $this->roleHelper->getCurrentCustomerRole();
    }

    /**
     * Format date for display
     *
     * @param string $date
     * @return string
     */
    public function formatDisplayDate(string $date): string
    {
        try {
            $dateTime = new \DateTime($date);
            return $dateTime->format('d.m.Y');
        } catch (\Exception $e) {
            return $date;
        }
    }

    public function getNotificationUrl()
    {
        return $this->getUrl('dashboard/notification/index', [
            'block_name' => 'notification.list'
        ]);
    }

    public function getNotificationUnreadUrl()
    {
        return $this->getUrl('dashboard/notification/index', [
            'block_name' => 'notification.unread'
        ]);
    }

    public function getNotificationsUnread($page = 1, $pageSize = 20) {
        $collection = $this->productUpdateCollectionFactory->create();
        $collection->addFieldToFilter('update_status', ['nin' => ['draft', 'canceled']]);

        // Super Admin should only see unread notifications from other users, not their own
        if ($this->roleHelper->isSuperAdmin()) {
            $currentCustomerId = $this->roleHelper->getCurrentCustomerId();
            $collection->addFieldToFilter('requested_by', ['neq' => $currentCustomerId]);
        }

        $collection->clear()->addFieldToFilter('is_viewed', 0)
            ->setPageSize($pageSize)
            ->setCurPage($page)
            ->setOrder('created_at', 'DESC');

        return $collection;
    }

    /**
     * Get total count of notifications
     */
    public function getTotalCount(): int
    {
        $collection = $this->productUpdateCollectionFactory->create();

        if ($this->roleHelper->isSuperAdmin()) {
            $currentCustomerId = $this->roleHelper->getCurrentCustomerId();
            $collection->addFieldToFilter('requested_by', ['neq' => $currentCustomerId]);
        }

        return $collection->getSize();
    }
}
