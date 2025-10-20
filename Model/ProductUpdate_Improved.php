<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session as CustomerSession;
use Ecentura\FutterDashboard\Model\ProductFactory;
use Ecentura\FutterDashboard\Api\JsonFieldSerializerInterface;
use Ecentura\FutterDashboard\Api\ProductUpdateValidatorInterface;
use Psr\Log\LoggerInterface;

/**
 * Improved ProductUpdate Model with proper dependency injection
 * 
 * This is an improved version of the original ProductUpdate model
 * addressing the major issues identified in the code review.
 */
class ProductUpdate extends AbstractModel implements IdentityInterface
{
    const CACHE_TAG = 'ec_futter_product_update';

    /**
     * @var string
     */
    protected $_cacheTag = 'ec_futter_product_update';

    /**
     * @var string
     */
    protected $_eventPrefix = 'ec_futter_product_update';

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @var CustomerSession
     */
    private $customerSession;

    /**
     * @var ProductFactory
     */
    private $productFactory;

    /**
     * @var JsonFieldSerializerInterface
     */
    private $jsonSerializer;

    /**
     * @var ProductUpdateValidatorInterface
     */
    private $validator;

    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var array Cache for loaded entities
     */
    private $entityCache = [];

    /**
     * ProductUpdate constructor.
     * 
     * @param Context $context
     * @param Registry $registry
     * @param CustomerRepositoryInterface $customerRepository
     * @param CustomerSession $customerSession
     * @param ProductFactory $productFactory
     * @param JsonFieldSerializerInterface $jsonSerializer
     * @param ProductUpdateValidatorInterface $validator
     * @param LoggerInterface $logger
     * @param \Magento\Framework\Model\ResourceModel\AbstractResource|null $resource
     * @param \Magento\Framework\Data\Collection\AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        CustomerRepositoryInterface $customerRepository,
        CustomerSession $customerSession,
        ProductFactory $productFactory,
        JsonFieldSerializerInterface $jsonSerializer,
        ProductUpdateValidatorInterface $validator,
        LoggerInterface $logger,
        \Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        \Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->customerRepository = $customerRepository;
        $this->customerSession = $customerSession;
        $this->productFactory = $productFactory;
        $this->jsonSerializer = $jsonSerializer;
        $this->validator = $validator;
        $this->logger = $logger;

        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate');
    }

    /**
     * Get identities
     *
     * @return array
     */
    public function getIdentities()
    {
        return [self::CACHE_TAG . '_' . $this->getId()];
    }

    /**
     * Get default values
     *
     * @return array
     */
    public function getDefaultValues(): array
    {
        return [
            'update_status' => 'pending',
            'cost' => 0,
            'logistic_cost' => 0,
            'weight' => 0,
            'qty' => 1,
            'status' => 1,
            'priority' => 'medium'
        ];
    }

    /**
     * Validate product update data using injected validator
     *
     * @return array|bool Array of errors or true if valid
     */
    public function validate()
    {
        try {
            return $this->validator->validate($this);
        } catch (\Exception $e) {
            $this->logger->error('Validation error in ProductUpdate: ' . $e->getMessage());
            return [__('Validation failed due to system error.')];
        }
    }

    /**
     * Get changes information for display
     *
     * @return array
     */
    public function getChangesInformation(): array
    {
        $changes = [];

        if ($this->getOriginalId()) {
            $originalProduct = $this->getOriginalProduct();
            if ($originalProduct && $originalProduct->getId()) {
                $changes = $this->buildChangeComparison($originalProduct);
            } else {
                $this->logger->warning('Original product not found for update ID: ' . $this->getId());
            }
        } else {
            $changes = $this->buildNewProductInfo();
        }

        return $changes;
    }

    /**
     * Build change comparison for existing products
     * 
     * @param \Ecentura\FutterDashboard\Model\Product $originalProduct
     * @return array
     */
    private function buildChangeComparison($originalProduct): array
    {
        $fieldsToCompare = ['name', 'sku', 'price', 'weight', 'ean'];
        $changes = [];

        foreach ($fieldsToCompare as $field) {
            $changes[$field] = [
                'old' => $originalProduct->getData($field),
                'new' => $this->getData($field)
            ];
        }

        return $changes;
    }

    /**
     * Build new product information
     * 
     * @return array
     */
    private function buildNewProductInfo(): array
    {
        $fieldsToShow = ['name', 'sku', 'price', 'weight', 'ean'];
        $changes = [];

        foreach ($fieldsToShow as $field) {
            $changes[$field] = [
                'old' => null,
                'new' => $this->getData($field)
            ];
        }

        return $changes;
    }

    /**
     * Get formatted title for accordion
     *
     * @return string
     */
    public function getFormattedTitle(): string
    {
        $customerName = $this->getCustomerName();
        $status = ucfirst($this->getUpdateStatus());
        $productName = $this->getName() ?: 'Unknown Product';

        $template = $this->getOriginalId() 
            ? '%s - Request by %s - Status %s'
            : '%s - Request by %s - Status %s (New Product)';

        return sprintf($template, $productName, $customerName, $status);
    }

    /**
     * Get request information for display
     *
     * @return array
     */
    public function getRequestInformation(): array
    {
        return [
            'requested_by' => $this->getCustomerName(),
            'date' => $this->getFormattedDate($this->getCreatedAt()),
            'status' => ucfirst($this->getUpdateStatus()),
            'priority' => $this->getPriorityLabel()
        ];
    }

    /**
     * Get formatted date
     *
     * @param string $date
     * @return string
     */
    public function getFormattedDate($date): string
    {
        if (empty($date)) {
            return '';
        }

        try {
            $dateTime = new \DateTime($date);
            return $dateTime->format('d.m.Y H:i');
        } catch (\Exception $e) {
            $this->logger->warning('Invalid date format: ' . $date);
            return $date;
        }
    }

    /**
     * Get priority label
     *
     * @return string
     */
    public function getPriorityLabel(): string
    {
        $labels = [
            'low' => 'Low',
            'medium' => 'Medium', 
            'high' => 'High',
            'urgent' => 'Urgent'
        ];

        $priority = $this->getPriority() ?: 'medium';
        return $labels[$priority] ?? 'Medium';
    }

    /**
     * Get customer name with proper error handling and caching
     *
     * @return string
     */
    public function getCustomerName(): string
    {
        $customerId = $this->getRequestedBy();
        
        if (!$customerId) {
            return 'Unknown User';
        }

        // Check cache first
        $cacheKey = 'customer_' . $customerId;
        if (isset($this->entityCache[$cacheKey])) {
            return $this->entityCache[$cacheKey];
        }

        try {
            $customer = $this->customerRepository->getById($customerId);
            $customerName = trim($customer->getFirstname() . ' ' . $customer->getLastname());
            
            // Cache the result
            $this->entityCache[$cacheKey] = $customerName ?: 'Unknown User';
            
            return $this->entityCache[$cacheKey];
            
        } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
            $this->logger->info('Customer not found: ' . $customerId);
            return 'Unknown User';
        } catch (\Exception $e) {
            $this->logger->error('Error getting customer name: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'product_update_id' => $this->getId()
            ]);
            return 'Unknown User';
        }
    }

    /**
     * Get original product with caching
     *
     * @return \Ecentura\FutterDashboard\Model\Product|null
     */
    public function getOriginalProduct()
    {
        $originalId = $this->getOriginalId();
        
        if (!$originalId) {
            return null;
        }

        $cacheKey = 'product_' . $originalId;
        if (isset($this->entityCache[$cacheKey])) {
            return $this->entityCache[$cacheKey];
        }

        try {
            $product = $this->productFactory->create()->load($originalId);
            
            if (!$product->getId()) {
                $this->logger->warning('Original product not found: ' . $originalId);
                return null;
            }

            $this->entityCache[$cacheKey] = $product;
            return $product;
            
        } catch (\Exception $e) {
            $this->logger->error('Error loading original product: ' . $e->getMessage(), [
                'original_id' => $originalId,
                'product_update_id' => $this->getId()
            ]);
            return null;
        }
    }

    /**
     * Get edited fields using JSON serializer
     *
     * @return array
     */
    public function getEditedFields(): array
    {
        try {
            return $this->jsonSerializer->unserialize($this->getData('edited_fields'));
        } catch (\Exception $e) {
            $this->logger->error('Error deserializing edited fields: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Set edited fields using JSON serializer
     *
     * @param array $fields
     * @return $this
     */
    public function setEditedFields($fields): self
    {
        try {
            $serialized = $this->jsonSerializer->serialize($fields);
            return $this->setData('edited_fields', $serialized);
        } catch (\Exception $e) {
            $this->logger->error('Error serializing edited fields: ' . $e->getMessage());
            return $this;
        }
    }

    /**
     * Get approved fields using JSON serializer
     *
     * @return array
     */
    public function getApprovedFields(): array
    {
        try {
            return $this->jsonSerializer->unserialize($this->getData('approved_fields'));
        } catch (\Exception $e) {
            $this->logger->error('Error deserializing approved fields: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Set approved fields using JSON serializer
     *
     * @param array $fields
     * @return $this
     */
    public function setApprovedFields($fields): self
    {
        try {
            $serialized = $this->jsonSerializer->serialize($fields);
            return $this->setData('approved_fields', $serialized);
        } catch (\Exception $e) {
            $this->logger->error('Error serializing approved fields: ' . $e->getMessage());
            return $this;
        }
    }

    /**
     * Get rejected fields using JSON serializer
     *
     * @return array
     */
    public function getRejectedFields(): array
    {
        try {
            return $this->jsonSerializer->unserialize($this->getData('rejected_fields'));
        } catch (\Exception $e) {
            $this->logger->error('Error deserializing rejected fields: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Set rejected fields using JSON serializer
     *
     * @param array $fields
     * @return $this
     */
    public function setRejectedFields($fields): self
    {
        try {
            $serialized = $this->jsonSerializer->serialize($fields);
            return $this->setData('rejected_fields', $serialized);
        } catch (\Exception $e) {
            $this->logger->error('Error serializing rejected fields: ' . $e->getMessage());
            return $this;
        }
    }

    /**
     * Approve a specific field with improved logic
     *
     * @param string $fieldName
     * @return $this
     */
    public function approveField(string $fieldName): self
    {
        if (empty($fieldName)) {
            $this->logger->warning('Empty field name provided for approval');
            return $this;
        }

        try {
            $approved = $this->getApprovedFields();
            $rejected = $this->getRejectedFields();

            // Remove from rejected if exists
            $rejected = array_diff($rejected, [$fieldName]);
            $this->setRejectedFields($rejected);

            // Add to approved if not already there
            if (!in_array($fieldName, $approved)) {
                $approved[] = $fieldName;
                $this->setApprovedFields($approved);
            }

            $this->checkAndUpdateCompletion();
            
        } catch (\Exception $e) {
            $this->logger->error('Error approving field: ' . $e->getMessage(), [
                'field_name' => $fieldName,
                'product_update_id' => $this->getId()
            ]);
        }

        return $this;
    }

    /**
     * Reject a specific field with improved logic
     *
     * @param string $fieldName
     * @return $this
     */
    public function rejectField(string $fieldName): self
    {
        if (empty($fieldName)) {
            $this->logger->warning('Empty field name provided for rejection');
            return $this;
        }

        try {
            $approved = $this->getApprovedFields();
            $rejected = $this->getRejectedFields();

            // Remove from approved if exists
            $approved = array_diff($approved, [$fieldName]);
            $this->setApprovedFields($approved);

            // Add to rejected if not already there
            if (!in_array($fieldName, $rejected)) {
                $rejected[] = $fieldName;
                $this->setRejectedFields($rejected);
            }

            $this->checkAndUpdateCompletion();
            
        } catch (\Exception $e) {
            $this->logger->error('Error rejecting field: ' . $e->getMessage(), [
                'field_name' => $fieldName,
                'product_update_id' => $this->getId()
            ]);
        }

        return $this;
    }

    /**
     * Check if all edited fields have been processed and update status accordingly
     *
     * @return void
     */
    private function checkAndUpdateCompletion(): void
    {
        try {
            $edited = $this->getEditedFields();
            $approved = $this->getApprovedFields();
            $rejected = $this->getRejectedFields();

            $processedCount = count($approved) + count($rejected);
            $editedCount = count($edited);

            if ($processedCount >= $editedCount && $editedCount > 0) {
                $newStatus = count($approved) > 0 ? 'approved' : 'rejected';
                $currentUserId = $this->getCurrentCustomerId();
                
                $this->setUpdateStatus($newStatus);
                
                if ($currentUserId) {
                    $this->setReviewedBy($currentUserId);
                }
                
                $this->setReviewedAt(date('Y-m-d H:i:s'));
                
                $this->logger->info('ProductUpdate completion status updated', [
                    'product_update_id' => $this->getId(),
                    'new_status' => $newStatus,
                    'approved_count' => count($approved),
                    'rejected_count' => count($rejected)
                ]);
            }
        } catch (\Exception $e) {
            $this->logger->error('Error checking completion status: ' . $e->getMessage());
        }
    }

    /**
     * Get current customer ID using injected session
     *
     * @return int|null
     */
    private function getCurrentCustomerId(): ?int
    {
        try {
            if ($this->customerSession->isLoggedIn()) {
                return (int) $this->customerSession->getCustomerId();
            }
        } catch (\Exception $e) {
            $this->logger->error('Error getting current customer ID: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Clear entity cache
     * 
     * @return $this
     */
    public function clearCache(): self
    {
        $this->entityCache = [];
        return $this;
    }

    /**
     * Additional getters and setters with proper type hints
     */

    /**
     * Get priority with default fallback
     *
     * @return string
     */
    public function getPriority(): string
    {
        return $this->getData('priority') ?: 'medium';
    }

    /**
     * Set priority with validation
     *
     * @param string $priority
     * @return $this
     */
    public function setPriority(string $priority): self
    {
        $validPriorities = ['low', 'medium', 'high', 'urgent'];
        
        if (in_array($priority, $validPriorities)) {
            return $this->setData('priority', $priority);
        } else {
            $this->logger->warning('Invalid priority provided: ' . $priority);
            return $this->setData('priority', 'medium');
        }
    }

    /**
     * Get is viewed status
     *
     * @return bool
     */
    public function getIsViewed(): bool
    {
        return (bool) $this->getData('is_viewed');
    }

    /**
     * Set is viewed status
     *
     * @param bool $isViewed
     * @return $this
     */
    public function setIsViewed(bool $isViewed): self
    {
        return $this->setData('is_viewed', $isViewed);
    }

    /**
     * Get viewed at timestamp
     *
     * @return string|null
     */
    public function getViewedAt(): ?string
    {
        return $this->getData('viewed_at');
    }

    /**
     * Set viewed at timestamp
     *
     * @param string $viewedAt
     * @return $this
     */
    public function setViewedAt(string $viewedAt): self
    {
        return $this->setData('viewed_at', $viewedAt);
    }

    /**
     * Get viewed by user ID
     *
     * @return int|null
     */
    public function getViewedBy(): ?int
    {
        $viewedBy = $this->getData('viewed_by');
        return $viewedBy ? (int) $viewedBy : null;
    }

    /**
     * Set viewed by user ID
     *
     * @param int $viewedBy
     * @return $this
     */
    public function setViewedBy(int $viewedBy): self
    {
        return $this->setData('viewed_by', $viewedBy);
    }

    /**
     * Get admin comment
     *
     * @return string|null
     */
    public function getAdminComment(): ?string
    {
        return $this->getData('admin_comment');
    }

    /**
     * Set admin comment
     *
     * @param string $adminComment
     * @return $this
     */
    public function setAdminComment(string $adminComment): self
    {
        return $this->setData('admin_comment', $adminComment);
    }
}