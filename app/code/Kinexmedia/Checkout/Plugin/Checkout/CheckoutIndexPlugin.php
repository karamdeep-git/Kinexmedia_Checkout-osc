<?php

namespace Kinexmedia\Checkout\Plugin\Checkout;

use Magento\Checkout\Controller\Index\Index;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Result\Page;
use Magento\Store\Model\ScopeInterface;

class CheckoutIndexPlugin
{
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Load OSC stylesheet and body class only when one-step checkout is enabled.
     * Otherwise default Magento checkout layout and theme CSS apply unchanged.
     */
    public function afterExecute(Index $subject, $result)
    {
        if (!$result instanceof Page) {
            return $result;
        }

        if (!$this->isOscEnabled()) {
            return $result;
        }

        $config = $result->getConfig();
        $config->addBodyClass('kx-osc-enabled');
        $config->addPageAsset('Kinexmedia_Checkout::css/onestepcheckout.css');

        return $result;
    }

    private function isOscEnabled(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_osc',
            ScopeInterface::SCOPE_STORE
        );
    }
}
