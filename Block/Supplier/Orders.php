<?php
declare(strict_types=1);

namespace Ecentura\FutterDashboard\Block\Supplier;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Psr\Log\LoggerInterface;
use Ecentura\FutterDashboard\Model\ResourceModel\Supplier\CollectionFactory as SupplierCollectionFactory;

class Orders extends Template
{
    protected CustomerSession $customerSession;
    protected SupplierCollectionFactory $supplierCollectionFactory;
    protected LoggerInterface $logger;

    public function __construct(
        Context $context,
        CustomerSession $customerSession,
        SupplierCollectionFactory $supplierCollectionFactory,
        LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->customerSession = $customerSession;
        $this->supplierCollectionFactory = $supplierCollectionFactory;
        $this->logger = $logger;
    }

    public function getSaveUrl(): string
    {
        return $this->getUrl('dashboard/supplier/ordersave');
    }

    public function getSendUrl(): string
    {
        return $this->getUrl('dashboard/supplier/ordersend');
    }

    public function getTemplateUrl(): string
    {
        // Allow ajax reload this block alone by block_name
        return $this->getUrl('dashboard/supplier/template', ['block_name' => 'supplier.orders']);
    }

    public function getSupplierOptions(): array
    {
        $options = [];
        $collection = $this->supplierCollectionFactory->create();
        $collection->setOrder('name', 'ASC');

        // Debug log
        $this->logger->info('Supplier collection count: ' . $collection->getSize());

        foreach ($collection as $supplier) {
            $name = (string)($supplier->getData('name') ?: '');
            $email = (string)$supplier->getData('email');
            $label = $name !== '' ? sprintf('%s - %s', $name, $email) : $email;
            $options[] = [
                'value' => $email,
                'label' => $label
            ];
        }

        $this->logger->info('Supplier options count: ' . count($options));
        return $options;
    }
}
