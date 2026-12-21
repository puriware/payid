<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Xendit (QRIS, VA, OVO, DANA, BSI, Credit Card)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via Xendit XenInvoice (QRIS, Virtual Account including BSI, OVO, DANA, LinkAja, ShopeePay, Credit Card, Retail).';
$string['gatewayname'] = 'Xendit';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata, BSI), OVO, DANA, ShopeePay, or Credit Card through Xendit.';
$string['secretkey'] = 'Secret API Key';
$string['callbacktoken'] = 'Webhook Verification Token (x-callback-token)';
$string['invoice_duration'] = 'Invoice expiry duration (seconds)';
$string['webhookurl'] = 'Invoice Callback Webhook URL';
$string['apierror'] = 'Xendit API error: {$a}';
$string['privacy:metadata:paygw_xendit'] = 'Stores Xendit invoice records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:externalid'] = 'The Xendit external invoice identifier.';
$string['privacy:metadata:status'] = 'The invoice status.';
