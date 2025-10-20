<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Api;

/**
 * Interface for JSON field serialization/deserialization
 */
interface JsonFieldSerializerInterface
{
    /**
     * Serialize array data to JSON string
     *
     * @param array $data
     * @return string
     * @throws \InvalidArgumentException
     */
    public function serialize(array $data): string;

    /**
     * Unserialize JSON string to array
     *
     * @param string|null $value
     * @return array
     * @throws \InvalidArgumentException
     */
    public function unserialize($value): array;

    /**
     * Validate JSON string
     *
     * @param string $value
     * @return bool
     */
    public function isValidJson(string $value): bool;
}