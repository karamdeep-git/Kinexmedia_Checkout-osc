define([
    'jquery',
    'Magento_Customer/js/model/authentication-popup',
    'Magento_Checkout/js/checkout-data'
], function ($, authenticationPopup, checkoutData) {
    'use strict';

    return function (Component) {
        if (!window.checkoutConfig || !window.checkoutConfig.oscSettings ||
            !window.checkoutConfig.oscSettings.enabled) {
            return Component;
        }

        return Component.extend({
            /**
             * Force inline password block off; subscribe so nothing can flip it back (other mixins / race).
             */
            initialize: function () {
                this._super();
                var self = this;
                this.isPasswordVisible(false);
                checkoutData.setCheckedEmailValue('');
                this.isPasswordVisible.subscribe(function (visible) {
                    if (visible) {
                        self.isPasswordVisible(false);
                        checkoutData.setCheckedEmailValue('');
                    }
                });
                return this;
            },

            /**
             * Display name for logged-in customer (checkoutConfig.customerData).
             */
            getLoggedInContactName: function () {
                var cd = window.checkoutConfig && window.checkoutConfig.customerData;

                if (!cd) {
                    return '';
                }
                var parts = [cd.prefix, cd.firstname, cd.middlename, cd.lastname, cd.suffix]
                    .filter(function (p) {
                        return p;
                    });

                return parts.join(' ').replace(/\s+/g, ' ').trim();
            },

            /**
             * Email for logged-in customer.
             */
            getLoggedInContactEmail: function () {
                var cd = window.checkoutConfig && window.checkoutConfig.customerData;

                return cd && cd.email ? cd.email : '';
            },

            /**
             * Core checkout shows Password + Login when the email exists as a customer.
             * OSC keeps a single, consistent Contact block: email + "Click here to login" only.
             */
            resolveInitialPasswordVisibility: function () {
                return false;
            },

            /**
             * Skip email-exists AJAX; never reveal inline password (same UX on every instance).
             */
            checkEmailAvailability: function () {
                this.validateRequest();
                this.isEmailCheckComplete = $.Deferred();
                $(this.emailInputId).removeClass('mage-error').parent().find('.mage-error').remove();
                this.isLoading(false);
                this.isPasswordVisible(false);
                checkoutData.setCheckedEmailValue('');
            },

            /**
             * Opens the same checkout login UI as the header Sign In toggle
             * or the customer authentication modal when initialized.
             */
            openCheckoutAuth: function (data, event) {
                if (event && event.preventDefault) {
                    event.preventDefault();
                }

                if (authenticationPopup && authenticationPopup.modalWindow) {
                    try {
                        authenticationPopup.showModal();
                        return false;
                    } catch (ignore) {
                        // continue
                    }
                }

                var $toggle = $('.authentication-wrapper .action-auth-toggle').first();
                if (!$toggle.length) {
                    $toggle = $('[data-block="authentication"] .action-auth-toggle').first();
                }
                if (!$toggle.length) {
                    $toggle = $('.block-authentication .action-auth-toggle').first();
                }
                if (!$toggle.length) {
                    $toggle = $('button.action-auth-toggle').first();
                }
                if ($toggle.length) {
                    $toggle[0].click();
                    return false;
                }

                var $modal = $('#authentication-popup.popup-authentication');
                if ($modal.length && typeof $modal.modal === 'function') {
                    try {
                        $modal.modal('openModal');
                        return false;
                    } catch (ignore) {
                        // fall through
                    }
                }

                this.emailFocused(true);
                if (this.email() && this.validateEmail(false)) {
                    this.checkEmailAvailability();
                }
                var el = document.getElementById('customer-email');
                if (el) {
                    el.focus();
                }
                return false;
            }
        });
    };
});
