<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Duitku (QRIS, VA, OVO, DANA, Retail)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via Duitku POP (QRIS, Virtual Account, OVO, DANA, ShopeePay, Credit Card, Retail).';
$string['gatewayname'] = 'Duitku';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, BSI, CIMB), OVO, DANA, or Retail through Duitku.';
$string['merchantcode'] = 'Merchant Code';
$string['apikey'] = 'API Key';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Sandbox (Testing)';
$string['production'] = 'Production (Live)';
$string['expiry_minutes'] = 'Payment expiry (minutes)';
$string['webhookurl'] = 'Callback Webhook URL';
$string['apierror'] = 'Duitku API error: {$a}';
$string['privacy:metadata:paygw_duitku'] = 'Stores Duitku transaction records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:orderid'] = 'The Duitku merchant order identifier.';
$string['privacy:metadata:status'] = 'The transaction status.';
