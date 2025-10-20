<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Logger\Monolog;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Formatter\LineFormatter;
use Psr\Log\LoggerInterface;

class LoggerFactory extends AbstractHelper
{
    /**
     * Log directory
     */
    private const LOG_DIR = 'ecentura/futter_dashboard';

    /**
     * Log file name formats
     */
    private const LOG_FORMATS = [
        'system' => 'system_%Y-%m-%d.log',
        'security' => 'security_%Y-%m-%d.log',
        'performance' => 'performance_%Y-%m-%d.log',
        'error' => 'error_%Y-%m-%d.log'
    ];

    /**
     * Log level mapping
     */
    private const LOG_LEVELS = [
        'debug' => Monolog::DEBUG,
        'info' => Monolog::INFO,
        'warning' => Monolog::WARNING,
        'error' => Monolog::ERROR,
        'critical' => Monolog::CRITICAL
    ];

    /**
     * Create a logger with specific configuration
     *
     * @param string $channel Log channel name
     * @param string $type Log type (system, security, performance, error)
     * @param string $level Log level (debug, info, warning, error, critical)
     * @return LoggerInterface
     */
    public function create($channel, $type = 'system', $level = 'info')
    {
        // Validate inputs
        if (!isset(self::LOG_FORMATS[$type])) {
            $type = 'system';
        }

        if (!isset(self::LOG_LEVELS[$level])) {
            $level = 'info';
        }

        // Create logger
        $logger = new Monolog($channel);
        $logLevel = self::LOG_LEVELS[$level];

        // Create log file handler with rotation
        $logFile = BP . '/var/log/' . self::LOG_DIR . '/' .
            str_replace('%Y-%m-%d', date('Y-m-d'), self::LOG_FORMATS[$type]);

        // Ensure log directory exists
        $this->createLogDirectory($logFile);

        // Configure log handler
        $handler = new RotatingFileHandler(
            $logFile,
            30,  // Keep 30 days of logs
            $logLevel
        );

        // Custom log format
        $dateFormat = 'Y-m-d H:i:s';
        $output = "[%datetime%] %channel%.%level_name%: %message% %context% %extra%\n";
        $formatter = new LineFormatter($output, $dateFormat);

        // Sanitize sensitive information
        $formatter->setJsonPrettyPrint(true);

        $handler->setFormatter($formatter);
        $logger->pushHandler($handler);

        return $logger;
    }

    /**
     * Create log directory if it doesn't exist
     *
     * @param string $logFile Full path to log file
     */
    private function createLogDirectory($logFile)
    {
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }

    /**
     * Log security-related events
     *
     * @param string $channel Log channel
     * @param string $message Log message
     * @param array $context Additional context
     */
    public function logSecurity($channel, $message, $context = [])
    {
        $logger = $this->create($channel, 'security', 'warning');
        $logger->warning($message, $this->sanitizeContext($context));
    }

    /**
     * Log performance-related events
     *
     * @param string $channel Log channel
     * @param string $message Log message
     * @param array $context Additional context
     */
    public function logPerformance($channel, $message, $context = [])
    {
        $logger = $this->create($channel, 'performance', 'info');
        $logger->info($message, $this->sanitizeContext($context));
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
