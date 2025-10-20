<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Setup\EavSetup;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class AddProductAttributes implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @var EavSetupFactory
     */
    private $eavSetupFactory;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param EavSetupFactory $eavSetupFactory
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        EavSetupFactory $eavSetupFactory
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->eavSetupFactory = $eavSetupFactory;
    }

    /**
     * Apply patch
     */
    public function apply()
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        /** @var EavSetup $eavSetup */
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);

        // Add Cost attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'cost',
            [
                'type' => 'decimal',
                'label' => 'Cost',
                'input' => 'price',
                'required' => false,
                'sort_order' => 110,
                'global' => ScopedAttributeInterface::SCOPE_GLOBAL,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => true,
                'is_visible_in_grid' => true,
                'is_filterable_in_grid' => true,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => false,
                'comparable' => false,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'unique' => false,
                'class' => 'validate-zero-or-greater'
            ]
        );

        // Add Logistic Cost attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'logistic_cost',
            [
                'type' => 'decimal',
                'label' => 'Logistic Cost',
                'input' => 'price',
                'required' => false,
                'sort_order' => 120,
                'global' => ScopedAttributeInterface::SCOPE_GLOBAL,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => true,
                'is_visible_in_grid' => true,
                'is_filterable_in_grid' => true,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => false,
                'comparable' => false,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'unique' => false,
                'class' => 'validate-zero-or-greater'
            ]
        );

        // Add Sale Price attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'sale_price',
            [
                'type' => 'decimal',
                'label' => 'Sale Price',
                'input' => 'price',
                'required' => false,
                'sort_order' => 130,
                'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => true,
                'is_visible_in_grid' => true,
                'is_filterable_in_grid' => true,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => true,
                'comparable' => true,
                'visible_on_front' => true,
                'used_in_product_listing' => true,
                'unique' => false,
                'class' => 'validate-zero-or-greater',
                'backend' => 'Magento\Catalog\Model\Product\Attribute\Backend\Price'
            ]
        );

        // Add Sale From attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'sale_from',
            [
                'type' => 'datetime',
                'label' => 'Sale From',
                'input' => 'date',
                'required' => false,
                'sort_order' => 140,
                'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => false,
                'is_visible_in_grid' => false,
                'is_filterable_in_grid' => false,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => false,
                'comparable' => false,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'unique' => false,
                'backend' => 'Magento\Eav\Model\Entity\Attribute\Backend\Datetime'
            ]
        );

        // Add Sale To attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'sale_to',
            [
                'type' => 'datetime',
                'label' => 'Sale To',
                'input' => 'date',
                'required' => false,
                'sort_order' => 150,
                'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => false,
                'is_visible_in_grid' => false,
                'is_filterable_in_grid' => false,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => false,
                'comparable' => false,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'unique' => false,
                'backend' => 'Magento\Eav\Model\Entity\Attribute\Backend\Datetime'
            ]
        );

        // Add Outlet Price attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'outlet_price',
            [
                'type' => 'decimal',
                'label' => 'Outlet Price',
                'input' => 'price',
                'required' => false,
                'sort_order' => 160,
                'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => true,
                'is_visible_in_grid' => true,
                'is_filterable_in_grid' => true,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => true,
                'comparable' => true,
                'visible_on_front' => true,
                'used_in_product_listing' => true,
                'unique' => false,
                'class' => 'validate-zero-or-greater',
                'backend' => 'Magento\Catalog\Model\Product\Attribute\Backend\Price'
            ]
        );

        // Add Outlet From attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'outlet_from',
            [
                'type' => 'datetime',
                'label' => 'Outlet From',
                'input' => 'date',
                'required' => false,
                'sort_order' => 170,
                'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => false,
                'is_visible_in_grid' => false,
                'is_filterable_in_grid' => false,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => false,
                'comparable' => false,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'unique' => false,
                'backend' => 'Magento\Eav\Model\Entity\Attribute\Backend\Datetime'
            ]
        );

        // Add Outlet To attribute
        $eavSetup->addAttribute(
            Product::ENTITY,
            'outlet_to',
            [
                'type' => 'datetime',
                'label' => 'Outlet To',
                'input' => 'date',
                'required' => false,
                'sort_order' => 180,
                'global' => ScopedAttributeInterface::SCOPE_WEBSITE,
                'group' => 'Advanced Pricing',
                'is_used_in_grid' => false,
                'is_visible_in_grid' => false,
                'is_filterable_in_grid' => false,
                'visible' => true,
                'user_defined' => true,
                'searchable' => false,
                'filterable' => false,
                'comparable' => false,
                'visible_on_front' => false,
                'used_in_product_listing' => false,
                'unique' => false,
                'backend' => 'Magento\Eav\Model\Entity\Attribute\Backend\Datetime'
            ]
        );

        $this->moduleDataSetup->getConnection()->endSetup();
    }

    /**
     * Get dependencies
     *
     * @return array
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * Get aliases
     *
     * @return array
     */
    public function getAliases()
    {
        return [];
    }
}
