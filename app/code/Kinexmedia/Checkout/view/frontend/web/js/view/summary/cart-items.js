define([
    'ko',
    'oscCartItemsCore',
    'Magento_Checkout/js/model/totals'
], function (ko, Component, totals) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Kinexmedia_Checkout/summary/cart-items'
        },

        initObservable: function () {
            this._super();
            this.cartHeadingLabel = ko.observable(this.getCartHeadingLabel());

            return this;
        },

        initialize: function () {
            this._super();

            this.refreshCartHeadingLabel();

            if (typeof totals.getItems === 'function') {
                var quoteItemsObs = totals.getItems();
                if (quoteItemsObs && typeof quoteItemsObs.subscribe === 'function') {
                    quoteItemsObs.subscribe(this.refreshCartHeadingLabel.bind(this));
                }
            }

            if (totals.totals && typeof totals.totals.subscribe === 'function') {
                totals.totals.subscribe(this.refreshCartHeadingLabel.bind(this));
            }

            return this;
        },

        refreshCartHeadingLabel: function () {
            if (typeof this.cartHeadingLabel === 'function') {
                this.cartHeadingLabel(this.getCartHeadingLabel());
            }
        },

        getCartHeadingLabel: function () {
            var qty = parseFloat(this.getItemsQty());
            var safeQty = isNaN(qty) ? 0 : qty;
            var itemLabel = safeQty === 1 ? 'Item' : 'Items';

            return 'Cart (' + safeQty + ' ' + itemLabel + ')';
        },

        /**
         * Minicart-style/cached KO templates use getRegion(getItemRenderer(product_type)).
         *
         * @return {String}
         */
        getItemRenderer: function () {
            return 'defaultRenderer';
        }
    });
});
