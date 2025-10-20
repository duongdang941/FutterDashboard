<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model\ResourceModel\Draft;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected function _construct()
    {
        $this->_init(
            'Ecentura\FutterDashboard\Model\Draft',
            'Ecentura\FutterDashboard\Model\ResourceModel\Draft'
        );
    }
}
