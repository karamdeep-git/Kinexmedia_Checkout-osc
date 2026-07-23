/**
 * OSC Field Customization: layout visible=false on region_id is overridden by
 * Magento_Ui select setOptions() (setVisible(!!options.length)). Re-apply hide when State is disabled.
 */
define([], function () {
    'use strict';

    return function (Region) {
        return Region.extend({
            initialize: function () {
                this._super();
                this._applyOscForceHideRegion();

                return this;
            },

            setOptions: function (data) {
                this._super(data);
                this._applyOscForceHideRegion();
            },

            update: function (value) {
                this._super(value);
                this._applyOscForceHideRegion();
            },

            hideRegion: function (option) {
                this._super(option);
                this._applyOscForceHideRegion();
            },

            _applyOscForceHideRegion: function () {
                var osc = window.checkoutConfig && window.checkoutConfig.oscSettings;
                var fields = window.checkoutConfig && window.checkoutConfig.oscFields;

                if (!osc || !osc.enabled || !fields || fields.showRegion !== false) {
                    return;
                }

                this.setVisible(false);
                if (this.customEntry) {
                    this.toggleInput(false);
                }
            }
        });
    };
});
