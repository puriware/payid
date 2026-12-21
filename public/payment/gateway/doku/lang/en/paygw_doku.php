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

$string['pluginname'] = 'DOKU Jokul (QRIS, VA, E-Wallet, Credit Card)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via DOKU Jokul Checkout (QRIS, Virtual Account, E-Wallet, Credit Card, PayLater).';
$string['gatewayname'] = 'DOKU Jokul';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account, E-Wallet, Credit Card, or PayLater through DOKU Jokul.';
$string['clientid'] = 'Client ID (Client-Id)';
$string['clientid_help'] = 'Your DOKU Jokul Client ID from DOKU Back Office → Integration → API Keys (e.g. BRN-...).';
$string['secretkey'] = 'Secret Key (Shared Key / Signature Key)';
$string['secretkey_help'] = 'Your DOKU Jokul Secret Key used to compute HMAC-SHA256 Digest & Signature headers for API requests and webhook verification.';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Sandbox (Testing)';
$string['production'] = 'Production (Live)';
$string['payment_method_types'] = 'Enabled Payment Method Types (Optional)';
$string['payment_method_types_help'] = 'Comma-separated DOKU channel codes (e.g. VIRTUAL_ACCOUNT_BCA,VIRTUAL_ACCOUNT_BANK_MANDIRI,VIRTUAL_ACCOUNT_BRI,VIRTUAL_ACCOUNT_BNI,QRIS,EMONEY_OVO,CREDIT_CARD). Leave blank to show all active channels.';
$string['expiry_minutes'] = 'Payment due date (minutes)';
$string['webhookurl'] = 'Notification Webhook URL';
$string['apierror'] = 'DOKU API error: {$a}';
$string['privacy:metadata:paygw_doku'] = 'Stores DOKU Jokul transaction records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:invoicenumber'] = 'The DOKU invoice number.';
$string['privacy:metadata:status'] = 'The transaction status.';
$string['privacy:metadata:external'] = 'User contact details are transmitted to DOKU Jokul to process Checkout payments.';
$string['privacy:metadata:external:fullname'] = 'The buyer\'s full name sent to DOKU.';
$string['privacy:metadata:external:email'] = 'The buyer\'s email address sent to DOKU.';
$string['privacy:metadata:external:phone'] = 'The buyer\'s phone number sent to DOKU.';
