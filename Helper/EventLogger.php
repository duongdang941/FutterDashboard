<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Serialize\SerializerInterface;

class EventLogger extends AbstractHelper
{
    /**
     * @var LoggerFactory
     */
    private $loggerFactory;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * Event types
     */
    private const EVENT_TYPES = [
        'product_update' => 'performance',
        'order_status_change' => 'system',
        'user_access' => 'security',
        'inventory_change' => 'performance',
        'system_error' => 'error'
    ];

    /**
     * Constructor
     *
     * @param Context $context
     * @param LoggerFactory $loggerFactory
     * @param SerializerInterface $serializer
     */
    public function __construct(
        Context             $context,
        LoggerFactory       $loggerFactory,
        SerializerInterface $serializer
    )
    {
        $this->loggerFactory = $loggerFactory;
        $this->serializer = $serializer;
        parent::__construct($context);
    }

    /**
     * Log an event
     *
     * @param string $eventType Event type
     * @param string $message Event message
     * @param array $context Additional event context
     */
    public function log($eventType, $message, $context = [])
    {
        // Validate event type
        $logType = self::EVENT_TYPES[$eventType] ?? 'system';

        // Create logger for specific event type
        $logger = $this->loggerFactory->create(
            'futter_dashboard_' . $eventType,
            $logType
        );

        // Sanitize and serialize context
        $sanitizedContext = $this->sanitizeContext($context);

        // Log the event
        switch ($logType) {
            case 'security':
                $logger->warning($message, $sanitizedContext);
                break;
            case 'error':
                $logger->error($message, $sanitizedContext);
                break;
            case 'performance':
                $logger->info($message, $sanitizedContext);
                break;
            default:
                $logger->info($message, $sanitizedContext);
        }
    }

    /**
     * Log product update event
     *
     * @param int $productId Product ID
     * @param array $changes Changes made to the product
     */
    public function logProductUpdate($productId, $changes)
    {
        $this->log('product_update',
            "Product {$productId} updated",
            [
                'product_id' => $productId,
                'changes' => $this->serializer->serialize($changes)
            ]
        );
    }

    /**
     * Log order status change event
     *
     * @param int $orderId Order ID
     * @param string $oldStatus Previous status
     * @param string $newStatus New status
     * @param int $userId User who made the change
     */
    public function logOrderStatusChange($orderId, $oldStatus, $newStatus, $userId)
    {
        $this->log('order_status_change',
            "Order {$orderId} status changed",
            [
                'order_id' => $orderId,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by_user_id' => $userId
            ]
        );
    }

    /**
     * Log user access event
     *
     * @param int $userId User ID
     * @param string $action Access action
     * @param bool $success Whether access was successful
     */
    public function logUserAccess($userId, $action, $success = true)
    {
        $this->log('user_access',
            "User {$userId} performed {$action}",
            [
                'user_id' => $userId,
                'action' => $action,
                'success' => $success
            ]
        );
    }

    /**
     * Log inventory change event
     *
     * @param int $productId Product ID
     * @param float $oldQty Previous quantity
     * @param float $newQty New quantity
     * @param string $reason Reason for change
     */
    public function logInventoryChange($productId, $oldQty, $newQty, $reason = '')
    {
        $this->log('inventory_change',
            "Inventory changed for product {$productId}",
            [
                'product_id' => $productId,
                'old_quantity' => $oldQty,
                'new_quantity' => $newQty,
                'reason' => $reason
            ]
        );
    }

    /**
     * Log system error event
     *
     * @param string $errorMessage Error message
     * @param array $errorContext Error context
     */
    public function logSystemError($errorMessage, $errorContext = [])
    {
        $this->log('system_error',
            "System error occurred",
            array_merge(
                ['error_message' => $errorMessage],
                $errorContext
            )
        );
    }

    /**
     * Sanitize context to remove sensitive information
     *
     * @param array $context Original context
     * @return array Sanitized context
     */
    private function sanitizeContext($context)
    {
        // Remove sensitive keys
        $sensitiveKeys = [
            'password', 'token', 'secret', 'key',
            'credit_card', 'ssn', 'personal_id'
        ];

        foreach ($sensitiveKeys as $key) {
            if (isset($context[$key])) {
                $context[$key] = '***REDACTED***';
            }
        }

        return $context;
    }
}
