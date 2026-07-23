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
                    var el = document.querySelector('.osc-checkout-top-alerts');
                    if (el && el.scrollIntoView) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });
        },

        clear: function () {
            this.message('');
        }
    };
});
