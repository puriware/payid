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

/**
 * Indonesian language strings for enrol_payid.
 *
 * @package    enrol_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Enrolment PayID Commerce';
$string['pluginname_desc'] = 'Mengelola enrolment kursus & paket berdurasi dari pembelian PayID Commerce dan penukaran voucher, dengan perpanjangan bertumpuk (stacking) dan suspend otomatis saat kedaluwarsa.';
$string['expiredaction'] = 'Aksi saat masa aktif berakhir';
$string['expiredaction_help'] = 'Pilih aksi saat durasi akses kursus habis. Default adalah Suspend agar nilai dan progres siswa tetap tersimpan saat melakukan perpanjangan.';
$string['defaultrole'] = 'Role default';
$string['defaultrole_desc'] = 'Pilih role default yang diberikan kepada pengguna yang mendaftar melalui PayID Commerce.';
$string['enrolperiod'] = 'Durasi enrolment default';
$string['enrolperiod_desc'] = 'Lama masa aktif default jika tidak ditentukan oleh produk atau voucher. Nilai 0 berarti selamanya.';
$string['status'] = 'Aktifkan enrolment PayID';
$string['processexpirationstask'] = 'Proses kedaluwarsa enrolment PayID';
$string['payid:config'] = 'Konfigurasi instance enrolment PayID';
$string['payid:manage'] = 'Kelola pengguna terdaftar';
$string['payid:unenrol'] = 'Keluarkan pengguna dari kursus';
$string['payid:unenrolself'] = 'Keluar mandiri dari kursus';
$string['havevoucher'] = 'Punya kode voucher kursus?';
$string['vouchercodeplaceholder'] = 'Masukkan kode voucher (mis. VCH-XXXX)';
$string['redeemvoucher'] = 'Tukar & Daftar';
$string['visitcatalog'] = 'Kursus ini tersedia melalui Katalog Kursus PayID.';
$string['browsecatalog'] = 'Lihat Katalog Kursus';
$string['privacy:metadata'] = 'Plugin enrolment PayID tidak menyimpan data pribadi tambahan di luar tabel enrolment inti Moodle.';
