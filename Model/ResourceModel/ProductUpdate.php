<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class ProductUpdate extends AbstractDb
{
    /**
     * Initialize resource model
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('ec_futter_product_update', 'update_id');
    }

    /**
     * Get pending updates for a specific original product ID
     *
     * @param int $originalId
     * @return array
     */
    public function getPendingUpdatesByOriginalId($originalId)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('original_id = ?', $originalId)
            ->where('update_status = ?', 'pending')
            ->order('created_at DESC');

        return $connection->fetchAll($select);
    }

    /**
     * Get updates by status
     *
     * @param string $status
     * @return array
     */
    public function getUpdatesByStatus($status)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('update_status = ?', $status)
            ->order('created_at DESC');

        return $connection->fetchAll($select);
    }

    /**
     * Get updates by user ID
     *
     * @param int $userId
     * @return array
     */
    public function getUpdatesByUserId($userId)
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('requested_by = ?', $userId)
            ->order('created_at DESC');

        return $connection->fetchAll($select);
    }

    /**
     * Update status and reviewer information
     *
     * @param int $updateId
     * @param string $status
     * @param int $reviewerId
     * @return int
     */
    public function updateStatus($updateId, $status, $reviewerId)
    {
        $connection = $this->getConnection();
        $data = [
            'update_status' => $status,
            'reviewed_by' => $reviewerId,
            'reviewed_at' => date('Y-m-d H:i:s')
        ];

        return $connection->update(
            $this->getMainTable(),
            $data,
            ['update_id = ?' => $updateId]
        );
    }

    /**
     * Delete old pending updates for the same original product
     *
     * @param int $originalId
     * @param int $excludeUpdateId
     * @return int
     */
    public function deleteOldPendingUpdates($originalId, $excludeUpdateId = null)
    {
        $connection = $this->getConnection();
        $where = [
            'original_id = ?' => $originalId,
            'update_status = ?' => 'pending'
        ];

        if ($excludeUpdateId) {
            $where['update_id != ?'] = $excludeUpdateId;
        }

        return $connection->delete($this->getMainTable(), $where);
    }
}