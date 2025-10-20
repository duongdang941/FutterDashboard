<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Setup\Patch\Schema;

use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\DB\Adapter\AdapterInterface;

class AddPerformanceIndexes implements SchemaPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * Constructor
     *
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
    }

    /**
     * {@inheritdoc}
     */
    public function apply()
    {
        $connection = $this->moduleDataSetup->getConnection();

        // Add index for table ec_futter_product
        $connection->addIndex(
            $this->moduleDataSetup->getTable('ec_futter_product'),
            $connection->getIndexName(
                $this->moduleDataSetup->getTable('ec_futter_product'),
                ['sku', 'status'],
                AdapterInterface::INDEX_TYPE_INDEX
            ),
            ['sku', 'status']
        );

        // Add index for table ec_futter_product_update
        $connection->addIndex(
            $this->moduleDataSetup->getTable('ec_futter_product_update'),
            $connection->getIndexName(
                $this->moduleDataSetup->getTable('ec_futter_product_update'),
                ['update_status', 'requested_by', 'original_id'],
                AdapterInterface::INDEX_TYPE_INDEX
            ),
            ['update_status', 'requested_by', 'original_id']
        );

        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * {@inheritdoc}
     */
    public function getAliases()
    {
        return [];
    }
}
