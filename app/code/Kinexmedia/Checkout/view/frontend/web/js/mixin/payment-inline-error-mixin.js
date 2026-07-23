define([
    'Kinexmedia_Checkout/js/model/osc-payment-inline-error'
], function (oscPaymentInlineError) {
    'use strict';

    return function (PaymentComponent) {
        return PaymentComponent.extend({
            oscPaymentMissingMessage: oscPaymentInlineError.message,

            dismissOscPaymentMissingError: function () {
                oscPaymentInlineError.clear();
            }
        });
    };
});
