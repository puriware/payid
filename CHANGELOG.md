# Changelog

Semua perubahan penting pada **PayID Commerce Suite for Moodle 5.3+** didokumentasikan dalam file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) dan menggunakan [Semantic Versioning](https://semver.org/).

## [2.3.0] - 2026-12-22

### Added
- **Subscription & Membership Engine (`local_payid` + `enrol_payid`)**:
  - Mendukung paket *All-Access*, *Kategori Kursus* (termasuk subkategori), dan *Kursus Pilihan* (`admin_plans.php`, `plans.php`, `subscriptions.php`, `admin_subscriptions.php` dengan dashboard MRR live).
  - Penagihan hybrid: **Managed Renewal + Auto-Invoicing** di seluruh 5 gateway Indonesia + **Native Auto-Debit Recurring** (`recurring_gateway.php` terhubung ke webhook `paygw_midtrans` & `paygw_xendit`).
  - Opsi admin **Free Trial** (`sub_enable_trial`, 1x per pengguna per paket) dan **Kebijakan Ganti Paket** (`stack`, `prorate`, `immediate`).
  - **Auto-enrol kursus baru** (`course_created`/`course_updated` observer), isolasi kepemilikan kursus satuan/lifetime saat langganan kedaluwarsa, serta unggah **Gambar Sampul Paket** (`planimage`).
  - Cakupan penuh **Privacy API** untuk tabel `local_payid_subscriptions` & `local_payid_sub_events`, plus PHPUnit `subscription_lifecycle_test`.
- **Desain PDF Invoice A4 Eksekutif**: Font sans-serif **Helvetica**, penyematan logo SVG/PNG otomatis dari memori (`ImageSVG`/`Image`), header beraksen Deep Navy + Turquoise, dan ringkasan B2B NPWP.

### Fixed
- Menghapus breadcrumb duplikat pada `cart.php`, `redeem.php`, dan `orders.php` serta memperbarui tampilan kartu `orders.php`, `redeem.php`, `checkout.php`, dan `plans.php`.

## [2.2.0] - 2026-12-22

### Added & Improved
- **Privacy API Lengkap (`local_payid`)**: Menambahkan metadata & ekspor data pribadi untuk tabel `local_payid_affiliates`, `local_payid_commissions`, serta kolom `buyer_company` dan `buyer_npwp` pada `local_payid_orders`.
- **Standardisasi Header GPLv3 & CI Check**: Menambahkan header lisensi GPLv3 Moodle standar ke seluruh 38 file PHP `paygw_*` dan menambahkan pengecekan otomatis di `payid-ci.yml`.
- **Unit Tests Lengkap**: Menambahkan `enrol_payid/tests/enrol_stacking_test.php`, `paygw_xendit/tests/webhook_test.php`, `paygw_tripay/tests/signature_test.php`, serta pengujian PPN (eksklusif/inklusif) dan anti self-referral afiliasi di `commerce_core_test.php`.
- **Mustache Template Katalog**: Memisahkan tampilan kartu produk ke `templates/product_card.mustache` agar mudah di-override oleh tema Moodle.
- **Panel Akses Kursus Aktif & Perpanjang 1-Klik**: Menampilkan daftar kursus `enrol_payid`, sisa masa aktif, dan tombol **Perpanjang Sekarang** di `orders.php`.
- **Deduplikasi Order "Beli Langsung"**: Mencegah duplikasi order `pending` bila user menekan *Beli Langsung* berulang kali dalam 1 jam untuk produk yang sama.
- **Navigasi Portal Afiliasi**: Menampilkan tombol & menu *Portal Mitra Afiliasi* otomatis di katalog dan navigasi bagi mitra terdaftar.
- **Email Kursi Korporat & Lampiran PDF Invoice**: Pesan konfirmasi khusus untuk order `corporate_seats` + opsi otomatis melampirkan file invoice PDF (`invoice_pdf_generator`, setting `attach_pdf_invoice`).
- **Kupon pada Pembelian Kursi Korporat**: Mendukung penerapan kode kupon diskon saat pembelian kursi massal (korporat/tim).
- Menyelaraskan seluruh 7 plugin ke versi `2026122202` (`2.2.0`).

## [2.0.0] - 2026-12-22

### Added — Enterprise & Growth (Phase 3)
- **Indonesian Tax (PPN) & B2B NPWP**: Pengaturan `tax_enabled`, `tax_label`, `tax_rate`, `tax_inclusive`, serta input Nama Perusahaan & NPWP di checkout dan tercetak pada Invoice HTML & PDF.
- **Corporate Bulk Seat Purchase**: Pembelian kursi massal (2–500 kursi) pada halaman produk yang otomatis men-generate voucher enrolment *single-use* saat lunas, lengkap dengan tombol unduh CSV voucher kursi di halaman Invoice.
- **Affiliate / Referral System**: Pelacakan kode `?ref=CODE`, anti self-referral, pencatatan komisi otomatis saat order lunas, pembatalan komisi saat refund, halaman Admin (`manage/affiliates.php`), dan Portal Mitra (`affiliate.php`).
- **Revenue Analytics Charts**: Grafik batang pendapatan 6 bulan terakhir (`\core\chart_bar`) dan grafik donat distribusi payment gateway (`\core\chart_pie`) di `manage/dashboard.php`.
- **Database Upgrade (`db/upgrade.php`)**: Migrasi skema otomatis `2026122201` (7 kolom baru pada `local_payid_orders` + 2 tabel baru `local_payid_affiliates` & `local_payid_commissions`).

### Added — Commercial Polish & Admin Operations (Phase 2 / v1.2.0)
- **Product Cover Images**: Upload thumbnail produk via Moodle File API (`productimage`) dengan fallback otomatis ke gambar overview course.
- **Catalog Enhancements**: Filter kategori course, pengurutan (Unggulan, Terbaru, Harga Termurah/Termahal), dan paginasi 12 produk/halaman.
- **Downloadable PDF Invoice**: Generasi PDF A4 native via Moodle TCPDF (`invoice_pdf.php`).
- **Moodle Core Events**: `order_created`, `order_paid`, `order_refunded`, `voucher_redeemed`.
- **Admin Ops & Student UX**: Tombol *Sinkron Status* & halaman *Log Webhook* (`manage/order_webhook.php`), tombol *Batalkan* order pending oleh siswa, serta pengaturan *Jendela Perpanjangan Awal* (`renewalwindowdays`, default 7 hari).

### Added — Moodle Marketplace Readiness (Phase 1 / v1.1.0)
- **Privacy API Compliance**: Seluruh 5 gateway `paygw_*` kini mengimplementasikan `\core_payment\privacy\paygw_provider` lengkap dengan `export_payment_data()`, `delete_data_for_payment_sql()`, dan `add_external_location_link()`.
- **Per-Plugin README.md & PHPUnit Tests**: Menambahkan `README.md` di masing-masing dari 7 plugin serta unit test `commerce_core_test.php` dan `signature_test.php`.

## [1.0.5] - 2026-12-22

### Changed
- **Rename `paygw_duitku` → `paygw_payidduitku`**: Menyesuaikan nama Frankenstyle agar unik di Moodle Marketplace.
- **Single-Gateway Auto-Select**: Checkout otomatis langsung membuka gateway jika hanya 1 metode pembayaran yang aktif (`local_payid/direct_pay`).
- **Anti-Repurchase Guard**: Mencegah pembelian ulang course/paket saat user masih memiliki akses aktif (menampilkan badge *Sudah Dimiliki* & tombol *Buka Kursus*).
- **CI/CD Moodle Marketplace**: Menangani HTTP 422 (nomor versi sudah ada) secara *graceful* agar rilis multi-plugin tetap berjalan lancar, serta menyamakan seluruh `$plugin->version` ke `2026122200` (`1.0.5`).

## [1.0.3] - 2026-12-21

### Added
- **Active Status Verification (Pull API) untuk seluruh 5 Payment Gateway**:
  - `paygw_midtrans`: `GET /v2/{order_id}/status`
  - `paygw_xendit`: `GET /v2/invoices/{xendit_invoice_id}`
  - `paygw_duitku`: `POST /webapi/api/merchant/transactionStatus`
  - `paygw_tripay`: `GET /transaction/detail?reference={reference}`
  - `paygw_doku`: `GET /orders/v1/status/{invoice_number}` dengan `build_get_signature()` khusus GET (tanpa `Digest`)
- **Sinkronisasi Terpusat Multi-Gateway**: `order_manager::sync_order_payment_status()` memeriksa seluruh gateway yang memiliki transaksi untuk order tersebut (menangani perpindahan gateway, localhost, dan webhook terlambat) di `checkout.php` & `invoice.php`.
- **Scheduled Task Rekonsiliasi**: `\local_payid\task\reconcile_waiting_orders` berjalan otomatis setiap 10 menit.

### Fixed
- **Bug `core/ajax` Promise**: Memperbaiki `Ajax.call([...])[0]` di seluruh 5 AMD JS gateway agar response AJAX ter-await dengan benar.
- **Validasi Key vs Environment**: Menambahkan validasi prefix key Sandbox vs Production di `paygw_midtrans` (`SB-Mid-` vs `Mid-`) dan `paygw_xendit` (`xnd_development_` vs `xnd_production_`).
- **Sanitasi Nomor HP & Cancel URL**: Membersihkan karakter non-digit pada nomor telepon user untuk `paygw_duitku`, `paygw_tripay`, dan `paygw_doku`, serta menambahkan `callback_url_cancel` pada `paygw_doku`.

## [1.0.2] - 2026-12-21

### Improved
- **Konfigurasi 5 Payment Gateway Indonesia (`paygw_*`)**:
  - `paygw_midtrans`: Menambahkan input `signaturekey` (Webhook Signature Key opsional / override dari Server Key), pilihan `snap_mode` (`popup` vs `redirect`), filter `enabled_payments`, validasi `merchantid` wajib, serta tombol bantuan (*help button*) EN/ID pada semua field kredensial.
  - `paygw_xendit`: Menambahkan pemilih `environment` (`sandbox` / `production`), input `publickey` (opsional), filter `payment_methods`, serta help button EN/ID.
  - `paygw_duitku`: Menambahkan input `paymentmethod` (opsional kode channel Duitku) dan help button EN/ID pada kredensial & signature.
  - `paygw_tripay`: Memperluas daftar pilihan `channel` (QRIS2, CIMB/OCBC/Danamon VA, OVO, DANA, ShopeePay, Alfamidi) dan menambahkan help button EN/ID pada Merchant Code, API Key, dan Private Key (Signature Key).
  - `paygw_doku`: Menambahkan filter `payment_method_types` (opsional) dan help button EN/ID pada Client ID dan Secret Key (Shared Key / Signature Key).

## [1.0.1] - 2026-12-21

### Security
- **IDOR & Status Guard**: Menambahkan `order_manager::assert_payable_for_user()` serta validasi kepemilikan order pada `local_payid\payment\service_provider::get_payable()` dan seluruh 5 external API `paygw_*_create_transaction` agar user tidak dapat menginisiasi pembayaran atas order milik user lain atau order yang sudah lunas/kedaluwarsa.
- **Defense-in-Depth Webhook Validation**:
  - `paygw_midtrans`, `paygw_duitku`, `paygw_tripay`, `paygw_doku`, `paygw_xendit`: Menambahkan validasi kesesuaian nominal bayar (`amount >= tx->amount`).
  - `paygw_xendit`: Menambahkan validasi kecocokan `xendit_invoice_id`.
  - `paygw_tripay`: Menambahkan validasi header `X-Callback-Event === 'payment_status'`.
  - `paygw_doku`: Menambahkan validasi kecocokan header `Client-Id`.
- **Access Control**: Memblokir akses URL langsung ke produk `draft`/`archived` pada `product.php` untuk non-manager, serta menegakkan capability `local/payid:purchase` pada `cart.php`, `checkout.php`, dan `redeem.php`.
- **CSV Formula Injection**: Menambahkan `catalog_manager::sanitize_csv_cell()` pada ekspor CSV di `manage/vouchers.php` dan `manage/orders.php`.
- **Validasi Form Kupon**: Menambahkan validasi kode unik, nilai diskon `> 0`, batas persentase `<= 100%`, dan rentang tanggal pada `coupon_form.php`.

### Improved (UI/UX)
- **Moodle 5.3 Primary Navigation Hook**: Menambahkan `db/hooks.php` dan `classes/hook_callbacks.php` (`\core\hook\navigation\primary_extend`) agar menu **Katalog Kursus** tampil langsung di navbar utama tema Boost beserta jumlah item keranjang.
- **Quick Buy ("Beli Langsung")**: Menambahkan tombol & aksi `buynow` pada katalog dan halaman detail produk untuk langsung membuat order dan menuju halaman pembayaran.
- **Checkout UX**: Menampilkan batas waktu pembayaran (`timeexpired`) dan tombol **Segarkan / Cek Status Pembayaran** di `checkout.php`.
- **Visual Katalog**: Menambahkan badge persentase diskon (`Hemat X%`) saat `compare_price` diisi dan aksen warna kartu pembeda Kursus Satuan vs Paket Kursus.
- **Admin UX**: Menyatukan bar tab navigasi admin di semua halaman `manage/*.php`, menambahkan dialog konfirmasi pada semua aksi destruktif (Delete, Mark Paid, Revoke/Refund), tombol **Salin Kode (Copy)** satu-klik pada daftar voucher, serta paginasi (`paging_bar`) pada daftar voucher & pesanan.
- Menambahkan 14 string bahasa baru secara sinkron untuk English (`en`) dan Bahasa Indonesia (`id`).

## [1.0.0] - 2026-12-21

### Added

#### `enrol_payid` (1.0.0)
- Plugin enrolment khusus untuk kursus satuan dan paket kursus berdurasi.
- Aksi default saat kedaluwarsa: **Suspend** (`ENROL_EXT_REMOVED_SUSPEND`) untuk menjaga nilai dan progres belajar siswa.
- Kebijakan perpanjangan **Extend / Stacking** (`enrol_or_extend_user`) yang menumpuk durasi baru di atas masa aktif yang tersisa serta mengaktifkan kembali akses *suspended*.
- Tampilan pilihan produk/paket & formulir penukaran voucher inline pada halaman enrolment course (`enrol_page_hook`).
- Scheduled task `process_expirations` untuk memproses masa aktif kedaluwarsa secara otomatis.
- Paket bahasa lengkap English (`en`) dan Bahasa Indonesia (`id`).

#### `local_payid` (1.0.0)
- Skema database relasional 9 tabel (`local_payid_products`, `local_payid_prod_courses`, `local_payid_cart`, `local_payid_coupons`, `local_payid_vouchers`, `local_payid_voucher_uses`, `local_payid_orders`, `local_payid_order_items`, `local_payid_enrol_logs`).
- Storefront katalog kursus satuan & paket multi-course dengan pencarian, filter tipe, harga coret, dan detail kursus.
- **Shopping Cart** persisten berbasis database dengan dukungan penerapan kupon diskon dan checkout multi-item.
- Sistem **Kupon Diskon** (persentase & nominal tetap IDR, minimal belanja, batas maksimal potongan, kuota global & per user, pembatasan produk, masa berlaku).
- Sistem **Generator Voucher Enrolment** oleh admin (satuan & bulk batch 1–1000 kode, ekspor CSV, toggle aktif/nonaktif) dan halaman **Redeem Voucher** bagi siswa (`/local/payid/redeem.php`) dengan Moodle Lock API.
- Manajemen order, invoice cetak (`/local/payid/invoice.php`), riwayat pesanan siswa (`/local/payid/orders.php`), dashboard KPI admin, aksi tandai lunas manual & refund/suspend, serta ekspor laporan CSV.
- Implementasi native `\core_payment\local\callback\service_provider` dan Moodle Privacy API.
- Notifikasi Moodle Messaging API (`order_created`, `payment_success`, `voucher_redeemed`, `enrolment_expiring`) serta scheduled tasks kedaluwarsa order & pengingat H-7/H-3/H-1.
- Paket bahasa lengkap English (`en`) dan Bahasa Indonesia (`id`).

#### Payment Gateway Plugins (`paygw_*` 1.0.0 — IDR)
- **`paygw_midtrans`**: Integrasi Midtrans Snap (popup & redirect), verifikasi webhook SHA-512, Lock API, dan AMD JS bundle.
- **`paygw_xendit`**: Integrasi Xendit XenInvoice v2, verifikasi webhook `x-callback-token`, Lock API, dan AMD JS bundle.
- **`paygw_duitku`**: Integrasi Duitku POP Create Invoice, verifikasi callback SHA-256/MD5, Lock API, dan AMD JS bundle.
- **`paygw_tripay`**: Integrasi Tripay Closed Payment API, pilihan channel pembayaran, verifikasi webhook HMAC-SHA256 `X-Callback-Signature`, Lock API, dan AMD JS bundle.
- **`paygw_doku`**: Integrasi DOKU Jokul Checkout API, verifikasi webhook HMAC-SHA256 Digest & Signature, Lock API, dan AMD JS bundle.
- Paket bahasa lengkap English (`en`) dan Bahasa Indonesia (`id`) untuk seluruh 5 gateway.
