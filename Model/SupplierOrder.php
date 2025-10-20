<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Model;

use Magento\Framework\Model\AbstractModel;

class SupplierOrder extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(\Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder::class);
    }
}
