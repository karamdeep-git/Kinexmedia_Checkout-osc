<?php

namespace Kinexmedia\Checkout\Plugin\Checkout;

use Magento\Checkout\Helper\Data as CheckoutHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class GuestCheckoutPlugin
{
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function afterIsAllowedGuestCheckout(CheckoutHelper $subject, $result, $quote, $storeId = null)
    {
        $oscEnabled = (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_osc',
            ScopeInterface::SCOPE_STORE
        );

        if (!$oscEnabled) {
            return $result;
        }

        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_guest_checkout',
            ScopeInterface::SCOPE_STORE
        );
    }
}
