<?php

namespace Ecentura\FutterDashboard\Model;

use Magento\Framework\Model\AbstractModel;

class Draft extends AbstractModel
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(\Ecentura\FutterDashboard\Model\ResourceModel\Draft::class);
    }
}