<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Product;

use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Model\Config\Source\FutterRole;
use Psr\Log\LoggerInterface;

class CancelAll extends \Ecentura\FutterDashboard\Controller\AbstractDashboard implements HttpPostActionInterface
{
    private RequestInterface $request;
    private JsonFactory $jsonFactory;
    private ProductUpdateCollectionFactory $productUpdateCollectionFactory;
    private LoggerInterface $logger;

    /**
     * CancelAll constructor.
     */
    public function __construct(
        Context                        $context,
        Session                        $customerSession,
        RedirectFactory                $resultRedirectFactory,
        PageFactory                    $resultPageFactory,
        ManagerInterface               $messageManager,
        RoleHelper                     $roleHelper,
        RequestInterface               $request,
        JsonFactory                    $jsonFactory,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        LoggerInterface                $logger,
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
        $this->request = $request;
        $this->jsonFactory = $jsonFactory;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->logger = $logger;
    }

    /**
     * Execute action (AJAX).
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $redirectResult = $this->checkProductAccessAndRedirect();
        if ($redirectResult !== null) {
            return $redirectResult;
        }

        $resultJson = $this->jsonFactory->create();

        try {
            $userId = $this->customerSession->getCustomerId();
            if (!$userId || $userId <= 0) {
                throw new LocalizedException(__('Please login to continue.'));
            }

            $productIds = $this->request->getParam('product_ids', []);
            if (!is_array($productIds)) {
                $productIds = [];
            }

            $canceledCount = 0;

            if (!empty($productIds)) {
                // Cancel only updates for selected products
                $draftUpdates = $this->productUpdateCollectionFactory->create()
                    ->addFieldToFilter('update_status', 'draft')
                    ->addFieldToFilter('requested_by', $userId)
                    ->addFieldToFilter('original_id', ['in' => $productIds]);

                foreach ($draftUpdates as $update) {
                    $update->setUpdateStatus('canceled');
                    $update->save();
                    $canceledCount++;
                }
            } else {
                // If no products selected, cancel all drafts (backward compatibility)
                $draftUpdates = $this->productUpdateCollectionFactory->create()
                    ->addFieldToFilter('update_status', 'draft')
                    ->addFieldToFilter('requested_by', $userId);

                foreach ($draftUpdates as $update) {
                    $update->setUpdateStatus('canceled');
                    $update->save();
                    $canceledCount++;
                }
            }

            return $resultJson->setData([
                'success' => true,
                'message' => __('Canceled %1 draft product updates successfully.', $canceledCount),
                'canceled_count' => $canceledCount
            ]);

        } catch (LocalizedException $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while deleting draft updates.')
            ]);
        }
    }

}

