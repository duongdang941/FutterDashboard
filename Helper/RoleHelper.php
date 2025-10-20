<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Ecentura\FutterDashboard\Model\Config\Source\FutterRole;

class RoleHelper extends AbstractHelper
{
    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var FutterRole
     */
    private $futterRole;

    /**
     * @param Context $context
     * @param CustomerSession $customerSession
     * @param CustomerRepositoryInterface $customerRepository
     * @param FutterRole $futterRole
     */
    public function __construct(
        Context                     $context,
        CustomerSession             $customerSession,
        CustomerRepositoryInterface $customerRepository,
        FutterRole                  $futterRole
    )
    {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->customerRepository = $customerRepository;
        $this->futterRole = $futterRole;
    }

    /**
     * Get current customer ID
     *
     * @return int|null
     */
    public function getCurrentCustomerId()
    {
        if (!$this->customerSession->isLoggedIn()) {
            return null;
        }

        return $this->customerSession->getCustomerId();
    }

    /**
     * Get current customer role
     *
     * @return string|null
     */
    public function getCurrentCustomerRole()
    {
        if (!$this->customerSession->isLoggedIn()) {
            return null;
        }

        try {
            $customerId = $this->customerSession->getCustomerId();
            $customer = $this->customerRepository->getById($customerId);
            $futterRoleAttribute = $customer->getCustomAttribute('futter_role');

            if ($futterRoleAttribute) {
                return $futterRoleAttribute->getValue();
            } else {
                return null;
            }
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Check if current customer has specific role
     *
     * @param string $role
     * @return bool
     */
    public function hasRole($role)
    {
        $currentRole = $this->getCurrentCustomerRole();
        return $currentRole === $role;
    }

    /**
     * Check if current customer is super admin
     *
     * @return bool
     */
    public function isSuperAdmin()
    {
        return $this->hasRole(FutterRole::ROLE_SUPER_ADMIN);
    }

    /**
     * Check if current customer is admin
     *
     * @return bool
     */
    public function isAdmin()
    {
        return $this->hasRole(FutterRole::ROLE_ADMIN);
    }

    /**
     * Check if current customer is logistic
     *
     * @return bool
     */
    public function isLogistic()
    {
        return $this->hasRole(FutterRole::ROLE_LOGISTIC);
    }

    /**
     * Check if current customer is supplier
     *
     * @return bool
     */
    public function isSupplier()
    {
        return $this->hasRole(FutterRole::ROLE_SUPPLIER);
    }

    /**
     * Check if current customer can approve (super admin only)
     *
     * @return bool
     */
    public function canApprove()
    {
        return $this->isSuperAdmin();
    }

    /**
     * Check if current customer can manage products without approval
     *
     * @return bool
     */
    public function canManageProductsWithoutApproval()
    {
        return $this->isSuperAdmin();
    }

    /**
     * Check if current customer can edit EAN (logistic only)
     *
     * @return bool
     */
    public function canEditEan()
    {
        return $this->isLogistic();
    }

    /**
     * Check if current customer can manage orders (supplier only)
     *
     * @return bool
     */
    public function canManageOrders()
    {
        return $this->isSupplier();
    }

    /**
     * Check if current customer needs approval for product changes
     *
     * @return bool
     */
    public function needsApprovalForProductChanges()
    {
        return !$this->isSuperAdmin() && !$this->isSupplier();
    }

    /**
     * Get customer role by customer ID
     *
     * @param int $customerId
     * @return string|null
     */
    public function getCustomerRoleById($customerId)
    {
        try {
            $customer = $this->customerRepository->getById($customerId);
            return $customer->getCustomAttribute('futter_role') ?
                $customer->getCustomAttribute('futter_role')->getValue() : null;
        } catch (\Exception $e) {
            $this->_logger->error('Error getting customer role by ID: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if customer has specific role by customer ID
     *
     * @param int $customerId
     * @param string $role
     * @return bool
     */
    public function customerHasRole($customerId, $role)
    {
        $customerRole = $this->getCustomerRoleById($customerId);
        return $customerRole === $role;
    }

    /**
     * Get all available roles
     *
     * @return array
     */
    public function getAllRoles()
    {
        return $this->futterRole->getAllRoles();
    }

    /**
     * Check if role is valid
     *
     * @param string $role
     * @return bool
     */
    public function isValidRole($role)
    {
        return in_array($role, $this->getAllRoles());
    }
}
