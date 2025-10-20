<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Test\Unit\Controller\Order;

use Ecentura\FutterDashboard\Controller\Order\UpdateStatus;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\TestCase;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json as JsonResult;
use Ecentura\FutterDashboard\Model\SupplierOrderFactory;
use Ecentura\FutterDashboard\Model\SupplierOrder;
use Ecentura\FutterDashboard\Model\ProductFactory as EcProductFactory;
use Ecentura\FutterDashboard\Model\Product as EcProduct;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\View\Result\PageFactory;
use Psr\Log\LoggerInterface;

class UpdateStatusTest extends TestCase
{
    /**
     * @var UpdateStatus
     */
    private $updateStatusController;

    /**
     * @var ObjectManager
     */
    private $objectManager;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $requestMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $resultJsonFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $supplierOrderFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $ecProductFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $productRepositoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $stockRegistryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $loggerMock;

    protected function setUp(): void
    {
        $this->objectManager = new ObjectManager($this);

        $this->requestMock = $this->getMockBuilder(RequestInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $this->resultJsonFactoryMock = $this->getMockBuilder(JsonFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->supplierOrderFactoryMock = $this->getMockBuilder(SupplierOrderFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->ecProductFactoryMock = $this->getMockBuilder(EcProductFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->productRepositoryMock = $this->getMockBuilder(ProductRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $this->stockRegistryMock = $this->getMockBuilder(StockRegistryInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $contextMock = $this->getMockBuilder(Context::class)
            ->disableOriginalConstructor()
            ->getMock();

        $customerSessionMock = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $resultRedirectFactoryMock = $this->getMockBuilder(RedirectFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $resultPageFactoryMock = $this->getMockBuilder(PageFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $messageManagerMock = $this->getMockBuilder(ManagerInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $roleHelperMock = $this->getMockBuilder(RoleHelper::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->loggerMock = $this->getMockBuilder(LoggerInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $this->updateStatusController = $this->objectManager->getObject(
            UpdateStatus::class,
            [
                'context' => $contextMock,
                'customerSession' => $customerSessionMock,
                'resultRedirectFactory' => $resultRedirectFactoryMock,
                'resultPageFactory' => $resultPageFactoryMock,
                'messageManager' => $messageManagerMock,
                'roleHelper' => $roleHelperMock,
                'resultJsonFactory' => $this->resultJsonFactoryMock,
                'supplierOrderFactory' => $this->supplierOrderFactoryMock,
                'ecProductFactory' => $this->ecProductFactoryMock,
                'productRepository' => $this->productRepositoryMock,
                'stockRegistry' => $this->stockRegistryMock,
                '_logger' => $this->loggerMock
            ]
        );
    }

    /**
     * Test successful order status update
     */
    public function testExecuteSuccessfulUpdate()
    {
        $orderId = 123;
        $status = 1;
        $qty = 5;

        // Mocking request parameters
        $this->requestMock->expects($this->exactly(2))
            ->method('getParam')
            ->withConsecutive(['order_id'], ['status'])
            ->willReturnOnConsecutiveCalls($orderId, $status);

        // Mocking supplier order
        $supplierOrderMock = $this->getMockBuilder(SupplierOrder::class)
            ->disableOriginalConstructor()
            ->getMock();
        $supplierOrderMock->expects($this->once())
            ->method('load')
            ->with($orderId)
            ->willReturnSelf();
        $supplierOrderMock->expects($this->once())
            ->method('getId')
            ->willReturn($orderId);
        $supplierOrderMock->expects($this->once())
            ->method('getOriginalId')
            ->willReturn(456);
        $supplierOrderMock->expects($this->once())
            ->method('getQty')
            ->willReturn($qty);
        $supplierOrderMock->expects($this->once())
            ->method('setStatus')
            ->with('complete');
        $supplierOrderMock->expects($this->once())
            ->method('save');

        $this->supplierOrderFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($supplierOrderMock);

        // Mocking product
        $productMock = $this->getMockBuilder(EcProduct::class)
            ->disableOriginalConstructor()
            ->getMock();
        $productMock->expects($this->once())
            ->method('load')
            ->willReturnSelf();
        $productMock->expects($this->once())
            ->method('getId')
            ->willReturn(456);
        $productMock->expects($this->once())
            ->method('getProductId')
            ->willReturn(789);

        $this->ecProductFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($productMock);

        // Mocking JSON result
        $jsonResultMock = $this->getMockBuilder(JsonResult::class)
            ->disableOriginalConstructor()
            ->getMock();
        $jsonResultMock->expects($this->once())
            ->method('setData')
            ->with([
                'success' => true,
                'message' => __('Order status updated successfully.'),
                'new_status' => 'complete'
            ]);

        $this->resultJsonFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($jsonResultMock);

        // Mocking stock registry and product repository for quantity update
        $this->mockStockRegistryAndProductRepository($qty);

        // Execute the method
        $result = $this->updateStatusController->execute();

        $this->assertEquals($jsonResultMock, $result);
    }

    /**
     * Test order status update with missing order ID
     */
    public function testExecuteWithMissingOrderId()
    {
        $this->requestMock->expects($this->exactly(2))
            ->method('getParam')
            ->withConsecutive(['order_id'], ['status'])
            ->willReturnOnConsecutiveCalls(null, null);

        // Mocking JSON result
        $jsonResultMock = $this->getMockBuilder(JsonResult::class)
            ->disableOriginalConstructor()
            ->getMock();
        $jsonResultMock->expects($this->once())
            ->method('setData')
            ->with([
                'success' => false,
                'message' => __('Order ID is required.')
            ]);

        $this->resultJsonFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($jsonResultMock);

        // Execute the method
        $result = $this->updateStatusController->execute();

        $this->assertEquals($jsonResultMock, $result);
    }

    /**
     * Test order status update with non-existent order
     */
    public function testExecuteWithNonExistentOrder()
    {
        $orderId = 123;

        $this->requestMock->expects($this->exactly(2))
            ->method('getParam')
            ->withConsecutive(['order_id'], ['status'])
            ->willReturnOnConsecutiveCalls($orderId, null);

        // Mocking supplier order
        $supplierOrderMock = $this->getMockBuilder(SupplierOrder::class)
            ->disableOriginalConstructor()
            ->getMock();
        $supplierOrderMock->expects($this->once())
            ->method('load')
            ->with($orderId)
            ->willReturnSelf();
        $supplierOrderMock->expects($this->once())
            ->method('getId')
            ->willReturn(null);

        $this->supplierOrderFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($supplierOrderMock);

        // Mocking JSON result
        $jsonResultMock = $this->getMockBuilder(JsonResult::class)
            ->disableOriginalConstructor()
            ->getMock();
        $jsonResultMock->expects($this->once())
            ->method('setData')
            ->with([
                'success' => false,
                'message' => __('Order not found.')
            ]);

        $this->resultJsonFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($jsonResultMock);

        // Execute the method
        $result = $this->updateStatusController->execute();

        $this->assertEquals($jsonResultMock, $result);
    }

    /**
     * Helper method to mock stock registry and product repository
     *
     * @param float $qty
     */
    private function mockStockRegistryAndProductRepository($qty)
    {
        // Mocking stock item
        $stockItemMock = $this->getMockBuilder(\Magento\CatalogInventory\Api\Data\StockItemInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();
        $stockItemMock->expects($this->once())
            ->method('getQty')
            ->willReturn(10);
        $stockItemMock->expects($this->once())
            ->method('setQty')
            ->with(15);

        // Mocking product
        $magentoProductMock = $this->getMockBuilder(\Magento\Catalog\Api\Data\ProductInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();
        $magentoProductMock->expects($this->once())
            ->method('getSku')
            ->willReturn('test-sku');

        $this->stockRegistryMock->expects($this->once())
            ->method('getStockItem')
            ->with(789)
            ->willReturn($stockItemMock);

        $this->productRepositoryMock->expects($this->once())
            ->method('getById')
            ->with(789)
            ->willReturn($magentoProductMock);

        $this->stockRegistryMock->expects($this->once())
            ->method('updateStockItemBySku')
            ->with('test-sku', $stockItemMock);
    }
}
