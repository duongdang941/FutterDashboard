<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Supplier;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\View\LayoutFactory;
use Psr\Log\LoggerInterface;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Customer\Api\CustomerRepositoryInterface;

class Template extends Action
{
    private JsonFactory $jsonFactory;
    private PageFactory $resultPageFactory;
    private LayoutFactory $layoutFactory;
    private LoggerInterface $logger;
    private ProductUpdateCollectionFactory $productUpdateCollectionFactory;
    private ProductCollectionFactory $productCollectionFactory;
    private RoleHelper $roleHelper;
    private CustomerRepositoryInterface $customerRepository;

    public function __construct(
        Context                        $context,
        JsonFactory                    $jsonFactory,
        PageFactory                    $resultPageFactory,
        LayoutFactory                  $layoutFactory,
        LoggerInterface                $logger,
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
        $this->logger = $logger;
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
            $blockName = $this->getRequest()->getParam('block_name', '');
            $query = $this->getRequest()->getParam('query', 'all');
            $page = $this->getRequest()->getParam('p', 1); // Changed from 'page' to 'p' to match JavaScript
            $pageSize = $this->getRequest()->getParam('pageSize', 20);

            $this->logger->info('Template controller called with block_name: ' . $blockName);
            $this->logger->info('All request params: ' . json_encode($this->getRequest()->getParams()));

            $resultPage = $this->resultPageFactory->create();
            // Support multiple supplier blocks (manage.supplier, supplier.orders, supplier.history) to render under supplier layout
            if (strpos($blockName, 'manage.supplier') !== false || strpos($blockName, 'supplier.orders') !== false || strpos($blockName, 'supplier.history') !== false) {
                $resultPage->addHandle('dashboard_supplier_template');
                $this->logger->info('Added handle dashboard_supplier_template for block: ' . $blockName);
            } else {
                $resultPage->addHandle('dashboard_notification_index');
                $this->logger->info('Added handle dashboard_notification_index for block: ' . $blockName);
            }
            $block = $resultPage->getLayout()->getBlock($blockName);
            $this->logger->info('Block found: ' . ($block ? 'YES' : 'NO') . ' for ' . $blockName);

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
