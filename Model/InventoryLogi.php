<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model;

use Magento\Framework\Model\AbstractModel;
use Magento\Framework\DataObject\IdentityInterface;

class InventoryLogi extends AbstractModel
{
    protected function _construct()
    {
        $this->_init('Ecentura\FutterDashboard\Model\ResourceModel\InventoryLogi');
    }
}
