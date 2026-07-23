/**
 * Outlined floating labels for OSC shipping/billing address fields (in-box label → border on focus/value).
 */
define(['jquery'], function ($) {
    'use strict';

    var containerSel = 'body.kx-osc-enabled .osc-checkout-card--address .form-shipping-address, ' +
        'body.kx-osc-enabled .osc-billing-fields-wrap';

    function syncSelect($field, $select) {
        var val = $select.val();
        var has = val !== '' && val !== null && typeof val !== 'undefined';
        if (has) {
            var $first = $select.find('option:first');
            if ($first.length && String($first.val()) === String(val) && $first.prop('disabled')) {
                has = false;
            }
        }
        $field.toggleClass('osc-has-value', has);
    }

    function syncInput($field, $input) {
        $field.toggleClass('osc-has-value', String($input.val() || '').trim() !== '');
    }

    function wireField($field) {
        if ($field.data('oscFloatWired')) {
            return;
        }
        var $input = $field.find('> .control input.input-text, > .control textarea').first();
        var $select = $field.find('> .control select').first();
        if ($input.length) {
            $field.data('oscFloatWired', true);
            $field.addClass('osc-float-field');
            if (!$input.attr('placeholder')) {
                $input.attr('placeholder', '\u00a0');
            }
            syncInput($field, $input);
            $input.on('input.oscFloat change.oscFloat blur.oscFloat', function () {
                syncInput($field, $input);
            });
        } else if ($select.length) {
            $field.data('oscFloatWired', true);
            /* Selects always show option text — label stays on border only (avoids overlap with “Please select…”) */
            $field.addClass('osc-float-field osc-float-select');
            syncSelect($field, $select);
            $select.on('change.oscFloat blur.oscFloat', function () {
                syncSelect($field, $select);
            });
        }
    }

    function scan($root) {
        $root.find('.field:not(.choice)').each(function () {
            wireField($(this));
        });
    }

    function init() {
        if (!$('body').hasClass('kx-osc-enabled')) {
            return;
        }

        $(containerSel).each(function () {
            scan($(this));
        });

        if (!window.__oscFloatObserver) {
            window.__oscFloatObserver = new MutationObserver(function () {
                $(containerSel).each(function () {
                    scan($(this));
                });
            });
            window.__oscFloatObserver.observe(document.body, { childList: true, subtree: true });
        }
    }

    return { init: init };
});
