<?php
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
$string['privacy:metadata:paygw_xendit'] = 'Stores Xendit invoice records linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:externalid'] = 'The Xendit external invoice identifier.';
$string['privacy:metadata:status'] = 'The invoice status.';
