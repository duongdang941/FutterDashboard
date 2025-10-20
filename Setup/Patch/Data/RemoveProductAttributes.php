<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class RemoveProductAttributes implements DataPatchInterface
{
    private ModuleDataSetupInterface $moduleDataSetup;
    private EavSetupFactory $eavSetupFactory;
    private ResourceConnection $resource;

    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        EavSetupFactory $eavSetupFactory,
        ResourceConnection $resource
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->eavSetupFactory = $eavSetupFactory;
        $this->resource = $resource;
    }

    public function apply(): void
    {
        $connection = $this->moduleDataSetup->getConnection();
        $connection->startSetup();

        /** @var EavSetup $eavSetup */
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);

        $attributesToRemove = [
            'sale_from_date',
            'sale_to_date',
            'outlet_from_date',
            'outlet_to_date',
        ];

        $attributeIdsToClean = [];

        foreach ($attributesToRemove as $attributeCode) {
            $attributeId = $eavSetup->getAttributeId(Product::ENTITY, $attributeCode);
            if ($attributeId) {
                $attributeIdsToClean[] = (int) $attributeId;
                $eavSetup->removeAttribute(Product::ENTITY, $attributeCode);
            }
        }

        if (!empty($attributeIdsToClean)) {
            $tables = [
                'catalog_product_entity_datetime',
                'catalog_product_entity_decimal',
                'catalog_product_entity_int',
                'catalog_product_entity_text',
                'catalog_product_entity_varchar',
            ];

            foreach ($tables as $table) {
                $tableName = $this->resource->getTableName($table);
                $connection->delete($tableName, ['attribute_id IN (?)' => $attributeIdsToClean]);
            }
        }

        $connection->endSetup();
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
