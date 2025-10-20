<?php
namespace Ecentura\FutterDashboard\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Supplier extends AbstractDb
{
    protected function _construct()
    {
        $this->_init('ec_supplier', 'entity_id');
    }
}
