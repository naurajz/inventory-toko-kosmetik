<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarginController;
use App\Http\Controllers\PengadaanController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SatuanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\PenerimaanController;
use App\Http\Middleware\CheckRole;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ReturController;
use App\Http\Controllers\StokController;

Auth::routes([
    'login'    => false,
    'logout'   => false,
    'register' => false,
    'reset'    => false,
    'verify'   => false,
    'confirm'  => false,
]);

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('cek.login')->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');

    // Pengadaan: Administrator dan Staf Gudang
    Route::middleware('cek.role:Administrator,Staf Gudang')->prefix('pengadaan')->name('pengadaan.')->group(function () {
        Route::get('/', [PengadaanController::class, 'index'])->name('index');
        Route::get('buat', [PengadaanController::class, 'create'])->name('create');
        Route::post('/', [PengadaanController::class, 'store'])->name('store');
        Route::get('{id}', [PengadaanController::class, 'show'])->whereNumber('id')->name('show');
        Route::get('{id}/koreksi', [PengadaanController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('{id}', [PengadaanController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('{id}/batal', [PengadaanController::class, 'batal'])->whereNumber('id')->name('batal');
    });

    // Administrator
    Route::middleware('cek.role:Administrator')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [HomeController::class, 'tampil'])->name('dashboard');

        // 1. Role (lihat dan tambah)
        Route::resource('role', RoleController::class)->only(['index', 'create', 'store']);

        // 2. Satuan
        Route::resource('satuan', SatuanController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])->parameters(['satuan' => 'id']);
        Route::post('satuan/{id}/status', [SatuanController::class, 'status'])->whereNumber('id')->name('satuan.status');

        // 3. Vendor
        Route::resource('vendor', VendorController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])->parameters(['vendor' => 'id']);
        Route::post('vendor/{id}/status', [VendorController::class, 'status'])->whereNumber('id')->name('vendor.status');

        // 4. User (tanpa hapus, tanpa toggle status)
        Route::resource('user', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])->parameters(['user' => 'id']);

        // 5. Margin
        Route::get('margin', [MarginController::class, 'index'])->name('margin.index');
        Route::post('margin', [MarginController::class, 'store'])->name('margin.store');

        // 6. Barang
        Route::resource('barang', BarangController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])->parameters(['barang' => 'id']);
        Route::post('barang/{id}/status', [BarangController::class, 'status'])->whereNumber('id')->name('barang.status');
    });

    // Staf Gudang
    Route::middleware('cek.role:Staf Gudang')->prefix('gudang')->name('gudang.')->group(function () {
        Route::get('/dashboard', [HomeController::class, 'tampil'])->name('dashboard');
    });

    // Kasir
    Route::middleware('cek.role:Kasir')->prefix('kasir')->name('kasir.')->group(function () {
        Route::get('/dashboard', [HomeController::class, 'tampil'])->name('dashboard');
    });

    // Penerimaan (Pending -> Confirmed)
    Route::prefix('penerimaan')->name('penerimaan.')->group(function () {
        Route::middleware(CheckRole::class . ':Administrator,Staf Gudang')->group(function () {
            Route::get('/buat', [PenerimaanController::class, 'create'])->name('create');
            Route::post('/', [PenerimaanController::class, 'store'])->name('store');
            Route::get('/', [PenerimaanController::class, 'index'])->name('index');
            Route::get('/{id}', [PenerimaanController::class, 'show'])->whereNumber('id')->name('show');

            // BARU: hanya untuk penerimaan Pending
            Route::get('/{id}/koreksi', [PenerimaanController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::put('/{id}', [PenerimaanController::class, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/konfirmasi', [PenerimaanController::class, 'konfirmasi'])->whereNumber('id')->name('konfirmasi');
            Route::post('/{id}/hapus', [PenerimaanController::class, 'hapus'])->whereNumber('id')->name('hapus');
        });
    });

    // Penjualan (Pending -> Confirmed)
    Route::prefix('penjualan')->name('penjualan.')->group(function () {
        Route::middleware(CheckRole::class . ':Administrator,Kasir')->group(function () {
            Route::get('/buat', [PenjualanController::class, 'create'])->name('create');
            Route::post('/ringkasan', [PenjualanController::class, 'ringkasan'])->name('ringkasan');
            Route::post('/', [PenjualanController::class, 'store'])->name('store');
            Route::get('/', [PenjualanController::class, 'index'])->name('index');
            Route::get('/{id}', [PenjualanController::class, 'show'])->whereNumber('id')->name('show');

            // BARU: hanya untuk penjualan Pending
            Route::get('/{id}/koreksi', [PenjualanController::class, 'edit'])->whereNumber('id')->name('edit');
            Route::put('/{id}', [PenjualanController::class, 'update'])->whereNumber('id')->name('update');
            Route::post('/{id}/konfirmasi', [PenjualanController::class, 'konfirmasi'])->whereNumber('id')->name('konfirmasi');
            Route::post('/{id}/hapus', [PenjualanController::class, 'hapus'])->whereNumber('id')->name('hapus');
        });
    });

    // Retur (alur tidak berubah)
    Route::middleware('cek.role:Administrator,Staf Gudang')->group(function () {
        Route::get('/retur/buat', [ReturController::class, 'create'])->name('retur.create');
        Route::post('/retur', [ReturController::class, 'store'])->name('retur.store');
        Route::get('/retur', [ReturController::class, 'index'])->name('retur.index');
        Route::get('/retur/{id}', [ReturController::class, 'show'])->whereNumber('id')->name('retur.show');
        Route::post('/retur/{id}/selesai', [ReturController::class, 'selesaikan'])->whereNumber('id')->name('retur.selesai');
    });

    // Stok dan Kartu Stok: semua role (lihat saja)
    Route::middleware('cek.role:Administrator,Kasir,Staf Gudang')->group(function () {
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::get('/kartu-stok', [StokController::class, 'kartu'])->name('kartu.index');
    });
});
