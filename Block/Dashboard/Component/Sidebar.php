<?php

namespace Ecentura\FutterDashboard\Block\Dashboard\Component;

use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Template;

class Sidebar extends Template
{
    protected $request;

    protected $roleHelper;

    public function __construct(
        Template\Context $context,
        RequestInterface $request,
        RoleHelper       $roleHelper,
        array            $data = []
    )
    {
        parent::__construct($context, $data);
        $this->request = $request;
        $this->roleHelper = $roleHelper;
    }

    public function isActive(string $route): bool
    {
        $path = trim($this->request->getPathInfo(), '/');

        // Check exact match first
        if ($path === trim($route, '/')) {
            return true;
        }

        // For dashboard/product routes, check if path starts with dashboard/product
        if ($route === 'dashboard/product') {
            return strpos($path, 'dashboard/product') === 0;
        }

        return false;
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
     * Check if current user is admin
     *
     * @return bool
     */
    public function isAdmin()
    {
        return $this->roleHelper->isAdmin();
    }

    /**
     * Check if current user is logistic
     *
     * @return bool
     */
    public function isLogistic()
    {
        return $this->roleHelper->isLogistic();
    }

    /**
     * Check if current user is supplier
     *
     * @return bool
     */
    public function isSupplier()
    {
        return $this->roleHelper->isSupplier();
    }

}

