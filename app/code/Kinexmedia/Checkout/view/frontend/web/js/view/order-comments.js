define([
    'jquery',
    'ko',
    'uiComponent',
    'mage/url',
    'mage/cookies'
], function ($, ko, Component, urlBuilder) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Kinexmedia_Checkout/order-comments'
        },

        comment: ko.observable(''),
        _saveTimer: null,

        initialize: function () {
            this._super();

            this.comment.subscribe(function (value) {
                this._debouncedSave(value);
            }.bind(this));

            return this;
        },

        _debouncedSave: function (value) {
            if (this._saveTimer) {
                clearTimeout(this._saveTimer);
            }
            this._saveTimer = setTimeout(function () {
                $.ajax({
                    url: urlBuilder.build('osc/ajax/savedata'),
                    type: 'POST',
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    data: {
                        order_comment: value,
                        form_key: $.mage.cookies.get('form_key')
                    }
                }).fail(function (jqXHR) {
                    var msg = 'Order comment could not be saved.';
                    try {
                        var parsed = JSON.parse(jqXHR.responseText || '{}');
                        if (parsed && parsed.error) {
                            msg = parsed.error;
                        }
                    } catch (ignore) {
                    }
                    if (window.console && console.warn) {
                        console.warn('[OSC]', msg);
                    }
                });
            }, 400);
        }
    });
});
