<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Midtrans (QRIS, VA, E-Wallet, Kartu Kredit)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui Midtrans Snap (QRIS, Virtual Account, GoPay, ShopeePay, Kartu Kredit, Retail).';
$string['gatewayname'] = 'Midtrans';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, Permata), GoPay, ShopeePay, atau Kartu Kredit melalui Midtrans.';
$string['merchantid'] = 'Merchant ID';
$string['merchantid_help'] = 'Merchant ID dari Midtrans Dashboard → Settings → Access Keys (contoh: G123456789).';
$string['clientkey'] = 'Client Key';
$string['clientkey_help'] = 'Client Key Midtrans (SB-Mid-client-... untuk Sandbox atau Mid-client-... untuk Production). Digunakan untuk memuat Snap.js.';
$string['serverkey'] = 'Server Key';
$string['serverkey_help'] = 'Server Key Midtrans (SB-Mid-server-... untuk Sandbox atau Mid-server-... untuk Production). Digunakan untuk autentikasi API dan verifikasi signature_key webhook default.';
$string['signaturekey'] = 'Webhook Signature Key (Opsional / Override)';
$string['signaturekey_help'] = 'Midtrans menghitung signature_key webhook dengan SHA512(order_id + status_code + gross_amount + ServerKey). Kosongkan untuk otomatis memakai Server Key, atau isi kunci kustom jika menggunakan proxy/override.';
$string['environment'] = 'Lingkungan';
$string['sandbox'] = 'Sandbox (Uji Coba)';
$string['production'] = 'Production (Live)';
$string['snap_mode'] = 'Mode Checkout Snap';
$string['snap_mode_popup'] = 'Snap Popup Modal (Direkomendasikan)';
$string['snap_mode_redirect'] = 'Redirect Halaman Penuh ke Midtrans';
$string['enabled_payments'] = 'Channel Pembayaran Aktif (Opsional)';
$string['enabled_payments_help'] = 'Daftar kode channel dipisahkan koma (mis. qris,gopay,shopeepay,bca_va,bni_va,bri_va,echannel,credit_card). Kosongkan untuk menampilkan semua channel aktif di Dashboard Midtrans.';
$string['expiry_minutes'] = 'Batas waktu bayar (menit)';
$string['webhookurl'] = 'URL Webhook Notifikasi';
$string['apierror'] = 'Kesalahan API Midtrans: {$a}';
$string['keyenvmismatch_sandbox'] = 'Key ini terlihat seperti key Production (diawali Mid-). Untuk Sandbox gunakan key berawalan SB-Mid-, atau ubah Environment ke Production.';
$string['keyenvmismatch_production'] = 'Key ini terlihat seperti key Sandbox (diawali SB-). Untuk Production gunakan key berawalan Mid-, atau ubah Environment ke Sandbox.';
$string['paymentsuccess'] = 'Pembayaran berhasil! Mengaktifkan akses kursus Anda...';
$string['paymentpending'] = 'Instruksi pembayaran dibuat. Akses kursus otomatis aktif setelah pembayaran lunas.';
$string['paymentfailed'] = 'Pembayaran gagal. Silakan coba lagi.';
$string['paymentcancelled'] = 'Jendela pembayaran ditutup sebelum selesai.';
$string['privacy:metadata:paygw_midtrans'] = 'Menyimpan metadata transaksi Midtrans yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:orderid'] = 'ID pesanan Midtrans.';
$string['privacy:metadata:status'] = 'Status transaksi.';
$string['privacy:metadata:external'] = 'Detail kontak pengguna dikirim ke Midtrans untuk memproses pembayaran Snap.';
$string['privacy:metadata:external:fullname'] = 'Nama lengkap pembeli yang dikirim ke Midtrans.';
$string['privacy:metadata:external:email'] = 'Alamat email pembeli yang dikirim ke Midtrans.';
$string['privacy:metadata:external:phone'] = 'Nomor telepon pembeli yang dikirim ke Midtrans.';
