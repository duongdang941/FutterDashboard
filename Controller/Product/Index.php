<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Product;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class Index extends \Ecentura\FutterDashboard\Controller\AbstractDashboard
{
    /**
     * Index constructor.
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
        parent::__construct(
            $context,
            $customerSession,
            $resultRedirectFactory,
            $resultPageFactory,
            $messageManager,
            $roleHelper
        );
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Redirect|\Magento\Framework\View\Result\Page
     */
    public function execute()
    {
        // Check product access and redirect if denied
        $redirectResult = $this->checkProductAccessAndRedirect();
        if ($redirectResult !== null) {
            return $redirectResult;
        }

        $resultPage = $this->resultPageFactory->create();

        return $resultPage;
    }
}
