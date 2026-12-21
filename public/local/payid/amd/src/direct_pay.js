// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Direct payment trigger when only a single payment gateway is active.
 * Skips the redundant 1-option "Select payment type" modal.
 *
 * @module     local_payid/direct_pay
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';

const loadGatewayModule = (gateway) => new Promise((resolve, reject) => {
    window.require([`paygw_${gateway}/gateways_modal`], resolve, reject);
});

export const init = () => {
    if (init.initialised) {
        return;
    }
    init.initialised = true;

    document.addEventListener('click', async(e) => {
        const trigger = e.target.closest('[data-action="local_payid/directPay"]');
        if (!trigger) {
            return;
        }
        e.preventDefault();

        const {gateway, component, paymentarea, itemid, description, successurl} = trigger.dataset;
        const originalText = trigger.textContent;
        trigger.disabled = true;

        try {
            const paymentMethod = await loadGatewayModule(gateway);
            const message = await paymentMethod.process(component, paymentarea, itemid, description);
            if (message) {
                Notification.addNotification({message, type: 'success'});
            }
            window.location.href = successurl;
        } catch (err) {
            trigger.disabled = false;
            trigger.textContent = originalText;
            const msg = (err && typeof err === 'object' && err.message) ? err.message : String(err || '');
            if (msg) {
                Notification.alert('', msg);
            }
        }
    });
};

init.initialised = false;
