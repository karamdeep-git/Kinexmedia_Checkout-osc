define([
    'uiComponent',
    'Kinexmedia_Checkout/js/model/osc-page-alerts'
], function (Component, oscPageAlerts) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Kinexmedia_Checkout/osc-top-alerts'
        },
        pageMessage: oscPageAlerts.message
    });
});
