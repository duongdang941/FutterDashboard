<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Supplier;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class Index extends \Ecentura\FutterDashboard\Controller\AbstractDashboard
{
    public function __construct(
        Context          $context,
        Session          $customerSession,
        RedirectFactory  $resultRedirectFactory,
        PageFactory      $resultPageFactory,
        ManagerInterface $messageManager,
        RoleHelper       $roleHelper
    )
    {
        parent::__construct(
            $context,
            $customerSession,
            $resultRedirectFactory,
            $resultPageFactory,
            $messageManager,
            $roleHelper
        );
    }

    public function execute()
    {
        // Check if user has supplier access
        $redirectResult = $this->checkSupplierAccessAndRedirect();
        if ($redirectResult !== null) {
            return $redirectResult;
        }

        $resultPage = $this->resultPageFactory->create();
        return $resultPage;
    }
}
