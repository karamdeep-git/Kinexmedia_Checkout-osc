/**
 * OSC: summary rows use isFullMode() which requires stepNavigator.isProcessed('shipping').
 * On one-page checkout that stays false while shipping is the active step, so Subtotal / Grand Total etc. never show.
 */
define([], function () {
    'use strict';

    return function (AbstractTotal) {
        return AbstractTotal.extend({
            isFullMode: function () {
                if (!this.getTotals()) {
                    return false;
                }
                if (window.checkoutConfig && window.checkoutConfig.oscSettings &&
                    window.checkoutConfig.oscSettings.enabled) {
                    return true;
                }

                return this._super();
            }
        });
    };
});
