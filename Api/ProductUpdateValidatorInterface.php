<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Api;

use Ecentura\FutterDashboard\Model\ProductUpdate;

/**
 * Interface for ProductUpdate validation
 */
interface ProductUpdateValidatorInterface
{
    /**
     * Validate product update data
     *
     * @param ProductUpdate $productUpdate
     * @return array|bool Array of errors or true if valid
     */
    public function validate(ProductUpdate $productUpdate);
}