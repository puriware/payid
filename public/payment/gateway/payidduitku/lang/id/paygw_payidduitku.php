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

$string['pluginname'] = 'Duitku (QRIS, VA, OVO, DANA, Retail)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui Duitku POP (QRIS, Virtual Account, OVO, DANA, ShopeePay, Kartu Kredit, Retail).';
$string['gatewayname'] = 'Duitku';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account (BCA, BNI, BRI, Mandiri, BSI, CIMB), OVO, DANA, atau Retail melalui Duitku.';
$string['merchantcode'] = 'Kode Merchant';
$string['merchantcode_help'] = 'Merchant Code proyek Anda dari Duitku Dashboard → Proyek.';
$string['apikey'] = 'API Key (Signature Key)';
$string['apikey_help'] = 'API Key proyek Duitku Anda. Digunakan untuk membuat signature SHA-256 request (x-duitku-signature) dan verifikasi signature MD5 callback.';
$string['environment'] = 'Lingkungan';
$string['sandbox'] = 'Sandbox (Uji Coba)';
$string['production'] = 'Production (Live)';
$string['paymentmethod'] = 'Kode Metode Pembayaran Default (Opsional)';
$string['paymentmethod_help'] = 'Kode channel opsional Duitku (mis. SP untuk QRIS, BC untuk BCA VA, BR untuk BRI VA, M2 untuk Mandiri VA, OV untuk OVO, DA untuk DANA). Kosongkan agar siswa bebas memilih di halaman Duitku POP.';
$string['expiry_minutes'] = 'Batas waktu bayar (menit)';
$string['webhookurl'] = 'URL Callback Webhook';
$string['apierror'] = 'Kesalahan API Duitku: {$a}';
$string['privacy:metadata:paygw_payidduitku'] = 'Menyimpan catatan transaksi Duitku yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:orderid'] = 'ID pesanan merchant Duitku.';
$string['privacy:metadata:status'] = 'Status transaksi.';
$string['privacy:metadata:external'] = 'Detail kontak pengguna dikirim ke Duitku untuk memproses pembayaran POP.';
$string['privacy:metadata:external:fullname'] = 'Nama lengkap pembeli yang dikirim ke Duitku.';
$string['privacy:metadata:external:email'] = 'Alamat email pembeli yang dikirim ke Duitku.';
$string['privacy:metadata:external:phone'] = 'Nomor telepon pembeli yang dikirim ke Duitku.';
