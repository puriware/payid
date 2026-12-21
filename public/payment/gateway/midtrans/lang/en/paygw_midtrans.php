<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Midtrans (QRIS, VA, E-Wallet, Credit Card)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via Midtrans Snap (QRIS, Virtual Account, GoPay, ShopeePay, Credit Card, Retail).';
$string['gatewayname'] = 'Midtrans';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata), GoPay, ShopeePay, or Credit Card through Midtrans.';
$string['merchantid'] = 'Merchant ID';
$string['merchantid_help'] = 'Your Midtrans Merchant ID found in Midtrans Dashboard → Settings → Access Keys (e.g. G123456789).';
$string['clientkey'] = 'Client Key';
$string['clientkey_help'] = 'Midtrans Client Key (SB-Mid-client-... for Sandbox or Mid-client-... for Production). Used to load Snap.js.';
$string['serverkey'] = 'Server Key';
$string['serverkey_help'] = 'Midtrans Server Key (SB-Mid-server-... for Sandbox or Mid-server-... for Production). Used for API authentication and default webhook signature verification.';
$string['signaturekey'] = 'Webhook Signature Key (Optional Override)';
$string['signaturekey_help'] = 'Midtrans computes webhook signature_key using SHA512(order_id + status_code + gross_amount + ServerKey). Leave blank to automatically use your Server Key, or enter a custom key if using a webhook proxy/override.';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Sandbox (Testing)';
$string['production'] = 'Production (Live)';
$string['snap_mode'] = 'Snap Checkout Mode';
$string['snap_mode_popup'] = 'Snap Popup Modal (Recommended)';
$string['snap_mode_redirect'] = 'Full-page Redirect to Midtrans';
$string['enabled_payments'] = 'Enabled Payment Channels (Optional)';
$string['enabled_payments_help'] = 'Comma-separated Midtrans payment codes (e.g. qris,gopay,shopeepay,bca_va,bni_va,bri_va,echannel,credit_card). Leave blank to show all channels enabled in your Midtrans Dashboard.';
$string['expiry_minutes'] = 'Payment expiry (minutes)';
$string['webhookurl'] = 'Notification Webhook URL';
$string['apierror'] = 'Midtrans API error: {$a}';
$string['keyenvmismatch_sandbox'] = 'This looks like a Production key (starts with Mid-). Sandbox keys must start with SB-Mid-, or switch Environment to Production.';
$string['keyenvmismatch_production'] = 'This looks like a Sandbox key (starts with SB-). Production keys must start with Mid-, or switch Environment to Sandbox.';
$string['paymentsuccess'] = 'Payment completed! Activating your course access...';
$string['paymentpending'] = 'Payment instructions created. Your course access will activate automatically once payment is settled.';
$string['paymentfailed'] = 'Payment failed. Please try again.';
$string['paymentcancelled'] = 'Payment popup closed before completion.';
$string['privacy:metadata:paygw_midtrans'] = 'Stores Midtrans transaction metadata linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:orderid'] = 'The Midtrans order identifier.';
$string['privacy:metadata:status'] = 'The transaction status.';
$string['privacy:metadata:external'] = 'User contact details are transmitted to Midtrans to process Snap payments.';
$string['privacy:metadata:external:fullname'] = 'The buyer\'s full name sent to Midtrans.';
$string['privacy:metadata:external:email'] = 'The buyer\'s email address sent to Midtrans.';
$string['privacy:metadata:external:phone'] = 'The buyer\'s phone number sent to Midtrans.';
