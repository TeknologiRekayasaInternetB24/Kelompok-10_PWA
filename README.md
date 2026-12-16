# Catat Bebek

[![CI](https://github.com/TeknologiRekayasaInternetB24/Kelompok-10_PWA/actions/workflows/ci.yml/badge.svg)](https://github.com/TeknologiRekayasaInternetB24/Kelompok-10_PWA/actions/workflows/ci.yml)

Aplikasi web administrasi warung bebek untuk mencatat order, mengelola stok harian, membuat laporan, memprediksi kebutuhan bebek, memantau cuaca, dan membaca nota melalui OCR.

Aplikasi dibangun dengan **Laravel 13** dan **PHP 8.3**. Data operasional disimpan di **MySQL**, antarmuka memakai **Blade + Tailwind CSS**, sedangkan interaksi dan grafik memakai **Alpine.js + Chart.js**. Tidak ada React atau Vue: halaman dirender di server dan ditingkatkan secara progresif.

> **Status:** fitur inti selesai dan teruji. Pada commit terakhir, **131 tes lulus dengan 727 assertion**. Pipeline CI berjalan di GitHub Actions. Deployment produksi disiapkan melalui workflow manual dan membutuhkan server, domain, serta kredensial yang dikelola terpisah dari repositori.

---

## Daftar Isi

- [Latar Belakang](#latar-belakang)
- [Fitur Utama](#fitur-utama)
- [Stack Teknologi](#stack-teknologi)
- [Arsitektur Aplikasi](#arsitektur-aplikasi)
- [Alur Bisnis Inti](#alur-bisnis-inti)
- [Skema Database](#skema-database)
- [Kebutuhan Sistem](#kebutuhan-sistem)
- [Instalasi Lokal](#instalasi-lokal)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Akun Admin dan Data Demo](#akun-admin-dan-data-demo)
- [Perintah Artisan](#perintah-artisan)
- [Pengujian](#pengujian)
- [Integrasi Berkelanjutan](#integrasi-berkelanjutan)
- [Deployment](#deployment)
- [Keamanan](#keamanan)
- [Strategi Cache](#strategi-cache)
- [Troubleshooting](#troubleshooting)
- [Batasan dan Rencana](#batasan-dan-rencana)
- [Kontribusi](#kontribusi)
- [Lisensi](#lisensi)

---

## Latar Belakang

Warung bebek rumahan sering menghadapi masalah operasional yang berulang:

- Jumlah bebek yang dimasak setiap hari diperkirakan berdasarkan perasaan, bukan data.
- Stok habis lebih awal pada hari ramai, tetapi keesokan harinya justru tersisa banyak.
- Nota pesanan dan rekap penjualan dicatat manual, sehingga rawan salah hitung.
- Laporan harian dan mingguan baru dibuat belakangan, bukan saat keputusan masih dibutuhkan.
- Faktor cuaca dan hari khusus sebenarnya berpengaruh, tetapi tidak pernah dihitung.

**Catat Bebek** menjawab masalah tersebut dengan satu alur kerja:

1. Order dicatat saat terjadi, termasuk pre-order.
2. Stok harian dihitung ulang otomatis dari order.
3. Laporan harian dan mingguan tersedia seketika.
4. Prediksi kebutuhan bebek dihitung dari histori penjualan, cuaca, hari khusus, dan pre-order.
5. Nota fisik dapat difoto dan dibaca OCR, lalu dikoreksi sebelum disimpan.

---

## Fitur Utama

### 1. Landing page publik

- Halaman `/` menampilkan hero, tentang warung, dan daftar menu aktif.
- Menu diambil dari tabel `menus`, diurutkan berdasarkan `urutan`.
- Daftar menu di-cache singkat (default 5 menit) agar landing tetap cepat.
- Tersedia tautan menuju halaman login admin.
- Route `/landing` disediakan sebagai alias lama.

### 2. Autentikasi dan keamanan akun

- Login khusus admin dengan sesi berbasis database.
- Pembatasan percobaan login: 10 percobaan per menit per kombinasi email + IP.
- Autentikasi dua faktor (2FA) berbasis TOTP, kompatibel dengan aplikasi autentikator.
- Kode pemulihan sekali pakai untuk keadaan darurat.
- Secret 2FA dan kode pemulihan disimpan terenkripsi di database.
- Halaman keamanan untuk mengaktifkan/menonaktifkan 2FA, membuat ulang kode pemulihan, dan mengganti kata sandi.
- Kebijakan kata sandi: minimal 12 karakter, huruf besar-kecil, angka, simbol, dan berbeda dari kata sandi saat ini.

### 3. Dashboard

- Omzet hari ini dan perbandingannya dengan kemarin.
- Jumlah order, jumlah makan di tempat, dan jumlah order non-dine-in.
- Produk terlaris beserta persentasenya.
- Grafik omzet tujuh hari terakhir.
- Ringkasan stok hari ini.
- Lima order terbaru dan pre-order terdekat.
- Prediksi kebutuhan besok, cuaca besok, dan sumber lokasi yang dipakai.

### 4. Order

- Tambah, ubah, dan hapus order.
- Tipe order: makan di tempat, bawa pulang, online, dan pesanan besar.
- Metode bayar, nama pelanggan, dan catatan item.
- Pre-order dengan tanggal pengambilan.
- Pencarian berdasarkan pelanggan, metode bayar, nama produk, atau nomor order.
- Filter cepat: hari ini, kemarin, minggu ini, atau rentang tanggal.
- Harga dan total selalu diambil dari tabel `products`, bukan dari input form.
- Order dari hasil OCR ditandai sumbernya dan ditautkan ke upload nota.

### 5. Stok harian

- Input stok awal dalam satuan ekor.
- Perhitungan otomatis terjual, sisa, dan jam stok habis.
- Pencatatan stok terbuang beserta alasannya.
- Pre-order dihitung pada tanggal pengambilan, bukan tanggal input.
- Hanya produk dengan `is_forecasted = true` yang mengurangi stok ekor.
- Porsi dibulatkan ke atas karena stok disimpan dalam ekor utuh.

### 6. Menu dan produk

- CRUD menu untuk landing page: nama, harga, tag, gambar, status aktif, dan urutan tampil.
- CRUD produk untuk kebutuhan operasional: harga, satuan, porsi per ekor, dan status ikut prediksi.
- Alias produk untuk membantu pencocokan nama pada nota OCR.

### 7. Laporan

- Laporan harian: omzet, jumlah order, rata-rata order, produk terlaris, stok awal, terjual, sisa, terbuang, jam habis, dan jam ramai.
- Laporan mingguan: omzet per hari, perbandingan dengan minggu lalu, dan total terjual.
- Ekspor CSV untuk laporan harian maupun mingguan.
- CSV memakai BOM UTF-8 agar karakter terbaca benar di Excel.
- Pre-order dihitung pada tanggal pengambilan.

### 8. Prediksi kebutuhan bebek

- Prediksi untuk tanggal tertentu, default besok.
- Tiga mode risiko: **Hemat**, **Seimbang**, dan **Aman**.
- Prediksi menampilkan rentang minimum dan maksimum.
- Faktor yang dihitung: baseline penjualan, cuaca, hari khusus, pre-order, koreksi stok habis, dan buffer risiko.
- Alasan prediksi ditampilkan dalam bahasa Indonesia agar mudah dipahami.
- Admin dapat mengisi jumlah final yang dimasak.
- Setelah tanggal lewat, jumlah aktual terjual diisi otomatis dari stok harian.

### 9. Cuaca

- Prakiraan tiga hari dari Open-Meteo.
- Data disimpan di `weather_daily` agar tidak bergantung pada API setiap request.
- Faktor cuaca dipakai dalam prediksi.
- Lokasi ditentukan berurutan: GPS browser admin (maksimal 24 jam), lokasi warung di pengaturan, lalu koordinat cadangan dari `.env`.
- Kegagalan API dicatat ke log dan tidak menghentikan aplikasi.

### 10. OCR nota

- Unggah nota berupa JPG, PNG, atau PDF dengan ukuran maksimal 10 MB.
- Jalur utama opsional: LLM vision untuk foto dan tulisan tangan.
- Jalur cadangan: Tesseract dengan peningkatan gambar, lalu parser aturan.
- LLM teks opsional dipanggil hanya jika hasil parser mencurigakan.
- Halaman review untuk mengoreksi nama item, qty, harga, dan tanggal sebelum disimpan.
- Nota contoh tersedia untuk mencoba alur tanpa file asli.
- Perintah `ocr:akurasi` untuk mengukur akurasi terhadap jawaban benar.

### 11. Pengaturan

- Profil usaha: nama, jam buka, jam tutup.
- Mode risiko prediksi default.
- Hari khusus beserta faktor manual, misalnya libur nasional atau acara desa.
- Lokasi warung tetap sebagai cadangan lokasi cuaca.

### 12. Halaman dan route utama

| Halaman | Route | Akses |
|---|---|---|
| Landing page | `/` | Publik |
| Login | `/login` | Guest |
| Tantangan 2FA | `/two-factor-challenge` | Guest |
| Dashboard | `/dashboard` | Admin |
| Order | `/order` | Admin |
| Stok | `/stok` | Admin |
| Laporan | `/laporan` | Admin |
| Prediksi | `/prediksi` | Admin |
| OCR nota | `/nota` | Admin |
| Menu landing | `/menu` | Admin |
| Pengaturan | `/pengaturan` | Admin |
| Keamanan | `/keamanan` | Admin |
| Health check | `/up` | Publik |

---

## Stack Teknologi

| Lapisan | Teknologi |
|---|---|
| Bahasa | PHP 8.3 |
| Framework | Laravel 13.17 |
| Database | MySQL 8 untuk lokal/produksi, SQLite in-memory untuk test |
| Tampilan | Blade, Tailwind CSS 4 |
| Interaksi | Alpine.js 3 |
| Grafik | Chart.js 4 |
| Build tool | Vite 8 |
| OCR | Tesseract 5 via `thiagoalessio/tesseract_ocr` |
| LLM opsional | Groq (teks dan vision) |
| Cuaca | Open-Meteo |
| Testing | PHPUnit 12 / Pest 4 |
| Formatter | Laravel Pint |
| CI/CD | GitHub Actions |

Catatan:

- Tidak ada dependensi React, Vue, atau Inertia.
- Semua halaman memakai layout Blade yang sama dan komponen Tailwind.
- Grafik dirender dengan Chart.js, bukan library dashboard pihak ketiga.
- Integrasi Groq bersifat opsional. Tanpa `GROQ_API_KEY`, aplikasi tetap berjalan memakai Tesseract.

---

## Arsitektur Aplikasi

### Pola umum

Aplikasi mengikuti pola MVC Laravel dengan lapisan service untuk logika bisnis:

```text
Browser
   │
   ▼
Route (routes/web.php)
   │
   ▼
Controller ──► FormRequest (validasi & otorisasi)
   │
   ▼
Service (OrderService, StockService, ForecastService, ReportService, OcrProcessor, ...)
   │
   ├──► Eloquent Model ──► MySQL
   ├──► Cache versioned ──► tabel cache
   ├──► Storage lokal ──► berkas nota
   └──► API eksternal ──► Open-Meteo, Groq (opsional)
   │
   ▼
Blade View + Tailwind + Alpine.js + Chart.js
```

Prinsip yang dipakai:

- Controller tipis; perhitungan dan transaksi berada di service.
- Validasi input berada di FormRequest.
- Harga dan total order tidak pernah dipercaya dari input pengguna.
- Perubahan data agregat menaikkan versi cache, bukan menghapus kunci satu per satu.
- Kegagalan layanan eksternal tidak boleh membuat halaman utama gagal total.
- Semua teks antarmuka memakai Bahasa Indonesia.

### Struktur direktori

```text
app/
├── Console/Commands/          # weather:fetch, forecast:generate, ocr:akurasi, demo:hapus
├── Contracts/                 # antarmuka OCR, ekstraktor teks, dan ekstraktor vision
├── Enums/                     # OrderType, OrderSource, RiskMode, UploadStatus, dll.
├── Http/
│   ├── Controllers/           # landing, dashboard, order, stok, laporan, prediksi, nota
│   ├── Middleware/
│   └── Requests/              # validasi form
├── Models/                    # User, Order, OrderItem, Product, Menu, StockDaily, Forecast, Upload
├── Providers/                 # binding OCR, rate limiter, view composer
└── Services/
    ├── Ocr/                   # engine Tesseract, fake, Groq text, Groq vision
    ├── Security/              # TOTP dan alur 2FA
    ├── CacheVersionService.php
    ├── DashboardService.php
    ├── ForecastService.php
    ├── LocationResolver.php
    ├── OcrParserService.php
    ├── OcrProcessor.php
    ├── OrderService.php
    ├── ProcessOcrUpload.php
    ├── ReportService.php
    ├── StockService.php
    ├── WeatherImpactService.php
    └── WeatherService.php

config/
└── catat_bebek.php            # admin, profil usaha, TTL cache, OCR

database/
├── factories/
├── migrations/
└── seeders/

resources/
├── css/app.css
├── js/app.js
└── views/

routes/
├── web.php
└── console.php

tests/
├── Feature/
└── Unit/

.github/workflows/
├── ci.yml
└── deploy.yml
```

### Tanggung jawab service utama

| Service | Tanggung jawab |
|---|---|
| `OrderService` | Membuat, mengubah, menghapus order dan item dalam transaksi database |
| `StockService` | Menghitung ulang terjual, sisa, dan jam habis dari order |
| `ForecastService` | Menghitung baseline, faktor cuaca, hari khusus, pre-order, buffer, dan menyimpan prediksi |
| `WeatherService` | Mengambil prakiraan Open-Meteo dan menyimpannya ke `weather_daily` |
| `WeatherImpactService` | Mengubah probabilitas hujan menjadi faktor pengali prediksi |
| `ReportService` | Menyusun laporan harian dan mingguan |
| `DashboardService` | Menyusun ringkasan dashboard dan grafik tujuh hari |
| `OcrProcessor` | Menjalankan vision, Tesseract, parser, dan fallback LLM |
| `OcrParserService` | Mengubah teks nota menjadi baris item dan mencocokkan produk/alias |
| `CacheVersionService` | Mengelola versi cache per kelompok data |
| `LocationResolver` | Menentukan lokasi cuaca dari GPS, pengaturan, atau config |
| `Security\TwoFactorService` | Aktivasi, konfirmasi, verifikasi, dan kode pemulihan 2FA |
| `Security\TotpService` | Implementasi TOTP |

---

## Alur Bisnis Inti

### 1. Order menjadi stok dan laporan

```text
Order dibuat
   │
   ├── harga & total diambil dari tabel products
   ├── item disimpan di order_items
   └── pre-order memakai tanggal_pengambilan
   │
   ▼
StockService::hitungUlang(tanggal)
   │
   ├── hanya produk is_forecasted yang dihitung
   ├── qty porsi dibagi porsi_per_ekor, lalu dibulatkan ke atas
   ├── sisa = stok_awal - terjual - terbuang
   └── jam_habis dicatat saat stok pertama kali mencapai nol
   │
   ▼
ReportService dan DashboardService membaca data yang sama
```

Konsekuensi penting:

- Pre-order tidak mengurangi stok pada tanggal input, tetapi pada tanggal pengambilan.
- Menghapus atau mengubah order akan menghitung ulang stok pada tanggal terkait.
- Stok dalam satuan ekor, bukan porsi.
- `is_forecasted = false` berguna untuk produk seperti minuman atau nasi yang tidak memakai stok bebek.

### 2. Prediksi kebutuhan bebek

Formula yang dipakai:

```text
prediksi = round(baseline × faktor_cuaca × faktor_hari_khusus)
         + pre_order
         + koreksi_tersensor
         + buffer_risiko
```

Penjelasan:

- **Baseline**: rata-rata penjualan pada hari yang sama selama empat minggu terakhir.
- **Bobot minggu**: 40% minggu terbaru, 30%, 20%, dan 10% minggu terlama. Minggu tanpa data dilewati dan bobotnya dinormalisasi ulang.
- **Faktor cuaca**: berasal dari `WeatherImpactService`. Jika cuaca tidak tersedia, faktor dianggap netral.
- **Faktor hari khusus**: diambil dari `special_days`. Nilai default 1.00.
- **Pre-order**: total ekor dari pre-order yang diambil pada tanggal target, dibulatkan ke atas.
- **Koreksi tersensor**: ditambah 5 ekor jika hari yang sama minggu lalu sudah habis sebelum tutup, karena permintaan kemungkinan terpotong.
- **Buffer risiko**:
  - Hemat: 0%
  - Seimbang: 5%
  - Aman: 10%
- **Rentang prediksi**: `prediksi - 4` sampai `prediksi + 4`.
- **Prediksi awal**: ditandai jika data stok harian masih kurang dari 14 hari.

Setiap prediksi menyimpan faktor dan alasan dalam bentuk JSON agar dapat diaudit. Jumlah final yang dimasak dapat diisi admin, dan jumlah aktual terjual diisi otomatis setelah tanggal lewat.

### 3. Pipeline OCR nota

```text
Upload JPG/PNG/PDF (maks. 10 MB)
   │
   ▼
Simpan ke storage/app/private/nota
   │
   ▼
Jika OCR_VISION_DRIVER=groq:
   ├── kirim gambar ke Groq vision
   ├── jika menghasilkan item → selesai dengan sumber "vision"
   └── jika gagal → lanjut ke Tesseract
   │
   ▼
Tesseract
   ├── PDF halaman pertama dikonversi dengan pdftoppm (opsional)
   ├── gambar diperbesar maksimal 2400 px dan diubah ke grayscale
   └── teks dibaca dengan bahasa ind+eng
   │
   ▼
Parser aturan
   ├── hanya mengambil baris item
   ├── mengabaikan header, total, pembayaran, dan footer
   ├── mencocokkan nama produk dan alias
   └── menghitung confidence
   │
   ▼
Fallback LLM teks (opsional)
   ├── hanya dipanggil jika hasil parser meragukan
   ├── hasil LLM dipilih jika lebih lengkap atau lebih dekat ke total nota
   └── total nota dipakai sebagai pembanding
   │
   ▼
Halaman review
   ├── admin mengoreksi baris, qty, harga, dan tanggal
   ├── produk yang tidak cocok dapat dipilih manual
   └── simpan sebagai order dengan sumber OCR
```

Status upload:

| Status | Arti |
|---|---|
| `pending` | Berkas tersimpan, belum diproses |
| `processing` | OCR sedang berjalan |
| `done` | OCR selesai, siap direview |
| `failed` | OCR gagal, baris dapat diisi manual |

Catatan:

- `ProcessOcrUpload` dijalankan dengan `dispatchSync` dari controller agar hasil langsung tampil di halaman review.
- Job tetap dapat dijalankan worker jika antrean diaktifkan.
- Tanpa Tesseract, unggah nota akan gagal dengan pesan yang mengarahkan admin mengisi manual.
- LLM tidak pernah dijadikan satu-satunya jalur; parser aturan tetap menjadi dasar.

### 4. Lokasi cuaca

Urutan yang dipakai `LocationResolver`:

1. **GPS browser** dari tabel `users`, hanya jika `location_updated_at` masih dalam 24 jam.
2. **Lokasi warung** di tabel `settings`.
3. **Koordinat cadangan** dari `BUSINESS_LATITUDE` dan `BUSINESS_LONGITUDE`.

Jika ketiganya kosong, resolver mengembalikan `null` tanpa error. Prediksi tetap dihitung tanpa faktor cuaca.

---

## Skema Database

| Tabel | Isi utama |
|---|---|
| `users` | Akun admin, koordinat GPS, secret 2FA, kode pemulihan |
| `sessions` | Sesi login berbasis database |
| `password_reset_tokens` | Token reset kata sandi bawaan Laravel |
| `menus` | Menu landing: nama, harga, tag, gambar, aktif, urutan |
| `products` | Produk operasional: harga, satuan, porsi per ekor, status prediksi |
| `product_aliases` | Alias nama produk untuk pencocokan OCR |
| `orders` | Tanggal, tipe, pelanggan, metode bayar, total, sumber, pre-order, status demo |
| `order_items` | Item order: produk, qty, harga |
| `stock_daily` | Stok awal, terjual, sisa, terbuang, alasan, jam habis |
| `weather_daily` | Prakiraan cuaca per tanggal dan koordinat |
| `forecasts` | Prediksi, rentang, faktor, alasan, mode, jumlah final, aktual terjual |
| `special_days` | Hari khusus dan faktor manual |
| `settings` | Profil usaha, jam buka/tutup, mode risiko, lokasi warung |
| `uploads` | Berkas nota, status OCR, teks mentah, hasil JSON, confidence, error |
| `cache` | Cache database bawaan Laravel |
| `jobs`, `job_batches`, `failed_jobs` | Antrean dan job yang gagal |

Relasi penting:

- `orders` memiliki banyak `order_items`.
- `order_items` merujuk ke `products`.
- `orders.upload_id` merujuk ke `uploads` dan menjadi `null` jika upload dihapus.
- `uploads` memiliki satu `order` hasil review.
- `forecasts.tanggal_target` unik per tanggal.

---

## Kebutuhan Sistem

### Wajib

- PHP 8.3 dengan ekstensi:
  - `mbstring`
  - `dom`
  - `fileinfo`
  - `pdo_mysql`
  - `sqlite3` dan `pdo_sqlite` untuk test
  - `gd` untuk peningkatan gambar OCR
  - `bcmath`
  - `openssl`
  - `tokenizer`
  - `xml`
  - `ctype`
  - `json`
- Composer 2.
- MySQL 8 untuk lokal dan produksi.
- Node.js `^20.19.0` atau `>=22.12.0`, dan npm.
- Git.

### Opsional

- **Tesseract OCR** dengan data bahasa `ind` dan `eng`.
  - Windows: instal build UB Mannheim, tambahkan ke `PATH`, atau isi `TESSERACT_PATH`.
  - Debian/Ubuntu: `sudo apt install tesseract-ocr tesseract-ocr-ind poppler-utils`
  - macOS: `brew install tesseract tesseract-lang poppler`
- **pdftoppm** dari paket Poppler untuk membaca nota PDF.
- **Groq API key** untuk OCR vision atau fallback LLM teks.
- **Supervisor** untuk worker antrean di produksi.

---

## Instalasi Lokal

### 1. Clone repositori

```bash
git clone https://github.com/TeknologiRekayasaInternetB24/Kelompok-10_PWA.git
cd Kelompok-10_PWA
```

### 2. Pasang dependensi PHP

```bash
composer install
```

### 3. Buat file environment

Windows:

```powershell
copy .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

### 4. Buat application key

```bash
php artisan key:generate
```

### 5. Siapkan database

Buat database MySQL bernama `catat_bebek`:

```sql
CREATE DATABASE catat_bebek CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sesuaikan bagian berikut di `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=catat_bebek
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Isi kredensial admin

`AdminSeeder` menolak berjalan jika `ADMIN_PASSWORD` kosong.

```dotenv
ADMIN_NAME="Pemilik Warung"
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=GantiDenganKataSandiKuat123!
```

Jangan memakai nilai contoh di atas untuk produksi.

### 7. Jalankan migrasi dan seeder inti

```bash
php artisan migrate --seed
```

Seeder inti membuat:

- profil usaha default,
- akun admin dari `.env`,
- empat produk awal,
- menu landing awal.

Data demo tidak dijalankan pada langkah ini.

### 8. Pasang dan build frontend

```bash
npm install
npm run build
```

Untuk pengembangan yang memantau perubahan:

```bash
npm run dev
```

### 9. Buat symbolic link storage

```bash
php artisan storage:link
```

Diperlukan jika gambar menu atau berkas publik lain disajikan dari `storage`.

### 10. Jalankan aplikasi

```bash
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### 11. Jalankan scheduler (opsional, untuk pengembangan)

```bash
php artisan schedule:work
```

Scheduler menjalankan:

- `weather:fetch` setiap hari pukul 19:30,
- `forecast:generate` setiap hari pukul 20:00.

### 12. Jalankan worker antrean (opsional)

```bash
php artisan queue:work
```

OCR dari halaman nota memakai `dispatchSync`, jadi worker belum wajib untuk alur dasar. Worker tetap diperlukan jika antrean dipakai untuk job lain.

### Alternatif: satu perintah pengembangan

Setelah dependensi terpasang dan database siap:

```bash
composer run dev
```

Perintah ini menjalankan proses pengembangan Laravel, termasuk server, antrean, log, dan Vite.

---

## Konfigurasi Environment

Semua konfigurasi aplikasi spesifik berada di `config/catat_bebek.php` dan dibaca dari `.env`. File `.env` tidak boleh di-commit.

### Aplikasi

| Variabel | Default | Keterangan |
|---|---|---|
| `APP_NAME` | `Catat Bebek` | Nama aplikasi |
| `APP_ENV` | `local` | `local`, `staging`, atau `production` |
| `APP_DEBUG` | `true` | Wajib `false` di produksi |
| `APP_URL` | `http://localhost:8000` | URL dasar aplikasi |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu operasional |
| `APP_LOCALE` | `id` | Bahasa antarmuka |
| `TRUSTED_PROXIES` | kosong | Daftar IP proxy atau `*` jika di belakang Cloudflare |

### Database dan sesi

| Variabel | Default | Keterangan |
|---|---|---|
| `DB_CONNECTION` | `mysql` | Driver database |
| `DB_DATABASE` | `catat_bebek` | Nama database |
| `SESSION_DRIVER` | `database` | Sesi disimpan di database |
| `SESSION_SECURE_COOKIE` | `false` | Wajib `true` di HTTPS/produksi |
| `QUEUE_CONNECTION` | `database` | Antrean berbasis database |
| `CACHE_STORE` | `database` | Cache berbasis database |

### Admin dan usaha

| Variabel | Default | Keterangan |
|---|---|---|
| `ADMIN_NAME` | `Pemilik Warung` | Nama admin |
| `ADMIN_EMAIL` | `admin@example.com` | Email login |
| `ADMIN_PASSWORD` | kosong | Wajib diisi sebelum seeder |
| `BUSINESS_NAME` | `Catat Bebek` | Nama usaha |
| `BUSINESS_OPEN_HOUR` | `10:00` | Jam buka |
| `BUSINESS_CLOSE_HOUR` | `22:00` | Jam tutup |
| `BUSINESS_LOCATION_NAME` | kosong | Nama lokasi warung |
| `BUSINESS_LATITUDE` | kosong | Koordinat cadangan |
| `BUSINESS_LONGITUDE` | kosong | Koordinat cadangan |

### Cache

| Variabel | Default | Keterangan |
|---|---|---|
| `CACHE_TTL_LANDING_MENU` | `300` | TTL menu landing (detik) |
| `CACHE_TTL_DASHBOARD` | `60` | TTL ringkasan dashboard |
| `CACHE_TTL_REPORT_HARIAN` | `120` | TTL laporan harian |
| `CACHE_TTL_REPORT_MINGGUAN` | `300` | TTL laporan mingguan |
| `CACHE_TTL_WEATHER` | `10800` | TTL prakiraan cuaca |

Nilai `0` atau negatif otomatis diperlakukan sebagai 1 detik agar cache tidak permanen.

### OCR

| Variabel | Default | Keterangan |
|---|---|---|
| `OCR_ENGINE` | `tesseract` | `tesseract` atau `fake` |
| `TESSERACT_PATH` | kosong | Path lengkap executable jika tidak ada di `PATH` |
| `TESSDATA_PATH` | kosong | Folder data bahasa khusus |
| `TESSERACT_LANG` | `ind+eng` | Bahasa OCR |
| `OCR_PSM` | `6` | Page segmentation mode Tesseract |
| `OCR_MAX_KB` | `10240` | Ukuran maksimal berkas nota |
| `OCR_LLM_DRIVER` | `none` | `none` atau `groq` |
| `OCR_LLM_MODE` | `fallback` | `fallback`, `always`, atau `off` |
| `OCR_LLM_MODEL` | `openai/gpt-oss-120b` | Model teks Groq |
| `OCR_VISION_DRIVER` | `groq` | `none` atau `groq` |
| `OCR_VISION_MODEL` | `meta-llama/llama-4-scout-17b-16e-instruct` | Model vision Groq |
| `OCR_VISION_TIMEOUT` | `60` | Timeout vision (detik) |
| `OCR_VISION_MAX_IMAGE_PX` | `2000` | Batas dimensi gambar |
| `GROQ_API_KEY` | kosong | Jangan di-commit |

Di Windows, gunakan garis miring `/` pada path `.env`, misalnya:

```dotenv
TESSERACT_PATH=C:/Program Files/Tesseract-OCR/tesseract.exe
```

### Produksi

Nilai minimum yang disarankan:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.example
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=*
```

Jalankan `php artisan config:clear` setelah mengubah `.env`, lalu `php artisan optimize` saat rilis.

---

## Akun Admin dan Data Demo

### Akun admin

- Hanya ada satu akun admin, dibuat oleh `AdminSeeder`.
- Email dan kata sandi berasal dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD`.
- Seeder gagal jika email kosong atau kata sandi kosong.
- Di produksi, kata sandi `password` ditolak.
- Setelah login pertama, segera aktifkan 2FA melalui halaman **Keamanan**.

### Data demo

Data demo berisi 56 hari (delapan minggu) order dan stok, ditambah pre-order hari ini.

```bash
php artisan db:seed --class=DemoDataSeeder
```

Sifat data demo:

- Semua baris ditandai `is_demo = true`.
- Aman dijalankan berulang: data demo lama dihapus lebih dulu.
- Pola akhir pekan lebih ramai dan hari hujan lebih sepi.
- Angka acak memakai seed tetap agar hasil konsisten.

Hapus data demo tanpa menyentuh data asli:

```bash
php artisan demo:hapus
```

Di produksi, seeder dan penghapus meminta konfirmasi tambahan:

```bash
php artisan db:seed --class=DemoDataSeeder --force
php artisan demo:hapus --force
```

---

## Perintah Artisan

| Perintah | Fungsi |
|---|---|
| `php artisan weather:fetch` | Mengambil prakiraan tiga hari dari Open-Meteo |
| `php artisan forecast:generate` | Menghitung prediksi untuk besok |
| `php artisan forecast:generate --tanggal=2026-12-20` | Menghitung prediksi untuk tanggal tertentu |
| `php artisan forecast:generate --mode=aman` | Memakai mode risiko tertentu |
| `php artisan ocr:akurasi {folder}` | Mengukur akurasi OCR terhadap jawaban benar |
| `php artisan demo:hapus` | Menghapus order dan stok bertanda demo |
| `php artisan schedule:work` | Menjalankan scheduler di lokal |
| `php artisan migrate --seed` | Migrasi dan seeder inti |
| `php artisan db:seed --class=DemoDataSeeder` | Mengisi data demo |

Contoh pengukuran akurasi OCR:

```bash
php artisan ocr:akurasi storage/app/nota-uji --min=85
```

Letakkan foto nota dan berkas `akurasi.json` di folder tersebut. Opsi `--truth=` dapat dipakai jika berkas jawaban benar berada di lokasi lain. Opsi `--jeda=` menambahkan jeda antar nota untuk menghindari rate limit API.

Jadwal bawaan di `routes/console.php`:

```php
Schedule::command('weather:fetch')->dailyAt('19:30');
Schedule::command('forecast:generate')->dailyAt('20:00');
```

Di produksi, pastikan cron sistem menjalankan:

```cron
* * * * * cd /var/www/catat-bebek/current && php artisan schedule:run >> /dev/null 2>&1
```

---

## Pengujian

### Menjalankan tes

```bash
php artisan test --compact
```

Atau langsung melalui PHPUnit:

```bash
vendor/bin/phpunit
```

Menjalankan satu berkas:

```bash
php artisan test tests/Feature/ForecastServiceTest.php
```

Menjalankan satu tes:

```bash
php artisan test --filter=test_nama_tes
```

### Lingkungan tes

Konfigurasi tes di `phpunit.xml` memakai:

- SQLite in-memory,
- cache array,
- session array,
- queue sync.

Dengan demikian, tes tidak membutuhkan MySQL, Tesseract, atau koneksi internet.

### Cakupan tes

Tes mencakup:

- autentikasi, pembatasan login, kebijakan kata sandi, dan 2FA,
- CRUD menu, produk, order, dan stok,
- perhitungan stok dan pre-order,
- laporan harian dan mingguan,
- prediksi, cuaca, dan hari khusus,
- parser OCR, ekstraktor Groq teks/vision, alur upload, dan perintah akurasi,
- TTL cache dan invalidasi,
- seeder admin, data demo, dan perintah hapus demo,
- halaman utama dan landing page.

Jumlah tes pada commit terakhir:

```text
131 tes, 727 assertion, semua lulus
```

### Format kode

```bash
vendor/bin/pint --dirty --format agent
```

CI memakai mode pemeriksaan:

```bash
vendor/bin/pint --test
```

---

## Integrasi Berkelanjutan

Workflow: `.github/workflows/ci.yml`

Dipicu oleh:

- setiap pull request,
- setiap push ke branch `main`.

### Job 1: Lint, test, dan build

Langkah utama:

1. Checkout kode.
2. Pasang PHP 8.3 dengan ekstensi yang dibutuhkan.
3. `composer install`.
4. Pasang Node.js 20.
5. `npm ci` dan `npm run build`.
6. Salin `.env.example`, buat application key.
7. Jalankan `vendor/bin/pint --test`.
8. Jalankan `php artisan test` dengan SQLite in-memory, cache array, session array, dan queue sync.

Job ini memastikan kode lolos format, seluruh tes lulus, dan aset frontend dapat dibangun.

### Job 2: Backup, restore, dan rollback

Job ini memakai layanan MySQL 8 dan memverifikasi siklus pemulihan data:

1. `php artisan migrate:fresh --seed --force`.
2. Memeriksa jumlah baris `users` dan `menus`.
3. `mysqldump --single-transaction --routines --triggers` ke `storage/backups/catat_bebek.sql`.
4. Mengunggah backup sebagai artifact GitHub selama 7 hari.
5. Menghapus database, membuat ulang database kosong, lalu restore dari dump.
6. Memeriksa kembali jumlah data hasil restore dan `migrate:status`.
7. `php artisan migrate:rollback --force`.
8. Memastikan tabel `menus` dan `users` benar-benar hilang.
9. Migrasi dan seed ulang untuk memastikan database dapat dibangun kembali.

Job ini membuktikan bahwa backup dapat dipulihkan dan migrasi dapat dibalik, bukan hanya bahwa migrasi bisa berjalan.

---

## Deployment

Workflow: `.github/workflows/deploy.yml`

Deployment bersifat **manual** melalui `workflow_dispatch`, bukan otomatis saat push.

### Karakteristik

- Hanya dapat dijalankan dari branch `main`.
- Target environment: `staging` atau `production`.
- Concurrency per environment, tidak saling membatalkan.
- Menggunakan GitHub Environments untuk memisahkan secret staging dan production.
- Rilis disimpan per commit SHA.
- Direktori `current` adalah symlink ke rilis aktif.
- Health check memakai endpoint `/up`.
- Jika health check gagal, symlink `current` dikembalikan ke rilis sebelumnya.
- Hanya lima rilis terbaru yang disimpan.

### Secret yang dibutuhkan

| Secret | Keterangan |
|---|---|
| `DEPLOY_HOST` | Host atau IP server |
| `DEPLOY_USER` | User SSH |
| `DEPLOY_PATH` | Direktori aplikasi di server |
| `DEPLOY_URL` | URL publik untuk health check |
| `DEPLOY_PORT` | Port SSH, default 22 |
| `DEPLOY_SSH_KEY` | Private key deploy |
| `DEPLOY_KNOWN_HOSTS` | Baris known_hosts server |

### Struktur direktori server

```text
/var/www/catat-bebek/
├── shared/
│   ├── .env
│   └── storage/
│       ├── app/
│       ├── framework/
│       └── logs/
├── releases/
│   ├── <commit-sha-1>/
│   ├── <commit-sha-2>/
│   └── ...
└── current -> releases/<commit-sha-aktif>
```

### Langkah workflow

1. Checkout kode.
2. `composer install --no-dev --optimize-autoloader`.
3. `npm ci` dan `npm run build`.
4. Validasi seluruh secret deployment.
5. Siapkan SSH key dan known_hosts.
6. Pastikan `shared/.env` sudah ada di server.
7. `rsync` kode ke `releases/<sha>`, tanpa `.env`, `.git`, `node_modules`, dan storage lokal.
8. Hubungkan `storage` dan `.env` ke folder `shared`.
9. Jalankan `php artisan migrate --force`.
10. Jalankan `php artisan storage:link` dan `php artisan optimize`.
11. Aktifkan rilis dengan mengganti symlink `current`.
12. Panggil `DEPLOY_URL/up`.
13. Jika gagal, kembalikan symlink ke rilis sebelumnya.
14. Hapus rilis lama di luar lima terbaru.

### Kebutuhan server

- PHP 8.3 FPM dengan ekstensi yang sama seperti lokal.
- MySQL 8.
- Nginx atau Apache dengan document root ke `current/public`.
- Composer dan Node.js hanya diperlukan di runner GitHub, bukan di server, karena build dilakukan sebelum upload.
- Akses SSH dengan user yang dapat menulis ke `DEPLOY_PATH`.
- `shared/.env` berisi konfigurasi produksi dan `APP_KEY`.
- Cron scheduler.
- Worker antrean melalui Supervisor jika antrean dipakai.
- HTTPS aktif.

Contoh konfigurasi Nginx:

```nginx
server {
    listen 80;
    server_name domain-anda.example;
    root /var/www/catat-bebek/current/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### Cloudflare

Cloudflare dipakai untuk DNS, CDN, dan WAF, bukan sebagai host Laravel. Aplikasi tetap membutuhkan server PHP/MySQL.

Jika memakai Cloudflare:

- aktifkan proxy pada record DNS,
- gunakan SSL/TLS mode **Full (strict)**,
- isi `TRUSTED_PROXIES` sesuai rentang IP Cloudflare atau `*` jika origin hanya dapat diakses melalui Cloudflare,
- set `SESSION_SECURE_COOKIE=true`,
- set `APP_URL` ke URL HTTPS publik.

### Catatan

Repositori ini tidak menyertakan URL produksi, kredensial server, atau konfigurasi Cloudflare. Semua nilai tersebut harus diisi melalui GitHub Environments dan `shared/.env` di server.

---

## Keamanan

### Kata sandi

- Hash memakai bcrypt dengan `BCRYPT_ROUNDS=12`.
- Kata sandi asli tidak pernah disimpan.
- Penggantian kata sandi mewajibkan kata sandi saat ini.
- Kata sandi baru minimal 12 karakter, memiliki huruf besar dan kecil, angka, simbol, serta berbeda dari kata sandi lama.

### Autentikasi dua faktor

- TOTP standar, dapat dipakai dengan Google Authenticator, Authy, atau aplikasi sejenis.
- Secret dan kode pemulihan disimpan dengan cast `encrypted`.
- Kolom sensitif disembunyikan dari serialisasi model.
- Konfirmasi 2FA diperlukan sebelum status aktif.
- Kode pemulihan dapat dibuat ulang.
- Percobaan 2FA dibatasi 5 per menit per sesi + IP.

### Sesi dan request

- Sesi disimpan di database.
- Middleware `AuthenticateSession` memastikan sesi lama tidak tetap valid setelah kata sandi berubah.
- CSRF protection aktif untuk seluruh form web.
- Cookie aman di produksi melalui `SESSION_SECURE_COOKIE=true`.
- `TRUSTED_PROXIES` menjaga skema HTTPS dan IP klien di belakang Cloudflare.

### Pembatasan laju

| Aksi | Batas |
|---|---|
| Login | 10 percobaan/menit per email + IP |
| Tantangan 2FA | 5 percobaan/menit per sesi + IP |

### Validasi input

- Semua form memakai FormRequest.
- Harga dan total order dihitung ulang dari database.
- Upload nota dibatasi tipe MIME dan ukuran.
- Hanya JPG, PNG, dan PDF yang diterima.
- Nama file asli disimpan untuk referensi, tetapi file disimpan dengan path acak dari Laravel storage.

### Rahasia dan konfigurasi

- `.env` tidak di-commit.
- `GROQ_API_KEY` tidak pernah ditulis di kode.
- Kredensial deployment hanya ada di GitHub Secrets/Environments.
- `APP_DEBUG=false` wajib di produksi.
- `AdminSeeder` menolak kata sandi kosong dan menolak `password` di produksi.
- `DemoDataSeeder` menolak berjalan di produksi tanpa flag `--force`.

### Yang belum tercakup

- Belum ada multi-user dengan peran terpisah.
- Belum ada audit log perubahan data.
- Belum ada pembatasan IP administratif.
- Belum ada pemindaian malware pada berkas upload.
- Belum ada rotasi kunci enkripsi otomatis.

---

## Strategi Cache

Cache memakai store database dan kunci berversi:

```text
<grup>:v<versi>:<kunci>
```

Contoh:

```text
dashboard:v3:2026-12-15
report:v2:harian:2026-12-15
landing:v1:menus
```

Saat data berubah, `CacheVersionService` menaikkan versi grup. Semua kunci lama otomatis tidak lagi dipakai tanpa perlu menghapus satu per satu.

Model yang memicu invalidasi:

- `Order`
- `OrderItem`
- `StockDaily`
- `Menu`
- `Product`
- `Setting`

Grup cache:

- `landing` untuk menu publik,
- `dashboard` untuk ringkasan dashboard,
- `report` untuk laporan harian dan mingguan.

| Data | TTL default |
|---|---|
| Menu landing | 300 detik |
| Ringkasan dashboard | 60 detik |
| Laporan harian | 120 detik |
| Laporan mingguan | 300 detik |
| Prakiraan cuaca | 10.800 detik (3 jam) |

Cache cuaca memakai TTL terpisah agar API Open-Meteo tidak dipanggil berulang. Data sensitif per pengguna, seperti secret 2FA, tidak di-cache.

---

## Troubleshooting

### “Unable to locate file in Vite manifest”

Aset frontend belum dibangun.

```bash
npm install
npm run build
```

Untuk pengembangan:

```bash
npm run dev
```

### Tesseract tidak ditemukan

Gejala: upload nota berstatus `failed` dengan pesan Tesseract.

Solusi:

1. Pastikan Tesseract terpasang.
2. Jalankan `tesseract --version`.
3. Jika tidak ada di `PATH`, isi `TESSERACT_PATH` di `.env`.
4. Jalankan `php artisan config:clear`.
5. Pastikan data bahasa `ind` dan `eng` tersedia.

### Nota PDF gagal dibaca

Pasang Poppler agar `pdftoppm` tersedia, atau unggah foto JPG/PNG.

### Data lama masih tampil

- Tunggu TTL cache habis.
- Perubahan melalui model seharusnya otomatis menaikkan versi cache.
- Di lokal, `php artisan cache:clear` dapat dipakai setelah memastikan tidak ada data penting di cache.

### Error 419 Page Expired

- Pastikan `APP_KEY` sudah dibuat.
- Jalankan `php artisan config:clear`.
- Pastikan cookie sesi tidak diblokir browser.
- Di belakang proxy, set `TRUSTED_PROXIES` dan `SESSION_SECURE_COOKIE` dengan benar.

### Tidak bisa connect ke MySQL

- Pastikan database `catat_bebek` sudah dibuat.
- Periksa `DB_HOST`, `DB_PORT`, `DB_USERNAME`, dan `DB_PASSWORD`.
- Jalankan `php artisan config:clear`.

### Gambar menu tidak muncul

```bash
php artisan storage:link
```

### Waktu tidak sesuai

- Set `APP_TIMEZONE=Asia/Jakarta`.
- Jalankan `php artisan config:clear`.
- Pastikan timezone PHP dan MySQL konsisten.

### Path Windows di `.env`

Gunakan garis miring:

```dotenv
TESSERACT_PATH=C:/Program Files/Tesseract-OCR/tesseract.exe
```

---

## Batasan dan Rencana

### Batasan saat ini

- Aplikasi ditujukan untuk satu warung dan satu akun admin.
- Prediksi bersifat heuristik, bukan model machine learning.
- Prediksi awal perlu ditandai jika data historis masih kurang dari 14 hari.
- Akurasi OCR sangat bergantung pada kualitas foto, pencahayaan, dan kerapian tulisan.
- Pembacaan nota tetap memerlukan review manusia sebelum disimpan.
- Belum ada aplikasi mobile native; antarmuka web responsif.
- Deployment produksi membutuhkan infrastruktur dan kredensial di luar repositori.
- Belum ada backup off-site otomatis dan monitoring produksi.

### Rencana pengembangan

- Peran pengguna terpisah untuk pemilik dan karyawan.
- Audit log untuk perubahan order, stok, dan pengaturan.
- Integrasi pesanan online dan pembayaran.
- Backup terjadwal ke object storage.
- Notifikasi stok menipis dan prediksi meleset.
- Peningkatan model prediksi dengan data hari libur dan tren jangka panjang.
- Dukungan multi-cabang.

---

## Kontribusi

Kontribusi terbuka untuk anggota kelompok dan pengembang lain.

Alur yang disarankan:

1. Buat branch dari `main`:

   ```bash
   git switch -c feat/nama-fitur
   ```

2. Gunakan nama branch yang deskriptif:
   - `feat/...` untuk fitur,
   - `fix/...` untuk perbaikan,
   - `test/...` untuk tes,
   - `chore/...` untuk pekerjaan rumah tangga.

3. Buat perubahan kecil dan fokus pada satu masalah.
4. Jalankan pemeriksaan sebelum commit:

   ```bash
   php artisan test --compact
   vendor/bin/pint --dirty --format agent
   npm run build
   ```

5. Commit dengan pesan yang menjelaskan perubahan.
6. Buka pull request ke `main` dan jelaskan:
   - masalah yang diselesaikan,
   - pendekatan yang dipakai,
   - cara menguji perubahan.

Aturan penting:

- Jangan commit `.env`, kredensial, API key, private key, dump database berisi data pribadi, `vendor/`, `node_modules/`, atau hasil build.
- Tambahkan file secara spesifik, misalnya `git add app/Services/ForecastService.php`, bukan `git add .`.
- Jangan menimpa riwayat branch bersama dengan force push tanpa kesepakatan.
- Sertakan tes untuk perubahan logika bisnis.

---

## Dokumentasi Visual

Tangkapan layar dan laporan akhir proyek disiapkan terpisah dari repositori aplikasi agar repositori tetap ringan. Materi tersebut mencakup:

- landing page: hero, tentang, dan menu,
- login,
- dashboard,
- pengelolaan menu,
- order,
- stok,
- laporan harian,
- upload dan hasil OCR,
- keamanan/2FA,
- pengaturan,
- prediksi.

Laporan akhir berisi penjelasan teknologi, keamanan, cache, pengujian, dan deployment.

---

## Lisensi

Kode aplikasi ini dilisensikan under **MIT License**. Lihat `composer.json` untuk informasi lisensi paket.

Komponen pihak ketiga memakai lisensi masing-masing:

- Laravel: MIT
- Tailwind CSS: MIT
- Alpine.js: MIT
- Chart.js: MIT
- Tesseract OCR: Apache 2.0
- Open-Meteo: data cuaca dengan atribusi sesuai ketentuan penyedia
- Groq: sesuai ketentuan layanan Groq

---

## Kredit

Dibuat untuk tugas **Kelompok 10 — Teknologi Rekayasa Internet B24**.

Dibangun dengan [Laravel](https://laravel.com), [Tailwind CSS](https://tailwindcss.com), [Alpine.js](https://alpinejs.dev), dan [Chart.js](https://www.chartjs.org).
