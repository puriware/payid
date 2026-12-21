<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Tripay (QRIS, VA, Alfamart, Indomaret)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui Tripay (QRIS, Virtual Account, Alfamart, Indomaret).';
$string['gatewayname'] = 'Tripay';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account (BCA, BRI, BNI, Mandiri, BSI, Permata), Alfamart, atau Indomaret melalui Tripay.';
$string['merchantcode'] = 'Kode Merchant';
$string['apikey'] = 'API Key';
$string['privatekey'] = 'Private Key';
$string['channel'] = 'Channel Pembayaran';
$string['environment'] = 'Lingkungan';
$string['sandbox'] = 'Sandbox (Uji Coba)';
$string['production'] = 'Production (Live)';
$string['expiry_hours'] = 'Batas waktu bayar (jam)';
$string['webhookurl'] = 'URL Callback Webhook';
$string['apierror'] = 'Kesalahan API Tripay: {$a}';
$string['privacy:metadata:paygw_tripay'] = 'Menyimpan catatan transaksi Tripay yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:merchantref'] = 'Referensi merchant Tripay.';
$string['privacy:metadata:status'] = 'Status transaksi.';
