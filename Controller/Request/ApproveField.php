<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Request;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Ecentura\FutterDashboard\Model\ProductUpdateFactory;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ProductFactory as CatalogProductFactory;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Framework\App\Action\HttpPostActionInterface;

class ApproveField extends Action implements HttpPostActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $jsonFactory;

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var CustomerSession
     */
    protected $customerSession;

    /**
     * @var ProductUpdateFactory
     */
    protected $productUpdateFactory;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

    /**
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var ProductRepositoryInterface
     */
    protected $productRepository;

    /**
     * @var CatalogProductFactory
     */
    protected $catalogProductFactory;

    public function __construct(
        Context                    $context,
        JsonFactory                $jsonFactory,
        RequestInterface           $request,
        CustomerSession            $customerSession,
        ProductUpdateFactory       $productUpdateFactory,
        RoleHelper                 $roleHelper,
        ProductFactory             $productFactory,
        ProductRepositoryInterface $productRepository,
        CatalogProductFactory      $catalogProductFactory
    )
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->request = $request;
        $this->customerSession = $customerSession;
        $this->productUpdateFactory = $productUpdateFactory;
        $this->roleHelper = $roleHelper;
        $this->productFactory = $productFactory;
        $this->productRepository = $productRepository;
        $this->catalogProductFactory = $catalogProductFactory;
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $resultJson = $this->jsonFactory->create();

        try {
            // Check if user is super admin
            if (!$this->roleHelper->isSuperAdmin()) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Access denied. Only super admin can perform this action.'
                ]);
            }

            // Get request_id and field from param
            $requestId = (int)$this->getRequest()->getParam('request_id');
            $field = $this->getRequest()->getParam('field');

            if (!$requestId || !$field) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request ID and field are required.'
                ]);
            }

            // Load the request
            $productUpdate = $this->productUpdateFactory->create()->load($requestId);

            if (!$productUpdate->getId()) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request not found.'
                ]);
            }

            // Check if request is in valid status
            if (!in_array($productUpdate->getUpdateStatus(), ['pending', 'new'])) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request is not in a valid status for approval.'
                ]);
            }

            // Use model methods to approve field
            $productUpdate->approveField($field);

            // Update product data for the approved field
            $this->updateProductField($productUpdate, $field);

            $productUpdate->save();

            // Check if request is completed
            $isCompleted = !in_array($productUpdate->getUpdateStatus(), ['pending', 'new']);

            return $resultJson->setData([
                'success' => true,
                'message' => 'Field approved successfully.',
                'is_completed' => $isCompleted,
                'status' => $productUpdate->getUpdateStatus()
            ]);

        } catch (\Exception $e) {
            return $resultJson->setData([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update product field data when a field is approved
     *
     * @param \Ecentura\FutterDashboard\Model\ProductUpdate $productUpdate
     * @param string $field
     * @return void
     */
    private function updateProductField($productUpdate, $field)
    {
        if ($productUpdate->getOriginalId()) {
            // Update existing product
            $originalProduct = $this->productFactory->create()->load($productUpdate->getOriginalId());

            if (!$originalProduct->getId()) {
                return;
            }

            $this->setProductFieldValue($originalProduct, $productUpdate, $field);
            $originalProduct->setSyncStatus('pending');
            $originalProduct->save();
        } else {

        }
    }

    /**
     * Set product field value from product update
     *
     * @param \Ecentura\FutterDashboard\Model\Product $product
     * @param \Ecentura\FutterDashboard\Model\ProductUpdate $productUpdate
     * @param string $field
     * @return void
     */
    private function setProductFieldValue($product, $productUpdate, $field)
    {
        $value = $productUpdate->getData($field);

        switch ($field) {
            case 'name':
                $product->setName($value);
                break;
            case 'sku':
                $product->setSku($value);
                break;
            case 'price':
                $product->setPrice($value);
                break;
            case 'weight':
                $product->setWeight($value);
                break;
            case 'ean':
                $product->setEan($value);
                break;
            case 'sale_price':
                $product->setSalePrice($value);
                break;
            case 'sale_from':
                $product->setSaleFromDate($value);
                break;
            case 'sale_to':
                $product->setSaleToDate($value);
                break;
            case 'outlet_price':
                $product->setOutletPrice($value);
                break;
            case 'outlet_from':
                $product->setOutletFromDate($value);
                break;
            case 'outlet_to':
                $product->setOutletToDate($value);
                break;
            case 'cost':
                $product->setCost($value);
                break;
            case 'logistic_cost':
                $product->setLogisticCost($value);
                break;
            case 'qty':
                $product->setQty($value);
                break;
            case 'qty_adjustment':
                $product->setQtyAdjustment($value);
                break;
            case 'status':
                $product->setStatus($value);
                break;
            case 'image':
                $product->setImage($value);
                break;
        }
    }
}
