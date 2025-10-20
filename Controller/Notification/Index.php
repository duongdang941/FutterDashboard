<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Notification;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\View\LayoutFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Customer\Api\CustomerRepositoryInterface;

class Index extends Action
{
    private JsonFactory $jsonFactory;
    private PageFactory $resultPageFactory;
    private LayoutFactory $layoutFactory;
    private ProductUpdateCollectionFactory $productUpdateCollectionFactory;
    private ProductCollectionFactory $productCollectionFactory;
    private RoleHelper $roleHelper;
    private CustomerRepositoryInterface $customerRepository;

    public function __construct(
        Context                        $context,
        JsonFactory                    $jsonFactory,
        PageFactory                    $resultPageFactory,
        LayoutFactory                  $layoutFactory,
        ProductUpdateCollectionFactory $productUpdateCollectionFactory,
        ProductCollectionFactory       $productCollectionFactory,
        RoleHelper                     $roleHelper,
        CustomerRepositoryInterface    $customerRepository
    )
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->resultPageFactory = $resultPageFactory;
        $this->layoutFactory = $layoutFactory;
        $this->productUpdateCollectionFactory = $productUpdateCollectionFactory;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->roleHelper = $roleHelper;
        $this->customerRepository = $customerRepository;
    }

    public function execute(): Json
    {
        $result = $this->jsonFactory->create();

        try {
            $requestId = (int)$this->getRequest()->getParam('request_id');
            $blockName = $this->getRequest()->getParam('block_name', 'notification.detail');
            $query = $this->getRequest()->getParam('query', 'all');
            $page = $this->getRequest()->getParam('page', 1);
            $pageSize = $this->getRequest()->getParam('pageSize', 20);

            // Only require request_id for detail blocks
            if (!$requestId && $blockName === 'notification.detail') {
                return $result->setData([
                    'success' => false,
                    'message' => 'Request not found'
                ]);
            }

            $resultPage = $this->resultPageFactory->create();
            $resultPage->addHandle('dashboard_notification_index');
            $block = $resultPage->getLayout()->getBlock($blockName);

            if ($block) {
                $block->setData('request_id', $requestId);
                $block->setData('query', $query);
                $block->setData('page', $page);
                $block->setData('pageSize', $pageSize);
            }

            return $result->setData([
                'success' => true,
                'content' => $block ? $block->toHtml() : '',
                'debug' => $block ? 'Block ' . $blockName . ' created successfully' : 'Block ' . $blockName . ' not found'
            ]);

        } catch (\Exception $e) {
            return $result->setData([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }
}
