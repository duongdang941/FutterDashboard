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

class BulkSave extends \Ecentura\FutterDashboard\Controller\AbstractDashboard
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
     * BulkSave constructor.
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
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        // Check access permissions
        $redirectResult = $this->checkCreateAccessAndRedirect();
        if ($redirectResult !== null) {
            return $redirectResult;
        }

        $productIds = $this->getRequest()->getParam('product_ids', []);
        if (!is_array($productIds)) {
            $productIds = explode(',', $productIds);
        }
        $productIds = array_map('intval', array_filter($productIds));

        if (empty($productIds)) {
            $this->messageManager->addErrorMessage(__('No products selected for update.'));
            return $this->resultRedirectFactory->create()->setPath('dashboard');
        }

        $successCount = 0;
        $errorCount = 0;

        foreach ($productIds as $productId) {
            try {
                $product = $this->productFactory->create()->load($productId);
                if (!$product->getId()) {
                    $errorCount++;
                    continue;
                }

                // Update fields if provided
                $fieldsToUpdate = [
                    'ean', 'status', 'price', 'sale_price', 'sale_from', 'sale_to',
                    'outlet_price', 'outlet_from', 'outlet_to', 'cost',
                    'logistic_cost', 'weight', 'qty'
                ];

                foreach ($fieldsToUpdate as $field) {
                    $value = $this->getRequest()->getParam($field);
                    if ($value !== null && $value !== '') {
                        // Handle date fields
                        if (in_array($field, ['sale_from', 'sale_to', 'outlet_from', 'outlet_to'])) {
                            $value = $value ? date('Y-m-d H:i:s', strtotime($value)) : null;
                        }

                        $product->setData($field, $value);
                    }
                }

                $product->save();
                $successCount++;

            } catch (\Exception $e) {
                $errorCount++;
                $this->messageManager->addErrorMessage(__('Error updating product %1: %2', $productId, $e->getMessage()));
            }
        }

        if ($successCount > 0) {
            $this->messageManager->addSuccessMessage(__('Successfully updated %1 product(s).', $successCount));
        }

        if ($errorCount > 0) {
            $this->messageManager->addErrorMessage(__('Failed to update %1 product(s).', $errorCount));
        }

        return $this->resultRedirectFactory->create()->setPath('dashboard');
    }
}