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

$string['pluginname'] = 'DOKU Jokul (QRIS, VA, E-Wallet, Kartu Kredit)';
$string['pluginname_desc'] = 'Terima pembayaran Rupiah (IDR) melalui DOKU Jokul Checkout (QRIS, Virtual Account, E-Wallet, Kartu Kredit, PayLater).';
$string['gatewayname'] = 'DOKU Jokul';
$string['gatewaydescription'] = 'Bayar via QRIS, Virtual Account, E-Wallet, Kartu Kredit, atau PayLater melalui DOKU Jokul.';
$string['clientid'] = 'Client ID (Client-Id)';
$string['clientid_help'] = 'Client ID DOKU Jokul dari DOKU Back Office → Integration → API Keys (contoh: BRN-...).';
$string['secretkey'] = 'Secret Key (Shared Key / Signature Key)';
$string['secretkey_help'] = 'Secret Key DOKU Jokul untuk menghitung header HMAC-SHA256 Digest & Signature pada permintaan API dan verifikasi webhook.';
$string['environment'] = 'Lingkungan';
$string['sandbox'] = 'Sandbox (Uji Coba)';
$string['production'] = 'Production (Live)';
$string['payment_method_types'] = 'Metode Pembayaran Aktif (Opsional)';
$string['payment_method_types_help'] = 'Daftar kode channel dipisahkan koma (mis. VIRTUAL_ACCOUNT_BCA,VIRTUAL_ACCOUNT_BANK_MANDIRI,VIRTUAL_ACCOUNT_BRI,VIRTUAL_ACCOUNT_BNI,QRIS,EMONEY_OVO,CREDIT_CARD). Kosongkan untuk menampilkan semua channel aktif.';
$string['expiry_minutes'] = 'Batas waktu bayar (menit)';
$string['webhookurl'] = 'URL Webhook Notifikasi';
$string['apierror'] = 'Kesalahan API DOKU: {$a}';
$string['privacy:metadata:paygw_doku'] = 'Menyimpan catatan transaksi DOKU Jokul yang terhubung ke pembayaran Moodle.';
$string['privacy:metadata:userid'] = 'ID pengguna pembayar.';
$string['privacy:metadata:invoicenumber'] = 'Nomor invoice DOKU.';
$string['privacy:metadata:status'] = 'Status transaksi.';
$string['privacy:metadata:external'] = 'Detail kontak pengguna dikirim ke DOKU Jokul untuk memproses pembayaran Checkout.';
$string['privacy:metadata:external:fullname'] = 'Nama lengkap pembeli yang dikirim ke DOKU.';
$string['privacy:metadata:external:email'] = 'Alamat email pembeli yang dikirim ke DOKU.';
$string['privacy:metadata:external:phone'] = 'Nomor telepon pembeli yang dikirim ke DOKU.';
