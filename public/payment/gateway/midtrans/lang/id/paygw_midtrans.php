<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Midtrans (QRIS, VA, E-Wallet, Kartu Kredit)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui Midtrans Snap (QRIS, Virtual Account, GoPay, ShopeePay, Kartu Kredit, Retail).';
$string['gatewayname'] = 'Midtrans';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata), GoPay, ShopeePay, atau Kartu Kredit melalui Midtrans.';
$string['merchantid'] = 'Merchant ID';
$string['clientkey'] = 'Client Key';
$string['serverkey'] = 'Server Key';
$string['environment'] = 'Lingkungan';
$string['sandbox'] = 'Sandbox (Uji Coba)';
$string['production'] = 'Production (Live)';
$string['expiry_minutes'] = 'Batas waktu bayar (menit)';
$string['webhookurl'] = 'URL Webhook Notifikasi';
$string['apierror'] = 'Kesalahan API Midtrans: {$a}';
$string['paymentsuccess'] = 'Pembayaran berhasil! Mengaktifkan akses kursus Anda...';
$string['paymentpending'] = 'Instruksi pembayaran dibuat. Akses kursus otomatis aktif setelah pembayaran lunas.';
$string['paymentfailed'] = 'Pembayaran gagal. Silakan coba lagi.';
$string['paymentcancelled'] = 'Jendela pembayaran ditutup sebelum selesai.';
$string['privacy:metadata:paygw_midtrans'] = 'Menyimpan metadata transaksi Midtrans yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:orderid'] = 'ID pesanan Midtrans.';
$string['privacy:metadata:status'] = 'Status transaksi.';
