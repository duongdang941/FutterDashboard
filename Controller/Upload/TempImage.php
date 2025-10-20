<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Upload;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\File\UploaderFactory;
use Magento\Framework\Filesystem;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Store\Model\StoreManagerInterface;
use Ecentura\FutterDashboard\Helper\Upload as UploadHelper;
use Psr\Log\LoggerInterface;

class TempImage implements HttpPostActionInterface, \Magento\Framework\App\CsrfAwareActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $jsonFactory;

    /**
     * @var UploaderFactory
     */
    protected $uploaderFactory;

    /**
     * @var Filesystem
     */
    protected $filesystem;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     */
    protected $logger;

    /**
     * @var UploadHelper
     */
    protected $uploadHelper;

    /**
     * @var \Magento\Framework\App\Action\Context
     */
    protected $context;

    /**
     * @param \Magento\Framework\App\Action\Context $context
     * @param JsonFactory $jsonFactory
     * @param UploaderFactory $uploaderFactory
     * @param Filesystem $filesystem
     * @param StoreManagerInterface $storeManager
     * @param UploadHelper $uploadHelper
     * @param LoggerInterface $logger
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        JsonFactory                           $jsonFactory,
        UploaderFactory                       $uploaderFactory,
        Filesystem                            $filesystem,
        StoreManagerInterface                 $storeManager,
        UploadHelper                          $uploadHelper,
        LoggerInterface                       $logger
    )
    {
        $this->context = $context;
        $this->jsonFactory = $jsonFactory;
        $this->uploaderFactory = $uploaderFactory;
        $this->filesystem = $filesystem;
        $this->storeManager = $storeManager;
        $this->uploadHelper = $uploadHelper;
        $this->logger = $logger;
    }

    /**
     * Execute temp image upload action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();

        try {
            $this->logger->info('Temp image upload request received', [
                'files' => $_FILES,
                'post' => $_POST,
                'get' => $_GET
            ]);

            // Check if file was uploaded
            if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                $this->logger->error('No file uploaded or upload error', [
                    'files' => $_FILES,
                    'error' => $_FILES['file']['error'] ?? 'No file'
                ]);
                return $result->setData([
                    'success' => false,
                    'message' => 'No file uploaded or upload error'
                ]);
            }

            // Get uploaded file
            $uploader = $this->uploaderFactory->create(['fileId' => 'file']);

            // Set allowed file extensions and MIME types from helper
            $uploader->setAllowedExtensions($this->uploadHelper->getAllowedExtensions());
            $uploader->setAllowRenameFiles(UploadHelper::ALLOW_RENAME_FILES);
            $uploader->setFilesDispersion(UploadHelper::FILES_DISPERSION);

            // Validate file
            $uploader->addValidateCallback('validate_image', $this, 'validateImage');

            // Set upload directory to temp folder
            $mediaDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
            $uploadPath = $this->uploadHelper->getTempUploadPath() . 'product/';
            $mediaDirectory->create($uploadPath);
            $absolutePath = $mediaDirectory->getAbsolutePath($uploadPath);

            // Upload file
            $uploadResult = $uploader->save($absolutePath);

            if ($uploadResult) {
                // Generate file URL and tmp_name
                $mediaUrl = $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
                $filePath = $uploadPath . $uploadResult['file'];
                $fileUrl = $mediaUrl . $filePath;

                $this->logger->info('Temp image uploaded successfully', [
                    'file_path' => $filePath,
                    'file_url' => $fileUrl,
                    'file_name' => $uploadResult['name']
                ]);

                return $result->setData([
                    'success' => true,
                    'tmp_name' => $filePath,
                    'url' => $fileUrl,
                    'file_name' => $uploadResult['name']
                ]);
            }

        } catch (\Exception $e) {
            $this->logger->error('Temp image upload error: ' . $e->getMessage());
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }

        return $result->setData([
            'success' => false,
            'message' => 'Upload failed'
        ]);
    }

    /**
     * Validate uploaded image
     *
     * @param string $filePath
     * @return bool
     * @throws \Exception
     */
    public function validateImage($filePath)
    {
        // Check file size from helper
        $maxSize = $this->uploadHelper->getMaxFileSize();
        if (filesize($filePath) > $maxSize) {
            throw new \Exception('File size exceeds ' . ($maxSize / 1024 / 1024) . 'MB limit');
        }

        // Check if file is a valid image
        $imageInfo = getimagesize($filePath);
        if (!$imageInfo) {
            throw new \Exception('Invalid image file');
        }

        // Check image dimensions from helper (skip if dimensions are 0 = unlimited)
        $dimensions = $this->uploadHelper->getMaxImageDimensions();
        if ($dimensions['width'] > 0 && $dimensions['height'] > 0) {
            if ($imageInfo[0] > $dimensions['width'] || $imageInfo[1] > $dimensions['height']) {
                throw new \Exception('Image dimensions exceed ' . $dimensions['width'] . 'x' . $dimensions['height'] . ' pixels');
            }
        }

        return true;
    }

    /**
     * Create exception in case CSRF validation failed.
     * Return null if default exception will suffice.
     *
     * @param \Magento\Framework\App\RequestInterface $request
     *
     * @return \Magento\Framework\App\Request\InvalidRequestException|null
     */
    public function createCsrfValidationException(\Magento\Framework\App\RequestInterface $request): ?\Magento\Framework\App\Request\InvalidRequestException
    {
        return null;
    }

    /**
     * Perform custom request validation.
     * Return null if default validation is needed.
     *
     * @param \Magento\Framework\App\RequestInterface $request
     *
     * @return bool|null
     */
    public function validateForCsrf(\Magento\Framework\App\RequestInterface $request): ?bool
    {
        return true; // Skip CSRF validation
    }
}
