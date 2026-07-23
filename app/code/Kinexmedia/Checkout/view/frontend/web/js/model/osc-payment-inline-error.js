define(['ko'], function (ko) {
    'use strict';

    return {
        message: ko.observable(''),

        /**
         * @param {String} text
         */
        set: function (text) {
            this.message(text ? String(text) : '');
            if (!this.message()) {
                return;
            }
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    var el = document.getElementById('payment') ||
                        document.querySelector('.osc-checkout-card--payment');
                    if (el && el.scrollIntoView) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            });
        },

        clear: function () {
            this.message('');
        }
    };
});
