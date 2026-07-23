<?php

namespace Kinexmedia\Checkout\Plugin\Checkout;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class LayoutProcessorPlugin
{
    private $scopeConfig;

    private static $fieldMap = [
        'show_firstname' => 'firstname',
        'show_lastname'  => 'lastname',
        'show_company'   => 'company',
        'show_street'    => 'street',
        'show_city'      => 'city',
        'show_region'    => 'region_id',
        'show_postcode'  => 'postcode',
        'show_country'   => 'country_id',
        'show_telephone' => 'telephone',
    ];

    /**
     * Checkout address field order: names, street block, country/state, zip/city, phone/company (OSC layout).
     *
     * @var array<string, int>
     */
    private static $oscAddressFieldSortOrder = [
        'prefix'     => 8,
        'firstname'  => 10,
        'middlename' => 11,
        'lastname'   => 12,
        'suffix'     => 13,
        'street'     => 30,
        'country_id' => 40,
        'region_id'  => 50,
        'region'     => 50,
        'postcode'   => 60,
        'city'       => 70,
        'telephone'  => 80,
        'company'    => 90,
        'fax'        => 95,
        'vat_id'     => 100,
    ];

    public function __construct(
        ScopeConfigInterface $scopeConfig
    ) {
        $this->scopeConfig = $scopeConfig;
    }

    public function afterProcess(
        \Magento\Checkout\Block\Checkout\LayoutProcessor $subject,
        array $jsLayout
    ) {
        if (!$this->isOscEnabled()) {
            return $jsLayout;
        }

        $jsLayout = $this->swapRootTemplate($jsLayout);
        $jsLayout = $this->addOscTopAlerts($jsLayout);
        $jsLayout = $this->applyOscPaymentTemplate($jsLayout);
        $jsLayout = $this->swapSidebarTemplate($jsLayout);
        $jsLayout = $this->removeProgressBar($jsLayout);
        $jsLayout = $this->addOscComponents($jsLayout);
        $jsLayout = $this->addSidebarPlaceOrder($jsLayout);
        $jsLayout = $this->addBillingAddressSection($jsLayout);
        $jsLayout = $this->applyFeatureToggles($jsLayout);
        $jsLayout = $this->applyOscSummaryLayout($jsLayout);
        $jsLayout = $this->removeCheckoutFieldTooltips($jsLayout);
        $jsLayout = $this->applyOscGuestEmailTemplate($jsLayout);
        $jsLayout = $this->applyFieldVisibility($jsLayout);
        $jsLayout = $this->applyOscAddressFieldSortOrder($jsLayout);
        $jsLayout = $this->ensureOscCheckoutHasThreeStreetLines($jsLayout);
        $jsLayout = $this->syncStreetLineVisibilityWithStoreConfig($jsLayout);
        $jsLayout = $this->cloneShippingFieldsetToBillingSection($jsLayout);
        $jsLayout = $this->removePaymentBillingAddressBlocks($jsLayout);
        $jsLayout = $this->applyInlineCartEdit($jsLayout);

        return $jsLayout;
    }

    private function isOscEnabled(): bool
    {
        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/enable_osc',
            ScopeInterface::SCOPE_STORE
        );
    }

    private function swapRootTemplate(array $jsLayout): array
    {
        if (isset($jsLayout['components']['checkout']['config'])) {
            $jsLayout['components']['checkout']['config']['template'] =
                'Kinexmedia_Checkout/onestep';
        }

        return $jsLayout;
    }

    /**
     * Top-of-page alert region (payment / agreements / shipping messages from sidebar place order).
     */
    private function addOscTopAlerts(array $jsLayout): array
    {
        if (!isset($jsLayout['components']['checkout']['children'])) {
            return $jsLayout;
        }
        $children = &$jsLayout['components']['checkout']['children'];
        if (isset($children['osc-top-alerts'])) {
            return $jsLayout;
        }
        $children['osc-top-alerts'] = [
            'component'   => 'Kinexmedia_Checkout/js/view/osc-top-alerts',
            'displayArea' => 'osc-top-alerts',
            'sortOrder'   => '8',
        ];

        return $jsLayout;
    }

    private function applyOscPaymentTemplate(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']['payment']
            ['config']
        )) {
            return $jsLayout;
        }

        $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']['payment']
            ['config']['template'] = 'Kinexmedia_Checkout/payment';

        return $jsLayout;
    }

    /**
     * Magento places checkout.errors under payment; OSC payment.html has no messages region, so errors
     * render in the wrong column. Attach the same component to checkout root "messages" (top of onestep).
     */
    private function moveCheckoutErrorsToCheckoutRoot(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']['payment']['children']
        )) {
            return $jsLayout;
        }
        $paymentChildren = &$jsLayout['components']['checkout']['children']['steps']['children']['billing-step']['children']['payment']['children'];
        if (!isset($paymentChildren['checkout.errors'])) {
            return $jsLayout;
        }
        $errors = $paymentChildren['checkout.errors'];
        unset($paymentChildren['checkout.errors']);

        $checkoutChildren = &$jsLayout['components']['checkout']['children'];
        if (!isset($checkoutChildren['osc-moved-checkout-errors'])) {
            $checkoutChildren['osc-moved-checkout-errors'] = $errors;
            $checkoutChildren['osc-moved-checkout-errors']['displayArea'] = 'messages';
        }

        return $jsLayout;
    }

    private function swapSidebarTemplate(array $jsLayout): array
    {
        if (isset($jsLayout['components']['checkout']['children']['sidebar']['config'])) {
            $jsLayout['components']['checkout']['children']['sidebar']['config']['template'] =
                'Kinexmedia_Checkout/sidebar';
        }

        return $jsLayout;
    }

    private function removeProgressBar(array $jsLayout): array
    {
        if (isset($jsLayout['components']['checkout']['children']['progressBar'])) {
            unset($jsLayout['components']['checkout']['children']['progressBar']);
        }
        if (isset($jsLayout['components']['checkout']['children']['estimation'])) {
            unset($jsLayout['components']['checkout']['children']['estimation']);
        }

        return $jsLayout;
    }

    private function addOscComponents(array $jsLayout): array
    {
        $stepsChildren = &$jsLayout['components']['checkout']['children']['steps']['children'];

        if ($this->getConfigFlag('enable_newsletter')) {
            $stepsChildren['newsletter'] = [
                'component'   => 'Kinexmedia_Checkout/js/view/newsletter',
                'displayArea' => 'newsletter',
                'config'      => [
                    'template' => 'Kinexmedia_Checkout/newsletter',
                ],
                'sortOrder'   => '300',
            ];
        }

        // Order comment is attached under sidebar summary in applyOscSummaryLayout().

        return $jsLayout;
    }

    private function addSidebarPlaceOrder(array $jsLayout): array
    {
        $sidebarChildren = &$jsLayout['components']['checkout']['children']['sidebar']['children'];

        $sidebarChildren['osc-place-order'] = [
            'component'   => 'Kinexmedia_Checkout/js/view/sidebar-place-order',
            'displayArea' => 'summary',
            'config'      => [
                'template' => 'Kinexmedia_Checkout/sidebar-place-order',
            ],
            'sortOrder'   => '999',
        ];

        return $jsLayout;
    }

    private function addBillingAddressSection(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']
        )) {
            return $jsLayout;
        }

        $shippingChildren = &$jsLayout['components']['checkout']['children']['steps']['children']
            ['shipping-step']['children']['shippingAddress']['children'];

        $shippingChildren['billing-address-section'] = [
            'component'   => 'Kinexmedia_Checkout/js/view/billing-address-section',
            'displayArea' => 'billing-address-section',
            'config'      => [
                'template' => 'Kinexmedia_Checkout/billing-address-section',
            ],
            'sortOrder'   => '500',
        ];

        return $jsLayout;
    }

    private function applyFeatureToggles(array $jsLayout): array
    {
        if (!$this->getConfigFlag('enable_coupon')) {
            if (isset(
                $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']
                ['children']['payment']['children']['afterMethods']['children']
            )) {
                $path = &$jsLayout['components']['checkout']['children']['steps']['children']
                    ['billing-step']['children']['payment']['children']['afterMethods']['children'];
                if (isset($path['discount'])) {
                    unset($path['discount']);
                }
            }
            if (isset(
                $jsLayout['components']['checkout']['children']['sidebar']['children']['summary']
                ['children']['itemsBefore']['children']['discount']
            )) {
                unset(
                    $jsLayout['components']['checkout']['children']['sidebar']['children']['summary']
                    ['children']['itemsBefore']['children']['discount']
                );
            }
        }

        return $jsLayout;
    }

    /**
     * Sidebar stack: cart → apply discount → totals → order comment (matches OSC UX).
     * Coupon form is moved from payment into summary; totals row order is normalized.
     */
    private function applyOscSummaryLayout(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['sidebar']['children']['summary'],
            $jsLayout['components']['checkout']['children']['sidebar']['children']['summary']['children']
        )) {
            return $jsLayout;
        }

        $summary = &$jsLayout['components']['checkout']['children']['sidebar']['children']['summary'];
        $summary['config'] = is_array($summary['config'] ?? null) ? $summary['config'] : [];
        $summary['config']['template'] = 'Kinexmedia_Checkout/summary';

        $children = &$summary['children'];

        $this->ensureSummaryCartItemsPresent($children);

        if (isset($children['cart_items']) && is_array($children['cart_items'])) {
            $children['cart_items']['sortOrder'] = '10';
            $children['cart_items']['component'] = 'Kinexmedia_Checkout/js/view/summary/cart-items';
            $children['cart_items']['config'] = is_array($children['cart_items']['config'] ?? null)
                ? $children['cart_items']['config'] : [];
            $children['cart_items']['config']['template'] = 'Kinexmedia_Checkout/summary/cart-items';
            unset($children['cart_items']['config']['componentDisabled']);
            $children['cart_items']['config']['visible'] = true;
        }

        if (!isset($children['itemsBefore']) || !is_array($children['itemsBefore'])) {
            $children['itemsBefore'] = [
                'component' => 'uiComponent',
                'children'  => [],
            ];
        }
        $children['itemsBefore']['sortOrder'] = '20';
        if (!isset($children['itemsBefore']['children']) || !is_array($children['itemsBefore']['children'])) {
            $children['itemsBefore']['children'] = [];
        }

        if (isset($children['totals']) && is_array($children['totals'])) {
            $children['totals']['sortOrder'] = '30';
        }

        if (!isset($children['itemsAfter']) || !is_array($children['itemsAfter'])) {
            $children['itemsAfter'] = [
                'component' => 'uiComponent',
                'children'  => [],
            ];
        }
        $children['itemsAfter']['sortOrder'] = '40';
        if (!isset($children['itemsAfter']['children']) || !is_array($children['itemsAfter']['children'])) {
            $children['itemsAfter']['children'] = [];
        }

        if ($this->getConfigFlag('enable_coupon')
            && isset(
                $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']
                ['children']['payment']['children']['afterMethods']['children']['discount']
            )) {
            $discount = $jsLayout['components']['checkout']['children']['steps']['children']
                ['billing-step']['children']['payment']['children']['afterMethods']['children']['discount'];
            unset(
                $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']
                ['children']['payment']['children']['afterMethods']['children']['discount']
            );
            $discount['config'] = is_array($discount['config'] ?? null) ? $discount['config'] : [];
            $discount['config']['template'] = 'Kinexmedia_Checkout/summary/discount';
            $this->removeDisabledCouponRecaptchaFromDiscount($discount);
            $children['itemsBefore']['children']['discount'] = $discount;
        }

        if ($this->getConfigFlag('enable_order_comments')) {
            $children['itemsAfter']['children']['order-comments'] = [
                'component' => 'Kinexmedia_Checkout/js/view/order-comments',
                'config'    => [
                    'template' => 'Kinexmedia_Checkout/order-comments',
                ],
                'sortOrder'   => '10',
            ];
        }

        if (isset($children['totals']['children']) && is_array($children['totals']['children'])) {
            $this->applyOscCheckoutTotalsSortOrder($children['totals']['children']);
            $this->applyOscCheckoutTotalsLabels($children['totals']['children']);
        }

        return $this->applyOscSummaryCartItemPresentation($jsLayout);
    }

    /**
     * Themes / third-party modules sometimes drop summary.cart_items from jsLayout; discount then appears first
     * with no cart block. Restore the same branch shape as Magento_Checkout checkout_index_index.
     */
    private function ensureSummaryCartItemsPresent(array &$summaryChildren): void
    {
        $hasCart = isset($summaryChildren['cart_items']) && is_array($summaryChildren['cart_items']);
        $hasDetails = $hasCart
            && isset($summaryChildren['cart_items']['children']['details'])
            && is_array($summaryChildren['cart_items']['children']['details']);

        if ($hasCart && $hasDetails) {
            return;
        }

        $summaryChildren['cart_items'] = $this->getDefaultSummaryCartItemsBranch();
    }

    /**
     * Default Magento checkout sidebar cart-items UI branch (OSC swaps templates/components afterward).
     *
     * @return array<string, mixed>
     */
    private function getDefaultSummaryCartItemsBranch(): array
    {
        return [
            'component' => 'Kinexmedia_Checkout/js/view/summary/cart-items',
            'sortOrder' => '10',
            'config'    => [
                'template' => 'Kinexmedia_Checkout/summary/cart-items',
            ],
            'children'  => [
                'details' => [
                    // Lets getRegion(getItemRenderer()) resolve for minicart-style/cached cart-items.html
                    'displayArea' => 'defaultRenderer',
                    'component' => 'Magento_Checkout/js/view/summary/item/details',
                    'config'    => [
                        'template' => 'Magento_Checkout/summary/item/details',
                    ],
                    'children'  => [
                        'thumbnail' => [
                            'component'   => 'Magento_Checkout/js/view/summary/item/details/thumbnail',
                            'displayArea' => 'before_details',
                            'config'      => [
                                'displayArea' => 'before_details',
                                'template'    => 'Magento_Checkout/summary/item/details/thumbnail',
                            ],
                        ],
                        'subtotal'  => [
                            'component'   => 'Magento_Checkout/js/view/summary/item/details/subtotal',
                            'displayArea' => 'after_details',
                            'config'      => [
                                'displayArea' => 'after_details',
                                'template'    => 'Magento_Checkout/summary/item/details/subtotal',
                            ],
                        ],
                        'message'   => [
                            'component'   => 'Magento_Checkout/js/view/summary/item/details/message',
                            'displayArea' => 'item_message',
                            'config'      => [
                                'displayArea' => 'item_message',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Summary cart line: custom item row + square thumb (always on for OSC — not tied to inline cart edit).
     */
    private function applyOscSummaryCartItemPresentation(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['sidebar']['children']['summary']
            ['children']['cart_items']['children']['details']
        )) {
            return $jsLayout;
        }

        $detailsPath = &$jsLayout['components']['checkout']['children']['sidebar']['children']['summary']
            ['children']['cart_items']['children']['details'];

        if (!is_array($detailsPath)) {
            return $jsLayout;
        }

        $detailsPath['component'] = 'Kinexmedia_Checkout/js/view/summary/cart-item-details';
        $detailsPath['config'] = is_array($detailsPath['config'] ?? null) ? $detailsPath['config'] : [];
        $detailsPath['config']['template'] = 'Kinexmedia_Checkout/summary/cart-item-details';
        $detailsPath['displayArea'] = 'defaultRenderer';

        if (isset($detailsPath['children']['thumbnail']) && is_array($detailsPath['children']['thumbnail'])) {
            $detailsPath['children']['thumbnail']['config'] = is_array(
                $detailsPath['children']['thumbnail']['config'] ?? null
            ) ? $detailsPath['children']['thumbnail']['config'] : [];
            $detailsPath['children']['thumbnail']['config']['template'] =
                'Kinexmedia_Checkout/summary/item/thumbnail';
        }

        // Core adds item line subtotal in after_details — duplicates our .osc-summary-line-total price.
        if (isset($detailsPath['children']['subtotal'])) {
            unset($detailsPath['children']['subtotal']);
        }

        return $jsLayout;
    }

    /**
     * @param array<string, mixed> $totalsChildren
     */
    private function applyOscCheckoutTotalsSortOrder(array &$totalsChildren): void
    {
        $order = [
            'subtotal'          => 10,
            'shipping'          => 20,
            'discount'          => 25,
            'before_grandtotal' => 27,
            'tax'               => 30,
            'weee'              => 35,
            'weee_fpt'          => 35,
            'grand-total'       => 100,
        ];
        foreach ($order as $key => $sortOrder) {
            if (isset($totalsChildren[$key]) && is_array($totalsChildren[$key])) {
                $totalsChildren[$key]['sortOrder'] = (string) $sortOrder;
            }
        }
    }

    /**
     * @param array<string, mixed> $totalsChildren
     */
    private function applyOscCheckoutTotalsLabels(array &$totalsChildren): void
    {
        if (isset($totalsChildren['subtotal']['config']) && is_array($totalsChildren['subtotal']['config'])) {
            $totalsChildren['subtotal']['config']['title'] = 'Subtotal';
        }
        if (isset($totalsChildren['shipping']['config']) && is_array($totalsChildren['shipping']['config'])) {
            $totalsChildren['shipping']['config']['title'] = 'Shipping & Handling';
        }
        if (isset($totalsChildren['grand-total']['config']) && is_array($totalsChildren['grand-total']['config'])) {
            $totalsChildren['grand-total']['config']['title'] = 'Grand Total';
        }
        if (isset($totalsChildren['tax']['config']) && is_array($totalsChildren['tax']['config'])) {
            $totalsChildren['tax']['config']['title'] = 'Tax';
        }
    }

    private function removeCheckoutFieldTooltips(array $jsLayout): array
    {
        if (!isset($jsLayout['components']['checkout']['children'])) {
            return $jsLayout;
        }
        $this->unsetEmailAndTelephoneTooltips($jsLayout['components']['checkout']['children']);

        return $jsLayout;
    }

    private function unsetEmailAndTelephoneTooltips(array &$node): void
    {
        foreach ($node as $key => &$child) {
            if (!is_array($child)) {
                continue;
            }
            if ($key === 'customer-email' && isset($child['config']['tooltip'])) {
                unset($child['config']['tooltip']);
            }
            $this->unsetEmailAndTelephoneTooltips($child);
        }
        unset($child);
    }

    private function applyOscGuestEmailTemplate(array $jsLayout): array
    {
        if (!isset($jsLayout['components']['checkout']['children'])) {
            return $jsLayout;
        }
        $this->setOscEmailTemplateOnCustomerEmail($jsLayout['components']['checkout']['children']);

        return $jsLayout;
    }

    private function setOscEmailTemplateOnCustomerEmail(array &$node): void
    {
        foreach ($node as $key => &$child) {
            if (!is_array($child)) {
                continue;
            }
            if ($key === 'customer-email'
                && ($child['component'] ?? '') === 'Magento_Checkout/js/view/form/element/email') {
                $child['config'] = is_array($child['config'] ?? null) ? $child['config'] : [];
                $child['config']['template'] = 'Kinexmedia_Checkout/form/element/email';
            }
            $this->setOscEmailTemplateOnCustomerEmail($child);
        }
        unset($child);
    }

    private function cloneShippingFieldsetToBillingSection(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']
        )) {
            return $jsLayout;
        }

        $shippingChildren = &$jsLayout['components']['checkout']['children']['steps']['children']
            ['shipping-step']['children']['shippingAddress']['children'];

        if (!isset(
            $shippingChildren['shipping-address-fieldset'],
            $shippingChildren['billing-address-section']
        )) {
            return $jsLayout;
        }

        $fieldset = $shippingChildren['shipping-address-fieldset'];
        $cloned = json_decode(json_encode($fieldset), true);
        $cloned = $this->replaceLayoutAddressScope($cloned, 'shippingAddress', 'billingAddress');

        $cloned['displayArea'] = 'osc-billing-fields';
        if (isset($cloned['name'])) {
            $cloned['name'] = 'osc-billing-address-fieldset';
        }

        if (!isset($shippingChildren['billing-address-section']['children'])
            || !is_array($shippingChildren['billing-address-section']['children'])) {
            $shippingChildren['billing-address-section']['children'] = [];
        }
        $shippingChildren['billing-address-section']['children']['osc-billing-address-fieldset'] = $cloned;

        return $jsLayout;
    }

    /**
     * Apply storefront row order: first/last name, street, country/state, zip/city, phone/company.
     */
    private function applyOscAddressFieldSortOrder(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']
        ) || !is_array(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']
        )) {
            return $jsLayout;
        }

        $children = &$jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children'];

        $fallback = 200;
        foreach ($children as $fieldCode => &$config) {
            if (!is_array($config)) {
                continue;
            }
            if (isset(self::$oscAddressFieldSortOrder[$fieldCode])) {
                $config['sortOrder'] = self::$oscAddressFieldSortOrder[$fieldCode];
            } elseif (!isset($config['sortOrder'])) {
                $config['sortOrder'] = $fallback++;
            } else {
                $config['sortOrder'] = (int) $config['sortOrder'] + 300;
            }
        }
        unset($config);

        return $jsLayout;
    }

    /**
     * OSC checkout shows three street inputs; clone additional-line config when the store only defines one or two.
     */
    private function ensureOscCheckoutHasThreeStreetLines(array $jsLayout): array
    {
        if (!$this->getConfigFlag('show_street')) {
            return $jsLayout;
        }

        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']['street']
        )) {
            return $jsLayout;
        }

        $streetGroup = &$jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']['street'];

        if (!isset($streetGroup['children']) || !is_array($streetGroup['children'])) {
            return $jsLayout;
        }

        $streetChildren = &$streetGroup['children'];
        $parentLabel = $streetGroup['label'] ?? __('Street Address');
        $targetCount = 3;

        while ($this->countNumericStreetLines($streetChildren) < $targetCount) {
            $lastIdx = $this->getMaxNumericStreetIndex($streetChildren);
            if ($lastIdx === null) {
                break;
            }
            $lastKey = $this->getStreetLineKey($streetChildren, $lastIdx);
            if ($lastKey === null || !isset($streetChildren[$lastKey]) || !is_array($streetChildren[$lastKey])) {
                break;
            }

            $newIdx = $lastIdx + 1;
            $newLine = json_decode(json_encode($streetChildren[$lastKey]), true);
            if (!is_array($newLine)) {
                break;
            }

            $newLine['dataScope'] = $newIdx;
            unset($newLine['value']);
            $newLine['validation'] = [];
            $newLine['visible'] = true;
            $newLine['additionalClasses'] = 'additional';
            $newLine['label'] = __('%1: Line %2', $parentLabel, $newIdx + 1);

            $streetChildren[$newIdx] = $newLine;
        }

        return $jsLayout;
    }

    /**
     * @param array<mixed> $streetChildren
     */
    private function countNumericStreetLines(array $streetChildren): int
    {
        $n = 0;
        foreach (array_keys($streetChildren) as $k) {
            if (is_numeric($k)) {
                $n++;
            }
        }

        return $n;
    }

    /**
     * @param array<mixed> $streetChildren
     */
    private function getMaxNumericStreetIndex(array $streetChildren): ?int
    {
        $max = null;
        foreach (array_keys($streetChildren) as $k) {
            if (is_numeric($k)) {
                $i = (int) $k;
                $max = $max === null ? $i : max($max, $i);
            }
        }

        return $max;
    }

    /**
     * @param array<mixed> $streetChildren
     * @return string|int|null
     */
    private function getStreetLineKey(array $streetChildren, int $index)
    {
        foreach (array_keys($streetChildren) as $k) {
            if (is_numeric($k) && (int) $k === $index) {
                return $k;
            }
        }

        return null;
    }

    /**
     * Hide extra street inputs per store config; OSC always shows at least three lines when available.
     */
    private function syncStreetLineVisibilityWithStoreConfig(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']['street']['children']
        ) || !is_array(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']['street']['children']
        )) {
            return $jsLayout;
        }

        $storeMax = (int) $this->scopeConfig->getValue(
            'customer/address/street_lines',
            ScopeInterface::SCOPE_STORE
        );
        if ($storeMax < 1) {
            $storeMax = 1;
        }

        $streetChildren = &$jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']['street']['children'];

        if (!$this->getConfigFlag('show_street')) {
            foreach ($streetChildren as $index => &$lineConfig) {
                if (!is_array($lineConfig) || !is_numeric($index)) {
                    continue;
                }
                $lineConfig['visible'] = false;
                if (isset($lineConfig['validation'])) {
                    $lineConfig['validation'] = [];
                }
            }
            unset($lineConfig);

            return $jsLayout;
        }

        $oscMinLines = 3;
        $maxLines = max($storeMax, $oscMinLines);

        $lineCount = $this->countNumericStreetLines($streetChildren);
        if ($lineCount > 0) {
            $maxLines = min($maxLines, $lineCount);
        }

        foreach ($streetChildren as $index => &$lineConfig) {
            if (!is_array($lineConfig)) {
                continue;
            }
            if (!is_numeric($index)) {
                continue;
            }
            if ((int) $index >= $maxLines) {
                $lineConfig['visible'] = false;
                if (isset($lineConfig['validation'])) {
                    $lineConfig['validation'] = [];
                }
            } else {
                $lineConfig['visible'] = true;
            }
        }
        unset($lineConfig);

        return $jsLayout;
    }

    private function replaceLayoutAddressScope($node, string $from, string $to)
    {
        if (is_array($node)) {
            foreach ($node as $key => $value) {
                $node[$key] = $this->replaceLayoutAddressScope($value, $from, $to);
            }

            return $node;
        }
        if (is_string($node)) {
            return $this->replaceShippingDataScopeString($node, $from, $to);
        }

        return $node;
    }

    private function replaceShippingDataScopeString(string $value, string $from, string $to): string
    {
        if (strpos($value, 'checkout.steps') !== false) {
            return $value;
        }
        if ($value === $from) {
            return $to;
        }

        return str_replace($from . '.', $to . '.', $value);
    }

    private function removePaymentBillingAddressBlocks(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['billing-step']
            ['children']['payment']
        )) {
            return $jsLayout;
        }
        $payment = &$jsLayout['components']['checkout']['children']['steps']['children']
            ['billing-step']['children']['payment'];
        $this->removeBillingAddressChildRecursive($payment);

        return $jsLayout;
    }

    private function removeBillingAddressChildRecursive(array &$node): void
    {
        if (isset($node['children']['billing-address'])) {
            unset($node['children']['billing-address']);
        }
        if (!isset($node['children']) || !is_array($node['children'])) {
            return;
        }
        foreach ($node['children'] as &$child) {
            if (is_array($child)) {
                $this->removeBillingAddressChildRecursive($child);
            }
        }
        unset($child);
    }

    private function applyFieldVisibility(array $jsLayout): array
    {
        if (!isset(
            $jsLayout['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children']
        )) {
            return $jsLayout;
        }

        $shippingFields = &$jsLayout['components']['checkout']['children']['steps']['children']
            ['shipping-step']['children']['shippingAddress']['children']['shipping-address-fieldset']['children'];

        if (!is_array($shippingFields)) {
            return $jsLayout;
        }

        foreach (self::$fieldMap as $configKey => $layoutField) {
            if (!$this->getConfigFlag($configKey) && isset($shippingFields[$layoutField])) {
                $shippingFields[$layoutField]['visible'] = false;
                if (isset($shippingFields[$layoutField]['validation'])) {
                    $shippingFields[$layoutField]['validation'] = [];
                }
            }
        }

        // Storefront group template ignores parent group visible — hide each street line explicitly.
        if (!$this->getConfigFlag('show_street')
            && isset($shippingFields['street']['children'])
            && is_array($shippingFields['street']['children'])) {
            foreach ($shippingFields['street']['children'] as $lineKey => &$lineCfg) {
                if (!is_array($lineCfg) || !is_numeric($lineKey)) {
                    continue;
                }
                $lineCfg['visible'] = false;
                if (isset($lineCfg['validation'])) {
                    $lineCfg['validation'] = [];
                }
            }
            unset($lineCfg);
        }

        if (!$this->getConfigFlag('show_region') && isset($shippingFields['region'])) {
            $shippingFields['region']['visible'] = false;
            if (isset($shippingFields['region']['validation'])) {
                $shippingFields['region']['validation'] = [];
            }
        }

        if (isset($shippingFields['street']) && is_array($shippingFields['street'])) {
            $shippingFields['street']['config'] = is_array($shippingFields['street']['config'] ?? null)
                ? $shippingFields['street']['config'] : [];
            $shippingFields['street']['config']['template'] = 'Kinexmedia_Checkout/ui/group/osc-street-group';
        }

        return $jsLayout;
    }

    private function applyInlineCartEdit(array $jsLayout): array
    {
        // Inline qty/remove is toggled in cart-item-details via checkoutConfig.oscSettings.inlineCartEdit
        // (see CheckoutConfigProvider + enable_inline_cart_edit). Layout stays the same either way.
        return $jsLayout;
    }

    private function getConfigFlag(string $key): bool
    {
        return (bool) $this->scopeConfig->getValue(
            'kinexmedia/checkout/' . $key,
            ScopeInterface::SCOPE_STORE
        );
    }

    /**
     * When Stores > Security > Google reCAPTCHA > Enable for Coupon Codes is off, the captcha
     * child should not be on the discount UI; strip it so jQuery validation does not block Apply.
     */
    private function removeDisabledCouponRecaptchaFromDiscount(array &$discount): void
    {
        if (empty($discount['children']['captcha'])) {
            return;
        }
        $type = (string) $this->scopeConfig->getValue(
            'recaptcha_frontend/type_for/sales_rule_coupon_request',
            ScopeInterface::SCOPE_STORE
        );
        if ($type === '') {
            unset($discount['children']['captcha']);
        }
    }
}
