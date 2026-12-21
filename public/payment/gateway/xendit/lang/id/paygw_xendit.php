<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Xendit (QRIS, VA, OVO, DANA, BSI, Kartu Kredit)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui Xendit XenInvoice (QRIS, Virtual Account termasuk BSI, OVO, DANA, LinkAja, ShopeePay, Kartu Kredit, Retail).';
$string['gatewayname'] = 'Xendit';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata, BSI), OVO, DANA, ShopeePay, atau Kartu Kredit melalui Xendit.';
$string['secretkey'] = 'Secret API Key';
$string['callbacktoken'] = 'Token Verifikasi Webhook (x-callback-token)';
$string['invoice_duration'] = 'Durasi kedaluwarsa invoice (detik)';
$string['webhookurl'] = 'URL Webhook Callback Invoice';
$string['apierror'] = 'Kesalahan API Xendit: {$a}';
$string['privacy:metadata:paygw_xendit'] = 'Menyimpan catatan invoice Xendit yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:externalid'] = 'ID eksternal invoice Xendit.';
$string['privacy:metadata:status'] = 'Status invoice.';
