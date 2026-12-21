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

$string['pluginname'] = 'Tripay (QRIS, VA, Alfamart, Indomaret)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui Tripay (QRIS, Virtual Account, E-Wallet, Alfamart, Indomaret).';
$string['gatewayname'] = 'Tripay';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account (BCA, BRI, BNI, Mandiri, BSI, Permata), OVO, DANA, Alfamart, atau Indomaret melalui Tripay.';
$string['merchantcode'] = 'Kode Merchant';
$string['merchantcode_help'] = 'Kode Merchant Anda di Tripay Dashboard → Merchant.';
$string['apikey'] = 'API Key';
$string['apikey_help'] = 'API Key Tripay yang digunakan sebagai Bearer Token untuk permintaan API.';
$string['privatekey'] = 'Private Key (Signature Key)';
$string['privatekey_help'] = 'Private Key Tripay untuk membuat signature HMAC-SHA256 transaksi dan memverifikasi header X-Callback-Signature pada webhook.';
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
$string['privacy:metadata:external'] = 'Detail kontak pengguna dikirim ke Tripay untuk memproses pembayaran.';
$string['privacy:metadata:external:fullname'] = 'Nama lengkap pembeli yang dikirim ke Tripay.';
$string['privacy:metadata:external:email'] = 'Alamat email pembeli yang dikirim ke Tripay.';
$string['privacy:metadata:external:phone'] = 'Nomor telepon pembeli yang dikirim ke Tripay.';
