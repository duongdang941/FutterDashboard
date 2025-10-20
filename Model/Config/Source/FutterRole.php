<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Ecentura\FutterDashboard\Model\Config\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

class FutterRole extends AbstractSource
{
    /**
     * Role constants
     */
    const ROLE_SELECT_OPTION = '';
    const ROLE_SUPER_ADMIN = 'super_admin';
    const ROLE_ADMIN = 'admin';
    const ROLE_LOGISTIC = 'logistic';
    const ROLE_SUPPLIER = 'supplier';

    /**
     * Get options
     *
     * @return array
     */
    public function toOptionArray()
    {
        return [
            ['value' => self::ROLE_SELECT_OPTION, 'label' => __('-- Select Option --')],
            ['value' => self::ROLE_SUPER_ADMIN, 'label' => __('Super Admin')],
            ['value' => self::ROLE_ADMIN, 'label' => __('Admin')],
            ['value' => self::ROLE_LOGISTIC, 'label' => __('Logistic')],
            ['value' => self::ROLE_SUPPLIER, 'label' => __('Supplier')]
        ];
    }

    /**
     * Get all options
     *
     * @return array
     */
    public function getAllOptions()
    {
        if ($this->_options === null) {
            $this->_options = $this->toOptionArray();
        }
        return $this->_options;
    }

    /**
     * Get all role values
     *
     * @return array
     */
    public function getAllRoles()
    {
        return [
            self::ROLE_SELECT_OPTION,
            self::ROLE_SUPER_ADMIN,
            self::ROLE_ADMIN,
            self::ROLE_LOGISTIC,
            self::ROLE_SUPPLIER
        ];
    }

    /**
     * Get option text by value
     *
     * @param string|int $value
     * @return string|false
     */
    public function getOptionText($value)
    {
        foreach ($this->getAllOptions() as $option) {
            if ($option['value'] == $value) {
                return $option['label'];
            }
        }
        return false;
    }
}
