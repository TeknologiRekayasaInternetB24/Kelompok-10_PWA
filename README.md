<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Catat Bebek

Aplikasi administrasi warung bebek: order, stok harian, laporan, prediksi, cuaca, dan OCR nota. Stack: Laravel 13, PHP 8.3, MySQL untuk lokal/produksi, SQLite in-memory untuk test, dan Blade + Alpine.js tanpa React/Vue.

### Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Isi `ADMIN_PASSWORD` di `.env` dengan kata sandi yang kuat (wajib; seeder menolak kata sandi kosong). Sesuaikan `DB_*` bila memakai MySQL, lalu:

```bash
php artisan migrate --seed
npm install
npm run build
```

Seeder inti membuat akun admin, profil usaha, dan empat produk awal. Data demo **tidak** ikut dijalankan.

### Data demo

Data demo mencakup delapan minggu order dan stok dengan penanda `is_demo = true`.

```bash
# Isi data demo (aman dijalankan berulang; data demo lama diganti)
php artisan db:seed --class=DemoDataSeeder

# Hapus semua data demo tanpa menyentuh data asli
php artisan demo:hapus
```

Di produksi, `DemoDataSeeder` menolak berjalan kecuali diberi flag eksplisit:

```bash
php artisan db:seed --class=DemoDataSeeder --force
```

`demo:hapus` juga meminta konfirmasi di produksi; tambahkan `--force` untuk melewatinya.

### Lokasi cuaca

Lokasi diambil dari browser admin lebih dulu. Urutan prioritas `App\Services\LocationResolver`:

1. `gps_browser` - koordinat terbaru admin di tabel `users`, maksimal 24 jam.
2. `lokasi_warung` - koordinat tetap di tabel `settings`.
3. `bawaan_config` - `BUSINESS_LATITUDE` / `BUSINESS_LONGITUDE` dari `.env` sebagai cadangan terakhir.

Jika ketiganya kosong, resolver mengembalikan `null` tanpa error. `BUSINESS_LATITUDE` dan `BUSINESS_LONGITUDE` opsional.

### Test dan format

```bash
php artisan test --compact
vendor/bin/pint --test
```

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
