<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'DOKU Jokul (QRIS, VA, E-Wallet, Credit Card)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via DOKU Jokul Checkout (QRIS, Virtual Account, E-Wallet, Credit Card, PayLater).';
$string['gatewayname'] = 'DOKU Jokul';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account, E-Wallet, Credit Card, or PayLater through DOKU Jokul.';
$string['clientid'] = 'Client ID';
$string['secretkey'] = 'Secret Key';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Sandbox (Testing)';
$string['production'] = 'Production (Live)';
$string['expiry_minutes'] = 'Payment due date (minutes)';
$string['webhookurl'] = 'Notification Webhook URL';
$string['apierror'] = 'DOKU API error: {$a}';
$string['privacy:metadata:paygw_doku'] = 'Stores DOKU Jokul transaction records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:invoicenumber'] = 'The DOKU invoice number.';
$string['privacy:metadata:status'] = 'The transaction status.';
