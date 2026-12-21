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

$string['pluginname'] = 'Tripay (QRIS, VA, Alfamart, Indomaret)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via Tripay (QRIS, Virtual Account, E-Wallet, Alfamart, Indomaret).';
$string['gatewayname'] = 'Tripay';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account (BCA, BRI, BNI, Mandiri, BSI, Permata), OVO, DANA, Alfamart, or Indomaret through Tripay.';
$string['merchantcode'] = 'Merchant Code';
$string['merchantcode_help'] = 'Your Tripay Merchant Code found in Tripay Dashboard → Merchant.';
$string['apikey'] = 'API Key';
$string['apikey_help'] = 'Tripay API Key used as Bearer Token for API requests.';
$string['privatekey'] = 'Private Key (Signature Key)';
$string['privatekey_help'] = 'Tripay Private Key used to compute HMAC-SHA256 transaction signatures and verify X-Callback-Signature on webhooks.';
$string['channel'] = 'Payment Channel';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Sandbox (Testing)';
$string['production'] = 'Production (Live)';
$string['expiry_hours'] = 'Payment expiry (hours)';
$string['webhookurl'] = 'Callback Webhook URL';
$string['apierror'] = 'Tripay API error: {$a}';
$string['privacy:metadata:paygw_tripay'] = 'Stores Tripay transaction records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:merchantref'] = 'The Tripay merchant reference.';
$string['privacy:metadata:status'] = 'The transaction status.';
$string['privacy:metadata:external'] = 'User contact details are transmitted to Tripay to process Closed Payments.';
$string['privacy:metadata:external:fullname'] = 'The buyer\'s full name sent to Tripay.';
$string['privacy:metadata:external:email'] = 'The buyer\'s email address sent to Tripay.';
$string['privacy:metadata:external:phone'] = 'The buyer\'s phone number sent to Tripay.';
