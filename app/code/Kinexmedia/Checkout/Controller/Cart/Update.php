<?php

namespace Kinexmedia\Checkout\Controller\Cart;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Api\CartItemRepositoryInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;
use Psr\Log\LoggerInterface;

class Update extends Action implements HttpPostActionInterface, CsrfAwareActionInterface
{
    private $jsonFactory;
    private $checkoutSession;
    private $cartItemRepository;
    private $logger;
    private $formKeyValidator;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        CheckoutSession $checkoutSession,
        CartItemRepositoryInterface $cartItemRepository,
        LoggerInterface $logger,
        FormKeyValidator $formKeyValidator
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->checkoutSession = $checkoutSession;
        $this->cartItemRepository = $cartItemRepository;
        $this->logger = $logger;
        $this->formKeyValidator = $formKeyValidator;
    }

    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return $this->formKeyValidator->validate($request);
    }

    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        $result = $this->jsonFactory->create();
        $result->setHttpResponseCode(403);
        $result->setData([
            'success' => false,
            'error' => 'Invalid Form Key. Please refresh the page.',
        ]);

        return new InvalidRequestException($result);
    }

    public function execute()
    {
        $result = $this->jsonFactory->create();

        try {
            $itemId = (int) $this->getRequest()->getParam('item_id');
            $qty = (float) $this->getRequest()->getParam('qty', 0);

            $quote = $this->checkoutSession->getQuote();
            $quoteId = $quote->getId();

            if ($qty <= 0) {
                $this->cartItemRepository->deleteById($quoteId, $itemId);

                $quote->collectTotals()->save();
                $remainingItems = $quote->getItemsCount();

                return $result->setData([
                    'success' => true,
                    'cartEmpty' => ($remainingItems == 0),
                    'message' => 'Item removed'
                ]);
            }

            $quoteItem = $quote->getItemById($itemId);
            if (!$quoteItem) {
                return $result->setData(['success' => false, 'error' => 'Item not found']);
            }

            $quoteItem->setQty($qty);
            $quote->collectTotals()->save();

            return $result->setData([
                'success' => true,
                'message' => 'Qty updated'
            ]);
        } catch (\Exception $e) {
            $this->logger->error('OSC Cart Update error: ' . $e->getMessage());
            return $result->setData(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
