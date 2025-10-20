<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_idFieldName = 'update_id';

    /**
     * Initialize resource collection
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(
            'Ecentura\FutterDashboard\Model\ProductUpdate',
            'Ecentura\FutterDashboard\Model\ResourceModel\ProductUpdate'
        );
    }

    /**
     * Filter by status
     *
     * @param string $status
     * @return $this
     */
    public function addStatusFilter($status)
    {
        $this->addFieldToFilter('update_status', $status);
        return $this;
    }

    /**
     * Filter by original product ID
     *
     * @param int $originalId
     * @return $this
     */
    public function addOriginalIdFilter($originalId)
    {
        $this->addFieldToFilter('original_id', $originalId);
        return $this;
    }

    /**
     * Filter by requested user
     *
     * @param int $userId
     * @return $this
     */
    public function addRequestedByFilter($userId)
    {
        $this->addFieldToFilter('requested_by', $userId);
        return $this;
    }

    /**
     * Order by created date
     *
     * @param string $direction
     * @return $this
     */
    public function orderByCreatedAt($direction = 'DESC')
    {
        $this->setOrder('created_at', $direction);
        return $this;
    }
}