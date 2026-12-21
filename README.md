# PayID Commerce Suite for Moodle 5.3+

[![PayID CI](https://img.shields.io/badge/Moodle-5.3%2B-f98012?logo=moodle&logoColor=white)](https://moodle.org)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.3-777BB4?logo=php&logoColor=white)](https://php.net)
[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)
[![Languages](https://img.shields.io/badge/Languages-EN%20%7C%20ID-success)]()

Suite **7 plugin modular dan native untuk Moodle 5.3+** yang menjembatani LMS Moodle dengan **5 Payment Gateway Indonesia** (**Midtrans, Xendit, Duitku, Tripay, dan DOKU Jokul**). Dilengkapi katalog kursus satuan & paket kursus (*bundle*) berdurasi, **Shopping Cart**, **Kupon Diskon**, **Generator Voucher Enrolment Admin & Redeem Siswa**, **Invoice Cetak**, **Dashboard Laporan Admin**, serta dukungan dwibahasa penuh (**English** & **Bahasa Indonesia**).

---

## Daftar Isi

1. [Fitur Utama](#fitur-utama)
2. [Arsitektur & Struktur Plugin](#arsitektur--struktur-plugin)
3. [Persyaratan Sistem](#persyaratan-sistem)
4. [Cara Instalasi](#cara-instalasi)
5. [Konfigurasi 5 Payment Gateway Indonesia](#konfigurasi-5-payment-gateway-indonesia)
6. [Panduan Admin & Alur Siswa](#panduan-admin--alur-siswa)
7. [Keamanan, Capabilities & Scheduled Tasks](#keamanan-capabilities--scheduled-tasks)
8. [CI/CD GitHub Actions (Build ZIP, Release & Deploy)](#cicd-github-actions-build-zip-release--deploy)
9. [Troubleshooting](#troubleshooting)
10. [Lisensi](#lisensi)

---

## Fitur Utama

### E-Commerce & Paket Kursus (`local_payid`)
- **Kursus Satuan & Paket Multi-Course (Bundle)**: Admin dapat mengelompokkan 1 atau banyak course dalam satu produk, menetapkan harga IDR, harga coret (*compare price*) dengan badge persentase hemat otomatis, kuota penjualan, dan jadwal periode promo.
- **Durasi Akses Fleksibel**: Mendukung durasi berbasis `hari`, `minggu`, `bulan`, `tahun`, maupun `selamanya (lifetime)`.
- **Shopping Cart & Quick Buy**: Pengguna dapat mengumpulkan beberapa kursus/paket di keranjang belanja persisten atau langsung klik **Beli Langsung** untuk checkout instan.
- **Kupon Diskon Keranjang**: Mendukung potongan persentase (`%`) atau nominal tetap (`IDR`), minimal belanja, batas maksimal potongan (*cap*), kuota global & per user, pembatasan ke produk tertentu, serta periode berlaku.
- **Generator Voucher Enrolment (Admin) & Redeem (Siswa)**:
  - Admin dapat men-generate kode voucher secara satuan atau **bulk batch (1–1000 kode)** dengan prefiks kustom, target produk/paket atau course langsung, durasi kustom, batas pemakaian, tanggal berlaku, tombol **Salin (Copy)** satu-klik, dan **Ekspor CSV**.
  - Siswa dapat menukarkan voucher melalui halaman `/local/payid/redeem.php` atau langsung dari kotak voucher di halaman enrolment course.
- **Invoice, Dashboard & Laporan**: Nomor invoice sekuensial otomatis (`INV-YYYYMM-XXXXX`), halaman cetak invoice, dashboard KPI admin, aksi manual *Mark Paid* & *Revoke/Refund*, paginasi, serta ekspor CSV yang aman dari *formula injection*.
- **Navigasi Native Boost 5.3**: Menggunakan Moodle Hook API (`\core\hook\navigation\primary_extend`) sehingga menu **Katalog Kursus** muncul otomatis di navbar utama Boost.

### Timed Enrolment (`enrol_payid`)
- **Extend / Stacking Renewal**: Pembelian ulang atau penukaran voucher sebelum masa aktif berakhir otomatis **menambahkan durasi baru di atas tanggal kedaluwarsa saat ini** (`max(timeend, now) + duration`) dan mengaktifkan kembali akun yang sempat *suspended*.
- **Auto-Suspend Saat Kedaluwarsa**: Default aksi kedaluwarsa adalah **Suspend** (`ENROL_EXT_REMOVED_SUSPEND`) sehingga nilai, tugas, dan progres belajar siswa tetap utuh saat mereka memperpanjang akses.
- **Pengingat Otomatis**: Scheduled task mengirim notifikasi/email Moodle Messaging API pada H-7, H-3, dan H-1 (dapat dikonfigurasi) sebelum akses berakhir.

### 5 Payment Gateway Indonesia (`paygw_*`)
- Terintegrasi resmi ke Moodle `core_payment` dengan mata uang **`IDR`** (QRIS, Virtual Account BCA/BRI/BNI/Mandiri/BSI/Permata/CIMB, GoPay, OVO, DANA, ShopeePay, Kartu Kredit, Alfamart/Indomaret).
- Seluruh gateway mendukung **Sandbox & Production**, verifikasi kriptografis webhook, validasi nominal (*defense-in-depth*), Moodle Lock API, dan *idempotent delivery*.

---

## Arsitektur & Struktur Plugin

Repositori ini menggunakan `.gitignore` berbasis *whitelist* sehingga hanya melacak file plugin, dokumentasi, dan workflow CI/CD (seluruh core Moodle dan `config.php` diabaikan):

```text
.
├── .github/workflows/
│   ├── payid-ci.yml                  # CI: PHP lint, XMLDB, EN/ID parity, AMD JS check
│   └── payid-release-deploy.yml      # CD: Generate ZIP rilis, GitHub Release & Publish ke Moodle Marketplace
├── .gitignore
├── README.md
├── CHANGELOG.md
└── public/
    ├── enrol/
    │   └── payid/                    # enrol_payid (Timed enrolment, stacking renewal, suspend on expiry)
    ├── local/
    │   └── payid/                    # local_payid (Katalog, paket, cart, kupon, voucher, order, invoice, laporan)
    └── payment/
        └── gateway/
            ├── midtrans/             # paygw_midtrans (Snap Popup/Redirect + SHA-512 Webhook)
            ├── xendit/               # paygw_xendit (XenInvoice v2 + x-callback-token Webhook)
            ├── payidduitku/          # paygw_payidduitku (Duitku POP + SHA-256/MD5 Webhook)
            ├── tripay/               # paygw_tripay (Closed Payment + HMAC-SHA256 Webhook)
            └── doku/                 # paygw_doku (Jokul Checkout + HMAC-SHA256 Digest Webhook)
```

---

## Persyaratan Sistem

- **Moodle**: 5.3+ (struktur webroot `public/`)
- **PHP**: >= 8.3 dengan `max_input_vars >= 5000`
- **Database**: MySQL 8.0+ / MariaDB 10.11+ / PostgreSQL 15+
- **Cron Moodle**: Wajib aktif (`admin/cli/cron.php` setiap 1 menit) agar *expiry* enrolment, kedaluwarsa order, dan pengingat H-7/H-3/H-1 berjalan otomatis.

---

## Cara Instalasi

### Opsi A — Instalasi via Plugin ZIP (GitHub Releases)
Unduh file `.zip` dari halaman **GitHub Releases** repositori ini, lalu unggah melalui **Site administration → Plugins → Install plugins** sesuai urutan berikut:
1. `enrol_payid-<versi>.zip` *(wajib pertama karena menjadi dependensi `local_payid`)*
2. `local_payid-<versi>.zip`
3. Salah satu atau seluruh gateway pilihan:
   - `paygw_midtrans-<versi>.zip`
   - `paygw_xendit-<versi>.zip`
   - `paygw_payidduitku-<versi>.zip`
   - `paygw_tripay-<versi>.zip`
   - `paygw_doku-<versi>.zip`

### Opsi B — Instalasi Bundle / Git ke Root Moodle 5.3+
1. Ekstrak `payid-commerce-suite-<versi>.zip` (atau salin folder `public/*`) ke direktori root Moodle Anda.
2. Jalankan upgrade database Moodle via CLI:
   ```bash
   php -d max_input_vars=5000 admin/cli/upgrade.php --non-interactive
   php -d max_input_vars=5000 admin/cli/purge_caches.php
   ```

### Aktivasi Pasca-Instalasi
1. **Aktifkan Enrolment Plugin**: *Site administration → Plugins → Enrolments → Manage enrol plugins* → aktifkan **PayID Commerce Enrolment** (`enrol_payid`).
2. **Aktifkan Payment Gateway**: *Site administration → Plugins → Payment gateways → Manage payment gateways* → aktifkan gateway Indonesia yang digunakan.
3. **Buat Payment Account**: *Site administration → Payments → Payment accounts* → klik **Create payment account**, lalu konfigurasi kredensial gateway yang dipilih.

---

## Konfigurasi 5 Payment Gateway Indonesia

### Langkah Awal di Moodle
1. Pastikan gateway yang ingin digunakan sudah aktif di **Site administration → Plugins → Payment gateways → Manage payment gateways**.
2. Buka **Site administration → Payments → Payment accounts** → klik **Create payment account** (mis. beri nama `PayID Indonesia`).
3. Pada akun pembayaran tersebut, klik nama masing-masing gateway untuk mengisi kredensial di bawah ini, centang **Enable**, lalu klik **Save changes**.

### Ringkasan Webhook & Verifikasi Keamanan

| Gateway | URL Webhook / Callback | Verifikasi Keamanan |
| :--- | :--- | :--- |
| **Midtrans** | `https://<domain>/payment/gateway/midtrans/webhook.php` | SHA-512 `signature_key` + validasi `gross_amount` |
| **Xendit** | `https://<domain>/payment/gateway/xendit/webhook.php` | `x-callback-token` + `xendit_invoice_id` + validasi `amount` |
| **Duitku** | `https://<domain>/payment/gateway/payidduitku/webhook.php` | SHA-256 request & MD5 callback `signature` + validasi `amount` |
| **Tripay** | `https://<domain>/payment/gateway/tripay/webhook.php` | HMAC-SHA256 `X-Callback-Signature` + `X-Callback-Event` + validasi `amount` |
| **DOKU Jokul** | `https://<domain>/payment/gateway/doku/webhook.php` | HMAC-SHA256 `Digest` & `Signature` + `Client-Id` + validasi `amount` |

---

### 1. Konfigurasi Midtrans (`paygw_midtrans`)
1. Login ke [Midtrans Dashboard](https://dashboard.midtrans.com/) (pilih mode **Sandbox** atau **Production** di pojok kiri atas).
2. Buka **Settings → Access Keys**, lalu salin:
   - **Merchant ID** (`G...`)
   - **Client Key** (`SB-Mid-client-...` / `Mid-client-...`)
   - **Server Key** (`SB-Mid-server-...` / `Mid-server-...`)
3. Buka **Settings → Configuration** → isi **Payment Notification URL** dengan:
   `https://<domain>/payment/gateway/midtrans/webhook.php`
4. Di Moodle (**Payment accounts → Midtrans**), isi field berikut:
   - **Merchant ID**, **Client Key**, **Server Key** *(wajib)*.
   - **Webhook Signature Key (Opsional / Override)**: Kosongkan untuk otomatis menggunakan **Server Key** (standar Midtrans: `SHA512(order_id + status_code + gross_amount + ServerKey)`), atau isi kunci kustom bila menggunakan proxy webhook.
   - **Environment**: `Sandbox` atau `Production`.
   - **Snap Checkout Mode**: `Popup` *(direkomendasikan)* atau `Redirect`.
   - **Enabled Payment Channels (Opsional)**: Contoh `qris,gopay,shopeepay,bca_va,bni_va,bri_va,echannel,credit_card` (kosongkan untuk semua channel aktif).
   - **Payment expiry (minutes)**: Default `1440` (24 jam).

### 2. Konfigurasi Xendit (`paygw_xendit`)
1. Login ke [Xendit Dashboard](https://dashboard.xendit.co/) (pilih **Test Mode** atau **Live Mode**).
2. Buka **Settings → Developers → API Keys** → buat/salin **Secret API Key** (`xnd_development_...` / `xnd_production_...`) dan opsional **Public API Key**.
3. Buka **Settings → Developers → Webhooks**:
   - Salin **Callback Verification Token** (`x-callback-token`).
   - Pada bagian **Invoices paid**, masukkan URL: `https://<domain>/payment/gateway/xendit/webhook.php`.
4. Di Moodle (**Payment accounts → Xendit**), isi:
   - **Environment**: `Test Mode (Sandbox)` atau `Live Mode (Production)`.
   - **Secret API Key** *(wajib)*, **Public API Key** *(opsional)*, **Webhook Verification Token** *(wajib)*.
   - **Enabled Payment Methods (Opsional)**: Contoh `QRIS,BCA,BNI,BRI,MANDIRI,BSI,OVO,DANA,SHOPEEPAY,CREDIT_CARD`.
   - **Invoice expiry duration (seconds)**: Default `86400` (24 jam).

### 3. Konfigurasi Duitku (`paygw_payidduitku`)
1. Login ke [Duitku Dashboard](https://passport.duitku.com/) (Sandbox/Production) → buka menu **Proyek**.
2. Salin **Merchant Code** dan **API Key (Signature Key)**.
3. Atur **Callback URL** proyek ke: `https://<domain>/payment/gateway/payidduitku/webhook.php`.
4. Di Moodle (**Payment accounts → Duitku**), isi:
   - **Merchant Code** *(wajib)*, **API Key** *(wajib)*, **Environment** (`Sandbox`/`Production`).
   - **Default Payment Method Code (Opsional)**: Kosongkan agar siswa bebas memilih di halaman Duitku POP, atau isi kode spesifik (mis. `SP` untuk QRIS, `BC` BCA VA, `BR` BRI VA, `M2` Mandiri VA, `OV` OVO, `DA` DANA).
   - **Payment expiry (minutes)**: Default `1440`.

### 4. Konfigurasi Tripay (`paygw_tripay`)
1. Login ke [Tripay Dashboard](https://tripay.co.id/) (Sandbox/Production) → buka menu **Merchant**.
2. Salin **Kode Merchant**, **API Key**, dan **Private Key (Signature Key)**.
3. Atur **URL Callback** pada pengaturan merchant ke: `https://<domain>/payment/gateway/tripay/webhook.php`.
4. Di Moodle (**Payment accounts → Tripay**), isi:
   - **Merchant Code** *(wajib)*, **API Key** *(wajib)*, **Private Key** *(wajib)*.
   - **Payment Channel**: Pilih channel (mis. `QRIS`, `QRIS2`, `BCAVA`, `BRIVA`, `BNIVA`, `MANDIRIVA`, `BSIVA`, `OVO`, `DANA`, `ALFAMART`, `INDOMARET`).
   - **Environment** (`Sandbox`/`Production`) dan **Payment expiry (hours)** (default `24`).

### 5. Konfigurasi DOKU Jokul (`paygw_doku`)
1. Login ke [DOKU Back Office](https://dashboard.doku.com/) (Sandbox/Production) → buka **Integration → API Keys**.
2. Salin **Client ID** (`BRN-...`) dan **Secret Key (Shared Key / Signature Key)**.
3. Buka pengaturan **Notification URL / Webhook** → masukkan: `https://<domain>/payment/gateway/doku/webhook.php`.
4. Di Moodle (**Payment accounts → DOKU Jokul**), isi:
   - **Client ID** *(wajib)*, **Secret Key** *(wajib)*, **Environment** (`Sandbox`/`Production`).
   - **Enabled Payment Method Types (Opsional)**: Contoh `VIRTUAL_ACCOUNT_BCA,VIRTUAL_ACCOUNT_BANK_MANDIRI,VIRTUAL_ACCOUNT_BRI,VIRTUAL_ACCOUNT_BNI,QRIS,EMONEY_OVO,CREDIT_CARD` (kosongkan untuk semua channel aktif).
   - **Payment due date (minutes)**: Default `1440`.

> **Tips Uji Coba Lokal**: Untuk menguji webhook di server lokal (`http://lms.test`), gunakan tunnel HTTPS sementara seperti **Cloudflare Tunnel** (`cloudflared tunnel --url http://lms.test`) atau **ngrok**, lalu tempelkan URL HTTPS tersebut ke pengaturan webhook Sandbox masing-masing gateway.

---

## Panduan Admin & Alur Siswa

### Halaman Admin (*Site administration → Plugins → Local plugins → PayID Commerce*)
| Halaman | Path | Fungsi |
| :--- | :--- | :--- |
| General Settings | `/admin/settings.php?section=local_payid_settings` | Prefiks invoice, batas jam order pending, hari pengingat (`7,3,1`), nama & alamat institusi di invoice. |
| Dashboard | `/local/payid/manage/dashboard.php` | Ringkasan total pendapatan, pesanan lunas/pending, produk aktif, voucher terpakai, dan transaksi terbaru. |
| Produk & Paket | `/local/payid/manage/products.php` | CRUD kursus satuan & paket multi-course, harga, harga coret, durasi akses, dan kuota. |
| Kupon Diskon | `/local/payid/manage/coupons.php` | CRUD kupon diskon keranjang (% atau IDR). |
| Voucher Enrolment | `/local/payid/manage/vouchers.php` | Generate voucher satuan/massal (batch), filter batch, salin kode, aktif/nonaktif, dan ekspor CSV. |
| Pesanan & Laporan | `/local/payid/manage/orders.php` | Filter status pesanan, lihat invoice, tandai lunas manual, refund/suspend akses, dan ekspor CSV. |

### Halaman Siswa
| Halaman | Path | Fungsi |
| :--- | :--- | :--- |
| Katalog Kursus | `/local/payid/index.php` | Pencarian & filter kursus satuan/paket, Beli Langsung atau Tambah ke Keranjang. |
| Detail Produk | `/local/payid/product.php?id=<id>` | Daftar course dalam paket, durasi, harga, dan tombol beli. |
| Keranjang Belanja | `/local/payid/cart.php` | Kelola item keranjang, terapkan kupon diskon, lanjut ke pembayaran. |
| Checkout | `/local/payid/checkout.php?orderid=<id>` | Batas waktu pembayaran, modal pilih payment gateway Indonesia, cek status pembayaran. |
| Tukar Voucher | `/local/payid/redeem.php` | Masukkan kode voucher untuk langsung terdaftar ke course/paket. |
| Pesanan & Invoice | `/local/payid/orders.php` | Riwayat transaksi & halaman cetak invoice (`/local/payid/invoice.php?id=<id>`). |

---

## Keamanan, Capabilities & Scheduled Tasks

### Capabilities (`local_payid`)
- `local/payid:manageproducts` — Kelola katalog produk & paket kursus
- `local/payid:managecoupons` — Kelola kupon diskon
- `local/payid:managevouchers` — Generate & kelola voucher enrolment
- `local/payid:viewreports` — Akses dashboard & laporan transaksi
- `local/payid:manageorders` — Tandai lunas manual & refund/suspend pesanan
- `local/payid:purchase` — Membeli kursus/paket dan menukar voucher (default: `user`, `student`, `manager`)

### Scheduled Tasks
- `\enrol_payid\task\process_expirations` (setiap 15 menit) — Memproses enrolment kedaluwarsa (default: suspend).
- `\local_payid\task\expire_pending_orders` (setiap 15 menit) — Menandai order pending yang melewati batas waktu sebagai `expired`.
- `\local_payid\task\send_expiry_reminders` (harian pukul 08:00) — Mengirim pengingat masa aktif berakhir (H-7, H-3, H-1).

---

## CI/CD GitHub Actions (Build ZIP, Release & Deploy)

Repositori ini menyediakan 2 workflow GitHub Actions siap pakai:

### 1. Continuous Integration ([payid-ci.yml](.github/workflows/payid-ci.yml))
Berjalan otomatis di setiap `push` dan `pull_request` ke `main`:
- PHP 8.3 syntax lint (`php -l`) pada seluruh file PHP di 7 plugin.
- Validasi XML untuk 6 file `db/install.xml`.
- Verifikasi 100% paritas key bahasa **English (`en`)** vs **Bahasa Indonesia (`id`)**.
- Validasi sintaks JS (`node --check`) pada 5 bundle AMD `gateways_modal.min.js`.

### 2. Release ZIP & Publish ke Moodle Marketplace ([payid-release-deploy.yml](.github/workflows/payid-release-deploy.yml))
Berjalan otomatis saat Anda mem-push tag versi (contoh: `git tag v1.0.1 && git push origin v1.0.1`) atau dijalankan manual melalui tab **Actions → Run workflow**:
1. **Build 8 File ZIP Rilis + `SHA256SUMS.txt` ke GitHub Releases**:
   - 7 ZIP individual yang langsung kompatibel dengan *Moodle Plugin Installer* & **Moodle Marketplace** (`marketplace.moodle.com`):
     `enrol_payid-<ver>.zip`, `local_payid-<ver>.zip`, `paygw_midtrans-<ver>.zip`, `paygw_xendit-<ver>.zip`, `paygw_payidduitku-<ver>.zip`, `paygw_tripay-<ver>.zip`, `paygw_doku-<ver>.zip`.
   - 1 ZIP bundle lengkap: `payid-commerce-suite-<ver>.zip`.
2. **Publish Otomatis ke Moodle Marketplace (Moodle Plugin Store)**:
   - Menggunakan official **Moodle Marketplace REST API** (`POST https://marketplace.moodle.com/api/plugins/:frankenStyle/versions`) dengan *release notes* yang diekstrak otomatis dari `CHANGELOG.md`.
   - **Cara Aktivasi**:
     1. Daftarkan masing-masing komponen plugin pertama kali pada akun developer Anda di [Moodle Marketplace](https://marketplace.moodle.com/).
     2. Buat API Token di **Account Settings → Security** (`https://marketplace.moodle.com/account/security`).
     3. Tambahkan secret bernama **`MOODLE_MARKETPLACE_TOKEN`** di GitHub repository (**Settings → Secrets and variables → Actions**).
     4. Push tag baru (mis. `v1.0.1`) atau jalankan `workflow_dispatch` (dapat memilih `all` atau komponen spesifik seperti `local_payid,paygw_midtrans`).

---

## Troubleshooting

- **Error `max_input_vars harus minimal 5000` saat CLI upgrade**: Jalankan PHP dengan flag `-d max_input_vars=5000` atau atur `max_input_vars = 5000` di `php.ini`.
- **Gateway IDR tidak muncul di modal pembayaran**: Pastikan (1) gateway `paygw_*` sudah aktif di *Manage payment gateways*, (2) Payment Account sudah dibuat dan gateway di dalamnya berstatus *Enabled* dengan kredensial lengkap, dan (3) produk telah dihubungkan ke Payment Account tersebut.
- **Menu Katalog belum tampil di navbar**: Jalankan *Site administration → Development → Purge all caches* (atau `php admin/cli/purge_caches.php`).

---

## Lisensi

Seluruh plugin dalam suite ini dilisensikan di bawah **GNU GPL v3 or later** (selaras dengan lisensi Moodle).
