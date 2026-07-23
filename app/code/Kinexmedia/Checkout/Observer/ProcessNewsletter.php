<?php

namespace Kinexmedia\Checkout\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Newsletter\Model\SubscriberFactory;
use Psr\Log\LoggerInterface;

class ProcessNewsletter implements ObserverInterface
{
    private $checkoutSession;
    private $subscriberFactory;
    private $logger;

    public function __construct(
        CheckoutSession $checkoutSession,
        SubscriberFactory $subscriberFactory,
        LoggerInterface $logger
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->subscriberFactory = $subscriberFactory;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        $shouldSubscribe = $this->checkoutSession->getOscNewsletterSubscribe();
        if (!$shouldSubscribe) {
            return;
        }

        $order = $observer->getEvent()->getOrder();
        if (!$order) {
            return;
        }

        $email = $order->getCustomerEmail();
        if (empty($email)) {
            return;
        }

        try {
            $this->subscriberFactory->create()->subscribe($email);
        } catch (\Exception $e) {
            $this->logger->error('OSC Newsletter subscription failed: ' . $e->getMessage());
        }

        $this->checkoutSession->unsOscNewsletterSubscribe();
    }
}
