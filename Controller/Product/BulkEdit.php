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
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;

class BulkEdit extends \Ecentura\FutterDashboard\Controller\AbstractDashboard
{

    /**
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var ProductCollectionFactory
     */
    protected $productCollectionFactory;

    /**
     * @var Registry
     */
    protected $_coreRegistry;

    /**
     * BulkEdit constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param RedirectFactory $resultRedirectFactory
     * @param PageFactory $resultPageFactory
     * @param ManagerInterface $messageManager
     * @param RoleHelper $roleHelper
     * @param ProductFactory $productFactory
     * @param ProductCollectionFactory $productCollectionFactory
     * @param Registry $coreRegistry
     */
    public function __construct(
        Context         $context,
        Session         $customerSession,
        RedirectFactory $resultRedirectFactory,
        PageFactory     $resultPageFactory,
        ManagerInterface $messageManager,
        RoleHelper      $roleHelper,
        ProductFactory  $productFactory,
        ProductCollectionFactory $productCollectionFactory,
        Registry        $coreRegistry,
    ) {
        parent::__construct(
            $context,
            $customerSession,
            $resultRedirectFactory,
            $resultPageFactory,
            $messageManager,
            $roleHelper
        );
        $this->productFactory = $productFactory;
        $this->productCollectionFactory = $productCollectionFactory;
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

        // Get product IDs from request
        $idsParam = $this->getRequest()->getParam('ids');
        if (!$idsParam) {
            $this->messageManager->addErrorMessage(__('Product IDs are required.'));
            return $this->resultRedirectFactory->create()->setPath('dashboard');
        }

        // Parse IDs
        $productIds = explode(',', $idsParam);
        $productIds = array_map('intval', array_filter($productIds));

        if (empty($productIds)) {
            $this->messageManager->addErrorMessage(__('Invalid product IDs.'));
            return $this->resultRedirectFactory->create()->setPath('dashboard');
        }

        // Load products collection
        $collection = $this->productCollectionFactory->create();
        $collection->addFieldToFilter('entity_id', ['in' => $productIds]);

        if ($collection->getSize() === 0) {
            $this->messageManager->addErrorMessage(__('No valid products found.'));
            return $this->resultRedirectFactory->create()->setPath('dashboard');
        }

        // Set products collection to registry for block access
        $this->_coreRegistry->register('bulk_edit_products', $collection);

        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->set(__('Bulk Edit Products'));

        return $resultPage;
    }
}