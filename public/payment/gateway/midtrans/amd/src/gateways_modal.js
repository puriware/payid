// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Midtrans Snap modal handler for core_payment.
 *
 * @module     paygw_midtrans/gateways_modal
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {getString} from 'core/str';

const loadSnapJs = (snapJsUrl, clientKey) => new Promise((resolve, reject) => {
    if (window.snap) {
        resolve();
        return;
    }
    const existing = document.querySelector(`script[src="${snapJsUrl}"]`);
    if (existing) {
        existing.remove();
    }
    const script = document.createElement('script');
    script.src = snapJsUrl;
    script.setAttribute('data-client-key', clientKey);
    script.onload = () => resolve();
    script.onerror = () => reject(new Error('Failed to load Midtrans Snap.js from ' + snapJsUrl));
    document.head.appendChild(script);
});

export const process = async(component, paymentArea, itemId, description) => {
    const res = await Ajax.call([{
        methodname: 'paygw_midtrans_create_transaction',
        args: {component, paymentarea: paymentArea, itemid: parseInt(itemId, 10), description},
    }])[0];

    if (res.snapmode === 'redirect' && res.redirecturl) {
        window.location.href = res.redirecturl;
        return new Promise(() => {});
    }

    try {
        await loadSnapJs(res.snapjsurl, res.clientkey);
        return await new Promise((resolve, reject) => {
            window.snap.pay(res.snaptoken, {
                onSuccess: () => resolve(getString('paymentsuccess', 'paygw_midtrans')),
                onPending: () => resolve(getString('paymentpending', 'paygw_midtrans')),
                onError: () => reject(getString('paymentfailed', 'paygw_midtrans')),
                onClose: () => reject(getString('paymentcancelled', 'paygw_midtrans')),
            });
        });
    } catch (e) {
        if (res.redirecturl) {
            window.location.href = res.redirecturl;
            return new Promise(() => {});
        }
        throw e;
    }
};
