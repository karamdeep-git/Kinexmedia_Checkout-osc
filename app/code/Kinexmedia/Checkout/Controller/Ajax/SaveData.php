<?php

namespace Kinexmedia\Checkout\Controller\Ajax;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Framework\Data\Form\FormKey\Validator as FormKeyValidator;

class SaveData extends Action implements HttpPostActionInterface, CsrfAwareActionInterface
{
    private $jsonFactory;
    private $checkoutSession;
    private $formKeyValidator;

    /**
     * @var CartRepositoryInterface
     */
    private $cartRepository;

    public function __construct(
        Context $context,
        JsonFactory $jsonFactory,
        CheckoutSession $checkoutSession,
        FormKeyValidator $formKeyValidator,
        CartRepositoryInterface $cartRepository
    ) {
        parent::__construct($context);
        $this->jsonFactory = $jsonFactory;
        $this->checkoutSession = $checkoutSession;
        $this->formKeyValidator = $formKeyValidator;
        $this->cartRepository = $cartRepository;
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
            $params = $this->getRequest()->getParams();

            if (isset($params['newsletter_subscribe'])) {
                $this->checkoutSession->setOscNewsletterSubscribe(
                    (bool) $params['newsletter_subscribe']
                );
            }

            if (array_key_exists('order_comment', $params)) {
                $comment = trim((string) $params['order_comment']);
                $this->checkoutSession->setOscOrderComment($comment);
                $quote = $this->checkoutSession->getQuote();
                if ($quote->getId()) {
                    $quote->setData('osc_order_comment', $comment !== '' ? $comment : null);
                    $this->cartRepository->save($quote);
                }
            }

            return $result->setData(['success' => true]);
        } catch (\Exception $e) {
            return $result->setData(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}
