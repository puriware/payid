<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Xendit (QRIS, VA, OVO, DANA, BSI, Kartu Kredit)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui Xendit XenInvoice (QRIS, Virtual Account termasuk BSI, OVO, DANA, LinkAja, ShopeePay, Kartu Kredit, Retail).';
$string['gatewayname'] = 'Xendit';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata, BSI), OVO, DANA, ShopeePay, atau Kartu Kredit melalui Xendit.';
$string['environment'] = 'Lingkungan';
$string['sandbox'] = 'Mode Uji Coba (Sandbox)';
$string['production'] = 'Mode Live (Production)';
$string['secretkey'] = 'Secret API Key';
$string['secretkey_help'] = 'Secret API Key dari Xendit Dashboard → Settings → Developers → API Keys (xnd_development_... untuk Test Mode, xnd_production_... untuk Live Mode).';
$string['publickey'] = 'Public API Key (Opsional)';
$string['publickey_help'] = 'Public API Key opsional dari Xendit Dashboard → Settings → Developers → API Keys.';
$string['callbacktoken'] = 'Token Verifikasi Webhook (x-callback-token)';
$string['callbacktoken_help'] = 'Salin Callback Verification Token dari Xendit Dashboard → Settings → Developers → Webhooks.';
$string['payment_methods'] = 'Metode Pembayaran Aktif (Opsional)';
$string['payment_methods_help'] = 'Daftar kode channel dipisahkan koma (mis. QRIS,BCA,BNI,BRI,MANDIRI,BSI,OVO,DANA,SHOPEEPAY,CREDIT_CARD). Kosongkan untuk menampilkan semua metode aktif.';
$string['invoice_duration'] = 'Durasi kedaluwarsa invoice (detik)';
$string['webhookurl'] = 'URL Webhook Callback Invoice';
$string['apierror'] = 'Kesalahan API Xendit: {$a}';
$string['keyenvmismatch_sandbox'] = 'Ini adalah key Live/Production (xnd_production_). Gunakan key xnd_development_ untuk Mode Uji Coba atau ubah Environment ke Mode Live.';
$string['keyenvmismatch_production'] = 'Ini adalah key Mode Uji Coba (xnd_development_). Gunakan key xnd_production_ untuk Mode Live atau ubah Environment ke Mode Uji Coba.';
$string['privacy:metadata:paygw_xendit'] = 'Menyimpan catatan invoice Xendit yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:externalid'] = 'ID eksternal invoice Xendit.';
$string['privacy:metadata:status'] = 'Status invoice.';
