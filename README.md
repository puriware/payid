# PayID Commerce Suite for Moodle 5.3+

Suite plugin modular dan native untuk **Moodle 5.3+** yang menjembatani LMS Moodle dengan **5 Payment Gateway Indonesia** (Midtrans, Xendit, Duitku, Tripay, dan DOKU Jokul), dilengkapi katalog kursus & paket kursus (bundle) berdurasi, shopping cart, kupon diskon, generator voucher enrolment, invoice, laporan penjualan, serta dukungan penuh dwibahasa (**English** & **Bahasa Indonesia**).

---

## Fitur Utama

- **Single Course & Paket Kursus (Bundle) Berdurasi** (`local_payid`):
  - Admin menetapkan harga (IDR), harga promo/coret, durasi akses (`hari`, `minggu`, `bulan`, `tahun`, atau `selamanya`), kuota penjualan, dan periode penjualan.
  - 1 produk dapat berisi 1 course (*Single Course*) atau banyak course (*Course Package/Bundle*).
- **Shopping Cart & Kupon Diskon**:
  - Pengguna dapat menambahkan beberapa course/paket ke keranjang belanja, menerapkan kode kupon diskon (persentase atau nominal IDR, batas minimal belanja, cap diskon, batas kuota global & per user), lalu checkout dalam 1 transaksi.
- **Timed Enrolment, Extend/Stacking Renewal & Suspend Otomatis** (`enrol_payid`):
  - Pembelian ulang sebelum masa aktif habis otomatis **menambahkan durasi (extend/stacking)** di atas tanggal kedaluwarsa saat ini.
  - Saat masa aktif berakhir, siswa otomatis di-**Suspend** (nilai & progres tetap tersimpan) sehingga dapat langsung melanjutkan belajar jika memperpanjang.
  - Pengingat kedaluwarsa otomatis via Moodle Messaging API (default H-7, H-3, H-1).
- **Generator Voucher Admin & Enrol dengan Voucher**:
  - Admin dapat men-generate voucher enrolment secara satuan maupun **bulk batch** (1–1000 kode sekaligus) dengan prefiks kustom, target produk/paket atau course langsung, durasi kustom, batas pemakaian, tanggal berlaku, dan **Export CSV**.
  - Siswa dapat menukar voucher melalui halaman khusus (`/local/payid/redeem.php`) maupun langsung di halaman enrolment course.
- **5 Payment Gateway Indonesia Native (`paygw_*`)**:
  - Terintegrasi resmi ke subsistem `core_payment` Moodle dengan dukungan mata uang **`IDR`**, verifikasi signature kriptografis webhook, Moodle Lock API, dan idempotency.
- **Dwibahasa (Bilingual)**:
  - Seluruh 7 plugin menyediakan paket bahasa **English (`en`)** dan **Bahasa Indonesia (`id`)** secara lengkap.

---

## Struktur Plugin dalam Repositori

Repositori ini menggunakan `.gitignore` berbasis whitelist agar hanya melacak file plugin (seluruh file core Moodle dan `config.php` diabaikan):

```text
.
├── .gitignore
├── README.md
├── CHANGELOG.md
└── public/
    ├── enrol/
    │   └── payid/                     # enrol_payid (Timed enrolment, stacking renewal, suspend on expiry)
    ├── local/
    │   └── payid/                     # local_payid (Katalog, paket, cart, kupon, voucher, order, invoice, laporan)
    └── payment/
        └── gateway/
            ├── midtrans/              # paygw_midtrans (Snap Popup/Redirect + SHA-512 Webhook)
            ├── xendit/                # paygw_xendit (XenInvoice v2 + x-callback-token Webhook)
            ├── duitku/                # paygw_duitku (Duitku POP + SHA-256/MD5 Webhook)
            ├── tripay/                # paygw_tripay (Closed Payment + HMAC-SHA256 Webhook)
            └── doku/                  # paygw_doku (Jokul Checkout + HMAC-SHA256 Digest Webhook)
```

---

## Persyaratan Sistem

- **Moodle**: 5.3+ (struktur webroot `public/`)
- **PHP**: >= 8.3 (dengan `max_input_vars >= 5000`)
- **Database**: MySQL / MariaDB / PostgreSQL yang didukung Moodle 5.3

---

## Instalasi & Aktivasi

1. **Jalankan Moodle Upgrade** (via browser di `/admin/index.php` atau CLI):
   ```bash
   php -d max_input_vars=5000 admin/cli/upgrade.php --non-interactive
   ```
2. **Aktifkan Plugin Enrolment**:
   - Buka *Site administration → Plugins → Enrolments → Manage enrol plugins* → aktifkan **PayID Commerce Enrolment** (`enrol_payid`).
3. **Aktifkan Payment Gateway Indonesia**:
   - Buka *Site administration → Plugins → Payment gateways → Manage payment gateways* → aktifkan gateway yang diinginkan (Midtrans, Xendit, Duitku, Tripay, dan/atau DOKU).
4. **Konfigurasi Payment Account & Webhook**:
   - Buka *Site administration → Payments → Payment accounts* → buat akun pembayaran → masukkan kredensial Sandbox/Production masing-masing gateway.
   - Daftarkan URL Webhook berikut pada dashboard masing-masing payment gateway:
     - **Midtrans**: `https://<domain-anda>/payment/gateway/midtrans/webhook.php`
     - **Xendit**: `https://<domain-anda>/payment/gateway/xendit/webhook.php`
     - **Duitku**: `https://<domain-anda>/payment/gateway/duitku/webhook.php`
     - **Tripay**: `https://<domain-anda>/payment/gateway/tripay/webhook.php`
     - **DOKU**: `https://<domain-anda>/payment/gateway/doku/webhook.php`
5. **Kelola Produk, Kupon & Voucher**:
   - Buka *Site administration → Plugins → Local plugins → PayID Commerce* untuk mengelola Dashboard, Produk/Paket Kursus, Kupon Diskon, Voucher Enrolment, dan Pesanan.

---

## Halaman Utama Pengguna

| Fitur | URL |
| :--- | :--- |
| Katalog Kursus & Paket | `/local/payid/index.php` |
| Keranjang Belanja (Shopping Cart) | `/local/payid/cart.php` |
| Tukar Voucher Enrolment | `/local/payid/redeem.php` |
| Pesanan Saya & Invoice | `/local/payid/orders.php` |
| Dashboard Admin Commerce | `/local/payid/manage/dashboard.php` |

---

## Lisensi

Seluruh plugin dalam suite ini dilisensikan di bawah **GNU GPL v3 or later** (selaras dengan lisensi Moodle).
