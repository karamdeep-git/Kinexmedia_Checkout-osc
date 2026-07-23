define([
    'jquery',
    'ko'
], function ($, ko) {
    'use strict';

    return function (stepNavigator) {
        if (!window.checkoutConfig || !window.checkoutConfig.oscSettings ||
            !window.checkoutConfig.oscSettings.enabled) {
            return stepNavigator;
        }

        var originalRegisterStep = stepNavigator.registerStep;

        stepNavigator.registerStep = function (code, alias, title, isVisible, navigate, sortOrder) {
            originalRegisterStep.call(this, code, alias, title, isVisible, navigate, sortOrder);

            this.steps().forEach(function (step) {
                step.isVisible(true);
            });
        };

        stepNavigator.next = function () {
            var paymentEl = document.getElementById('payment');

            if (paymentEl) {
                paymentEl.scrollIntoView({ behavior: 'smooth' });
            }
        };

        stepNavigator.navigateTo = function (code) {
            var el = document.getElementById(code);

            if (el) {
                el.scrollIntoView({ behavior: 'smooth' });
            }
        };

        stepNavigator.handleHash = function () {
            this.steps().forEach(function (step) {
                step.isVisible(true);
            });
            return false;
        };

        return stepNavigator;
    };
});
