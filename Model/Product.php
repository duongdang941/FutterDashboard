<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model;

use Magento\Framework\Model\AbstractModel;

class Product extends AbstractModel
{

    protected $_idFieldName = 'entity_id';


    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('Ecentura\FutterDashboard\Model\ResourceModel\Product');
    }
}
