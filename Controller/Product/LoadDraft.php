<?php

namespace Ecentura\FutterDashboard\Controller\Product;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Session\SessionManagerInterface;
use Ecentura\FutterDashboard\Model\DraftFactory as DraftFactory;
use Psr\Log\LoggerInterface;

class LoadDraft extends Action
{
    /**
     * @var JsonFactory
     */
    protected $resultJsonFactory;

    /**
     * @var DraftResource
     */
    protected $draftFactory;

    /**
     * @var SessionManagerInterface
     */
    protected $sessionManager;

    /**
     */
    protected $logger;


    /**
     * LoadDraft constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param DraftResource $draftResource
     * @param SessionManagerInterface $sessionManager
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
            // Get session ID
            $sessionId = $this->sessionManager->getSessionId();

            if (empty($sessionId)) {
                $response = [
                    'error' => true,
                    'message' => __('Invalid session')
                ];
            } else {
                // Load draft data
                $draftData = $this->draftFactory->create()->load($sessionId, 'session_id')->getDraftData();


                if ($draftData) {
                    $formData = json_decode($draftData, true);

                    $response = [
                        'success' => true,
                        'draft_data' => $formData,
                        'message' => __('Draft data loaded successfully')
                    ];
                } else {
                    $response = [
                        'success' => true,
                        'draft_data' => null,
                        'message' => __('No draft data found')
                    ];
                }
            }

        } catch (\Exception $exception) {
            $this->logger->error('LoadDraft Error: ' . $exception->getMessage(), [
                'exception' => $exception,
                'request_data' => $this->getRequest()->getParams()
            ]);

            $response = [
                'error' => true,
                'message' => __('An error occurred while loading draft: %1', $exception->getMessage())
            ];
        }

        $resultJson = $this->resultJsonFactory->create();
        return $resultJson->setData($response);
    }


}
