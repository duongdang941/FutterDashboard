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
use Magento\Framework\Registry;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Model\ProductFactory;

class Edit extends \Ecentura\FutterDashboard\Controller\AbstractDashboard
{

    /**
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var Registry
     */
    protected $_coreRegistry;

    /**
     * Edit constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param RedirectFactory $resultRedirectFactory
     * @param PageFactory $resultPageFactory
     * @param ManagerInterface $messageManager
     * @param RoleHelper $roleHelper
     * @param ProductFactory $productFactory
     * @param Registry $coreRegistry
     */
    public function __construct(
        Context          $context,
        Session          $customerSession,
        RedirectFactory  $resultRedirectFactory,
        PageFactory      $resultPageFactory,
        ManagerInterface $messageManager,
        RoleHelper       $roleHelper,
        ProductFactory   $productFactory,
        Registry         $coreRegistry,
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
        $this->productFactory = $productFactory;
        $this->_coreRegistry = $coreRegistry;
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Redirect|\Magento\Framework\View\Result\Page
     */
    public function execute()
    {
        // Check access permissions
        $redirectResult = $this->checkCreateAccessAndRedirect();
        if ($redirectResult !== null) {
            return $redirectResult;
        }

        // Get product ID from request
        $productId = $this->getRequest()->getParam('id');

        if (!$productId) {
            $this->messageManager->addErrorMessage(__('Product ID is required.'));
            return $this->resultRedirectFactory->create()->setPath('dashboard');
        }

        // Check if product exists in main table
        $product = $this->productFactory->create()->load($productId);

        if (!$product->getId()) {
            $this->messageManager->addErrorMessage(__('Product does not exist.'));
            return $this->resultRedirectFactory->create()->setPath('dashboard');
        }

        // Set product data to registry for block access
        $this->_coreRegistry->register('current_product', $product);

        $resultPage = $this->resultPageFactory->create();

        return $resultPage;
    }
}
