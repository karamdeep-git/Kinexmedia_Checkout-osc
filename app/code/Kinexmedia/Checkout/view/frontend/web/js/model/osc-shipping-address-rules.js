/**
 * Extra shipping-address checks for OSC: respects oscFields visibility and quote data.
 */
define([
    'jquery',
    'ko',
    'mage/translate',
    'Magento_Checkout/js/model/quote',
    'uiRegistry'
], function ($, ko, $t, quote, registry) {
    'use strict';

    function unwrap(v) {
        if (typeof v === 'function') {
            return v();
        }
        return v;
    }

    function getOscFields() {
        return (window.checkoutConfig && window.checkoutConfig.oscFields) || {};
    }

    /**
     * When OSC field toggles exist, only require fields that are shown; otherwise require all.
     *
     * @param {string} oscKey e.g. showFirstname
     * @return {boolean}
     */
    function isFieldEnabled(oscKey) {
        var f = getOscFields();
        if (!f || Object.keys(f).length === 0) {
            return true;
        }
        return f[oscKey] !== false;
    }

    function addCheckoutError(message) {
        oscPageAlerts.set(message);
    }

    /**
     * @return {boolean}
     */
    function validateQuoteAddressCompleteness() {
        if (typeof quote.isVirtual === 'function' && quote.isVirtual()) {
            return true;
        }

        var addr = quote.shippingAddress();
        if (!addr) {
            addCheckoutError($t('Please complete your shipping address.'));
            return false;
        }

        var missing = [];

        if (isFieldEnabled('showFirstname') && !$.trim(String(unwrap(addr.firstname) || ''))) {
            missing.push($t('First Name'));
        }
        if (isFieldEnabled('showLastname') && !$.trim(String(unwrap(addr.lastname) || ''))) {
            missing.push($t('Last Name'));
        }
        if (isFieldEnabled('showStreet')) {
            var street = unwrap(addr.street);
            if (!street || !street.length || !$.trim(String(street[0] || ''))) {
                missing.push($t('Street Address'));
            }
        }
        if (isFieldEnabled('showCity') && !$.trim(String(unwrap(addr.city) || ''))) {
            missing.push($t('City'));
        }
        if (isFieldEnabled('showPostcode') && !$.trim(String(unwrap(addr.postcode) || ''))) {
            missing.push($t('Zip/Postal Code'));
        }
        if (isFieldEnabled('showCountry') && !$.trim(String(unwrap(addr.countryId) || ''))) {
            missing.push($t('Country'));
        }
        if (isFieldEnabled('showTelephone') && !$.trim(String(unwrap(addr.telephone) || ''))) {
            missing.push($t('Phone Number'));
        }
        if (isFieldEnabled('showRegion')) {
            var regionId = unwrap(addr.regionId);
            var region = unwrap(addr.region);
            var regionCode = unwrap(addr.regionCode);
            var hasRegion = regionId ||
                (region && $.trim(String(region))) ||
                (regionCode && $.trim(String(regionCode)));
            if (!hasRegion) {
                missing.push($t('State/Province'));
            }
        }

        if (missing.length) {
            addCheckoutError(
                $t('The shipping address is incomplete. Please enter: %1').replace(
                    '%1',
                    missing.join(', ')
                )
            );
            return false;
        }

        return true;
    }

    return {
        validateQuoteAddressCompleteness: validateQuoteAddressCompleteness
    };
});
