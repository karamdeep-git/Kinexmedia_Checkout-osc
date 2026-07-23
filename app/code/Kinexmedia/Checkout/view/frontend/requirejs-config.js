/**
 * paths.oscCartItemsCore: parent module for OSC cart-items.js. Using the real module id in define()
 * would loop with map['*'] after deploy/bundling — the alias loads the core file without that id.
 *
 * map['*']: any checkout code that still requires Magento_Checkout/.../cart-items gets OSC.
 */
var config = {
    paths: {
        oscCartItemsCore: 'Magento_Checkout/js/view/summary/cart-items'
    },
    map: {
        '*': {
            'Magento_Checkout/js/view/summary/cart-items':
                'Kinexmedia_Checkout/js/view/summary/cart-items'
        }
    },
    config: {
        mixins: {
            'Magento_Checkout/js/model/step-navigator': {
                'Kinexmedia_Checkout/js/mixin/step-navigator-mixin': true
            },
            'Magento_Checkout/js/view/shipping': {
                'Kinexmedia_Checkout/js/mixin/shipping-mixin': true
            },
            'Magento_Checkout/js/view/form/element/email': {
                'Kinexmedia_Checkout/js/mixin/email-mixin': true
            },
            'Magento_Checkout/js/view/summary/abstract-total': {
                'Kinexmedia_Checkout/js/mixin/abstract-total-mixin': true
            },
            'Magento_Checkout/js/view/summary/shipping': {
                'Kinexmedia_Checkout/js/mixin/summary-shipping-mixin': true
            },
            'Magento_Checkout/js/view/payment': {
                'Kinexmedia_Checkout/js/mixin/payment-inline-error-mixin': true
            },
            'Magento_Checkout/js/view/payment/default': {
                'Kinexmedia_Checkout/js/mixin/osc-flush-order-comment': true,
                'Kinexmedia_Checkout/js/mixin/payment-default-radio-visible-mixin': true
            },
            'Magento_Ui/js/form/element/region': {
                'Kinexmedia_Checkout/js/mixin/region-mixin': true
            }
        }
    }
};
