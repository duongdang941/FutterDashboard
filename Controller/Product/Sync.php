<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Product;

use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Customer\Model\Session;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Controller\AbstractDashboard;
use Magento\Framework\MessageQueue\PublisherInterface;
use Ecentura\FutterDashboard\Model\SyncProductRequestHandler;
use Psr\Log\LoggerInterface;

class Sync extends AbstractDashboard implements HttpPostActionInterface
{
    private RequestInterface $request;
    private JsonFactory $jsonFactory;
    private ProductCollectionFactory $productCollectionFactory;
    private LoggerInterface $logger;
    private PublisherInterface $publisher;

    protected $syncProductRequestHandler;

    /**
     * Sync constructor.
     */
    public function __construct(
        Context                  $context,
        RequestInterface         $request,
        JsonFactory              $jsonFactory,
        ProductCollectionFactory $productCollectionFactory,
        LoggerInterface          $logger,
        Session                  $customerSession,
        RedirectFactory          $resultRedirectFactory,
        PageFactory              $resultPageFactory,
        ManagerInterface         $messageManager,
        RoleHelper               $roleHelper,
        PublisherInterface       $publisher,
        SyncProductRequestHandler $syncProductRequestHandler
    ) {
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
        $this->productCollectionFactory = $productCollectionFactory;
        $this->logger = $logger;
        $this->publisher = $publisher;
        $this->syncProductRequestHandler = $syncProductRequestHandler;
    }

    /**
     * Execute action (AJAX).
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();

        try {
            // Check if user is Super Admin
            $accessResult = $this->checkSuperAdminAccessAndRedirect();
            if ($accessResult !== null) {
                return $accessResult;
            }

            $productIds = [];
            $selectAll = (bool)$this->request->getParam('select_all');
            if ($selectAll) {
                // Build collection from filters and exclude IDs
                $collection = $this->productCollectionFactory->create();
                $excludedCsv = (string)$this->request->getParam('excluded_ids', '');
                $excluded = array_filter(array_map('trim', explode(',', $excludedCsv)));
                if (!empty($excluded)) {
                    $collection->addFieldToFilter('entity_id', ['nin' => $excluded]);
                }
                $productIds = $collection->getAllIds();
            } else {
                $productIdsJson = $this->request->getParam('items');
                if (!$productIdsJson) {
                    throw new LocalizedException(__('No product IDs provided.'));
                }
                $productIds = json_decode($productIdsJson, true);
                if (!is_array($productIds)) {
                    throw new LocalizedException(__('Invalid product IDs format.'));
                }
            }

            if (empty($productIds)) {
                throw new LocalizedException(__('No products selected for sync.'));
            }

            // Send product IDs to queue for async processing
            $messageData = [
                'product_ids' => $productIds,
                'total_products' => count($productIds),
                'requested_at' => date('Y-m-d H:i:s')
            ];

//            $this->publisher->publish(
//                'futter.sync.products',
//                json_encode($messageData)
//            );

            $this->syncProductRequestHandler->process(json_encode($messageData));

            return $resultJson->setData([
                'success' => true,
                'message' => __(
                    'Futter product sync has been queued with %1 products for processing.',
                    count($productIds)
                )
            ]);

        } catch (LocalizedException $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Error in Sync: ' . $e->getMessage());
            return $resultJson->setData([
                'success' => false,
                'message' => __('An error occurred while queuing products for sync.')
            ]);
        }
    }
}
