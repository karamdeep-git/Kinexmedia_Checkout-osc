define([
    'ko',
    'uiComponent',
    'jquery',
    'uiRegistry',
    'Kinexmedia_Checkout/js/model/osc-billing-same-as-shipping',
    'Kinexmedia_Checkout/js/view/osc-floating-labels',
    'Magento_Checkout/js/action/set-billing-address',
    'Magento_Checkout/js/action/create-billing-address',
    'Magento_Checkout/js/action/select-billing-address',
    'Magento_Checkout/js/checkout-data',
    'Magento_Ui/js/model/messageList'
], function (
    ko,
    Component,
    $,
    registry,
    oscBillingSameModel,
    oscFloatingLabels,
    setBillingAddressAction,
    createBillingAddress,
    selectBillingAddress,
    checkoutData,
    messageList
) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Kinexmedia_Checkout/billing-address-section'
        },

        initialize: function () {
            this._super();
            this.oscBillingSame = oscBillingSameModel;
            this.showBillingSection = ko.pureComputed(function () {
                return !oscBillingSameModel.isSameAsShipping();
            });

            this.showBillingSection.subscribe(function (visible) {
                if (visible) {
                    setTimeout(function () {
                        oscFloatingLabels.init();
                    }, 0);
                    setTimeout(function () {
                        oscFloatingLabels.init();
                    }, 300);
                }
            });

            var debounceId;
            setTimeout(function () {
                $(document).on(
                    'change.oscBilling input',
                    '.osc-billing-fields-wrap input, .osc-billing-fields-wrap select, .osc-billing-fields-wrap textarea',
                    function () {
                        if (oscBillingSameModel.isSameAsShipping()) {
                            return;
                        }
                        clearTimeout(debounceId);
                        debounceId = setTimeout(function () {
                            registry.async('checkoutProvider')(function (checkoutProvider) {
                                var addressData = checkoutProvider.get('billingAddress');

                                if (!addressData) {
                                    return;
                                }
                                var newBilling = createBillingAddress(addressData);

                                selectBillingAddress(newBilling);
                                checkoutData.setNewCustomerBillingAddress(
                                    $.extend(true, {}, addressData)
                                );
                                setBillingAddressAction(messageList);
                            });
                        }, 450);
                    }
                );
            }, 1200);

            return this;
        }
    });
});
