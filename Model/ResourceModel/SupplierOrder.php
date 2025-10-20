<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class SupplierOrder extends AbstractDb
{
    protected function _construct()
    {
        $this->_init('ec_supplier_order', 'entity_id');
    }
}
