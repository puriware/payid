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

$string['pluginname'] = 'Duitku (QRIS, VA, OVO, DANA, Retail)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via Duitku POP (QRIS, Virtual Account, OVO, DANA, ShopeePay, Credit Card, Retail).';
$string['gatewayname'] = 'Duitku';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, BSI, CIMB), OVO, DANA, or Retail through Duitku.';
$string['merchantcode'] = 'Merchant Code';
$string['merchantcode_help'] = 'Your Duitku Project Merchant Code from Duitku Dashboard → Project.';
$string['apikey'] = 'API Key (Signature Key)';
$string['apikey_help'] = 'Your Duitku Project API Key. Used to generate SHA-256 request signatures (x-duitku-signature) and verify MD5 callback signatures.';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Sandbox (Testing)';
$string['production'] = 'Production (Live)';
$string['paymentmethod'] = 'Default Payment Method Code (Optional)';
$string['paymentmethod_help'] = 'Optional Duitku payment method code (e.g. SP for QRIS, BC for BCA VA, BR for BRI VA, M2 for Mandiri VA, OV for OVO, DA for DANA). Leave blank to let users choose on Duitku POP.';
$string['expiry_minutes'] = 'Payment expiry (minutes)';
$string['webhookurl'] = 'Callback Webhook URL';
$string['apierror'] = 'Duitku API error: {$a}';
$string['privacy:metadata:paygw_payidduitku'] = 'Stores Duitku transaction records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:orderid'] = 'The Duitku merchant order identifier.';
$string['privacy:metadata:status'] = 'The transaction status.';
$string['privacy:metadata:external'] = 'User contact details are transmitted to Duitku to process POP payments.';
$string['privacy:metadata:external:fullname'] = 'The buyer\'s full name sent to Duitku.';
$string['privacy:metadata:external:email'] = 'The buyer\'s email address sent to Duitku.';
$string['privacy:metadata:external:phone'] = 'The buyer\'s phone number sent to Duitku.';
