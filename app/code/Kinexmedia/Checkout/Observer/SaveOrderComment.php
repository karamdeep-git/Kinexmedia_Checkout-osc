<?php

namespace Kinexmedia\Checkout\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer;
use Magento\Checkout\Model\Session as CheckoutSession;

class SaveOrderComment implements ObserverInterface
{
    private $checkoutSession;

    public function __construct(CheckoutSession $checkoutSession)
    {
        $this->checkoutSession = $checkoutSession;
    }

    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getOrder();
        if (!$order) {
            return;
        }

        $quote = $observer->getEvent()->getQuote();
        $comment = '';
        if ($quote) {
            $comment = trim((string) $quote->getData('osc_order_comment'));
        }
        if ($comment === '') {
            $comment = trim((string) $this->checkoutSession->getOscOrderComment());
        }

        if ($comment !== '') {
            $order->setCustomerNote($comment);
            $order->setCustomerNoteNotify(false);
            /*
             * Do not call addCommentToStatusHistory here: Magento\Sales\Model\Order\Payment::updateOrder()
             * already pushes getCustomerNote() into order status history when the payment is placed.
             * A second add here produced duplicate identical lines in Admin → Comments History.
             */
        }

        if ($quote) {
            $quote->setData('osc_order_comment', null);
        }
        $this->checkoutSession->unsOscOrderComment();
    }
}
