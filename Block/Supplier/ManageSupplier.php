<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Block\Supplier;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Psr\Log\LoggerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;
use Magento\Customer\Model\Session;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;

/**
 * Manage Supplier Block
 */
class ManageSupplier extends SupplierList
{
    /**
     * Constructor
     *
     * @param Context $context
     * @param RoleHelper $roleHelper
     * @param Session $customerSession
     * @param SupplierCollectionFactory $supplierCollectionFactory
     * @param LoggerInterface $logger
     * @param array $data
     */
    public function __construct(
        Context $context,
        RoleHelper $roleHelper,
        Session $customerSession,
        SupplierCollectionFactory $supplierCollectionFactory,
        LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($context, $roleHelper, $customerSession, $supplierCollectionFactory, $logger, $data);
    }
}
