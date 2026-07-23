define([
    'jquery',
    'ko',
    'Magento_Checkout/js/view/summary/item/details',
    'Magento_Checkout/js/model/totals',
    'Magento_Customer/js/customer-data',
    'mage/url',
    'mage/storage',
    'Magento_Checkout/js/action/get-totals',
    'Magento_Checkout/js/model/full-screen-loader',
    'Magento_Checkout/js/model/quote',
    'Magento_Catalog/js/price-utils'
], function ($, ko, Component, totals, customerData, urlBuilder, storage, getTotalsAction, fullScreenLoader, quote, priceUtils) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Kinexmedia_Checkout/summary/cart-item-details'
        },

        isUpdating: ko.observable(false),

        isInlineCartEditEnabled: function () {
            var cfg = window.checkoutConfig && window.checkoutConfig.oscSettings;

            return !!(cfg && cfg.inlineCartEdit);
        },

        getFormattedPrice: function (price) {
            var n = parseFloat(price);

            return priceUtils.formatPrice(isNaN(n) ? 0 : n, window.checkoutConfig.priceFormat);
        },

        getFormattedRowTotal: function (item) {
            var raw = item && (item.row_total !== undefined ? item.row_total : item.base_row_total);

            return this.getFormattedPrice(raw);
        },

        getItemQtyDisplay: function (item) {
            if (!item || item.qty === undefined) {
                return '0';
            }

            return parseFloat(item.qty).toLocaleString(window.LOCALE || undefined, {
                maximumFractionDigits: 4
            });
        },

        getItemQty: function (item) {
            return parseFloat(item.qty);
        },

        incrementQty: function (item) {
            this._updateItemQty(item, this.getItemQty(item) + 1);
        },

        decrementQty: function (item) {
            var currentQty = this.getItemQty(item);
            if (currentQty > 1) {
                this._updateItemQty(item, currentQty - 1);
            }
        },

        removeItem: function (item) {
            if (!confirm('Are you sure you want to remove this item?')) {
                return;
            }
            this._removeCartItem(item);
        },

        _updateItemQty: function (item, newQty) {
            if (this.isUpdating()) {
                return;
            }
            this.isUpdating(true);
            fullScreenLoader.startLoader();

            var formKey = $.mage.cookies.get('form_key');

            $.ajax({
                url: urlBuilder.build('osc/cart/update'),
                type: 'POST',
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                data: {
                    item_id: item.item_id,
                    qty: newQty,
                    form_key: formKey
                },
                success: function (response) {
                    if (response && response.success === false) {
                        fullScreenLoader.stopLoader();
                        this.isUpdating(false);
                        if (response.error) {
                            window.alert(response.error);
                        }
                        return;
                    }
                    this._refreshCheckout();
                }.bind(this),
                error: function () {
                    fullScreenLoader.stopLoader();
                    this.isUpdating(false);
                }.bind(this)
            });
        },

        _removeCartItem: function (item) {
            if (this.isUpdating()) {
                return;
            }
            this.isUpdating(true);
            fullScreenLoader.startLoader();

            var formKey = $.mage.cookies.get('form_key');

            $.ajax({
                url: urlBuilder.build('osc/cart/update'),
                type: 'POST',
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                data: {
                    item_id: item.item_id,
                    qty: 0,
                    form_key: formKey
                },
                success: function (response) {
                    if (response && response.success === false) {
                        fullScreenLoader.stopLoader();
                        this.isUpdating(false);
                        if (response.error) {
                            window.alert(response.error);
                        }
                        return;
                    }
                    if (response && response.cartEmpty) {
                        window.location.href = urlBuilder.build('checkout/cart');
                        return;
                    }
                    this._refreshCheckout();
                }.bind(this),
                error: function (jqXHR) {
                    fullScreenLoader.stopLoader();
                    this.isUpdating(false);
                    try {
                        var parsed = JSON.parse(jqXHR.responseText || '{}');
                        if (parsed && parsed.error) {
                            window.alert(parsed.error);
                        }
                    } catch (ignore) {
                    }
                }.bind(this)
            });
        },

        _refreshCheckout: function () {
            var self = this;
            customerData.invalidate(['cart']);

            var deferred = $.Deferred();
            getTotalsAction([], deferred);
            deferred
                .done(function () {
                    fullScreenLoader.stopLoader();
                    self.isUpdating(false);
                })
                .fail(function () {
                    fullScreenLoader.stopLoader();
                    self.isUpdating(false);
                });

            setTimeout(function () {
                fullScreenLoader.stopLoader();
                self.isUpdating(false);
            }, 5000);
        }
    });
});
