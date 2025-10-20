<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;

class Upload extends AbstractHelper
{
    /**
     * Upload Configuration Constants
     * Just modify these constants to change upload configuration
     */

    // File storage path
    const UPLOAD_BASE_PATH = 'futter/';
    const DASHBOARD_IMAGES_PATH = 'dashboard/images/';
    const PRODUCT_IMAGES_PATH = 'products/';
    const TEMP_UPLOAD_PATH = 'temp/';

    // File configuration
    const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    const MAX_FILE_SIZE = 52428800; // 50MB in bytes (increased to 50MB)
    const MAX_IMAGE_WIDTH = 0; // 0 = No size limit
    const MAX_IMAGE_HEIGHT = 0; // 0 = No size limit

    // Upload configuration
    const ALLOW_RENAME_FILES = true;
    const FILES_DISPERSION = true;

    /**
     * Get upload path for dashboard images
     *
     * @return string
     */
    public function getDashboardImagesPath()
    {
        return self::UPLOAD_BASE_PATH . self::DASHBOARD_IMAGES_PATH;
    }

    /**
     * Get upload path for product images
     *
     * @return string
     */
    public function getProductImagesPath()
    {
        return self::UPLOAD_BASE_PATH . self::PRODUCT_IMAGES_PATH;
    }

    /**
     * Get upload path for temp files
     *
     * @return string
     */
    public function getTempUploadPath()
    {
        return self::UPLOAD_BASE_PATH . self::TEMP_UPLOAD_PATH;
    }

    /**
     * Get allowed file extensions
     *
     * @return array
     */
    public function getAllowedExtensions()
    {
        return self::ALLOWED_EXTENSIONS;
    }

    /**
     * Get max file size
     *
     * @return int
     */
    public function getMaxFileSize()
    {
        return self::MAX_FILE_SIZE;
    }

    /**
     * Get max image dimensions
     *
     * @return array
     */
    public function getMaxImageDimensions()
    {
        return [
            'width' => self::MAX_IMAGE_WIDTH,
            'height' => self::MAX_IMAGE_HEIGHT
        ];
    }

    /**
     * Get upload configuration
     *
     * @return array
     */
    public function getUploadConfig()
    {
        return [
            'allowed_extensions' => self::ALLOWED_EXTENSIONS,
            'max_file_size' => self::MAX_FILE_SIZE,
            'max_image_width' => self::MAX_IMAGE_WIDTH,
            'max_image_height' => self::MAX_IMAGE_HEIGHT,
            'allow_rename_files' => self::ALLOW_RENAME_FILES,
            'files_dispersion' => self::FILES_DISPERSION,
            'dashboard_images_path' => $this->getDashboardImagesPath(),
            'product_images_path' => $this->getProductImagesPath(),
            'temp_upload_path' => $this->getTempUploadPath()
        ];
    }
}
