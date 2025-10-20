<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Test\Unit\Controller\Product;

use Ecentura\FutterDashboard\Controller\Product\CancelAll;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\Json as JsonResult;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\TestCase;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\Collection;
use Ecentura\FutterDashboard\Model\ProductUpdate;
use Psr\Log\LoggerInterface;

class CancelAllTest extends TestCase
{
    /**
     * @var CancelAll
     */
    private $cancelAllController;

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
    private $jsonFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $productUpdateCollectionFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $customerSessionMock;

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

        $this->jsonFactoryMock = $this->getMockBuilder(JsonFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->productUpdateCollectionFactoryMock = $this->getMockBuilder(CollectionFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->customerSessionMock = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $contextMock = $this->getMockBuilder(Context::class)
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

        $this->cancelAllController = $this->objectManager->getObject(
            CancelAll::class,
            [
                'context' => $contextMock,
                'customerSession' => $this->customerSessionMock,
                'resultRedirectFactory' => $resultRedirectFactoryMock,
                'resultPageFactory' => $resultPageFactoryMock,
                'messageManager' => $messageManagerMock,
                'roleHelper' => $roleHelperMock,
                'request' => $this->requestMock,
                'jsonFactory' => $this->jsonFactoryMock,
                'productUpdateCollectionFactory' => $this->productUpdateCollectionFactoryMock,
                'logger' => $this->loggerMock
            ]
        );
    }

    /**
     * Test cancelling draft updates for specific products
     */
    public function testExecuteCancelSpecificProducts()
    {
        $userId = 42;
        $productIds = [1, 2, 3];

        // Mock customer session
        $this->customerSessionMock->expects($this->once())
            ->method('getCustomerId')
            ->willReturn($userId);

        // Mock request parameters
        $this->requestMock->expects($this->once())
            ->method('getParam')
            ->with('product_ids', [])
            ->willReturn($productIds);

        // Mock product update collection
        $collectionMock = $this->getMockBuilder(Collection::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->productUpdateCollectionFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($collectionMock);

        // Set up collection filters
        $collectionMock->expects($this->exactly(3))
            ->method('addFieldToFilter')
            ->withConsecutive(
                ['update_status', 'draft'],
                ['requested_by', $userId],
                ['original_id', ['in' => $productIds]]
            )
            ->willReturnSelf();

        // Create mock draft updates
        $draftUpdates = [
            $this->createMockProductUpdate(1),
            $this->createMockProductUpdate(2),
            $this->createMockProductUpdate(3)
        ];

        $collectionMock->expects($this->once())
            ->method('getIterator')
            ->willReturn(new \ArrayIterator($draftUpdates));

        // Prepare JSON result
        $jsonResultMock = $this->prepareJsonResultMock(3);

        // Execute the method
        $result = $this->cancelAllController->execute();

        $this->assertEquals($jsonResultMock, $result);
    }

    /**
     * Test cancelling all draft updates when no specific products are selected
     */
    public function testExecuteCancelAllDrafts()
    {
        $userId = 42;

        // Mock customer session
        $this->customerSessionMock->expects($this->once())
            ->method('getCustomerId')
            ->willReturn($userId);

        // Mock request parameters
        $this->requestMock->expects($this->once())
            ->method('getParam')
            ->with('product_ids', [])
            ->willReturn([]);

        // Mock product update collection
        $collectionMock = $this->getMockBuilder(Collection::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->productUpdateCollectionFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($collectionMock);

        // Set up collection filters
        $collectionMock->expects($this->exactly(2))
            ->method('addFieldToFilter')
            ->withConsecutive(
                ['update_status', 'draft'],
                ['requested_by', $userId]
            )
            ->willReturnSelf();

        // Create mock draft updates
        $draftUpdates = [
            $this->createMockProductUpdate(1),
            $this->createMockProductUpdate(2),
            $this->createMockProductUpdate(3),
            $this->createMockProductUpdate(4)
        ];

        $collectionMock->expects($this->once())
            ->method('getIterator')
            ->willReturn(new \ArrayIterator($draftUpdates));

        // Prepare JSON result
        $jsonResultMock = $this->prepareJsonResultMock(4);

        // Execute the method
        $result = $this->cancelAllController->execute();

        $this->assertEquals($jsonResultMock, $result);
    }

    /**
     * Test cancelling draft updates when user is not logged in
     */
    public function testExecuteNotLoggedIn()
    {
        // Mock customer session
        $this->customerSessionMock->expects($this->once())
            ->method('getCustomerId')
            ->willReturn(null);

        // Prepare JSON result
        $jsonResultMock = $this->getMockBuilder(JsonResult::class)
            ->disableOriginalConstructor()
            ->getMock();
        $jsonResultMock->expects($this->once())
            ->method('setData')
            ->with([
                'success' => false,
                'message' => __('Please login to continue.')
            ]);

        $this->jsonFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($jsonResultMock);

        // Execute the method
        $result = $this->cancelAllController->execute();

        $this->assertEquals($jsonResultMock, $result);
    }

    /**
     * Create a mock ProductUpdate object
     *
     * @param int $id
     * @return \PHPUnit\Framework\MockObject\MockObject
     */
    private function createMockProductUpdate($id)
    {
        $updateMock = $this->getMockBuilder(ProductUpdate::class)
            ->disableOriginalConstructor()
            ->getMock();

        $updateMock->expects($this->once())
            ->method('setUpdateStatus')
            ->with('canceled');
        $updateMock->expects($this->once())
            ->method('save');

        return $updateMock;
    }

    /**
     * Prepare JSON result mock with expected data
     *
     * @param int $canceledCount
     * @return \PHPUnit\Framework\MockObject\MockObject
     */
    private function prepareJsonResultMock($canceledCount)
    {
        $jsonResultMock = $this->getMockBuilder(JsonResult::class)
            ->disableOriginalConstructor()
            ->getMock();
        $jsonResultMock->expects($this->once())
            ->method('setData')
            ->with([
                'success' => true,
                'message' => __('Canceled %1 draft product updates successfully.', $canceledCount),
                'canceled_count' => $canceledCount
            ]);

        $this->jsonFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($jsonResultMock);

        return $jsonResultMock;
    }
}
