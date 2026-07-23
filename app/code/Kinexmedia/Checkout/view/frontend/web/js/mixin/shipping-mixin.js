define([
    'jquery',
    'mage/utils/wrapper',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/action/set-shipping-information',
    'Magento_Checkout/js/model/step-navigator',
    'Magento_Checkout/js/model/shipping-service',
    'Magento_Checkout/js/action/select-shipping-method',
    'Magento_Checkout/js/checkout-data',
    'Kinexmedia_Checkout/js/model/osc-billing-same-as-shipping',
    'Kinexmedia_Checkout/js/model/osc-shipping-address-rules',
    'Kinexmedia_Checkout/js/model/osc-page-alerts',
    'Kinexmedia_Checkout/js/view/osc-floating-labels',
    'Magento_Checkout/js/action/select-billing-address',
    'Magento_Checkout/js/action/set-billing-address',
    'Magento_Checkout/js/action/create-billing-address',
    'uiRegistry',
    'Magento_Ui/js/model/messageList'
], function (
    $,
    wrapper,
    quote,
    setShippingInformationAction,
    stepNavigator,
    shippingService,
    selectShippingMethodAction,
    checkoutData,
    oscBillingSame,
    oscShippingAddressRules,
    oscPageAlerts,
    oscFloatingLabels,
    selectBillingAddress,
    setBillingAddressAction,
    createBillingAddress,
    checkoutDataStorage,
    registry,
    messageList
) {
    'use strict';

    return function (shippingComponent) {
        if (!window.checkoutConfig || !window.checkoutConfig.oscSettings ||
            !window.checkoutConfig.oscSettings.enabled) {
            return shippingComponent;
        }

        var ajaxUpdates = window.checkoutConfig.oscSettings.ajaxUpdates;

        return shippingComponent.extend({
            defaults: {
                template: 'Kinexmedia_Checkout/shipping'
            },

            initialize: function () {
                this._super();

                var self = this;
                this.oscBillingSame = oscBillingSame;
                this._oscPendingSave = false;
                this._oscShippingSaved = false;

                if (!quote.isVirtual()) {
                    quote.shippingAddress.subscribe(function () {
                        oscPageAlerts.clear();
                    });

                    oscBillingSame.isSameAsShipping.subscribe(function (same) {
                        if (same) {
                            if (quote.shippingAddress()) {
                                selectBillingAddress(quote.shippingAddress());
                            }
                            setBillingAddressAction(messageList);

                            return;
                        }

                        registry.async('checkoutProvider')(function (checkoutProvider) {
                            var shippingFlat = checkoutProvider.get('shippingAddress') || {};

                            checkoutProvider.set(
                                'billingAddress',
                                $.extend(true, {}, shippingFlat)
                            );

                            var addressData = checkoutProvider.get('billingAddress'),
                                newBilling;

                            if (!addressData) {
                                setBillingAddressAction(messageList);

                                return;
                            }
                            newBilling = createBillingAddress(addressData);
                            selectBillingAddress(newBilling);
                            checkoutData.setNewCustomerBillingAddress(
                                $.extend(true, {}, addressData)
                            );
                            setBillingAddressAction(messageList);
                        });
                    });

                    quote.shippingAddress.subscribe(function (addr) {
                        if (addr && oscBillingSame.isSameAsShipping()) {
                            selectBillingAddress(addr);
                            setBillingAddressAction(messageList);
                        }
                    });

                    setTimeout(function () {
                        if (oscBillingSame.isSameAsShipping() && quote.shippingAddress()) {
                            selectBillingAddress(quote.shippingAddress());
                            setBillingAddressAction(messageList);
                        }
                    }, 900);
                }

                shippingService.getShippingRates().subscribe(function (rates) {
                    if (rates && rates.length > 0 && !quote.shippingMethod()) {
                        selectShippingMethodAction(rates[0]);
                        checkoutData.setSelectedShippingRate(
                            rates[0]['carrier_code'] + '_' + rates[0]['method_code']
                        );
                    }
                });

                quote.shippingMethod.subscribe(function (method) {
                    if (method) {
                        self._oscAutoSaveShipping();
                    }
                });

                if (ajaxUpdates) {
                    quote.shippingAddress.subscribe(function (address) {
                        if (address && quote.shippingMethod()) {
                            self._oscAutoSaveShipping();
                        }
                    });
                }

                setTimeout(function () {
                    var rates = shippingService.getShippingRates()();
                    if (rates && rates.length > 0 && !quote.shippingMethod()) {
                        selectShippingMethodAction(rates[0]);
                        checkoutData.setSelectedShippingRate(
                            rates[0]['carrier_code'] + '_' + rates[0]['method_code']
                        );
                    } else if (quote.shippingAddress() && quote.shippingMethod() && !self._oscShippingSaved) {
                        self._oscAutoSaveShipping();
                    }
                }, 1500);

                oscFloatingLabels.init();
                setTimeout(function () {
                    oscFloatingLabels.init();
                }, 400);
                setTimeout(function () {
                    oscFloatingLabels.init();
                }, 1200);

                return this;
            },

            _oscAutoSaveShipping: function () {
                var self = this;
                var address = quote.shippingAddress();
                var method = quote.shippingMethod();

                if (!address || !method) {
                    return;
                }

                if (this._oscPendingSave) {
                    return;
                }
                this._oscPendingSave = true;

                var delay = ajaxUpdates ? 500 : 100;

                setTimeout(function () {
                    self._oscPendingSave = false;
                    if (quote.shippingAddress() && quote.shippingMethod()) {
                        setShippingInformationAction().done(function () {
                            self._oscShippingSaved = true;
                            stepNavigator.steps().forEach(function (step) {
                                step.isVisible(true);
                            });
                        }).fail(function () {
                        });
                    }
                }, delay);
            },

            setShippingInformation: function () {
                var self = this;
                if (this.validateShippingInformation()) {
                    setShippingInformationAction().done(function () {
                        self._oscShippingSaved = true;
                        stepNavigator.steps().forEach(function (step) {
                            step.isVisible(true);
                        });
                    });
                }
            },

            validateShippingInformation: function () {
                var result;

                if (this.isFormInline && this.source) {
                    this.source.set('params.invalid', false);
                    if (typeof this.triggerShippingDataValidateEvent === 'function') {
                        this.triggerShippingDataValidateEvent();
                    }
                }

                try {
                    result = this._super();
                } catch (e) {
                    if (window.console && console.warn) {
                        console.warn('[OSC] validateShippingInformation', e);
                    }
                    result = false;
                }

                if (!result) {
                    if (typeof this.focusInvalid === 'function') {
                        this.focusInvalid();
                    }
                    return false;
                }

                if (!oscShippingAddressRules.validateQuoteAddressCompleteness()) {
                    if (typeof this.focusInvalid === 'function') {
                        this.focusInvalid();
                    }
                    return false;
                }

                return true;
            }
        });
    };
});
