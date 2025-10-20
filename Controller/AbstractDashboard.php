<?php

namespace Ecentura\FutterDashboard\Controller;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Model\Config\Source\FutterRole;

/**
 * Abstract controller for Fish Food Dashboard
 * All dashboard controllers should extend this class to inherit access control.
 */
abstract class AbstractDashboard extends Action
{
    /**
     * @var Session
     */
    protected $customerSession;

    /**
     * @var RedirectFactory
     */
    protected $resultRedirectFactory;

    /**
     * @var PageFactory
     */
    protected $resultPageFactory;

    /**
     * @var ManagerInterface
     */
    protected $messageManager;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * AbstractDashboard constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param RedirectFactory $resultRedirectFactory
     * @param PageFactory $resultPageFactory
     * @param ManagerInterface $messageManager
     * @param RoleHelper $roleHelper
     */
    public function __construct(
        Context          $context,
        Session          $customerSession,
        RedirectFactory  $resultRedirectFactory,
        PageFactory      $resultPageFactory,
        ManagerInterface $messageManager,
        RoleHelper       $roleHelper
    )
    {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->resultPageFactory = $resultPageFactory;
        $this->messageManager = $messageManager;
        $this->roleHelper = $roleHelper;
    }

    /**
     * Check if customer can access Fish Food Dashboard
     *
     * @return bool
     */
    protected function checkAccess(): bool
    {
        if (!$this->customerSession->isLoggedIn() ||
            !$this->customerSession->getCustomer()->getData('active_fish_food_dashboard')) {
            return false;
        }
        return true;
    }

    /**
     * Check if customer can access Product management
     * Only super_admin, admin, logistic can access
     *
     * @return bool
     */
    protected function checkProductAccess(): bool
    {
        // Check if user is logged in
        if (!$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('You need to log in to access this page.'));
            return false;
        }

        // Check if user has product access role
        $currentRole = $this->roleHelper->getCurrentCustomerRole();
        $allowedRoles = [
            FutterRole::ROLE_SUPER_ADMIN,
            FutterRole::ROLE_ADMIN,
            FutterRole::ROLE_LOGISTIC
        ];

        if (!in_array($currentRole, $allowedRoles)) {
            $this->messageManager->addErrorMessage(__('You do not have permission to access this page.'));
            return false;
        }

        return true;
    }

    /**
     * Check product access and redirect if denied
     *
     * @return \Magento\Framework\Controller\Result\Redirect|\Magento\Framework\View\Result\Page|null
     */
    protected function checkProductAccessAndRedirect()
    {
        // Check if user is logged in
        if (!$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('You need to log in to access this page.'));
            return $this->redirectToLogin();
        }

        // Check if user has product access role
        $currentRole = $this->roleHelper->getCurrentCustomerRole();

        $allowedRoles = [
            FutterRole::ROLE_SUPER_ADMIN,
            FutterRole::ROLE_ADMIN,
            FutterRole::ROLE_LOGISTIC
        ];

        if (!in_array($currentRole, $allowedRoles)) {
            $this->messageManager->addErrorMessage(__('You do not have permission to access this page.'));
            return $this->denyAccess();
        }

        return null; // Access granted
    }

    /**
     * Redirect to home page if access is denied
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    protected function denyAccess()
    {
        return $this->resultRedirectFactory->create()->setPath('/');
    }

    /**
     * Check create access and redirect if denied
     * Only super_admin and admin can access
     *
     * @return \Magento\Framework\Controller\Result\Redirect|\Magento\Framework\View\Result\Page|null
     */
    protected function checkCreateAccessAndRedirect()
    {
        // Check if user is logged in
        if (!$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('You need to log in to access this page.'));
            return $this->redirectToLogin();
        }

        // Check if user has create access role (only super_admin and admin)
        $currentRole = $this->roleHelper->getCurrentCustomerRole();

        $allowedRoles = [
            FutterRole::ROLE_SUPER_ADMIN,
            FutterRole::ROLE_ADMIN
        ];

        if (!in_array($currentRole, $allowedRoles)) {
            $this->messageManager->addErrorMessage(__('You do not have permission to access this page.'));
            return $this->denyAccess();
        }

        return null;
    }

    /**
     * Check super admin access and redirect if denied
     * Only super_admin can access
     *
     * @return \Magento\Framework\Controller\Result\Redirect|\Magento\Framework\View\Result\Page|null
     */
    protected function checkSuperAdminAccessAndRedirect()
    {
        // Check if user is logged in
        if (!$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('You need to log in to access this page.'));
            return $this->redirectToLogin();
        }

        // Check if user has super admin role
        $currentRole = $this->roleHelper->getCurrentCustomerRole();

        if ($currentRole !== FutterRole::ROLE_SUPER_ADMIN) {
            $this->messageManager->addErrorMessage(__('You do not have permission to access this page.'));
            return $this->denyAccess();
        }

        return null; // Access granted
    }

    /**
     * Check supplier access and redirect if denied
     * Only supplier can access
     *
     * @return \Magento\Framework\Controller\Result\Redirect|\Magento\Framework\View\Result\Page|null
     */
    protected function checkSupplierAccessAndRedirect()
    {
        // Check if user is logged in
        if (!$this->customerSession->isLoggedIn()) {
            $this->messageManager->addErrorMessage(__('You need to log in to access this page.'));
            return $this->redirectToLogin();
        }

        // Check if user has supplier role
        $currentRole = $this->roleHelper->getCurrentCustomerRole();

        if ($currentRole !== FutterRole::ROLE_SUPPLIER) {
            $this->messageManager->addErrorMessage(__('You do not have permission to access this page.'));
            return $this->denyAccess();
        }

        return null; // Access granted
    }

    /**
     * Redirect to customer login page
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    protected function redirectToLogin()
    {
        return $this->resultRedirectFactory->create()->setPath('customer/account/login');
    }
}
