<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Test\Unit\Controller\Product;

use Ecentura\FutterDashboard\Controller\Product\Save;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\Result\Redirect as RedirectResult;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\TestCase;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\View\Result\PageFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Model\Product;
use Ecentura\FutterDashboard\Model\ProductUpdateFactory;
use Ecentura\FutterDashboard\Model\ProductUpdate;
use Magento\Framework\File\UploaderFactory;
use Magento\Framework\Filesystem;
use Magento\Framework\UrlInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\CatalogInventory\Api\StockRegistryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as MagentoProductCollectionFactory;
use Magento\Catalog\Model\Product\Gallery\Processor as GalleryProcessor;
use Ecentura\FutterDashboard\Helper\Upload as UploadHelper;
use Ecentura\FutterDashboard\Model\ResourceModel\Product\CollectionFactory;
use Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate\CollectionFactory as ProductUpdateCollectionFactory;
use Psr\Log\LoggerInterface;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;

class SaveTest extends TestCase
{
    /**
     * @var Save
     */
    private $saveController;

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
    private $redirectFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $customerSessionMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $productFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $productUpdateFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $roleHelperMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $uploaderFactoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $uploadHelperMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $productRepositoryMock;

    /**
     * @var \PHPUnit\Framework\MockObject\MockObject
     */
    private $productUpdateCollectionFactoryMock;

    protected function setUp(): void
    {
        $this->objectManager = new ObjectManager($this);

        $this->requestMock = $this->getMockBuilder(RequestInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $this->redirectFactoryMock = $this->getMockBuilder(RedirectFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->customerSessionMock = $this->getMockBuilder(CustomerSession::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->productFactoryMock = $this->getMockBuilder(ProductFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->productUpdateFactoryMock = $this->getMockBuilder(ProductUpdateFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->roleHelperMock = $this->getMockBuilder(RoleHelper::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->uploaderFactoryMock = $this->getMockBuilder(UploaderFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->uploadHelperMock = $this->getMockBuilder(UploadHelper::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->productRepositoryMock = $this->getMockBuilder(ProductRepositoryInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $this->productUpdateCollectionFactoryMock = $this->getMockBuilder(ProductUpdateCollectionFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $contextMock = $this->getMockBuilder(Context::class)
            ->disableOriginalConstructor()
            ->getMock();

        $resultPageFactoryMock = $this->getMockBuilder(PageFactory::class)
            ->disableOriginalConstructor()
            ->getMock();

        $messageManagerMock = $this->getMockBuilder(ManagerInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $loggerMock = $this->getMockBuilder(LoggerInterface::class)
            ->disableOriginalConstructor()
            ->getMockForAbstractClass();

        $formKeyValidatorMock = $this->getMockBuilder(FormKeyValidator::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->saveController = $this->objectManager->getObject(
            Save::class,
            [
                'context' => $contextMock,
                'customerSession' => $this->customerSessionMock,
                'resultRedirectFactory' => $this->redirectFactoryMock,
                'resultPageFactory' => $resultPageFactoryMock,
                'messageManager' => $messageManagerMock,
                'roleHelper' => $this->roleHelperMock,
                'request' => $this->requestMock,
                'productFactory' => $this->productFactoryMock,
                'productUpdateFactory' => $this->productUpdateFactoryMock,
                'uploaderFactory' => $this->uploaderFactoryMock,
                'uploadHelper' => $this->uploadHelperMock,
                'productRepository' => $this->productRepositoryMock,
                'productUpdateCollectionFactory' => $this->productUpdateCollectionFactoryMock,
                'logger' => $loggerMock,
                '_formKeyValidator' => $formKeyValidatorMock
            ]
        );
    }

    /**
     * Test creating a new product as super admin
     */
    public function testCreateProductAsSuperAdmin()
    {
        // Prepare test data
        $productData = [
            'name' => 'Test Product',
            'sku' => 'test-sku',
            'price' => 10.00,
            'qty' => 5
        ];

        // Mock request parameters
        $this->requestMock->expects($this->exactly(11))
            ->method('getParam')
            ->withConsecutive(
                ['name'], ['sku'], ['price'], ['weight'],
                ['qty'], ['status'], ['image'], ['ean'],
                ['sale_price'], ['sale_from'], ['sale_to']
            )
            ->willReturnOnConsecutiveCalls(
                $productData['name'], $productData['sku'],
                $productData['price'], 0, $productData['qty'],
                1, '', '', '', '', ''
            );

        // Mock user role and ID
        $this->roleHelperMock->expects($this->once())
            ->method('getCurrentCustomerRole')
            ->willReturn('super_admin');
        $this->customerSessionMock->expects($this->once())
            ->method('getCustomerId')
            ->willReturn(42);

        // Mock product repository to check SKU
        $this->productRepositoryMock->expects($this->once())
            ->method('get')
            ->with($productData['sku'])
            ->willThrowException(new \Magento\Framework\Exception\NoSuchEntityException());

        // Mock product collection to check existing SKU
        $productCollectionMock = $this->getMockBuilder(CollectionFactory::class)
            ->disableOriginalConstructor()
            ->getMock();
        $productCollectionMock->expects($this->once())
            ->method('create')
            ->willReturn($this->createMockProductCollection([]));

        // Mock product update collection to check pending SKU
        $productUpdateCollectionMock = $this->getMockBuilder(ProductUpdateCollectionFactory::class)
            ->disableOriginalConstructor()
            ->getMock();
        $productUpdateCollectionMock->expects($this->once())
            ->method('create')
            ->willReturn($this->createMockProductUpdateCollection([]));

        // Mock product factory
        $productMock = $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->getMock();
        $productMock->expects($this->once())
            ->method('setData')
            ->with($this->callback(function($data) use ($productData) {
                $this->assertEquals($productData['name'], $data['name']);
                $this->assertEquals($productData['sku'], $data['sku']);
                $this->assertEquals($productData['price'], $data['price']);
                $this->assertEquals('pending', $data['sync_status']);
                $this->assertEquals(42, $data['request_by']);
                return true;
            }));
        $productMock->expects($this->once())
            ->method('save');

        $this->productFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($productMock);

        // Mock redirect
        $redirectMock = $this->getMockBuilder(RedirectResult::class)
            ->disableOriginalConstructor()
            ->getMock();
        $redirectMock->expects($this->once())
            ->method('setPath')
            ->with('*/*/index');

        $this->redirectFactoryMock->expects($this->once())
            ->method('create')
            ->willReturn($redirectMock);

        // Execute the method
        $result = $this->saveController->execute();

        $this->assertEquals($redirectMock, $result);
    }

    /**
     * Helper method to create a mock product collection
     *
     * @param array $items
     * @return \PHPUnit\Framework\MockObject\MockObject
     */
    private function createMockProductCollection($items)
    {
        $collectionMock = $this->getMockBuilder(CollectionFactory::class)
            ->disableOriginalConstructor()
            ->getMock();
        $collectionMock->expects($this->once())
            ->method('addFieldToFilter')
            ->willReturnSelf();
        $collectionMock->expects($this->once())
            ->method('getFirstItem')
            ->willReturn($this->createMockEmptyModel());
        return $collectionMock;
    }

    /**
     * Helper method to create a mock product update collection
     *
     * @param array $items
     * @return \PHPUnit\Framework\MockObject\MockObject
     */
    private function createMockProductUpdateCollection($items)
    {
        $collectionMock = $this->getMockBuilder(ProductUpdateCollectionFactory::class)
            ->disableOriginalConstructor()
            ->getMock();
        $collectionMock->expects($this->once())
            ->method('addFieldToFilter')
            ->willReturnSelf();
        $collectionMock->expects($this->once())
            ->method('getFirstItem')
            ->willReturn($this->createMockEmptyModel());
        return $collectionMock;
    }

    /**
     * Helper method to create a mock empty model
     *
     * @return \PHPUnit\Framework\MockObject\MockObject
     */
    private function createMockEmptyModel()
    {
        $modelMock = $this->getMockBuilder(\stdClass::class)
            ->addMethods(['getId'])
            ->getMock();
        $modelMock->expects($this->once())
            ->method('getId')
            ->willReturn(null);
        return $modelMock;
    }
}
