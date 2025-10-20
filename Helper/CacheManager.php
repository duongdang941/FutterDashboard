<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Helper;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;

class CacheManager extends AbstractHelper
{
    /**
     * Cache key prefix for the module
     */
    private const CACHE_PREFIX = 'ecentura_futter_dashboard_';

    /**
     * Default cache lifetime (1 hour)
     */
    private const DEFAULT_LIFETIME = 3600;

    /**
     * @var CacheInterface
     */
    private $cache;

    /**
     * @var SerializerInterface
     */
    private $serializer;

    /**
     * Constructor
     *
     * @param Context $context
     * @param CacheInterface $cache
     * @param SerializerInterface $serializer
     */
    public function __construct(
        Context             $context,
        CacheInterface      $cache,
        SerializerInterface $serializer
    )
    {
        $this->cache = $cache;
        $this->serializer = $serializer;
        parent::__construct($context);
    }

    /**
     * Get cached data
     *
     * @param string $key Unique cache key
     * @return mixed|false Cached data or false if not found
     */
    public function get($key)
    {
        $cacheKey = $this->getCacheKey($key);
        $cachedData = $this->cache->load($cacheKey);

        if ($cachedData === false) {
            return false;
        }

        return $this->serializer->unserialize($cachedData);
    }

    /**
     * Save data to cache
     *
     * @param string $key Unique cache key
     * @param mixed $data Data to cache
     * @param int|null $lifetime Cache lifetime in seconds
     * @param array $tags Optional cache tags
     */
    public function save($key, $data, $lifetime = null, $tags = [])
    {
        $cacheKey = $this->getCacheKey($key);
        $lifetime = $lifetime ?? self::DEFAULT_LIFETIME;
        $serializedData = $this->serializer->serialize($data);

        $this->cache->save(
            $serializedData,
            $cacheKey,
            array_merge(['ecentura_futter_dashboard'], $tags),
            $lifetime
        );
    }

    /**
     * Remove specific cache entry
     *
     * @param string $key Unique cache key
     */
    public function remove($key)
    {
        $cacheKey = $this->getCacheKey($key);
        $this->cache->remove($cacheKey);
    }

    /**
     * Clear all module-specific cache
     */
    public function clear()
    {
        $this->cache->clean(['ecentura_futter_dashboard']);
    }

    /**
     * Generate unique cache key with module prefix
     *
     * @param string $key Original key
     * @return string Prefixed cache key
     */
    private function getCacheKey($key)
    {
        return self::CACHE_PREFIX . md5($key);
    }

    /**
     * Get or set cached data with a callback
     *
     * @param string $key Unique cache key
     * @param callable $callback Function to generate data if not in cache
     * @param int|null $lifetime Cache lifetime in seconds
     * @param array $tags Optional cache tags
     * @return mixed Cached or freshly generated data
     */
    public function getOrSet($key, callable $callback, $lifetime = null, $tags = [])
    {
        $cachedData = $this->get($key);
        if ($cachedData !== false) {
            return $cachedData;
        }

        $data = $callback();
        $this->save($key, $data, $lifetime, $tags);
        return $data;
    }
}
