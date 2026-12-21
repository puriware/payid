<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Midtrans (QRIS, VA, E-Wallet, Credit Card)';
$string['pluginname_desc'] = 'Accept Indonesian Rupiah (IDR) payments via Midtrans Snap (QRIS, Virtual Account, GoPay, ShopeePay, Credit Card, Retail).';
$string['gatewayname'] = 'Midtrans';
$string['gatewaydescription'] = 'Pay via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata), GoPay, ShopeePay, or Credit Card through Midtrans.';
$string['merchantid'] = 'Merchant ID';
$string['clientkey'] = 'Client Key';
$string['serverkey'] = 'Server Key';
$string['environment'] = 'Environment';
$string['sandbox'] = 'Sandbox (Testing)';
$string['production'] = 'Production (Live)';
$string['expiry_minutes'] = 'Payment expiry (minutes)';
$string['webhookurl'] = 'Notification Webhook URL';
$string['apierror'] = 'Midtrans API error: {$a}';
$string['paymentsuccess'] = 'Payment completed! Activating your course access...';
$string['paymentpending'] = 'Payment instructions created. Your course access will activate automatically once payment is settled.';
$string['paymentfailed'] = 'Payment failed. Please try again.';
$string['paymentcancelled'] = 'Payment popup closed before completion.';
$string['privacy:metadata:paygw_midtrans'] = 'Stores Midtrans transaction metadata linked to Moodle payments.';
$string['privacy:metadata:userid'] = 'The ID of the paying user.';
$string['privacy:metadata:orderid'] = 'The Midtrans order identifier.';
$string['privacy:metadata:status'] = 'The transaction status.';
