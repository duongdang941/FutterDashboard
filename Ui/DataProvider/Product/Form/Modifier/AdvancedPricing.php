<?php
/**
 * Copyright © Magenest JSC. All rights reserved.
 * See COPYING.txt for license details.
 */
namespace Ecentura\FutterDashboard\Ui\DataProvider\Product\Form\Modifier;

use Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AdvancedPricing as MagentoAdvancedPricing;

/**
 * Class AdvancedPricing
 * Extended AdvancedPricing modifier to handle Sale Price and Outlet Price date fields
 */
class AdvancedPricing extends MagentoAdvancedPricing
{
    /**
     * @inheritdoc
     */
    public function modifyMeta(array $meta)
    {
        // Call parent method first to handle all original functionality
        $this->meta = parent::modifyMeta($meta);

        // Add our custom date grouping for sale and outlet prices
        $this->salePriceDataToInline();
        $this->outletPriceDataToInline();

        return $this->meta;
    }

    /**
     * Sale price data move to inline group
     *
     * @return $this
     */
    private function salePriceDataToInline()
    {
        $pathFrom = $this->arrayManager->findPath('sale_from', $this->meta, null, 'children');
        $pathTo = $this->arrayManager->findPath('sale_to', $this->meta, null, 'children');

        if ($pathFrom && $pathTo) {
            $this->meta = $this->arrayManager->merge(
                $this->arrayManager->slicePath($pathFrom, 0, -2) . '/arguments/data/config',
                $this->meta,
                [
                    'label' => false,
                    'required' => false,
                    'additionalClasses' => 'admin__control-grouped-date',
                    'breakLine' => false,
                    'component' => 'Magento_Ui/js/form/components/group',
                ]
            );
            $this->meta = $this->arrayManager->merge(
                $pathFrom . '/arguments/data/config',
                $this->meta,
                [
                    'label' => __('Sale Price From'),
                    'scopeLabel' =>
                        $this->arrayManager->get($pathFrom . '/arguments/data/config/scopeLabel', $this->meta),
                    'additionalClasses' => 'admin__field-date',
                ]
            );
            $this->meta = $this->arrayManager->merge(
                $pathTo . '/arguments/data/config',
                $this->meta,
                [
                    'label' => __('To'),
                    'scopeLabel' => null,
                    'additionalClasses' => 'admin__field-date'
                ]
            );
            // Move sale_to to sale_from container
            $this->meta = $this->arrayManager->set(
                $this->arrayManager->slicePath($pathFrom, 0, -1) . '/sale_to',
                $this->meta,
                $this->arrayManager->get(
                    $pathTo,
                    $this->meta
                )
            );
            $this->meta = $this->arrayManager->remove($this->arrayManager->slicePath($pathTo, 0, -2), $this->meta);
        }

        return $this;
    }

    /**
     * Outlet price data move to inline group
     *
     * @return $this
     */
    private function outletPriceDataToInline()
    {
        $pathFrom = $this->arrayManager->findPath('outlet_from', $this->meta, null, 'children');
        $pathTo = $this->arrayManager->findPath('outlet_to', $this->meta, null, 'children');

        if ($pathFrom && $pathTo) {
            $this->meta = $this->arrayManager->merge(
                $this->arrayManager->slicePath($pathFrom, 0, -2) . '/arguments/data/config',
                $this->meta,
                [
                    'label' => false,
                    'required' => false,
                    'additionalClasses' => 'admin__control-grouped-date',
                    'breakLine' => false,
                    'component' => 'Magento_Ui/js/form/components/group',
                ]
            );
            $this->meta = $this->arrayManager->merge(
                $pathFrom . '/arguments/data/config',
                $this->meta,
                [
                    'label' => __('Outlet Price From'),
                    'scopeLabel' =>
                        $this->arrayManager->get($pathFrom . '/arguments/data/config/scopeLabel', $this->meta),
                    'additionalClasses' => 'admin__field-date',
                ]
            );
            $this->meta = $this->arrayManager->merge(
                $pathTo . '/arguments/data/config',
                $this->meta,
                [
                    'label' => __('To'),
                    'scopeLabel' => null,
                    'additionalClasses' => 'admin__field-date'
                ]
            );
            // Move outlet_to to outlet_from container
            $this->meta = $this->arrayManager->set(
                $this->arrayManager->slicePath($pathFrom, 0, -1) . '/outlet_to',
                $this->meta,
                $this->arrayManager->get(
                    $pathTo,
                    $this->meta
                )
            );
            $this->meta = $this->arrayManager->remove($this->arrayManager->slicePath($pathTo, 0, -2), $this->meta);
        }

        return $this;
    }
}
