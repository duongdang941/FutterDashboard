<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    protected $_idFieldName = 'entity_id';

    protected function _construct(): void
    {
        $this->_init(
            \Ecentura\FutterDashboard\Model\SupplierOrder::class,
            \Ecentura\FutterDashboard\Model\ResourceModel\SupplierOrder::class
        );
    }
}
