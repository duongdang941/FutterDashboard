<?php
/**
 * Copyright © Ecentura. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Ecentura\FutterDashboard\Controller\Upload;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Filesystem;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Store\Model\StoreManagerInterface;
use Ecentura\FutterDashboard\Helper\Upload as UploadHelper;
use Psr\Log\LoggerInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\Message\ManagerInterface;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class Compressed extends \Ecentura\FutterDashboard\Controller\AbstractDashboard implements HttpPostActionInterface
{
    /**
     * @var JsonFactory
     */
    protected $jsonFactory;

    /**
     * @var Filesystem
     */
    protected $filesystem;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    /**
     * @var UploadHelper
     */
    protected $uploadHelper;

    /**
     */
    protected $logger;

    /**
     * @param \Magento\Framework\App\Action\Context $context
     * @param \Magento\Customer\Model\Session $customerSession
     * @param RedirectFactory $resultRedirectFactory
     * @param PageFactory $resultPageFactory
     * @param ManagerInterface $messageManager
     * @param RoleHelper $roleHelper
     * @param JsonFactory $jsonFactory
     * @param Filesystem $filesystem
     * @param StoreManagerInterface $storeManager
     * @param UploadHelper $uploadHelper
     * @param LoggerInterface $logger
     */
    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Magento\Customer\Model\Session       $customerSession,
        RedirectFactory                       $resultRedirectFactory,
        PageFactory                           $resultPageFactory,
        ManagerInterface                      $messageManager,
        RoleHelper                            $roleHelper,
        JsonFactory                           $jsonFactory,
        Filesystem                            $filesystem,
        StoreManagerInterface                 $storeManager,
        UploadHelper                          $uploadHelper,
        LoggerInterface                       $logger
    )
    {
        parent::__construct($context, $customerSession, $resultRedirectFactory, $resultPageFactory, $messageManager, $roleHelper);
        $this->jsonFactory = $jsonFactory;
        $this->filesystem = $filesystem;
        $this->storeManager = $storeManager;
        $this->uploadHelper = $uploadHelper;
        $this->logger = $logger;
    }

    /**
     * Execute compressed upload action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $result = $this->jsonFactory->create();

        try {
            // Get compressed image data
            $compressedImage = $this->getRequest()->getParam('compressed_image');
            $field = $this->getRequest()->getParam('field', 'image');
            $rowId = $this->getRequest()->getParam('row_id');

            if (!$compressedImage) {
                return $result->setData([
                    'success' => false,
                    'message' => 'No compressed image data received'
                ]);
            }

            // Validate Base64 data
            if (!$this->isValidBase64Image($compressedImage)) {
                return $result->setData([
                    'success' => false,
                    'message' => 'Invalid Base64 image data'
                ]);
            }

            // Generate unique filename
            $filename = $this->generateUniqueFilename($field, $rowId);
            $filePath = $this->uploadHelper->getDashboardImagesPath() . $filename;

            // Save compressed image
            $mediaDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
            $absolutePath = $mediaDirectory->getAbsolutePath($filePath);

            // Ensure directory exists
            $mediaDirectory->create($this->uploadHelper->getDashboardImagesPath());

            // Decode and save Base64 data
            $imageData = base64_decode(preg_replace('#^data:image/[^;]+;base64,#', '', $compressedImage));

            if (file_put_contents($absolutePath, $imageData) === false) {
                throw new \Exception('Failed to save compressed image file');
            }

            // Generate file URL
            $mediaUrl = $this->storeManager->getStore()->getBaseUrl(\Magento\Framework\UrlInterface::URL_TYPE_MEDIA);
            $fileUrl = $mediaUrl . $filePath;

            $this->logger->info('Compressed image uploaded successfully', [
                'row_id' => $rowId,
                'field' => $field,
                'file_path' => $filePath,
                'file_size' => strlen($imageData)
            ]);

            return $result->setData([
                'success' => true,
                'file_path' => $filePath,
                'file_url' => $fileUrl,
                'file_name' => $filename,
                'compressed' => true
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Compressed image upload error: ' . $e->getMessage());
            return $result->setData([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Validate Base64 image data
     *
     * @param string $base64Data
     * @return bool
     */
    private function isValidBase64Image($base64Data)
    {
        // Check if it's a valid Base64 string
        if (!preg_match('/^data:image\/(jpeg|jpg|png|gif|webp);base64,/', $base64Data)) {
            return false;
        }

        // Check file size (max 10MB for compressed images)
        $imageData = base64_decode(preg_replace('#^data:image/[^;]+;base64,#', '', $base64Data));
        if (strlen($imageData) > 10 * 1024 * 1024) {
            return false;
        }

        return true;
    }

    /**
     * Generate unique filename
     *
     * @param string $field
     * @param string $rowId
     * @return string
     */
    private function generateUniqueFilename($field, $rowId)
    {
        $timestamp = time();
        $random = substr(md5(uniqid(rand(), true)), 0, 8);
        return "compressed_{$field}_{$rowId}_{$timestamp}_{$random}.jpg";
    }
}
