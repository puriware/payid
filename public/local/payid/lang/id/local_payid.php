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
 * Indonesian language strings for local_payid.
 *
 * @package    local_payid
 * @copyright  2026 PayID Commerce
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'PayID Commerce';
$string['generalsettings'] = 'Pengaturan Umum';
$string['invoiceprefix'] = 'Prefiks nomor invoice';
$string['invoiceprefix_desc'] = 'Prefiks untuk penomoran invoice otomatis (mis. INV -> INV-202612-00001).';
$string['orderexpiryhours'] = 'Batas waktu pembayaran order (jam)';
$string['orderexpiryhours_desc'] = 'Jumlah jam sebelum pesanan belum dibayar otomatis kedaluwarsa.';
$string['reminderdays'] = 'Hari pengingat kedaluwarsa';
$string['reminderdays_desc'] = 'Daftar hari sebelum masa aktif berakhir (pisahkan koma, mis. 7,3,1).';
$string['companyname'] = 'Nama Institusi / Perusahaan';
$string['companyname_desc'] = 'Ditampilkan pada header invoice. Default menggunakan nama situs Moodle.';
$string['companyaddress'] = 'Alamat Institusi / Perusahaan';
$string['companyaddress_desc'] = 'Ditampilkan pada invoice.';

$string['catalog'] = 'Katalog Kursus';
$string['cart'] = 'Keranjang Belanja';
$string['checkout'] = 'Pembayaran';
$string['myorders'] = 'Pesanan Saya';
$string['invoice'] = 'Invoice';
$string['redeemvoucher'] = 'Tukar Voucher';
$string['dashboard'] = 'Dashboard Commerce';
$string['admindashboard'] = 'Dashboard Admin';
$string['manageproducts'] = 'Kelola Kursus & Paket';
$string['managecoupons'] = 'Kelola Kupon Diskon';
$string['managevouchers'] = 'Kelola Voucher Enrolment';
$string['manageorders'] = 'Kelola Pesanan & Laporan';

$string['product'] = 'Produk';
$string['productcode'] = 'Kode produk';
$string['productname'] = 'Nama Kursus / Paket';
$string['productcodeexists'] = 'Kode produk ini sudah digunakan.';
$string['addproduct'] = 'Tambah Kursus / Paket';
$string['editproduct'] = 'Ubah Kursus / Paket';
$string['productsaved'] = 'Produk berhasil disimpan.';
$string['productdeleted'] = 'Produk dihapus atau diarsipkan.';
$string['noproducts'] = 'Belum ada kursus atau paket yang tersedia.';
$string['productnotavailable'] = 'Produk ini tidak lagi tersedia.';
$string['productsoldout'] = 'Kuota pembelian produk ini telah habis.';
$string['soldout'] = 'Habis Terjual';
$string['type'] = 'Tipe';
$string['type_single'] = 'Kursus Satuan';
$string['type_bundle'] = 'Paket Kursus';
$string['filter_all'] = 'Semua';
$string['searchplaceholder'] = 'Cari kursus atau paket...';
$string['includedcourses'] = 'Kursus yang Termasuk';
$string['selectcourses'] = 'Pilih satu atau beberapa kursus';
$string['morecourses'] = 'kursus lainnya';
$string['price'] = 'Harga';
$string['priceidr'] = 'Harga (IDR)';
$string['comparepriceidr'] = 'Harga Coret / Normal (IDR, opsional)';
$string['invalidprice'] = 'Harga tidak boleh negatif.';
$string['accessduration'] = 'Durasi akses';
$string['assignrole'] = 'Role yang diberikan';
$string['maxsales'] = 'Kuota maksimal penjualan (0 = tak terbatas)';
$string['salestart'] = 'Tanggal mulai penjualan';
$string['saleend'] = 'Tanggal akhir penjualan';
$string['sortorder'] = 'Urutan tampil';
$string['prodstatus_active'] = 'Aktif';
$string['prodstatus_draft'] = 'Draf';
$string['prodstatus_archived'] = 'Diarsipkan';
$string['duration_lifetime'] = 'Akses selamanya';
$string['duration_day'] = '{$a} hari';
$string['duration_week'] = '{$a} minggu';
$string['duration_month'] = '{$a} bulan';
$string['duration_year'] = '{$a} tahun';
$string['unit_lifetime'] = 'Selamanya (Tanpa Batas)';
$string['unit_day'] = 'Hari';
$string['unit_week'] = 'Minggu';
$string['unit_month'] = 'Bulan';
$string['unit_year'] = 'Tahun';
$string['unit_followproduct'] = 'Ikuti durasi produk';
$string['viewdetails'] = 'Detail';
$string['browsecatalog'] = 'Lihat Katalog';
$string['logintobuy'] = 'Masuk untuk Membeli';

$string['addtocart'] = 'Tambah ke Keranjang';
$string['addedtocart'] = 'Produk ditambahkan ke keranjang belanja.';
$string['removedfromcart'] = 'Produk dihapus dari keranjang.';
$string['cartcleared'] = 'Keranjang belanja dikosongkan.';
$string['clearcart'] = 'Kosongkan Keranjang';
$string['cartempty'] = 'Keranjang belanja Anda masih kosong.';
$string['continueshopping'] = 'Lanjut Belanja';
$string['ordersummary'] = 'Ringkasan Pesanan';
$string['subtotal'] = 'Subtotal';
$string['discount'] = 'Diskon';
$string['total'] = 'Total';
$string['proceedtocheckout'] = 'Lanjut ke Pembayaran';
$string['paynow'] = 'Bayar Sekarang';
$string['paymentdescription'] = 'Pesanan PayID {$a}';
$string['noaccountconfigured'] = 'Belum ada akun pembayaran aktif yang dikonfigurasi untuk produk ini.';
$string['mixedpaymentaccounts'] = 'Item di keranjang menggunakan akun pembayaran berbeda. Silakan checkout secara terpisah.';
$string['nogatewaysavailable'] = 'Belum ada payment gateway Indonesia (IDR) yang aktif pada akun pembayaran ini. Hubungi administrator.';
$string['orderfreecompleted'] = 'Pesanan Anda mendapatkan diskon 100% dan akses kursus telah langsung diaktifkan!';
$string['ordercannotbepaid'] = 'Pesanan ini sudah tidak dapat dibayar.';
$string['enrolpluginmissing'] = 'Plugin enrol_payid belum terinstal atau aktif.';

$string['couponcode'] = 'Kode kupon';
$string['couponplaceholder'] = 'Masukkan kode kupon';
$string['applycoupon'] = 'Terapkan';
$string['couponapplied'] = 'Kupon {$a} berhasil diterapkan!';
$string['addcoupon'] = 'Tambah Kupon Diskon';
$string['editcoupon'] = 'Ubah Kupon Diskon';
$string['couponsaved'] = 'Kupon berhasil disimpan.';
$string['coupondeleted'] = 'Kupon dihapus.';
$string['nocoupons'] = 'Belum ada kupon diskon.';
$string['discounttype'] = 'Tipe diskon';
$string['discount_percent'] = 'Persentase (%)';
$string['discount_fixed'] = 'Nominal Tetap (IDR)';
$string['discountvalue'] = 'Nilai diskon';
$string['minpurchase'] = 'Minimal belanja (IDR)';
$string['maxdiscount'] = 'Maksimal potongan (IDR, 0 = tanpa batas)';
$string['maxuses'] = 'Maksimal total penggunaan (0 = tak terbatas)';
$string['maxusesperuser'] = 'Maksimal penggunaan per user';
$string['restrictproduct'] = 'Khusus produk tertentu';
$string['allproducts'] = 'Semua produk';
$string['validfrom'] = 'Berlaku mulai';
$string['validuntil'] = 'Berlaku sampai';
$string['enabled'] = 'Aktif';
$string['usage'] = 'Terpakai';
$string['invalidcoupon'] = 'Kupon tidak valid: {$a}';
$string['coupon_invalid'] = 'Kode kupon tidak valid atau nonaktif.';
$string['coupon_notstarted'] = 'Kupon ini belum mulai berlaku.';
$string['coupon_expired'] = 'Kupon ini sudah kedaluwarsa.';
$string['coupon_exhausted'] = 'Kuota kupon ini telah habis.';
$string['coupon_userlimit'] = 'Anda sudah mencapai batas pemakaian kupon ini.';
$string['coupon_productmismatch'] = 'Kupon tidak berlaku untuk produk di keranjang Anda.';
$string['coupon_minpurchase'] = 'Minimal pembelian {$a} untuk menggunakan kupon ini.';

$string['vouchercode'] = 'Kode voucher';
$string['havevoucherbtn'] = 'Punya Voucher? Tukar di Sini';
$string['entervouchercode'] = 'Masukkan Kode Voucher Enrolment Anda';
$string['redeemvoucher_help'] = 'Masukkan kode voucher dari admin untuk langsung terdaftar ke kursus atau paket kursus.';
$string['generatevouchers'] = 'Generate Voucher';
$string['voucher_prefix'] = 'Prefiks kode';
$string['voucher_count'] = 'Jumlah voucher (1-1000)';
$string['voucher_targetproduct'] = 'Target Produk / Paket';
$string['voucher_targetcourse'] = 'ATAU Target Kursus Langsung';
$string['voucher_maxuses'] = 'Maksimal pemakaian per kode';
$string['notes'] = 'Catatan / Label Batch';
$string['batch'] = 'Batch';
$string['allbatches'] = 'Semua batch';
$string['target'] = 'Target';
$string['novouchers'] = 'Belum ada voucher yang dibuat.';
$string['voucherdeleted'] = 'Voucher dihapus.';
$string['vouchersgenerated'] = 'Berhasil membuat {$a->count} voucher pada batch {$a->batch}.';
$string['voucher_targetrequired'] = 'Pilih minimal salah satu: Target Produk/Paket atau Target Kursus.';
$string['voucher_countrange'] = 'Jumlah voucher harus antara 1 hingga 1000.';
$string['voucher_generatefailed'] = 'Gagal membuat kode voucher unik. Silakan coba lagi.';
$string['voucher_invalid'] = 'Kode voucher tidak valid atau nonaktif.';
$string['voucher_busy'] = 'Penukaran voucher sedang sibuk, silakan coba sesaat lagi.';
$string['voucher_notstarted'] = 'Voucher ini belum mulai berlaku.';
$string['voucher_expired'] = 'Voucher ini sudah kedaluwarsa.';
$string['voucher_exhausted'] = 'Voucher ini sudah habis dipakai.';
$string['voucher_alreadyused'] = 'Anda sudah pernah menukarkan voucher ini.';
$string['voucher_nocourses'] = 'Tidak ada kursus yang terhubung ke voucher ini.';
$string['voucher_wrongcourse'] = 'Voucher ini tidak berlaku untuk kursus tersebut.';
$string['voucher_redeemed_title'] = 'Voucher Berhasil Ditukarkan!';
$string['voucher_redeemed_desc'] = 'Voucher {$a} berhasil digunakan. Anda telah terdaftar pada kursus berikut:';
$string['gotomycourses'] = 'Buka Kursus Saya';

$string['ordernumber'] = 'No. Pesanan';
$string['orderstatus'] = 'Status';
$string['gateway'] = 'Gateway';
$string['ordernotfound'] = 'Pesanan tidak ditemukan.';
$string['noorders'] = 'Belum ada pesanan.';
$string['viewinvoice'] = 'Invoice';
$string['printinvoice'] = 'Cetak Invoice';
$string['billedto'] = 'Ditagihkan Kepada';
$string['paidat'] = 'Dibayar Pada';
$string['activatedcourses'] = 'Akses Kursus yang Diaktifkan';
$string['paymentcompletednotice'] = 'Pembayaran terkonfirmasi! Akses kursus Anda kini aktif.';
$string['markpaid'] = 'Tandai Lunas & Enrol';
$string['revokeaccess'] = 'Refund / Tangguhkan';
$string['ordermarkedpaid'] = 'Pesanan ditandai lunas dan pengguna berhasil di-enrol.';
$string['orderrevoked'] = 'Pesanan di-refund dan akses kursus ditangguhkan (suspended).';
$string['exportcsv'] = 'Ekspor CSV';
$string['totalrevenue'] = 'Total Pendapatan';
$string['paidorders'] = 'Pesanan Lunas';
$string['pendingorders'] = 'Menunggu Bayar';
$string['activeproducts'] = 'Produk Aktif';
$string['vouchersredeemed'] = 'Voucher Ditukar';
$string['recentorders'] = 'Pesanan Terbaru';
$string['status_pending'] = 'Menunggu';
$string['status_waiting_payment'] = 'Menunggu Pembayaran';
$string['status_paid'] = 'Lunas';
$string['status_expired'] = 'Kedaluwarsa';
$string['status_failed'] = 'Gagal';
$string['status_cancelled'] = 'Dibatalkan';
$string['status_refunded'] = 'Di-refund';

$string['task_expire_orders'] = 'Kedaluwarsakan pesanan PayID yang belum dibayar';
$string['task_expiry_reminders'] = 'Kirim pengingat masa aktif kursus akan habis';
$string['task_reconcile_orders'] = 'Rekonsiliasi status pesanan PayID ke payment gateway';
$string['messageprovider:order_created'] = 'Konfirmasi pesanan dibuat';
$string['messageprovider:payment_success'] = 'Pembayaran lunas dan akses kursus aktif';
$string['messageprovider:voucher_redeemed'] = 'Konfirmasi penukaran voucher';
$string['messageprovider:enrolment_expiring'] = 'Pengingat masa aktif kursus akan berakhir';
$string['msg_order_created_subject'] = 'Pesanan {$a->ordernumber} dibuat ({$a->amount})';
$string['msg_order_created_body'] = "Pesanan {\$a->ordernumber} sebesar {\$a->amount} telah dibuat.\n\nSelesaikan pembayaran di: {\$a->url}";
$string['msg_payment_success_subject'] = 'Pembayaran lunas untuk pesanan {$a->ordernumber}';
$string['msg_payment_success_body'] = "Terima kasih! Pembayaran sebesar {\$a->amount} untuk pesanan {\$a->ordernumber} telah dikonfirmasi.\n\nKursus aktif: {\$a->courses}\nInvoice: {\$a->url}";
$string['msg_voucher_redeemed_subject'] = 'Voucher {$a->code} berhasil ditukarkan';
$string['msg_voucher_redeemed_body'] = "Voucher {\$a->code} berhasil digunakan.\n\nKursus terdaftar: {\$a->courses}\nMulai belajar: {\$a->url}";
$string['msg_expiry_reminder_subject'] = 'Akses kursus berakhir dalam {$a->days} hari: {$a->coursename}';
$string['msg_expiry_reminder_body'] = "Akses Anda ke {\$a->coursename} akan berakhir pada {\$a->expirydate}.\n\nPerpanjang kapan saja agar durasi otomatis bertambah: {\$a->url}";

$string['payid:manageproducts'] = 'Kelola kursus dan paket PayID';
$string['payid:managecoupons'] = 'Kelola kupon diskon PayID';
$string['payid:managevouchers'] = 'Generate dan kelola voucher enrolment PayID';
$string['payid:viewreports'] = 'Lihat dashboard penjualan dan laporan PayID';
$string['payid:manageorders'] = 'Kelola status pesanan dan refund PayID';
$string['payid:purchase'] = 'Membeli kursus dan menukar voucher';

$string['privacy:metadata:local_payid_cart'] = 'Menyimpan item di keranjang belanja pengguna.';
$string['privacy:metadata:local_payid_orders'] = 'Menyimpan riwayat pesanan dan invoice pengguna.';
$string['privacy:metadata:local_payid_voucher_uses'] = 'Menyimpan catatan penukaran voucher oleh pengguna.';
$string['privacy:metadata:local_payid_enrol_logs'] = 'Menyimpan log aktivasi dan perpanjangan enrolment kursus.';
$string['privacy:metadata:userid'] = 'ID pengguna.';
$string['privacy:metadata:productid'] = 'ID produk yang dibeli.';
$string['privacy:metadata:order_number'] = 'Nomor pesanan/invoice unik.';
$string['privacy:metadata:total_amount'] = 'Total nominal pembayaran.';
$string['privacy:metadata:status'] = 'Status pesanan.';
$string['privacy:metadata:voucherid'] = 'ID voucher yang ditukarkan.';
$string['privacy:metadata:courseid'] = 'ID kursus yang diikuti.';
$string['privacy:metadata:action'] = 'Aksi enrolment (enrol, extend, revoke).';
$string['privacy:metadata:timecreated'] = 'Waktu pencatatan.';

// v1.0.1 UI/UX & Validasi Keamanan.
$string['buynow'] = 'Beli Langsung';
$string['cartshort'] = 'Keranjang';
$string['savepercent'] = 'Hemat {$a}%';
$string['paybefore'] = 'Selesaikan pembayaran sebelum: {$a}';
$string['checkpaymentstatus'] = 'Segarkan / Cek Status Pembayaran';
$string['autoselectedgateway'] = 'Metode pembayaran: <strong>{$a}</strong>';
$string['alreadyowned'] = 'Sudah Dimiliki';
$string['alreadyownednotice'] = 'Anda sudah memiliki akses aktif untuk seluruh kursus pada produk ini.';
$string['opencourse'] = 'Buka Kursus';
$string['productalreadyowned'] = 'Anda sudah memiliki kursus atau paket ini dengan akses aktif sehingga tidak dapat dibeli ulang.';

// v1.2.0 Commercial Polish & Operasi Admin.
$string['coverimage'] = 'Gambar sampul (thumbnail)';
$string['allcategories'] = 'Semua kategori';
$string['sort_default'] = 'Urutan: Unggulan';
$string['sort_newest'] = 'Urutan: Terbaru';
$string['sort_price_asc'] = 'Harga: Termurah';
$string['sort_price_desc'] = 'Harga: Termahal';
$string['downloadpdf'] = 'Unduh PDF';
$string['webhooklogs'] = 'Log Webhook & Gateway';
$string['webhooks'] = 'Log';
$string['nowebhookpayload'] = 'Belum ada catatan transaksi gateway atau payload webhook untuk pesanan ini.';
$string['syncstatus'] = 'Sinkron Status';
$string['syncpaid'] = 'Pembayaran terkonfirmasi via API gateway! Pesanan ditandai LUNAS dan pengguna telah di-enrol.';
$string['syncstillwaiting'] = 'Tersinkronisasi dengan gateway: pembayaran masih menunggu.';
$string['ordercancelled'] = 'Pesanan dibatalkan.';
$string['confirmcancelorder'] = 'Batalkan pesanan yang belum dibayar ini?';
$string['renewalwindowdays'] = 'Jendela perpanjangan awal (hari)';
$string['renewalwindowdays_desc'] = 'Izinkan siswa membeli ulang/memperpanjang akses kursus dalam sekian hari sebelum masa aktif berakhir (0 = hanya setelah kedaluwarsa).';
$string['event_order_created'] = 'Pesanan PayID dibuat';
$string['event_order_paid'] = 'Pesanan PayID lunas';
$string['event_order_refunded'] = 'Pesanan PayID di-refund';
$string['event_voucher_redeemed'] = 'Voucher PayID ditukarkan';

// v2.0.0 Enterprise & Growth (PPN/NPWP, Kursi Korporat, Afiliasi, Grafik).
$string['tax_enabled'] = 'Aktifkan Pajak / PPN';
$string['tax_enabled_desc'] = 'Terapkan pajak (mis. PPN Indonesia) pada pesanan berbayar.';
$string['tax_label'] = 'Label pajak';
$string['tax_label_desc'] = 'Label yang tampil di keranjang dan invoice (mis. PPN).';
$string['tax_rate'] = 'Tarif pajak (%)';
$string['tax_rate_desc'] = 'Persentase tarif pajak (mis. 11 untuk PPN 11%).';
$string['tax_inclusive'] = 'Harga sudah termasuk pajak';
$string['tax_inclusive_desc'] = 'Jika dicentang, harga produk sudah termasuk pajak; jika tidak, pajak ditambahkan di atas subtotal.';
$string['buyercompanyplaceholder'] = 'Nama Perusahaan / Instansi (opsional untuk invoice B2B)';
$string['buyernpwpplaceholder'] = 'NPWP (opsional)';
$string['corporatebulktitle'] = 'Pembelian Kursi Massal (Korporat / Tim)';
$string['seatcount'] = 'Jumlah kursi (2-500)';
$string['buybulkseats'] = 'Beli Kursi Massal (Auto Voucher)';
$string['corporateseatvouchers'] = 'Kode Voucher Kursi Korporat';
$string['downloadseatscsv'] = 'Unduh CSV Voucher Kursi';
$string['manageaffiliates'] = 'Afiliasi & Komisi';
$string['affiliate_default_rate'] = 'Komisi afiliasi default (%)';
$string['affiliate_default_rate_desc'] = 'Persentase komisi default saat mendaftarkan mitra afiliasi baru.';
$string['addaffiliate'] = 'Daftarkan Mitra Afiliasi';
$string['referralcode'] = 'Kode Referral';
$string['commissionrate'] = 'Komisi (%)';
$string['bankinfo'] = 'Rekening / Info Pencairan';
$string['affiliatepartners'] = 'Mitra Afiliasi';
$string['commissions'] = 'Riwayat Komisi';
$string['commissionamount'] = 'Komisi';
$string['markcommissionpaid'] = 'Tandai Dibayar';
$string['noaffiliates'] = 'Belum ada mitra afiliasi terdaftar.';
$string['nocommissions'] = 'Belum ada komisi tercatat.';
$string['affiliate_usernotfound'] = 'Tidak ditemukan pengguna Moodle aktif dengan email tersebut.';
$string['affiliate_exists'] = 'Pengguna atau kode referral tersebut sudah terdaftar.';
$string['affiliate_added'] = 'Mitra afiliasi berhasil didaftarkan.';
$string['commission_paid'] = 'Komisi ditandai sudah dibayar.';
$string['affiliateportal'] = 'Portal Mitra Afiliasi';
$string['notanaffiliate'] = 'Akun Anda belum terdaftar sebagai mitra afiliasi.';
$string['yourreferrallink'] = 'Tautan Referral Anda';
$string['pendingcommission'] = 'Komisi Tertunda';
$string['paidcommission'] = 'Komisi Terbayar';
$string['chart_monthlyrevenue'] = 'Pendapatan Lunas Bulanan (6 Bulan Terakhir)';
$string['chart_gatewaybreakdown'] = 'Pendapatan per Payment Gateway';

// v2.0.1 - v2.2.0 strings.
$string['privacy:metadata:local_payid_affiliates'] = 'Menyimpan profil mitra afiliasi terdaftar dan informasi pencairan.';
$string['privacy:metadata:local_payid_commissions'] = 'Menyimpan komisi afiliasi dari pesanan referral.';
$string['privacy:metadata:buyer_company'] = 'Nama perusahaan/instansi B2B opsional pada invoice.';
$string['privacy:metadata:buyer_npwp'] = 'Nomor NPWP opsional pada invoice.';
$string['privacy:metadata:referral_code'] = 'Kode referral unik milik mitra afiliasi.';
$string['privacy:metadata:bank_info'] = 'Informasi rekening pencairan komisi afiliasi.';
$string['privacy:metadata:affiliate_id'] = 'ID mitra afiliasi.';
$string['privacy:metadata:orderid'] = 'ID pesanan terkait.';
$string['privacy:metadata:commission_amount'] = 'Nominal komisi yang dihitung.';
$string['msg_corporate_paid_subject'] = 'Voucher kursi korporat siap untuk pesanan {$a->ordernumber}';
$string['msg_corporate_paid_body'] = "Terima kasih! Pembayaran korporat sebesar {\$a->amount} untuk pesanan {\$a->ordernumber} telah dikonfirmasi.\n\nSebanyak {\$a->seats} kode voucher enrolment sekali pakai telah dibuat dan siap dilihat atau diunduh (CSV) di halaman invoice:\n{\$a->url}";
$string['myactiveaccess'] = 'Akses Kursus Aktif Saya';
$string['orderhistory'] = 'Riwayat Pesanan';
$string['expiringindays'] = 'Berakhir dalam {$a} hari';
$string['renewnow'] = 'Perpanjang Sekarang';
$string['attach_pdf_invoice'] = 'Lampirkan invoice PDF pada email konfirmasi';
$string['attach_pdf_invoice_desc'] = 'Otomatis melampirkan file invoice PDF A4 saat mengirim email konfirmasi pembayaran lunas.';
$string['copycode'] = 'Salin';
$string['copied'] = 'Tersalin!';
$string['confirmdelete'] = 'Apakah Anda yakin ingin menghapus item ini?';
$string['confirmmarkpaid'] = 'Tandai pesanan ini LUNAS dan langsung daftarkan pengguna ke seluruh kursus?';
$string['confirmrevoke'] = 'Refund pesanan ini dan tangguhkan (suspend) akses kursus pengguna?';
$string['couponcodeexists'] = 'Kode kupon ini sudah digunakan.';
$string['invalidcouponvalue'] = 'Nilai diskon harus lebih besar dari 0.';
$string['invalidcouponpercent'] = 'Diskon persentase tidak boleh melebihi 100%.';
$string['invaliddatewindow'] = 'Tanggal berakhir harus setelah tanggal mulai.';

// v2.3.0 Subscription & Membership (Bahasa Indonesia).
$string['sub_settings_heading'] = 'Pengaturan Subscription & Membership';
$string['sub_settings_heading_desc'] = 'Atur opsi Free Trial, kebijakan ganti paket (Upgrade/Downgrade), pembuatan invoice perpanjangan otomatis, masa tenggang (grace period), dan auto-debit recurring opsional.';
$string['sub_enable_trial'] = 'Aktifkan Free Trial';
$string['sub_enable_trial_desc'] = 'Izinkan pengguna mengaktifkan masa coba gratis 1x pada paket yang memiliki Hari Trial > 0.';
$string['sub_switch_policy'] = 'Kebijakan Ganti Paket (Upgrade / Downgrade)';
$string['sub_switch_policy_desc'] = 'Pilih cara perhitungan sisa masa aktif saat pelanggan aktif berpindah ke paket langganan lain.';
$string['sub_switch_stack'] = 'Stacking (Perpanjang setelah periode aktif selesai — Disarankan)';
$string['sub_switch_prorate'] = 'Prorata (Potong harga paket baru dengan kredit sisa periode)';
$string['sub_switch_immediate'] = 'Langsung (Mulai siklus paket baru seketika)';
$string['sub_renewal_days_before'] = 'Buat invoice perpanjangan sebelum habis (hari)';
$string['sub_renewal_days_before_desc'] = 'Buat tagihan perpanjangan otomatis dan kirim pengingat pembayaran sekian hari sebelum periode berakhir.';
$string['sub_default_grace_days'] = 'Masa tenggang default (hari)';
$string['sub_default_grace_days_desc'] = 'Jumlah hari pelanggan tetap dapat mengakses kursus setelah jatuh tempo (past_due) sebelum auto-suspend.';
$string['sub_enable_autodebit'] = 'Aktifkan Auto-Debit Recurring Native (Midtrans / Xendit)';
$string['sub_enable_autodebit_desc'] = 'Izinkan pelanggan mengaktifkan penagihan auto-debit Xendit Recurring / Midtrans Subscription selain invoice perpanjangan standar.';
$string['task_process_subscriptions'] = 'Proses perpanjangan, masa tenggang, dan kedaluwarsa langganan PayID';
$string['admin_plans'] = 'Paket Langganan';
$string['admin_subscriptions'] = 'Pelanggan & MRR';
$string['createplan'] = 'Buat Paket Langganan';
$string['editplan'] = 'Edit Paket Langganan';
$string['planname'] = 'Nama Paket';
$string['plancode'] = 'Kode Paket';
$string['paymentaccount'] = 'Akun Pembayaran';
$string['compareprice'] = 'Harga Coret (Pembanding)';
$string['billinginterval'] = 'Siklus Tagihan';
$string['planscope'] = 'Cakupan Akses Kursus';
$string['scope_all_courses'] = 'Semua Kursus Aktif (All-Access)';
$string['scope_categories'] = 'Kategori Kursus Pilihan';
$string['scope_courses'] = 'Kursus Spesifik Pilihan';
$string['scopecategories'] = 'Kategori (jika cakupan Kategori)';
$string['scopecourses'] = 'Kursus (jika cakupan Kursus Spesifik)';
$string['trialdays'] = 'Hari Trial';
$string['gracedays'] = 'Masa Tenggang (Hari)';
$string['sortorder'] = 'Urutan Tampil';
$string['autoenrollnew'] = 'Auto-enrol kursus baru';
$string['featuredplan'] = 'Unggulan (Best Value)';
$string['plansaved'] = 'Paket langganan berhasil disimpan.';
$string['planarchived'] = 'Paket langganan diarsipkan.';
$string['archive'] = 'Arsipkan';
$string['noplansyet'] = 'Belum ada paket langganan yang dibuat.';
$string['viewpublicplans'] = 'Lihat Halaman Paket';
$string['membershipplans'] = 'Paket Membership';
$string['membershipplans_sub'] = 'Buka akses pembelajaran terstruktur tanpa batas dengan paket membership fleksibel.';
$string['mysubscriptions'] = 'Langganan Saya';
$string['viewmembershipplans'] = 'Lihat Paket Membership';
$string['noplansavailable'] = 'Saat ini belum ada paket membership yang tersedia.';
$string['nosubscriptionsyet'] = 'Belum ada langganan yang tercatat.';
$string['plannotfound'] = 'Paket langganan tidak ditemukan atau tidak aktif.';
$string['trialnoteligible'] = 'Anda tidak memenuhi syarat untuk masa coba gratis pada paket ini.';
$string['trialstarted'] = 'Masa coba gratis Anda aktif! Anda telah otomatis terdaftar di seluruh kursus dalam paket.';
$string['subactivated'] = 'Langganan Anda sekarang aktif!';
$string['subcancelled'] = 'Langganan dibatalkan. Anda tetap memiliki akses hingga akhir periode berjalan.';
$string['subexpirednow'] = 'Langganan diakhiri dan akses kursus telah di-suspend.';
$string['subsynced'] = 'Berhasil menyinkronkan {$a} kursus untuk pelanggan ini.';
$string['sub_mrr'] = 'Estimasi MRR';
$string['sub_status_active'] = 'Aktif';
$string['sub_status_trialing'] = 'Masa Trial';
$string['sub_status_past_due'] = 'Masa Tenggang';
$string['sub_status_cancelled'] = 'Dibatalkan';
$string['sub_status_expired'] = 'Kedaluwarsa';
$string['periodend'] = 'Akhir Periode Aktif';
$string['billingmode'] = 'Mode Tagihan';
$string['synccourses'] = 'Sinkron Kursus';
$string['forceexpire'] = 'Akhiri Sekarang';
$string['includesnewcourses'] = 'Otomatis mencakup kursus baru yang dirilis';
$string['graceperiodinfo'] = 'Masa tenggang {$a} hari saat perpanjangan';
$string['startfreetrial'] = 'Mulai Trial Gratis {$a} Hari';
$string['subscribenow'] = 'Berlangganan Sekarang';
$string['switchplan'] = 'Pindah ke Paket Ini';
$string['renewnow'] = 'Perpanjang Sekarang';
$string['payrenewalinvoice'] = 'Bayar Tagihan Perpanjangan';
$string['cancelsubscription'] = 'Batalkan Langganan';
$string['prorationcredit'] = 'Termasuk kredit prorata {$a} dari paket Anda saat ini';
$string['enableautodebit'] = 'Aktifkan Auto-Debit';
$string['autodebitenabled'] = 'Penagihan auto-debit recurring berhasil diaktifkan.';
$string['autodebitunavailable'] = 'Auto-debit belum diaktifkan atau belum dikonfigurasi pada akun pembayaran ini.';
$string['planimage'] = 'Gambar Sampul Paket';
$string['planimage_help'] = 'Disarankan rasio 16:9 (JPG, PNG, atau WebP) untuk ditampilkan pada bagian atas kartu paket membership.';
$string['removeimage'] = 'Hapus gambar saat ini';
$string['planscope_all_label'] = 'Akses penuh ke seluruh kursus aktif';
$string['planscope_categories_label'] = 'Akses kategori pilihan ({$a} kursus)';
$string['planscope_courses_label'] = 'Akses {$a} kursus pilihan';
$string['type_subscription'] = 'Langganan';
$string['privacy:metadata:local_payid_subscriptions'] = 'Catatan langganan membership berkala milik pengguna.';
$string['privacy:metadata:local_payid_sub_events'] = 'Log audit siklus hidup langganan milik pengguna.';
$string['privacy:metadata:planid'] = 'ID paket membership yang dilanggan.';
$string['privacy:metadata:gateway'] = 'Payment gateway yang digunakan untuk penagihan.';
$string['privacy:metadata:current_period_start'] = 'Waktu mulai siklus penagihan saat ini.';
$string['privacy:metadata:current_period_end'] = 'Waktu berakhir siklus penagihan saat ini.';
$string['privacy:metadata:subscriptionid'] = 'ID langganan terkait.';
$string['privacy:metadata:event_type'] = 'Jenis peristiwa siklus hidup yang dicatat pada langganan.';

// v2.4.0 Hybrid per-product subscription (Bahasa Indonesia).
$string['purchasemode'] = 'Mode Pembelian';
$string['purchasemode_one_time'] = 'Sekali Bayar Saja (One-Time)';
$string['purchasemode_subscription'] = 'Langganan Berkala Saja (Subscription)';
$string['purchasemode_both'] = 'Hybrid (Sekali Bayar & Langganan)';
$string['subpriceidr'] = 'Harga Langganan (IDR)';
$string['subinterval'] = 'Siklus Tagihan Langganan';
$string['onetimeoption'] = 'Beli Sekali Bayar';
$string['subscriptionoption'] = 'Berlangganan Berkala';
$string['subavailablebadge'] = 'Atau langganan {$a}';
$string['invalidsubprice'] = 'Harga langganan harus lebih besar dari 0.';
