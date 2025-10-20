<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\DataObject\IdentityInterface;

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
    public function getDefaultValues()
    {
        $values = [];
        $values['update_status'] = 'pending';
        $values['cost'] = 0;
        $values['logistic_cost'] = 0;
        $values['weight'] = 0;
        $values['qty'] = 1;
        $values['status'] = 1;

        return $values;
    }

    /**
     * Validate product update data
     *
     * @return array|bool
     */
    public function validate()
    {
        $errors = [];

        if (!$this->getName()) {
            $errors[] = __('Product name is required.');
        }

        if (!$this->getSku()) {
            $errors[] = __('Product SKU is required.');
        }

        if (!$this->getPrice() || $this->getPrice() <= 0) {
            $errors[] = __('Product price is required and must be greater than 0.');
        }

        if (!$this->getOriginalId()) {
            $errors[] = __('Original product ID is required.');
        }

        if (!$this->getRequestedBy()) {
            $errors[] = __('Requested by user ID is required.');
        }

        // Validate sale price dates
        if ($this->getSalePrice() && ($this->getSaleFrom() || $this->getSaleTo())) {
            if (!$this->getSaleFrom() || !$this->getSaleTo()) {
                $errors[] = __('Both Sale From and Sale To are required when sale price is set.');
            }
        }

        // Validate outlet price dates
        if ($this->getOutletPrice() && ($this->getOutletFrom() || $this->getOutletTo())) {
            if (!$this->getOutletFrom() || !$this->getOutletTo()) {
                $errors[] = __('Both Outlet From and Outlet To are required when outlet price is set.');
            }
        }

        // Validate update status
        $validStatuses = ['pending', 'approved', 'rejected'];
        if ($this->getUpdateStatus() && !in_array($this->getUpdateStatus(), $validStatuses)) {
            $errors[] = __('Invalid update status.');
        }

        return empty($errors) ? true : $errors;
    }

    /**
     * Get changes information for display
     *
     * @return array
     */
    public function getChangesInformation()
    {
        $changes = [];

        // Get original product data if this is an update
        if ($this->getOriginalId()) {
            $originalProduct = $this->getOriginalProduct();
            if ($originalProduct) {
                $changes = [
                    'name' => [
                        'old' => $originalProduct->getName(),
                        'new' => $this->getName()
                    ],
                    'sku' => [
                        'old' => $originalProduct->getSku(),
                        'new' => $this->getSku()
                    ],
                    'price' => [
                        'old' => $originalProduct->getPrice(),
                        'new' => $this->getPrice()
                    ],
                    'weight' => [
                        'old' => $originalProduct->getWeight(),
                        'new' => $this->getWeight()
                    ],
                    'ean' => [
                        'old' => $originalProduct->getEan(),
                        'new' => $this->getEan()
                    ]
                ];
            }
        } else {
            // For new product creation, show all fields as new
            $changes = [
                'name' => [
                    'old' => null,
                    'new' => $this->getName()
                ],
                'sku' => [
                    'old' => null,
                    'new' => $this->getSku()
                ],
                'price' => [
                    'old' => null,
                    'new' => $this->getPrice()
                ],
                'weight' => [
                    'old' => null,
                    'new' => $this->getWeight()
                ],
                'ean' => [
                    'old' => null,
                    'new' => $this->getEan()
                ]
            ];
        }

        return $changes;
    }

    /**
     * Get formatted title for accordion
     *
     * @return string
     */
    public function getFormattedTitle()
    {
        $customerName = $this->getCustomerName();
        $status = ucfirst($this->getUpdateStatus());

        if ($this->getOriginalId()) {
            return sprintf(
                '%s - Request by %s - Status %s',
                $this->getName(),
                $customerName,
                $status
            );
        } else {
            return sprintf(
                '%s - Request by %s - Status %s (New Product)',
                $this->getName(),
                $customerName,
                $status
            );
        }
    }

    /**
     * Get request information for display
     *
     * @return array
     */
    public function getRequestInformation()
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
    public function getFormattedDate($date)
    {
        try {
            $dateTime = new \DateTime($date);
            return $dateTime->format('d.m.Y H:i');
        } catch (\Exception $e) {
            return $date;
        }
    }

    /**
     * Get priority label
     *
     * @return string
     */
    public function getPriorityLabel()
    {
        $labels = [
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High'
        ];
        return $labels[$this->getPriority()] ?? 'Medium';
    }

    /**
     * Get customer name
     *
     * @return string
     */
    public function getCustomerName()
    {
        try {
            $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
            $customerRepository = $objectManager->get(\Magento\Customer\Api\CustomerRepositoryInterface::class);
            $customer = $customerRepository->getById($this->getRequestedBy());
            return $customer->getFirstname() . ' ' . $customer->getLastname();
        } catch (\Exception $e) {
            return 'Unknown User';
        }
    }

    /**
     * Get original product
     *
     * @return \Ecentura\FutterDashboard\Model\Product|null
     */
    public function getOriginalProduct()
    {
        try {
            $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
            $productFactory = $objectManager->get(\Ecentura\FutterDashboard\Model\ProductFactory::class);
            return $productFactory->create()->load($this->getOriginalId());
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Get is viewed
     *
     * @return bool
     */
    public function getIsViewed()
    {
        return (bool) $this->getData('is_viewed');
    }

    /**
     * Set is viewed
     *
     * @param bool $isViewed
     * @return $this
     */
    public function setIsViewed($isViewed)
    {
        return $this->setData('is_viewed', $isViewed);
    }

    /**
     * Get viewed at
     *
     * @return string
     */
    public function getViewedAt()
    {
        return $this->getData('viewed_at');
    }

    /**
     * Set viewed at
     *
     * @param string $viewedAt
     * @return $this
     */
    public function setViewedAt($viewedAt)
    {
        return $this->setData('viewed_at', $viewedAt);
    }

    /**
     * Get viewed by
     *
     * @return int
     */
    public function getViewedBy()
    {
        return $this->getData('viewed_by');
    }

    /**
     * Set viewed by
     *
     * @param int $viewedBy
     * @return $this
     */
    public function setViewedBy($viewedBy)
    {
        return $this->setData('viewed_by', $viewedBy);
    }

    /**
     * Get admin comment
     *
     * @return string
     */
    public function getAdminComment()
    {
        return $this->getData('admin_comment');
    }

    /**
     * Set admin comment
     *
     * @param string $adminComment
     * @return $this
     */
    public function setAdminComment($adminComment)
    {
        return $this->setData('admin_comment', $adminComment);
    }

    /**
     * Get priority
     *
     * @return string
     */
    public function getPriority()
    {
        return $this->getData('priority') ?: 'medium';
    }

    /**
     * Set priority
     *
     * @param string $priority
     * @return $this
     */
    public function setPriority($priority)
    {
        return $this->setData('priority', $priority);
    }

    /**
     * Get edited fields
     *
     * @return array
     */
    public function getEditedFields()
    {
        $fields = $this->getData('edited_fields');
        return $fields ? json_decode($fields, true) : [];
    }

    /**
     * Set edited fields
     *
     * @param array $fields
     * @return $this
     */
    public function setEditedFields($fields)
    {
        return $this->setData('edited_fields', json_encode(array_unique($fields)));
    }

    /**
     * Get approved fields
     *
     * @return array
     */
    public function getApprovedFields()
    {
        $fields = $this->getData('approved_fields');
        return $fields ? json_decode($fields, true) : [];
    }

    /**
     * Set approved fields
     *
     * @param array $fields
     * @return $this
     */
    public function setApprovedFields($fields)
    {
        return $this->setData('approved_fields', json_encode(array_unique($fields)));
    }

    /**
     * Get rejected fields
     *
     * @return array
     */
    public function getRejectedFields()
    {
        $fields = $this->getData('rejected_fields');
        return $fields ? json_decode($fields, true) : [];
    }

    /**
     * Set rejected fields
     *
     * @param array $fields
     * @return $this
     */
    public function setRejectedFields($fields)
    {
        return $this->setData('rejected_fields', json_encode(array_unique($fields)));
    }

    /**
     * Approve a specific field
     *
     * @param string $fieldName
     * @return $this
     */
    public function approveField($fieldName)
    {
        $approved = $this->getApprovedFields();
        $rejected = $this->getRejectedFields();

        // Remove from rejected if exists
        $rejected = array_diff($rejected, [$fieldName]);
        $this->setRejectedFields($rejected);

        // Add to approved
        $approved[] = $fieldName;
        $this->setApprovedFields($approved);

        $this->checkCompletion();
        return $this;
    }

    /**
     * Reject a specific field
     *
     * @param string $fieldName
     * @return $this
     */
    public function rejectField($fieldName)
    {
        $approved = $this->getApprovedFields();
        $rejected = $this->getRejectedFields();

        // Remove from approved if exists
        $approved = array_diff($approved, [$fieldName]);
        $this->setApprovedFields($approved);

        // Add to rejected
        $rejected[] = $fieldName;
        $this->setRejectedFields($rejected);

        $this->checkCompletion();
        return $this;
    }

    /**
     * Check if all edited fields have been processed
     *
     * @return void
     */
    private function checkCompletion()
    {
        $edited = $this->getEditedFields();
        $approved = $this->getApprovedFields();
        $rejected = $this->getRejectedFields();

        $processedCount = count($approved) + count($rejected);
        $editedCount = count($edited);

        if ($processedCount === $editedCount && $editedCount > 0) {
            // All fields processed
            $this->setUpdateStatus(count($approved) > 0 ? 'approved' : 'rejected');
            $this->setReviewedBy($this->getCurrentCustomerId());
            $this->setReviewedAt(date('Y-m-d H:i:s'));
        }
    }

    /**
     * Get current customer ID (helper method)
     *
     * @return int|null
     */
    private function getCurrentCustomerId()
    {
        try {
            $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
            $session = $objectManager->get(\Magento\Customer\Model\Session::class);
            return $session->getCustomerId();
        } catch (\Exception $e) {
            return null;
        }
    }

}
