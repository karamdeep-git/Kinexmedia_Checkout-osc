/**
 * Persist #osc-order-comment before place-order; ensure shipping is validated and
 * saved to the quote so server-side totals/address match the form (OSC one-page).
 */
define([
    'jquery',
    'mage/url',
    'Magento_Checkout/js/model/quote',
    'uiRegistry',
    'Magento_Checkout/js/action/set-shipping-information'
], function ($, urlBuilder, quote, registry, setShippingInformationAction) {
    'use strict';

    return function (target) {
        var parentFn = target.prototype.getPlaceOrderDeferredObject;

        return target.extend({
            /**
             * Resolve when shipping is safe to submit; reject if validation or save fails.
             *
             * @return {jQuery.Promise}
             */
            _oscEnsureShippingSynced: function () {
                var dfd = $.Deferred();
                var isVirtualQuote = false;

                try {
                    isVirtualQuote = typeof quote.isVirtual === 'function' && quote.isVirtual();
                } catch (ignore) {
                    isVirtualQuote = false;
                }

                if (isVirtualQuote) {
                    dfd.resolve();
                    return dfd.promise();
                }

                var runGate = function (shippingView) {
                    if (!shippingView || typeof shippingView.validateShippingInformation !== 'function') {
                        dfd.resolve();
                        return;
                    }

                    if (!shippingView.validateShippingInformation()) {
                        var shipEl = document.getElementById('shipping') ||
                            document.querySelector('.osc-shipping-address');
                        if (shipEl && shipEl.scrollIntoView) {
                            shipEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                        dfd.reject();
                        return;
                    }

                    setShippingInformationAction()
                        .done(function () {
                            dfd.resolve();
                        })
                        .fail(function () {
                            var el = document.getElementById('shipping') ||
                                document.querySelector('.osc-shipping-address');
                            if (el && el.scrollIntoView) {
                                el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                            dfd.reject();
                        });
                };

                var shippingKey = 'checkout.steps.shipping-step.shippingAddress';
                var shippingView = registry.get(shippingKey);
                if (shippingView) {
                    runGate(shippingView);
                } else {
                    registry.get(shippingKey, function (component) {
                        runGate(component);
                    });
                }

                return dfd.promise();
            },

            getPlaceOrderDeferredObject: function () {
                var self = this;

                if (typeof parentFn !== 'function') {
                    return this._super();
                }

                var runParent = function () {
                    try {
                        return parentFn.call(self);
                    } catch (e) {
                        if (window.console && console.warn) {
                            console.warn('[OSC] place order after comment flush failed', e);
                        }
                        return self._super();
                    }
                };

                var afterShipping = function () {
                    return self._oscEnsureShippingSynced().then(runParent);
                };

                if (!$('#osc-order-comment').length) {
                    return afterShipping();
                }

                var val = $.trim($('#osc-order-comment').val() || '');

                return $.ajax({
                    url: urlBuilder.build('osc/ajax/savedata'),
                    type: 'POST',
                    dataType: 'json',
                    timeout: 12000,
                    data: {
                        order_comment: val,
                        form_key: $.mage.cookies.get('form_key')
                    }
                }).then(
                    function () {
                        return afterShipping();
                    },
                    function () {
                        return afterShipping();
                    }
                );
            }
        });
    };
});
