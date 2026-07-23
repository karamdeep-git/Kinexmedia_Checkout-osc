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
            template: 'Kinexmedia_Checkout/newsletter'
        },

        isSubscribed: ko.observable(false),

        initialize: function () {
            this._super();

            this.isSubscribed.subscribe(function (value) {
                this._saveToSession(value);
            }.bind(this));

            return this;
        },

        _saveToSession: function (value) {
            $.ajax({
                url: urlBuilder.build('osc/ajax/savedata'),
                type: 'POST',
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                data: {
                    newsletter_subscribe: value ? 1 : 0,
                    form_key: $.mage.cookies.get('form_key')
                }
            }).fail(function (jqXHR) {
                var msg = 'Newsletter preference could not be saved.';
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
        }
    });
});
