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

$string['pluginname'] = 'Xendit (QRIS, VA, OVO, DANA, BSI, Credit Card)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via Xendit XenInvoice (QRIS, Virtual Account including BSI, OVO, DANA, LinkAja, ShopeePay, Credit Card, Retail).';
$string['gatewayname'] = 'Xendit';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata, BSI), OVO, DANA, ShopeePay, or Credit Card through Xendit.';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Test Mode (Sandbox)';
$string['production'] = 'Live Mode (Production)';
$string['secretkey'] = 'Secret API Key';
$string['secretkey_help'] = 'Xendit Secret API Key from Settings → Developers → API Keys (xnd_development_... for Test Mode, xnd_production_... for Live Mode).';
$string['publickey'] = 'Public API Key (Optional)';
$string['publickey_help'] = 'Optional Xendit Public API Key from Settings → Developers → API Keys.';
$string['callbacktoken'] = 'Webhook Verification Token (x-callback-token)';
$string['callbacktoken_help'] = 'Copy the Callback Verification Token from Xendit Dashboard → Settings → Developers → Webhooks.';
$string['payment_methods'] = 'Enabled Payment Methods (Optional)';
$string['payment_methods_help'] = 'Comma-separated Xendit channel codes (e.g. QRIS,BCA,BNI,BRI,MANDIRI,BSI,OVO,DANA,SHOPEEPAY,CREDIT_CARD). Leave blank to allow all active methods.';
$string['invoice_duration'] = 'Invoice expiry duration (seconds)';
$string['webhookurl'] = 'Invoice Callback Webhook URL';
$string['apierror'] = 'Xendit API error: {$a}';
$string['keyenvmismatch_sandbox'] = 'This is a Live/Production key (xnd_production_). Use xnd_development_ for Test Mode or switch Environment to Live Mode.';
$string['keyenvmismatch_production'] = 'This is a Test Mode key (xnd_development_). Use xnd_production_ for Live Mode or switch Environment to Test Mode.';
$string['privacy:metadata:paygw_xendit'] = 'Stores Xendit invoice records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:externalid'] = 'The Xendit external invoice identifier.';
$string['privacy:metadata:status'] = 'The invoice status.';
$string['privacy:metadata:external'] = 'User contact details are transmitted to Xendit to create XenInvoice payment pages.';
$string['privacy:metadata:external:fullname'] = 'The buyer\'s full name sent to Xendit.';
$string['privacy:metadata:external:email'] = 'The buyer\'s email address sent to Xendit.';
