<?php

namespace Kinexmedia\Checkout\Model;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class CheckoutConfigProvider implements ConfigProviderInterface
{
    private $scopeConfig;

    private static $configKeys = [
        'enabled'          => 'enable_osc',
        'guestCheckout'    => 'enable_guest_checkout',
        'ajaxUpdates'      => 'enable_ajax_updates',
        'inlineCartEdit'   => 'enable_inline_cart_edit',
        'coupon'           => 'enable_coupon',
        'newsletter'       => 'enable_newsletter',
        'orderComments'    => 'enable_order_comments',
    ];

    private static $fieldKeys = [
        'showFirstname' => 'show_firstname',
        'showLastname'  => 'show_lastname',
        'showCompany'   => 'show_company',
        'showStreet'    => 'show_street',
        'showCity'      => 'show_city',
        'showRegion'    => 'show_region',
        'showPostcode'  => 'show_postcode',
        'showCountry'   => 'show_country',
        'showTelephone' => 'show_telephone',
    ];

    public function __construct(
        ScopeConfigInterface $scopeConfig
    ) {
        $this->scopeConfig = $scopeConfig;
    }

    public function getConfig()
    {
        $settings = [];
        foreach (self::$configKeys as $jsKey => $configKey) {
            $settings[$jsKey] = (bool) $this->scopeConfig->getValue(
                'kinexmedia/checkout/' . $configKey,
                ScopeInterface::SCOPE_STORE
            );
        }

        $fields = [];
        foreach (self::$fieldKeys as $jsKey => $configKey) {
            $fields[$jsKey] = (bool) $this->scopeConfig->getValue(
                'kinexmedia/checkout/' . $configKey,
                ScopeInterface::SCOPE_STORE
            );
        }

        return [
            'oscSettings' => $settings,
            'oscFields'   => $fields,
        ];
    }
}
