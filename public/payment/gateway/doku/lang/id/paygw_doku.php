<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'DOKU Jokul (QRIS, VA, E-Wallet, Kartu Kredit)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui DOKU Jokul Checkout (QRIS, Virtual Account, E-Wallet, Kartu Kredit, PayLater).';
$string['gatewayname'] = 'DOKU Jokul';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account, E-Wallet, Kartu Kredit, atau PayLater melalui DOKU Jokul.';
$string['clientid'] = 'Client ID';
$string['secretkey'] = 'Secret Key';
$string['environment'] = 'Lingkungan';
$string['sandbox'] = 'Sandbox (Uji Coba)';
$string['production'] = 'Production (Live)';
$string['expiry_minutes'] = 'Batas waktu bayar (menit)';
$string['webhookurl'] = 'URL Webhook Notifikasi';
$string['apierror'] = 'Kesalahan API DOKU: {$a}';
$string['privacy:metadata:paygw_doku'] = 'Menyimpan catatan transaksi DOKU Jokul yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:invoicenumber'] = 'Nomor invoice DOKU.';
$string['privacy:metadata:status'] = 'Status transaksi.';
