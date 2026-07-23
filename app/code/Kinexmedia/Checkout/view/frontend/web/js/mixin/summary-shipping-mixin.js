/**
 * OSC order summary: hide shipping method subtitle via custom template (no .mark .value).
 */
define([], function () {
    'use strict';

    return function (ShippingSummary) {
        return ShippingSummary.extend({
            defaults: {
                template: 'Kinexmedia_Checkout/summary/shipping'
            }
        });
    };
});
