<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catat Bebek — Landing & Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/', LandingController::class)->name('landing');
Route::get('/landing', LandingController::class)->name('landing.legacy');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])
        ->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:two-factor')
        ->name('two-factor.challenge.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/menu', [MenuController::class, 'index'])->name('menus.index');
    Route::post('/menu', [MenuController::class, 'store'])->name('menus.store');
    Route::put('/menu/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::patch('/menu/{menu}/status', [MenuController::class, 'toggleActive'])->name('menus.status');
    Route::delete('/menu/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

    Route::post('/lokasi', [LocationController::class, 'update'])->name('lokasi.update');

    Route::get('/order', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/order', [OrderController::class, 'store'])->name('orders.store');
    Route::put('/order/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::delete('/order/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

    Route::get('/stok', [StockController::class, 'index'])->name('stok.index');
    Route::post('/stok', [StockController::class, 'store'])->name('stok.store');

    Route::get('/keamanan', [SecurityController::class, 'index'])->name('keamanan.index');
    Route::post('/keamanan/2fa/aktifkan', [SecurityController::class, 'enable'])->name('keamanan.2fa.enable');
    Route::post('/keamanan/2fa/konfirmasi', [SecurityController::class, 'confirm'])->name('keamanan.2fa.confirm');
    Route::post('/keamanan/2fa/nonaktifkan', [SecurityController::class, 'disable'])->name('keamanan.2fa.disable');
    Route::post('/keamanan/2fa/kode-pemulihan', [SecurityController::class, 'regenerateRecoveryCodes'])->name('keamanan.2fa.recovery');
    Route::post('/keamanan/kata-sandi', [SecurityController::class, 'updatePassword'])->name('keamanan.password');

    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('pengaturan.index');
    Route::post('/pengaturan/usaha', [SettingsController::class, 'updateBusiness'])->name('pengaturan.usaha');
    Route::post('/pengaturan/prediksi', [SettingsController::class, 'updateRiskMode'])->name('pengaturan.prediksi');
    Route::post('/pengaturan/hari-khusus', [SettingsController::class, 'storeSpecialDay'])->name('pengaturan.hari-khusus.store');
    Route::delete('/pengaturan/hari-khusus/{specialDay}', [SettingsController::class, 'destroySpecialDay'])->name('pengaturan.hari-khusus.destroy');

    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
    Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/nota', [NotaController::class, 'index'])->name('nota.index');
    Route::post('/nota', [NotaController::class, 'store'])->name('nota.store');
    Route::post('/nota/contoh', [NotaController::class, 'contoh'])->name('nota.contoh');
    Route::get('/nota/review/{upload?}', [NotaController::class, 'review'])->name('nota.review');
    Route::get('/nota/{upload}/berkas', [NotaController::class, 'berkas'])->name('nota.berkas');
    Route::post('/nota/{upload}/simpan', [NotaController::class, 'simpan'])->name('nota.simpan');

    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/ekspor', [ReportController::class, 'export'])->name('laporan.ekspor');

    Route::get('/prediksi', [PredictionController::class, 'index'])->name('prediksi.index');
    Route::post('/prediksi/mode', [PredictionController::class, 'updateMode'])->name('prediksi.mode');
    Route::put('/prediksi/{forecast}/angka-final', [PredictionController::class, 'updateFinal'])->name('prediksi.angka-final');
});
