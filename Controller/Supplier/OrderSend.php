<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Controller\Supplier;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Escaper;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Psr\Log\LoggerInterface;
use Ecentura\FutterDashboard\Model\SupplierOrderFactory;
use Ecentura\FutterDashboard\Model\SupplierFactory;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier as SupplierResource;
use Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder as SupplierOrderResource;

class OrderSend extends Action
{
    private JsonFactory $resultJsonFactory;
    private CustomerSession $customerSession;
    private TransportBuilder $transportBuilder;
    private StoreManagerInterface $storeManager;
    private Escaper $escaper;
    private StateInterface $inlineTranslation;
    private LoggerInterface $logger;
    private SupplierOrderFactory $supplierOrderFactory;
    private SupplierFactory $supplierFactory;
    private ProductFactory $productFactory;
    private SupplierResource $supplierResource;
    private SupplierOrderResource $supplierOrderResource;

    public function __construct(
        Context               $context,
        JsonFactory           $resultJsonFactory,
        CustomerSession       $customerSession,
        TransportBuilder      $transportBuilder,
        StoreManagerInterface $storeManager,
        Escaper               $escaper,
        StateInterface        $inlineTranslation,
        LoggerInterface       $logger,
        SupplierOrderFactory  $supplierOrderFactory,
        SupplierFactory       $supplierFactory,
        ProductFactory        $productFactory,
        SupplierResource      $supplierResource,
        SupplierOrderResource $supplierOrderResource
    )
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->customerSession = $customerSession;
        $this->transportBuilder = $transportBuilder;
        $this->storeManager = $storeManager;
        $this->escaper = $escaper;
        $this->inlineTranslation = $inlineTranslation;
        $this->logger = $logger;
        $this->supplierOrderFactory = $supplierOrderFactory;
        $this->supplierFactory = $supplierFactory;
        $this->productFactory = $productFactory;
        $this->supplierResource = $supplierResource;
        $this->supplierOrderResource = $supplierOrderResource;
    }

    public function execute()
    {
        $result = $this->resultJsonFactory->create();

        try {
            $this->logger->info('OrderSend execute started');
            $customerId = (int)$this->customerSession->getCustomerId();
            if (!$customerId) {
                throw new LocalizedException(__('Unauthorized'));
            }
            $this->logger->info('Customer ID: ' . $customerId);

            $params = $this->getRequest()->getPostValue();
            $toEmail = trim((string)($params['supplier_email'] ?? ''));
            $content = (string)($params['email_content'] ?? '');
            $rowsJson = (string)($params['rows'] ?? '');
            $rows = json_decode($rowsJson, true) ?: [];

            if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                throw new LocalizedException(__('Invalid supplier email'));
            }
            if ($content === '') {
                throw new LocalizedException(__('Email content is empty'));
            }

            $storeId = (int)$this->storeManager->getStore()->getId();

            // Start sending email
            $this->inlineTranslation->suspend();

            $this->_saveOrderToDatabase($customerId, $toEmail, $rows);

            $transport = $this->transportBuilder
                ->setTemplateIdentifier('order_email_to_supplier') // ID trong email_templates
                ->setTemplateOptions([
                    'area' => Area::AREA_FRONTEND,
                    'store' => $storeId
                ])
                ->setTemplateVars([
                    'content' => $content
                ])
                ->setFromByScope('general', $storeId) // Get sender from Store Config
                ->addTo($toEmail)
                ->getTransport();

            $transport->sendMessage();

            $this->inlineTranslation->resume();

            // Save order to database
//            $this->_saveOrderToDatabase($customerId, $toEmail, $rows);

            return $result->setData([
                'success' => true,
                'sent_to' => $toEmail
            ]);
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage(), ['exception' => $e]);
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    private function _saveOrderToDatabase(int $customerId, string $supplierEmail, array $rows): void
    {
        try {
            if (empty($rows)) {
                $this->logger->warning('No order rows provided');
                return;
            }

            // Find supplier by email
            $supplier = $this->supplierFactory->create();
            $this->supplierResource->load($supplier, $supplierEmail, 'email');
            if (!$supplier->getId()) {
                $this->logger->error('Supplier not found for email: ' . $supplierEmail);
                return;
            }

            $supplierId = (int)$supplier->getId();
            $currentDate = date('Y-m-d');

            // Save each row
            foreach ($rows as $row) {
                $sku = $row['sku'] ?? '';
                $originalId = null;

                // Find original product by SKU
                if (!empty($sku)) {
                    $product = $this->productFactory->create()->getCollection()
                        ->addFieldToFilter('sku', $sku)
                        ->getFirstItem();

                    if ($product->getId()) {
                        $originalId = $product->getId();
                    }
                }

                $order = $this->supplierOrderFactory->create();
                $order->setData([
                    'original_id' => $originalId,
                    'request_by' => $customerId,
                    'supplier_id' => $supplierId,
                    'sku' => $sku,
                    'qty' => (int)($row['qty'] ?? 1),
                    'wish_date' => $row['wish_date'] ?? null,
                    'status' => 'pending',
                    'date' => $currentDate
                ]);
                $this->supplierOrderResource->save($order);
            }

            $this->logger->info('Saved ' . count($rows) . ' order rows for supplier ' . $supplierEmail);
        } catch (\Throwable $e) {
            $this->logger->error('Failed to save order to database: ' . $e->getMessage(), ['exception' => $e]);
        }
    }
}
