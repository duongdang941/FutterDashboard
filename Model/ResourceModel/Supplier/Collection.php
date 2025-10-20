<?php
namespace Ecentura\FutterDashboard\Model\ResourceModel\Supplier;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected function _construct()
    {
        $this->_init(\Ecentura\FutterDashboard\Model\Supplier::class, \Ecentura\FutterDashboard\Model\ResourceModel\Supplier::class);
    }
}


