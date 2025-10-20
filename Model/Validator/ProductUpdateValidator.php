<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model\Validator;

use Ecentura\FutterDashboard\Api\ProductUpdateValidatorInterface;
use Ecentura\FutterDashboard\Model\ProductUpdate;
use Psr\Log\LoggerInterface;

/**
 * ProductUpdate Validator with modular validation rules
 */
class ProductUpdateValidator implements ProductUpdateValidatorInterface
{
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var array
     */
    private $validators;

    /**
     * Constructor
     *
     * @param LoggerInterface $logger
     * @param array $validators Array of validator instances
     */
    public function __construct(
        LoggerInterface $logger,
        array $validators = []
    ) {
        $this->logger = $logger;
        $this->validators = $validators;
    }

    /**
     * Validate product update data using all configured validators
     *
     * @param ProductUpdate $productUpdate
     * @return array|bool Array of errors or true if valid
     */
    public function validate(ProductUpdate $productUpdate)
    {
        $errors = [];

        try {
            // Run built-in validators first
            $builtInErrors = $this->runBuiltInValidators($productUpdate);
            $errors = array_merge($errors, $builtInErrors);

            // Run external validators
            foreach ($this->validators as $validator) {
                if ($validator instanceof ValidationRuleInterface) {
                    $validatorErrors = $validator->validate($productUpdate);
                    if (is_array($validatorErrors)) {
                        $errors = array_merge($errors, $validatorErrors);
                    }
                } else {
                    $this->logger->warning('Invalid validator provided: ' . get_class($validator));
                }
            }

        } catch (\Exception $e) {
            $this->logger->error('Error during ProductUpdate validation: ' . $e->getMessage(), [
                'product_update_id' => $productUpdate->getId(),
                'exception' => $e
            ]);
            return [__('Validation failed due to system error.')];
        }

        return empty($errors) ? true : $errors;
    }

    /**
     * Run built-in validation rules
     *
     * @param ProductUpdate $productUpdate
     * @return array
     */
    private function runBuiltInValidators(ProductUpdate $productUpdate): array
    {
        $errors = [];

        // Required field validation
        $errors = array_merge($errors, $this->validateRequiredFields($productUpdate));

        // Price validation
        $errors = array_merge($errors, $this->validatePriceFields($productUpdate));

        // Date validation
        $errors = array_merge($errors, $this->validateDateFields($productUpdate));

        // Status validation
        $errors = array_merge($errors, $this->validateStatus($productUpdate));

        // SKU validation
        $errors = array_merge($errors, $this->validateSku($productUpdate));

        return $errors;
    }

    /**
     * Validate required fields
     *
     * @param ProductUpdate $productUpdate
     * @return array
     */
    private function validateRequiredFields(ProductUpdate $productUpdate): array
    {
        $errors = [];

        if (!$productUpdate->getName() || trim($productUpdate->getName()) === '') {
            $errors[] = __('Product name is required.');
        }

        if (!$productUpdate->getSku() || trim($productUpdate->getSku()) === '') {
            $errors[] = __('Product SKU is required.');
        }

        if (!$productUpdate->getRequestedBy()) {
            $errors[] = __('Requested by user ID is required.');
        }

        return $errors;
    }

    /**
     * Validate price fields
     *
     * @param ProductUpdate $productUpdate
     * @return array
     */
    private function validatePriceFields(ProductUpdate $productUpdate): array
    {
        $errors = [];

        // Main price validation
        $price = $productUpdate->getPrice();
        if ($price === null || $price === '' || !is_numeric($price) || $price < 0) {
            $errors[] = __('Product price is required and must be a positive number.');
        }

        // Sale price validation
        $salePrice = $productUpdate->getSalePrice();
        if ($salePrice !== null && $salePrice !== '' && (!is_numeric($salePrice) || $salePrice < 0)) {
            $errors[] = __('Sale price must be a positive number.');
        }

        // Outlet price validation
        $outletPrice = $productUpdate->getOutletPrice();
        if ($outletPrice !== null && $outletPrice !== '' && (!is_numeric($outletPrice) || $outletPrice < 0)) {
            $errors[] = __('Outlet price must be a positive number.');
        }

        // Cost validation
        $cost = $productUpdate->getCost();
        if ($cost !== null && $cost !== '' && (!is_numeric($cost) || $cost < 0)) {
            $errors[] = __('Cost must be a positive number.');
        }

        // Logistic cost validation
        $logisticCost = $productUpdate->getLogisticCost();
        if ($logisticCost !== null && $logisticCost !== '' && (!is_numeric($logisticCost) || $logisticCost < 0)) {
            $errors[] = __('Logistic cost must be a positive number.');
        }

        return $errors;
    }

    /**
     * Validate date fields
     *
     * @param ProductUpdate $productUpdate
     * @return array
     */
    private function validateDateFields(ProductUpdate $productUpdate): array
    {
        $errors = [];

        // Sale price date validation
        $salePrice = $productUpdate->getSalePrice();
        $saleFrom = $productUpdate->getSaleFrom();
        $saleTo = $productUpdate->getSaleTo();

        if ($salePrice && ($saleFrom || $saleTo)) {
            if (!$saleFrom || !$saleTo) {
                $errors[] = __('Both Sale From and Sale To are required when sale price is set.');
            } else {
                $errors = array_merge($errors, $this->validateDateRange($saleFrom, $saleTo, 'sale'));
            }
        }

        // Outlet price date validation
        $outletPrice = $productUpdate->getOutletPrice();
        $outletFrom = $productUpdate->getOutletFrom();
        $outletTo = $productUpdate->getOutletTo();

        if ($outletPrice && ($outletFrom || $outletTo)) {
            if (!$outletFrom || !$outletTo) {
                $errors[] = __('Both Outlet From and Outlet To are required when outlet price is set.');
            } else {
                $errors = array_merge($errors, $this->validateDateRange($outletFrom, $outletTo, 'outlet'));
            }
        }

        return $errors;
    }

    /**
     * Validate date range
     *
     * @param string $fromDate
     * @param string $toDate
     * @param string $type
     * @return array
     */
    private function validateDateRange(string $fromDate, string $toDate, string $type): array
    {
        $errors = [];

        try {
            $from = new \DateTime($fromDate);
            $to = new \DateTime($toDate);

            if ($from >= $to) {
                $errors[] = __('The %1 from date must be before the %1 to date.', ucfirst($type));
            }

            // Check if dates are not too far in the past
            $now = new \DateTime();
            $oneYearAgo = $now->sub(new \DateInterval('P1Y'));

            if ($from < $oneYearAgo) {
                $errors[] = __('The %1 from date cannot be more than one year in the past.', ucfirst($type));
            }

        } catch (\Exception $e) {
            $errors[] = __('Invalid date format provided for %1 dates.', $type);
            $this->logger->warning('Invalid date format in ProductUpdate validation', [
                'type' => $type,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'error' => $e->getMessage()
            ]);
        }

        return $errors;
    }

    /**
     * Validate status fields
     *
     * @param ProductUpdate $productUpdate
     * @return array
     */
    private function validateStatus(ProductUpdate $productUpdate): array
    {
        $errors = [];

        // Update status validation
        $validStatuses = ['pending', 'approved', 'rejected', 'in_review'];
        $updateStatus = $productUpdate->getUpdateStatus();

        if ($updateStatus && !in_array($updateStatus, $validStatuses)) {
            $errors[] = __('Invalid update status. Valid statuses are: %1', implode(', ', $validStatuses));
        }

        // Priority validation
        $validPriorities = ['low', 'medium', 'high', 'urgent'];
        $priority = $productUpdate->getPriority();

        if ($priority && !in_array($priority, $validPriorities)) {
            $errors[] = __('Invalid priority. Valid priorities are: %1', implode(', ', $validPriorities));
        }

        // Quantity validation
        $qty = $productUpdate->getQty();
        if ($qty !== null && (!is_numeric($qty) || $qty < 0 || $qty != (int)$qty)) {
            $errors[] = __('Quantity must be a non-negative integer.');
        }

        return $errors;
    }

    /**
     * Validate SKU field
     *
     * @param ProductUpdate $productUpdate
     * @return array
     */
    private function validateSku(ProductUpdate $productUpdate): array
    {
        $errors = [];
        $sku = $productUpdate->getSku();

        if ($sku) {
            // SKU length validation
            if (strlen($sku) > 64) {
                $errors[] = __('SKU cannot be longer than 64 characters.');
            }

            // SKU format validation (basic)
            if (!preg_match('/^[a-zA-Z0-9_-]+$/', $sku)) {
                $errors[] = __('SKU can only contain letters, numbers, underscores and hyphens.');
            }
        }

        return $errors;
    }

    /**
     * Add custom validator
     *
     * @param ValidationRuleInterface $validator
     * @return $this
     */
    public function addValidator(ValidationRuleInterface $validator): self
    {
        $this->validators[] = $validator;
        return $this;
    }

    /**
     * Get all registered validators
     *
     * @return array
     */
    public function getValidators(): array
    {
        return $this->validators;
    }
}
