define([
    'jquery',
    'ko',
    'uiComponent',
    'Magento_Checkout/js/model/quote',
    'mage/translate',
    'mage/url',
    'uiRegistry',
    'Magento_Checkout/js/action/set-shipping-information',
    'Magento_Checkout/js/action/create-billing-address',
    'Magento_Checkout/js/action/select-billing-address',
    'Magento_Checkout/js/action/select-payment-method',
    'Magento_Checkout/js/checkout-data',
    'Magento_Checkout/js/model/payment/method-list',
    'Kinexmedia_Checkout/js/model/osc-billing-same-as-shipping',
    'Kinexmedia_Checkout/js/model/osc-page-alerts',
    'Kinexmedia_Checkout/js/model/osc-payment-inline-error'
], function (
    $,
    ko,
    Component,
    quote,
    $t,
    urlBuilder,
    registry,
    setShippingInformationAction,
    createBillingAddress,
    selectBillingAddress,
    selectPaymentMethodAction,
    checkoutData,
    methodList,
    oscBillingSame,
    oscPageAlerts,
    oscPaymentInlineError
) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Kinexmedia_Checkout/sidebar-place-order'
        },

        isProcessing: ko.observable(false),

        initialize: function () {
            this._super();
            if (typeof quote.paymentMethod === 'function' && quote.paymentMethod.subscribe) {
                quote.paymentMethod.subscribe(function () {
                    oscPageAlerts.clear();
                    oscPaymentInlineError.clear();
                });
            }
            return this;
        },

        /**
         * If quote has no payment, auto-pick when only one method exists (same as core payment-service).
         *
         * @return {boolean} True when quote.paymentMethod is set after this call.
         */
        ensurePaymentMethodOnQuote: function () {
            if (quote.paymentMethod()) {
                return true;
            }
            var methods = methodList();
            if (!methods || methods.length === 0) {
                return false;
            }
            if (methods.length === 1) {
                selectPaymentMethodAction(methods[0]);
                return !!quote.paymentMethod();
            }
            return false;
        },

        /**
         * Hidden core "Place Order" button used for validation + place-order action.
         *
         * @return {jQuery}
         */
        getHiddenPlaceOrderButton: function () {
            return $('.payment-method._active .action.primary.checkout').first();
        },

        /**
         * Resolve hidden button after KO applies ._active (single animation frame retry).
         *
         * @param {Function} callback — function ($button) or null if missing
         */
        whenPlaceOrderButtonReady: function (callback) {
            var self = this;
            var tryResolve = function (attempt) {
                attempt = attempt || 0;
                var btn = self.getHiddenPlaceOrderButton();
                if (btn.length) {
                    callback(btn);
                    return;
                }
                var pm = quote.paymentMethod();
                if (pm && pm.method && attempt < 3) {
                    var radioEl = document.getElementById(pm.method);
                    if (radioEl) {
                        radioEl.click();
                    }
                }
                if (attempt < 8) {
                    window.requestAnimationFrame(function () {
                        tryResolve(attempt + 1);
                    });
                } else {
                    callback(null);
                }
            };
            tryResolve(0);
        },

        placeOrder: function () {
            if (this.isProcessing()) {
                return;
            }

            oscPageAlerts.clear();
            oscPaymentInlineError.clear();

            var agreements = $('.osc-sidebar-agreements input[type="checkbox"]:not(:checked)');
            if (agreements.length > 0) {
                oscPageAlerts.set($t('Please agree to all the terms and conditions before placing the order.'));
                return;
            }

            this.ensurePaymentMethodOnQuote();

            if (!quote.paymentMethod()) {
                oscPaymentInlineError.set(
                    $t('The payment method is missing. Select the payment method and try again.')
                );
                return;
            }

            var self = this;
            self.isProcessing(true);

            this.whenPlaceOrderButtonReady(function ($btn) {
                if (!$btn || !$btn.length) {
                    self.isProcessing(false);
                    oscPaymentInlineError.set(
                        $t('The payment method is missing. Select the payment method and try again.')
                    );
                    return;
                }

                self.runPlaceOrderPipeline();
            });
        },

        runPlaceOrderPipeline: function () {
            var self = this;
            self.isProcessing(true);

            var resetProcessingSoon = function () {
                setTimeout(function () {
                    self.isProcessing(false);
                }, 12000);
            };

            var flushCommentAndClick = function () {
                var triggerPlaceOrder = function () {
                    var btn = self.getHiddenPlaceOrderButton();
                    if (!btn.length) {
                        self.isProcessing(false);
                        oscPaymentInlineError.set(
                            $t('The payment method is missing. Select the payment method and try again.')
                        );
                        return;
                    }
                    btn.first().trigger('click');
                    resetProcessingSoon();
                };

                if (!$('#osc-order-comment').length) {
                    triggerPlaceOrder();
                    return;
                }

                $.ajax({
                    url: urlBuilder.build('osc/ajax/savedata'),
                    type: 'POST',
                    dataType: 'json',
                    timeout: 12000,
                    data: {
                        order_comment: $.trim($('#osc-order-comment').val() || ''),
                        form_key: $.mage.cookies.get('form_key')
                    }
                }).always(triggerPlaceOrder);
            };

            var scrollToShipping = function () {
                var el = document.getElementById('shipping') || document.querySelector('.osc-shipping-address');
                if (el && el.scrollIntoView) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            };

            var isVirtualQuote = false;
            try {
                isVirtualQuote = typeof quote.isVirtual === 'function' && quote.isVirtual();
            } catch (ignore) {
                isVirtualQuote = false;
            }

            if (isVirtualQuote) {
                flushCommentAndClick();
                return;
            }

            var runShippingGate = function (shippingView) {
                if (!shippingView || typeof shippingView.validateShippingInformation !== 'function') {
                    flushCommentAndClick();
                    return;
                }

                if (!shippingView.validateShippingInformation()) {
                    self.isProcessing(false);
                    scrollToShipping();
                    return;
                }

                if (!oscBillingSame.isSameAsShipping()) {
                    try {
                        var checkoutProvider = registry.get('checkoutProvider'),
                            billingForm;

                        if (checkoutProvider) {
                            billingForm = checkoutProvider.get('billingAddress');
                            if (billingForm) {
                                selectBillingAddress(createBillingAddress(billingForm));
                                checkoutData.setNewCustomerBillingAddress(
                                    $.extend(true, {}, billingForm)
                                );
                            }
                        }
                    } catch (ignore) {
                    }
                }

                setShippingInformationAction()
                    .done(flushCommentAndClick)
                    .fail(function (jqXHR) {
                        var msg = null;
                        try {
                            if (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.message) {
                                msg = jqXHR.responseJSON.message;
                            }
                        } catch (ignore) {
                            msg = null;
                        }
                        self.isProcessing(false);
                        oscPageAlerts.set(
                            msg ||
                                $t('We could not save your shipping information. Please review your address and try again.')
                        );
                        scrollToShipping();
                    });
            };

            var shippingKey = 'checkout.steps.shipping-step.shippingAddress';
            var shippingView = registry.get(shippingKey);
            if (shippingView) {
                runShippingGate(shippingView);
            } else {
                registry.get(shippingKey, function (component) {
                    runShippingGate(component);
                });
            }
        },

        getButtonLabel: function () {
            return $t('Place Order');
        }
    });
});
