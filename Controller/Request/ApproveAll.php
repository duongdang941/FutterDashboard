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

class ApproveAll extends Action implements HttpPostActionInterface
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
     * @var ProductFactory
     */
    protected $productFactory;

    /**
     * @var RoleHelper
     */
    protected $roleHelper;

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
        ProductFactory             $productFactory,
        RoleHelper                 $roleHelper,
        ProductRepositoryInterface $productRepository,
        CatalogProductFactory      $catalogProductFactory
    )
    {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->request = $request;
        $this->customerSession = $customerSession;
        $this->productUpdateFactory = $productUpdateFactory;
        $this->productFactory = $productFactory;
        $this->roleHelper = $roleHelper;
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

            // Get request_id from param (Ajax sends as form data)
            $requestId = (int)$this->getRequest()->getParam('request_id');

            if (!$requestId) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request ID is required.'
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
            if (!in_array($productUpdate->getUpdateStatus(), ['new', 'pending'])) {
                return $resultJson->setData([
                    'success' => false,
                    'message' => 'Request is not in a valid status for approval.'
                ]);
            }

            $customerId = $this->customerSession->getCustomerId();

            if ($productUpdate->getOriginalId()) {
                // This is an update request
                $this->handleUpdateRequest($productUpdate, $customerId);
            } else {
                // This is a new product creation request
                $this->handleNewProductRequest($productUpdate, $customerId);
            }

            // Check if request is completed
            $isCompleted = !in_array($productUpdate->getUpdateStatus(), ['pending', 'new']);

            return $resultJson->setData([
                'success' => true,
                'message' => 'Request approved successfully.',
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

    private function handleUpdateRequest($productUpdate, $customerId)
    {
        $originalProduct = $this->productFactory->create()->load($productUpdate->getOriginalId());

        if (!$originalProduct->getId()) {
            throw new \Exception('Original product not found.');
        }

        $originalProduct->setName($productUpdate->getName());
        $originalProduct->setSku($productUpdate->getSku());
        $originalProduct->setPrice($productUpdate->getPrice());
        $originalProduct->setWeight($productUpdate->getWeight());
        $originalProduct->setEan($productUpdate->getEan());
        $originalProduct->setSalePrice($productUpdate->getSalePrice());
        $originalProduct->setSaleFromDate($productUpdate->getSaleFromDate());
        $originalProduct->setSaleToDate($productUpdate->getSaleToDate());
        $originalProduct->setOutletPrice($productUpdate->getOutletPrice());
        $originalProduct->setOutletFromDate($productUpdate->getOutletFromDate());
        $originalProduct->setOutletToDate($productUpdate->getOutletToDate());
        $originalProduct->setCost($productUpdate->getCost());
        $originalProduct->setLogisticCost($productUpdate->getLogisticCost());
        $originalProduct->setQty($productUpdate->getQty());
        $originalProduct->setStatus($productUpdate->getStatus());

        if ($productUpdate->getImage()) {
            $originalProduct->setImage($productUpdate->getImage());
        }

        $originalProduct->save();

        $productUpdate->setUpdateStatus('approved');
        $productUpdate->setReviewedBy($customerId);
        $productUpdate->setReviewedAt(date('Y-m-d H:i:s'));
        $productUpdate->save();
    }

    private function handleNewProductRequest($productUpdate, $customerId)
    {
        $catalogProduct = $this->catalogProductFactory->create();
        $catalogProduct->setSku($productUpdate->getSku());
        $catalogProduct->setName($productUpdate->getName());
        $catalogProduct->setPrice($productUpdate->getPrice());
        $catalogProduct->setWeight($productUpdate->getWeight());
        $catalogProduct->setTypeId(Type::TYPE_SIMPLE);
        $catalogProduct->setAttributeSetId(4); // Default attribute set
        $catalogProduct->setStatus(Status::STATUS_ENABLED);
        $catalogProduct->setVisibility(Visibility::VISIBILITY_BOTH);
        $catalogProduct->setStockData([
            'use_config_manage_stock' => 0,
            'manage_stock' => 1,
            'is_in_stock' => 1,
            'qty' => $productUpdate->getQty()
        ]);

        $catalogProduct = $this->productRepository->save($catalogProduct);

        $newProduct = $this->productFactory->create();
        $newProduct->setProductId($catalogProduct->getId());
        $newProduct->setName($productUpdate->getName());
        $newProduct->setSku($productUpdate->getSku());
        $newProduct->setPrice($productUpdate->getPrice());
        $newProduct->setWeight($productUpdate->getWeight());
        $newProduct->setEan($productUpdate->getEan());
        $newProduct->setSalePrice($productUpdate->getSalePrice());
        $newProduct->setSaleFromDate($productUpdate->getSaleFromDate());
        $newProduct->setSaleToDate($productUpdate->getSaleToDate());
        $newProduct->setOutletPrice($productUpdate->getOutletPrice());
        $newProduct->setOutletFromDate($productUpdate->getOutletFromDate());
        $newProduct->setOutletToDate($productUpdate->getOutletToDate());
        $newProduct->setCost($productUpdate->getCost());
        $newProduct->setLogisticCost($productUpdate->getLogisticCost());
        $newProduct->setQty($productUpdate->getQty());
        $newProduct->setStatus($productUpdate->getStatus());
        $newProduct->setSyncStatus('pending');

        if ($productUpdate->getImage()) {
            $newProduct->setImage($productUpdate->getImage());
        }

        $newProduct->save();

        $productUpdate->setOriginalId($newProduct->getId());
        $productUpdate->setUpdateStatus('approved');
        $productUpdate->setReviewedBy($customerId);
        $productUpdate->setReviewedAt(date('Y-m-d H:i:s'));
        $productUpdate->save();
    }
}
