# Changelog

Semua perubahan penting pada **PayID Commerce Suite for Moodle 5.3+** didokumentasikan dalam file ini.

Format mengikuti [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) dan menggunakan [Semantic Versioning](https://semver.org/).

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
