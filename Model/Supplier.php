<?php
namespace Ecentura\FutterDashboard\Model;

use Magento\Framework\Model\AbstractModel;

class Supplier extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(\Ecentura\FutterDashboard\Model\ResourceModel\Supplier::class);
    }
}


