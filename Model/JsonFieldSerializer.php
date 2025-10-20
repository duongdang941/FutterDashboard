<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Model;

use Ecentura\FutterDashboard\Api\JsonFieldSerializerInterface;
use Psr\Log\LoggerInterface;

/**
 * JSON Field Serializer implementation
 * 
 * Handles serialization and deserialization of JSON fields
 * with proper error handling and validation
 */
class JsonFieldSerializer implements JsonFieldSerializerInterface
{
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Constructor
     *
     * @param LoggerInterface $logger
     */
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    /**
     * Serialize array data to JSON string
     *
     * @param array $data
     * @return string
     * @throws \InvalidArgumentException
     */
    public function serialize(array $data): string
    {
        if (empty($data)) {
            return '';
        }

        // Remove duplicates and filter out empty values
        $cleanData = array_values(array_unique(array_filter($data, function ($item) {
            return !empty($item) || $item === 0 || $item === '0';
        })));

        $json = json_encode($cleanData);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = 'JSON encoding error: ' . json_last_error_msg();
            $this->logger->error($error, ['data' => $data]);
            throw new \InvalidArgumentException($error);
        }

        return $json;
    }

    /**
     * Unserialize JSON string to array
     *
     * @param string|null $value
     * @return array
     * @throws \InvalidArgumentException
     */
    public function unserialize($value): array
    {
        if (empty($value) || $value === null) {
            return [];
        }

        if (!is_string($value)) {
            $this->logger->warning('Non-string value provided for JSON unserialization', [
                'value_type' => gettype($value),
                'value' => $value
            ]);
            return [];
        }

        $decoded = json_decode($value, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = 'JSON decoding error: ' . json_last_error_msg();
            $this->logger->error($error, ['json_string' => $value]);
            throw new \InvalidArgumentException($error);
        }

        // Ensure we return an array
        if (!is_array($decoded)) {
            $this->logger->warning('JSON decoded to non-array value', [
                'decoded_type' => gettype($decoded),
                'original_value' => $value
            ]);
            return [];
        }

        return $decoded;
    }

    /**
     * Validate JSON string
     *
     * @param string $value
     * @return bool
     */
    public function isValidJson(string $value): bool
    {
        if (empty($value)) {
            return true; // Empty string is considered valid (will be treated as empty array)
        }

        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Safe unserialize that doesn't throw exceptions
     * 
     * @param string|null $value
     * @return array
     */
    public function safeUnserialize($value): array
    {
        try {
            return $this->unserialize($value);
        } catch (\InvalidArgumentException $e) {
            $this->logger->warning('Safe unserialize failed, returning empty array', [
                'error' => $e->getMessage(),
                'value' => $value
            ]);
            return [];
        }
    }

    /**
     * Merge multiple JSON field arrays
     * 
     * @param array $jsonStrings
     * @return array
     */
    public function mergeJsonFields(array $jsonStrings): array
    {
        $merged = [];
        
        foreach ($jsonStrings as $jsonString) {
            $decoded = $this->safeUnserialize($jsonString);
            $merged = array_merge($merged, $decoded);
        }

        return array_unique($merged);
    }

    /**
     * Check if array contains specific item
     * 
     * @param string $jsonString
     * @param mixed $item
     * @return bool
     */
    public function jsonFieldContains(string $jsonString, $item): bool
    {
        $array = $this->safeUnserialize($jsonString);
        return in_array($item, $array, true);
    }

    /**
     * Add item to JSON field array
     * 
     * @param string $jsonString
     * @param mixed $item
     * @return string
     */
    public function addToJsonField(string $jsonString, $item): string
    {
        $array = $this->safeUnserialize($jsonString);
        
        if (!in_array($item, $array, true)) {
            $array[] = $item;
        }

        try {
            return $this->serialize($array);
        } catch (\InvalidArgumentException $e) {
            $this->logger->error('Failed to add item to JSON field', [
                'error' => $e->getMessage(),
                'original_json' => $jsonString,
                'item' => $item
            ]);
            return $jsonString; // Return original on failure
        }
    }

    /**
     * Remove item from JSON field array
     * 
     * @param string $jsonString
     * @param mixed $item
     * @return string
     */
    public function removeFromJsonField(string $jsonString, $item): string
    {
        $array = $this->safeUnserialize($jsonString);
        $array = array_values(array_diff($array, [$item]));

        try {
            return $this->serialize($array);
        } catch (\InvalidArgumentException $e) {
            $this->logger->error('Failed to remove item from JSON field', [
                'error' => $e->getMessage(),
                'original_json' => $jsonString,
                'item' => $item
            ]);
            return $jsonString; // Return original on failure
        }
    }
}