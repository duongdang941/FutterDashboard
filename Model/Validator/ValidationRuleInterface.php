<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model\Validator;

use Ecentura\FutterDashboard\Model\ProductUpdate;

/**
 * Interface for custom validation rules
 */
interface ValidationRuleInterface
{
    /**
     * Validate product update according to specific rule
     *
     * @param ProductUpdate $productUpdate
     * @return array Array of errors, empty if valid
     */
    public function validate(ProductUpdate $productUpdate): array;

    /**
     * Get validator name/description
     *
     * @return string
     */
    public function getName(): string;
}