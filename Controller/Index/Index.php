<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Index;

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
        // Check if user has admin or super_admin access - dashboard requires admin privileges
        $redirectResult = $this->checkCreateAccessAndRedirect();
        if ($redirectResult !== null) {
            return $redirectResult;
        }

        $resultPage = $this->resultPageFactory->create();
        return $resultPage;
    }
}
