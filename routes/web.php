<?php

use App\Http\Controllers\Admin\JasaServisController;
use App\Http\Controllers\Admin\KasirAccountController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\MekanikController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SparepartController;
use App\Http\Controllers\Admin\StokMasukController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman Utama -> Redirect Sesuai Status Login & Role
Route::get('/', function () {
    if (Auth::check()) {
        $user = Auth::user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('kasir.dashboard');
    }
    return redirect()->route('login');
});

// Guest Routes (Tamu Belum Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated Routes (Harus Login & Akun Aktif)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Ubah Profil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Area Admin (Khusus Role Admin)
    Route::middleware('role:admin')->prefix('admin')->as('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // Master Data Kategori
        Route::resource('kategori', KategoriController::class)->except(['create', 'edit']);

        // Master Data Sparepart & Produk
        Route::resource('spareparts', SparepartController::class);

        // Master Data Jasa Servis
        Route::resource('jasa', JasaServisController::class)->except(['create', 'edit']);

        // Master Data Mekanik
        Route::resource('mekanik', MekanikController::class)->except(['create', 'edit']);

        // Kelola Akun Kasir
        Route::resource('kasir', KasirAccountController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('kasir/{kasir}/toggle-status', [KasirAccountController::class, 'toggleStatus'])->name('kasir.toggleStatus');

        // Manajemen Stok
        Route::get('stok-masuk', [StokMasukController::class, 'create'])->name('stok.create');
        Route::post('stok-masuk', [StokMasukController::class, 'store'])->name('stok.store');
        Route::get('riwayat-stok', [StokMasukController::class, 'index'])->name('stok.index');

        // Laporan Transaksi / Penjualan
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
        Route::get('reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
        Route::get('reports/{transaction}', [ReportController::class, 'show'])->name('reports.show');
    });

    // Area Kasir (Khusus Role Kasir)
    Route::middleware('role:kasir')->prefix('kasir')->as('kasir.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'kasir'])->name('dashboard');
    });

    // Pelanggan & Kendaraan (Admin dan Kasir bisa akses)
    Route::middleware('role:admin,kasir')->group(function () {
        Route::resource('customers', CustomerController::class);
        Route::resource('vehicles', VehicleController::class);
    });

    // 1. Transaksi Baru, Pembayaran & Invoice (Khusus Kasir)
    Route::middleware('role:kasir')->group(function () {
        Route::get('transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
        Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');
        Route::get('transactions/{transaction}/payment', [PaymentController::class, 'create'])->name('transactions.payment');
        Route::post('transactions/{transaction}/pay', [PaymentController::class, 'store'])->name('transactions.pay');
        Route::get('transactions/{transaction}/invoice', [PaymentController::class, 'invoice'])->name('transactions.invoice');
    });

    // 2. Daftar & Detail Transaksi (Admin & Kasir)
    Route::middleware('role:admin,kasir')->group(function () {
        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    });

    // 3. Edit, Batal & AJAX Kendaraan (Hanya Kasir)
    Route::middleware('role:kasir')->group(function () {
        Route::get('transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
        Route::put('transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
        Route::post('transactions/{transaction}/cancel', [TransactionController::class, 'cancel'])->name('transactions.cancel');
        // AJAX: live search plat nomor untuk auto-fill data kendaraan
        Route::get('api/cari-kendaraan', [TransactionController::class, 'cariKendaraan'])->name('api.cari-kendaraan');
    });

    // Alias route transaksi admin untuk kemudahan navigasi
    Route::middleware('role:admin')->prefix('admin')->as('admin.')->group(function () {
        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    });
});
