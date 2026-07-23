/**
 * Core Magento hides the payment radio when exactly one method exists
 * (Magento_Checkout/js/view/payment/default — isRadioButtonVisible).
 * That looks like a broken Payment step (title only, no control). OSC always shows the radio.
 */
define(['ko'], function (ko) {
    'use strict';

    return function (target) {
        return target.extend({
            isRadioButtonVisible: ko.pureComputed(function () {
                return true;
            })
        });
    };
});
