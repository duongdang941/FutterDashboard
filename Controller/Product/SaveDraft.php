<?php

namespace Ecentura\FutterDashboard\Controller\Product;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Session\SessionManagerInterface;
use Ecentura\FutterDashboard\Model\DraftFactory as DraftFactory;
use Psr\Log\LoggerInterface;

class SaveDraft extends Action
{
    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * @var SessionManagerInterface
     */
    protected $sessionManager;

    /**
     */
    protected $logger;

    protected $draftFactory;

    /**
     * SaveDraft constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param DraftResource $draftResource
     * @param SessionManagerInterface $sessionManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context                 $context,
        JsonFactory             $resultJsonFactory,
        DraftFactory            $draftFactory,
        SessionManagerInterface $sessionManager,
        LoggerInterface         $logger
    )
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->draftFactory = $draftFactory;
        $this->sessionManager = $sessionManager;
        $this->logger = $logger;
        $this->logger = $logger;
    }

    /**
     * Execute action
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $response = [];

        try {
            // Get form data from request
            $formDataJson = $this->getRequest()->getParam('form_data');

            if (empty($formDataJson)) {
                $response = [
                    'error' => true,
                    'message' => __('No form data provided')
                ];
            } else {
                // Validate JSON format
                $formData = json_decode($formDataJson, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $response = [
                        'error' => true,
                        'message' => __('Invalid JSON format: %1', json_last_error_msg())
                    ];
                } else {
                    // Get session ID
                    $sessionId = $this->sessionManager->getSessionId();
                    if (empty($sessionId)) {
                        $response = [
                            'error' => true,
                            'message' => __('Invalid session')
                        ];
                    } else {
                        // For admin users, we'll use session-based identification
                        $customerId = null;

                        $draftModel = $this->draftFactory->create();

                        if ($customerId) {
                            $draftModel = $draftModel->load($customerId, 'customer_id');
                        } else {
                            $draftModel = $draftModel->load($sessionId, 'session_id');
                        }

                        $data = [
                            'customer_id' => $customerId,
                            'session_id' => $sessionId,
                            'draft_data' => $formDataJson,
                        ];


                        if ($draftModel->getId()) {
                            $draftModel->addData($data);
                        } else {
                            $draftModel->setData($data);
                        }

                        $draftModel->save();

                        $response = [
                            'success' => true,
                            'message' => __('Draft saved successfully')
                        ];
                    }
                }
            }

        } catch (\Exception $exception) {
            // Log the error for debugging
            $this->logger->error('SaveDraft Error: ' . $exception->getMessage(), [
                'exception' => $exception,
                'request_data' => $this->getRequest()->getParams()
            ]);

            $response = [
                'error' => true,
                'message' => __('An error occurred while saving draft: %1', $exception->getMessage())
            ];
        }

        $resultJson = $this->resultJsonFactory->create();

        return $resultJson->setData($response);
    }
}
