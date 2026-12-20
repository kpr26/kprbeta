<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CallbackReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DailyLogBookController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\LogsheetController;
use App\Http\Controllers\PublicAreaKwhPaController;
use App\Http\Controllers\PublicAreaLogsheetController;
use App\Http\Controllers\PublicAreaLvsbController;
use App\Http\Controllers\PublicAreaMvsbController;
use App\Http\Controllers\PublicAreaTrafoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GmMonitoringController;
use App\Http\Controllers\WhatsappSettingController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\Billing\TenantController;
use App\Http\Controllers\Billing\TenantEnergyUsageController;
use App\Http\Controllers\Billing\TenantWaterUsageController;
use App\Http\Controllers\Billing\BillingHubController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ── PWA & Offline Routes ─────────────────────────────
Route::get('/manifest.json', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/icons/icon-{size}.png', [PwaController::class, 'icon'])->where('size', '192|512')->name('pwa.icon');
Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');
Route::get('/.well-known/assetlinks.json', function () {
    $path = public_path('.well-known/assetlinks.json');
    if (file_exists($path)) {
        return response(file_get_contents($path), 200, [
            'Content-Type'                => 'application/json',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }
    return response()->json([], 200, ['Content-Type' => 'application/json']);
});

// ── Storage Asset Delivery (Shared Hosting tanpa Symlink) ──
Route::get('/storage/{path}', function ($path) {
    $filePath = storage_path('app/public/' . $path);
    if (! file_exists($filePath)) {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="200" height="200"><rect width="200" height="200" fill="#0f172a" rx="12"/><circle cx="70" cy="70" r="16" fill="#334155"/><path d="M40 150h120l-37.5-50-25 33.3-17.5-23.3L40 150z" fill="#475569"/><text x="100" y="175" fill="#94a3b8" font-size="11" font-family="sans-serif" text-anchor="middle">Foto Tidak Ditemukan</text></svg>';
        return response($svg, 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'no-cache',
        ]);
    }

    $mime = mime_content_type($filePath) ?: 'image/jpeg';
    return response()->file($filePath, [
        'Content-Type'  => $mime,
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*')->name('storage.fallback');

// Root route: tampilkan form login jika guest (200 OK untuk PWA & crawler), atau redirect ke dashboard jika sudah login
Route::get('/', [LoginController::class, 'showLoginForm'])->name('home');


// ── Auth Routes ──────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});

// ── Protected Routes ─────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::middleware('role:gm,admin,superadmin,eng_spv,eng_admin')->group(function () {
        Route::get('/gm/monitoring', [GmMonitoringController::class, 'index'])->name('gm.monitoring');
    });

    // ── Pengaturan Notifikasi WhatsApp Otomatis (Khusus Super Admin) ──
    Route::middleware('role:superadmin,admin')->prefix('admin/whatsapp')->name('admin.whatsapp.')->group(function () {
        Route::get('/settings', [WhatsappSettingController::class, 'index'])->name('settings');
        Route::put('/settings', [WhatsappSettingController::class, 'update'])->name('update');
        Route::get('/preview', [WhatsappSettingController::class, 'preview'])->name('preview');
        Route::post('/test-send', [WhatsappSettingController::class, 'sendTest'])->name('test-send');
        Route::post('/reset-today', [WhatsappSettingController::class, 'resetToday'])->name('reset-today');
    });
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // ── Pengaturan Akun ──
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil/info', [ProfileController::class, 'updateInfo'])->name('profile.info');
    Route::patch('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profil/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profil/photo', [ProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
    Route::post('/profil/signature', [ProfileController::class, 'updateSignature'])->name('profile.signature.update');
    Route::delete('/profil/signature', [ProfileController::class, 'destroySignature'])->name('profile.signature.destroy');
    Route::post('/profil/akun-baru', [ProfileController::class, 'storeUser'])->name('profile.storeUser');
    Route::put('/profil/user/{user}', [ProfileController::class, 'updateUser'])->name('profile.updateUser');
    Route::patch('/profil/user/{user}/toggle-status', [ProfileController::class, 'toggleUserStatus'])->name('profile.toggleUserStatus');
    Route::delete('/profil/user/{user}', [ProfileController::class, 'destroyUser'])->name('profile.destroyUser');
    Route::post('/profil/signatures/{user}/reset', [ProfileController::class, 'resetUserSignature'])->name('admin.signatures.reset');

    // ── Helper Maintenance / Migrasi Database (Khusus Admin) ──
    Route::middleware('role:admin')->get('/admin/migrate-db', function () {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        return redirect()->route('dashboard')->with('success', 'Migrasi database & clear cache berhasil: ' . ($output ?: 'Database sudah versi terbaru.'));
    })->name('admin.migrate');

    Route::middleware('role:admin')->get('/admin/clear-cache', function () {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        return redirect()->route('dashboard')->with('success', 'Seluruh cache aplikasi (view, route, config) berhasil dibersihkan!');
    })->name('admin.clear.cache');

    Route::middleware('role:admin')->get('/admin/storage-link', function () {
        $target = storage_path('app/public');
        $link = public_path('storage');

        if (! is_dir($target)) {
            @mkdir($target, 0755, true);
        }

        // Cek jika symlink atau folder storage sudah ada
        if (is_link($link) || (file_exists($link) && is_dir($link))) {
            return redirect()->route('dashboard')->with('success', 'Storage link sudah aktif di server.');
        }

        // Coba buat symlink secara aman jika fungsi symlink diizinkan hosting
        if (function_exists('symlink')) {
            try {
                if (@symlink($target, $link)) {
                    return redirect()->route('dashboard')->with('success', 'Storage link berhasil dibuat via symlink.');
                }
            } catch (\Throwable $e) {
                // Lanjut ke fallback route
            }
        }

        // Jika fungsi symlink & exec dimatikan oleh hosting, route storage fallback otomatis melayani file
        return redirect()->route('dashboard')->with('success', 'Storage aktif! Foto lampiran dilayani secara otomatis melalui storage route delivery.');
    })->name('admin.storage.link');


    // ── Logsheet Listrik & Air ──
    Route::middleware('role:admin,superadmin,eng_admin,eng_spv,gm')->group(function () {
        Route::get('/logsheet/export/excel', [LogsheetController::class, 'exportExcel'])->name('logsheet.excel');
        Route::get('/logsheet/export/pdf', [LogsheetController::class, 'exportPdf'])->name('logsheet.pdf');
    });
    Route::middleware('role:admin,superadmin,eng_admin,eng_spv')->group(function () {
        Route::post('/logsheet/{logsheet}/verify', [LogsheetController::class, 'verify'])->name('logsheet.verify')->whereNumber('logsheet');
    });
    Route::middleware('role:admin,superadmin,eng_admin,eng_spv')->group(function () {
        Route::delete('/logsheet/{logsheet}', [LogsheetController::class, 'destroy'])->name('logsheet.destroy')->whereNumber('logsheet');
    });
    // ── Logsheet Input Terpisah (Listrik & Air) & Hub Card Menu ──
    Route::get('/logsheet/hub', [LogsheetController::class, 'hub'])->name('logsheet.hub');
    Route::get('/logsheet/input/listrik', [LogsheetController::class, 'createListrik'])->name('logsheet.create.listrik');
    Route::post('/logsheet/input/listrik', [LogsheetController::class, 'storeListrik'])->name('logsheet.store.listrik');
    Route::get('/logsheet/input/air', [LogsheetController::class, 'createAir'])->name('logsheet.create.air');
    Route::post('/logsheet/input/air', [LogsheetController::class, 'storeAir'])->name('logsheet.store.air');

    // ── Input Manual Logsheet Listrik & Air (Khusus Super Admin untuk Tanggal Terlewat) ──
    Route::middleware('role:admin,superadmin')->group(function () {
        // Aksi Masal Logsheet (Verifikasi Masal & Hapus Masal Maksimal 1 Bulan)
        Route::post('/logsheet/bulk-verify', [LogsheetController::class, 'bulkVerify'])->name('logsheet.bulk.verify');
        Route::post('/logsheet/bulk-destroy', [LogsheetController::class, 'bulkDestroy'])->name('logsheet.bulk.destroy');

        // Bulk Input Manual Air (Water Meter Gedung - File Excel)
        Route::get('/logsheet/bulk/air', [LogsheetController::class, 'createBulkAir'])->name('logsheet.bulk.air');
        Route::post('/logsheet/bulk/air', [LogsheetController::class, 'storeBulkAir'])->name('logsheet.bulk.air.store');
        Route::get('/logsheet/bulk/air/template', [LogsheetController::class, 'downloadBulkAirTemplate'])->name('logsheet.bulk.air.template');

        Route::get('/logsheet/manual/listrik', [LogsheetController::class, 'createManualListrik'])->name('logsheet.manual.listrik');
        Route::post('/logsheet/manual/listrik', [LogsheetController::class, 'storeManualListrik'])->name('logsheet.manual.listrik.store');
        Route::get('/logsheet/manual/air', [LogsheetController::class, 'createManualAir'])->name('logsheet.manual.air');
        Route::post('/logsheet/manual/air', [LogsheetController::class, 'storeManualAir'])->name('logsheet.manual.air.store');
        Route::get('/logsheet/manual/reference', [LogsheetController::class, 'referenceManual'])->name('logsheet.manual.reference');
    });

    Route::resource('logsheet', LogsheetController::class)->except('destroy');

    // ── Logsheet Public Area (Air & Listrik) ──
    Route::prefix('logsheet-public-area')->name('public-area.')->group(function () {
        Route::get('/', [PublicAreaLogsheetController::class, 'hub'])->name('index');

        // Sub Menu 1: Water Meter Public Area (Cooling Tower 12A, Toilet Sky Lobby 11 & Mushola 12, Pantry Office)
        Route::get('/water', [PublicAreaLogsheetController::class, 'waterIndex'])->name('water.index');
        Route::get('/water/input/{meterKey}', [PublicAreaLogsheetController::class, 'waterCreate'])->name('water.create');
        Route::post('/water/store', [PublicAreaLogsheetController::class, 'waterStore'])->name('water.store');

        // Sub Menu 2: LVSB (Low Voltage Switchboard - Pengganti KWh Meter Public Area)
        Route::get('/lvsb', [PublicAreaLvsbController::class, 'index'])->name('lvsb.index');
        Route::get('/lvsb/input', [PublicAreaLvsbController::class, 'create'])->name('lvsb.create');
        Route::post('/lvsb/store', [PublicAreaLvsbController::class, 'store'])->name('lvsb.store');
        Route::get('/lvsb/detail/{reading}', [PublicAreaLvsbController::class, 'show'])->name('lvsb.show')->whereNumber('reading');
        Route::post('/lvsb/verify/{reading}', [PublicAreaLvsbController::class, 'verify'])->name('lvsb.verify')->whereNumber('reading');
        Route::delete('/lvsb/destroy/{reading}', [PublicAreaLvsbController::class, 'destroy'])->name('lvsb.destroy')->whereNumber('reading');
        Route::get('/lvsb/export/excel', [PublicAreaLvsbController::class, 'exportExcel'])->name('lvsb.excel');
        Route::get('/lvsb/export/pdf', [PublicAreaLvsbController::class, 'exportPdf'])->name('lvsb.pdf');

        // Sub Menu 3: MVSB Incoming From PLN (Medium Voltage Switchboard 20kV)
        Route::get('/mvsb', [PublicAreaMvsbController::class, 'index'])->name('mvsb.index');
        Route::get('/mvsb/input', [PublicAreaMvsbController::class, 'create'])->name('mvsb.create');
        Route::post('/mvsb/store', [PublicAreaMvsbController::class, 'store'])->name('mvsb.store');
        Route::get('/mvsb/detail/{reading}', [PublicAreaMvsbController::class, 'show'])->name('mvsb.show')->whereNumber('reading');
        Route::post('/mvsb/verify/{reading}', [PublicAreaMvsbController::class, 'verify'])->name('mvsb.verify')->whereNumber('reading');
        Route::delete('/mvsb/destroy/{reading}', [PublicAreaMvsbController::class, 'destroy'])->name('mvsb.destroy')->whereNumber('reading');
        Route::get('/mvsb/export/excel', [PublicAreaMvsbController::class, 'exportExcel'])->name('mvsb.excel');
        Route::get('/mvsb/export/pdf', [PublicAreaMvsbController::class, 'exportPdf'])->name('mvsb.pdf');

        // Sub Menu 4: Trafo (Transformator & Sistem Pendingin Ruangan AC)
        Route::get('/trafo', [PublicAreaTrafoController::class, 'index'])->name('trafo.index');
        Route::get('/trafo/input', [PublicAreaTrafoController::class, 'create'])->name('trafo.create');
        Route::post('/trafo/store', [PublicAreaTrafoController::class, 'store'])->name('trafo.store');
        Route::get('/trafo/detail/{reading}', [PublicAreaTrafoController::class, 'show'])->name('trafo.show')->whereNumber('reading');
        Route::post('/trafo/verify/{reading}', [PublicAreaTrafoController::class, 'verify'])->name('trafo.verify')->whereNumber('reading');
        Route::delete('/trafo/destroy/{reading}', [PublicAreaTrafoController::class, 'destroy'])->name('trafo.destroy')->whereNumber('reading');
        Route::get('/trafo/export/excel', [PublicAreaTrafoController::class, 'exportExcel'])->name('trafo.excel');
        Route::get('/trafo/export/pdf', [PublicAreaTrafoController::class, 'exportPdf'])->name('trafo.pdf');

        // Sub Menu 5: kWh Meter PA (11 Panel Listrik Public Area: GWh / MWh / kWh)
        Route::get('/kwh-pa', [PublicAreaKwhPaController::class, 'index'])->name('kwh-pa.index');
        Route::get('/kwh-pa/input/{meterKey}', [PublicAreaKwhPaController::class, 'create'])->name('kwh-pa.create');
        Route::post('/kwh-pa/store', [PublicAreaKwhPaController::class, 'store'])->name('kwh-pa.store');
        Route::get('/kwh-pa/detail/{reading}', [PublicAreaKwhPaController::class, 'show'])->name('kwh-pa.show')->whereNumber('reading');
        Route::get('/kwh-pa/edit/{reading}', [PublicAreaKwhPaController::class, 'edit'])->name('kwh-pa.edit')->whereNumber('reading');
        Route::match(['put', 'patch', 'post'], '/kwh-pa/update/{reading}', [PublicAreaKwhPaController::class, 'update'])->name('kwh-pa.update')->whereNumber('reading');
        Route::post('/kwh-pa/verify/{reading}', [PublicAreaKwhPaController::class, 'verify'])->name('kwh-pa.verify')->whereNumber('reading');
        Route::delete('/kwh-pa/destroy/{reading}', [PublicAreaKwhPaController::class, 'destroy'])->name('kwh-pa.destroy')->whereNumber('reading');
        Route::get('/kwh-pa/manual', [PublicAreaKwhPaController::class, 'createManual'])->name('kwh-pa.manual');
        Route::post('/kwh-pa/manual', [PublicAreaKwhPaController::class, 'storeManual'])->name('kwh-pa.manual.store');
        Route::get('/kwh-pa/manual/reference', [PublicAreaKwhPaController::class, 'referenceManual'])->name('kwh-pa.manual.reference');
        Route::get('/kwh-pa/export/excel', [PublicAreaKwhPaController::class, 'exportExcel'])->name('kwh-pa.excel');

        // Alias URL electricity lama dialihkan langsung ke LVSB
        Route::redirect('/electricity', '/logsheet-public-area/lvsb')->name('electricity.index');
        Route::redirect('/electricity/input', '/logsheet-public-area/lvsb/input')->name('electricity.create');
        Route::post('/electricity/store', [PublicAreaLogsheetController::class, 'electricityStore'])->name('electricity.store');

        // Detail, Verify & Delete
        Route::get('/detail/{reading}', [PublicAreaLogsheetController::class, 'show'])->name('show')->whereNumber('reading');
        Route::middleware('role:admin,superadmin,eng_admin,eng_spv,gm')->group(function () {
            Route::get('/export/excel/{category}', [PublicAreaLogsheetController::class, 'exportExcel'])->name('excel');
            Route::get('/export/pdf/{category}', [PublicAreaLogsheetController::class, 'exportPdf'])->name('pdf');
        });
        Route::middleware('role:admin,superadmin,eng_admin,eng_spv')->group(function () {
            Route::post('/verify/{reading}', [PublicAreaLogsheetController::class, 'verify'])->name('verify')->whereNumber('reading');
            Route::delete('/destroy/{reading}', [PublicAreaLogsheetController::class, 'destroy'])->name('destroy')->whereNumber('reading');
        });

        // ── Input Manual Back Date & Edit Logsheet (Khusus Super Admin) ──
        Route::middleware('role:admin,superadmin')->group(function () {
            // Edit Public Area (Khusus Super Admin)
            Route::get('/water/edit/{reading}', [PublicAreaLogsheetController::class, 'editWater'])->name('water.edit')->whereNumber('reading');
            Route::match(['put', 'patch', 'post'], '/water/update/{reading}', [PublicAreaLogsheetController::class, 'updateWater'])->name('water.update')->whereNumber('reading');

            Route::get('/lvsb/edit/{reading}', [PublicAreaLvsbController::class, 'edit'])->name('lvsb.edit')->whereNumber('reading');
            Route::match(['put', 'patch', 'post'], '/lvsb/update/{reading}', [PublicAreaLvsbController::class, 'update'])->name('lvsb.update')->whereNumber('reading');

            Route::get('/mvsb/edit/{reading}', [PublicAreaMvsbController::class, 'edit'])->name('mvsb.edit')->whereNumber('reading');
            Route::match(['put', 'patch', 'post'], '/mvsb/update/{reading}', [PublicAreaMvsbController::class, 'update'])->name('mvsb.update')->whereNumber('reading');

            Route::get('/trafo/edit/{reading}', [PublicAreaTrafoController::class, 'edit'])->name('trafo.edit')->whereNumber('reading');
            Route::match(['put', 'patch', 'post'], '/trafo/update/{reading}', [PublicAreaTrafoController::class, 'update'])->name('trafo.update')->whereNumber('reading');

            // Aksi Masal Public Area (Verifikasi Masal & Hapus Masal Maksimal 1 Bulan)
            Route::post('/water/bulk-verify', [PublicAreaLogsheetController::class, 'bulkVerifyWater'])->name('water.bulk.verify');
            Route::post('/water/bulk-destroy', [PublicAreaLogsheetController::class, 'bulkDestroyWater'])->name('water.bulk.destroy');

            Route::post('/lvsb/bulk-verify', [PublicAreaLvsbController::class, 'bulkVerify'])->name('lvsb.bulk.verify');
            Route::post('/lvsb/bulk-destroy', [PublicAreaLvsbController::class, 'bulkDestroy'])->name('lvsb.bulk.destroy');

            Route::post('/mvsb/bulk-verify', [PublicAreaMvsbController::class, 'bulkVerify'])->name('mvsb.bulk.verify');
            Route::post('/mvsb/bulk-destroy', [PublicAreaMvsbController::class, 'bulkDestroy'])->name('mvsb.bulk.destroy');

            Route::post('/trafo/bulk-verify', [PublicAreaTrafoController::class, 'bulkVerify'])->name('trafo.bulk.verify');
            Route::post('/trafo/bulk-destroy', [PublicAreaTrafoController::class, 'bulkDestroy'])->name('trafo.bulk.destroy');
            // Bulk Input Manual Water Public Area (Unggah Excel 1 Bulan)
            Route::get('/bulk/water', [PublicAreaLogsheetController::class, 'createBulkWater'])->name('bulk.water');
            Route::post('/bulk/water', [PublicAreaLogsheetController::class, 'storeBulkWater'])->name('bulk.water.store');
            Route::get('/bulk/water/template', [PublicAreaLogsheetController::class, 'downloadBulkWaterTemplate'])->name('bulk.water.template');

            // Manual Water Public Area
            Route::get('/manual/water', [PublicAreaLogsheetController::class, 'createManualWater'])->name('manual.water');
            Route::post('/manual/water', [PublicAreaLogsheetController::class, 'storeManualWater'])->name('manual.water.store');
            Route::get('/manual/water/reference', [PublicAreaLogsheetController::class, 'referenceManualWater'])->name('manual.water.reference');

            // Manual LVSB
            Route::get('/manual/lvsb', [PublicAreaLvsbController::class, 'createManual'])->name('manual.lvsb');
            Route::post('/manual/lvsb', [PublicAreaLvsbController::class, 'storeManual'])->name('manual.lvsb.store');
            Route::get('/manual/lvsb/reference', [PublicAreaLvsbController::class, 'referenceManual'])->name('manual.lvsb.reference');

            // Manual MVSB
            Route::get('/manual/mvsb', [PublicAreaMvsbController::class, 'createManual'])->name('manual.mvsb');
            Route::post('/manual/mvsb', [PublicAreaMvsbController::class, 'storeManual'])->name('manual.mvsb.store');
            Route::get('/manual/mvsb/reference', [PublicAreaMvsbController::class, 'referenceManual'])->name('manual.mvsb.reference');

            // Manual Trafo
            Route::get('/manual/trafo', [PublicAreaTrafoController::class, 'createManual'])->name('manual.trafo');
            Route::post('/manual/trafo', [PublicAreaTrafoController::class, 'storeManual'])->name('manual.trafo.store');
            Route::get('/manual/trafo/reference', [PublicAreaTrafoController::class, 'referenceManual'])->name('manual.trafo.reference');
        });
    });

    // ── Alias Redirects untuk /public-area/* ke /logsheet-public-area/* ──
    Route::redirect('/public-area', '/logsheet-public-area');
    Route::redirect('/public-area/water', '/logsheet-public-area/water');
    Route::redirect('/public-area/lvsb', '/logsheet-public-area/lvsb');
    Route::redirect('/public-area/mvsb', '/logsheet-public-area/mvsb');
    Route::redirect('/public-area/trafo', '/logsheet-public-area/trafo');
    Route::redirect('/public-area/kwh-pa', '/logsheet-public-area/kwh-pa');
    Route::redirect('/public-area/manual/water', '/logsheet-public-area/manual/water');
    Route::redirect('/public-area/manual/lvsb', '/logsheet-public-area/manual/lvsb');
    Route::redirect('/public-area/manual/mvsb', '/logsheet-public-area/manual/mvsb');
    Route::redirect('/public-area/manual/trafo', '/logsheet-public-area/manual/trafo');

    // ── Call Back Report (Elevator Schindler & Hyundai) ──
    Route::get('/callback-report', [CallbackReportController::class, 'index'])->name('callback-report.index');
    Route::get('/callback-report/create', [CallbackReportController::class, 'create'])->name('callback-report.create');
    Route::post('/callback-report', [CallbackReportController::class, 'store'])->name('callback-report.store');
    Route::get('/callback-report/manual', [CallbackReportController::class, 'manualCreate'])->name('callback-report.manual');
    Route::post('/callback-report/manual', [CallbackReportController::class, 'manualStore'])->name('callback-report.manual.store');
    Route::get('/callback-report/bulk', [CallbackReportController::class, 'bulkCreate'])->name('callback-report.bulk');
    Route::post('/callback-report/bulk', [CallbackReportController::class, 'bulkStore'])->name('callback-report.bulk.store');
    Route::get('/callback-report/bulk/template', [CallbackReportController::class, 'downloadBulkTemplate'])->name('callback-report.bulk.template');
    Route::get('/callback-report/export/excel', [CallbackReportController::class, 'exportExcel'])->name('callback-report.excel');
    Route::get('/callback-report/export/pdf', [CallbackReportController::class, 'exportPdf'])->name('callback-report.pdf');
    Route::get('/callback-report/brand/{brand}', [CallbackReportController::class, 'brand'])->name('callback-report.brand');
    Route::get('/callback-report/{callback}', [CallbackReportController::class, 'show'])->whereNumber('callback')->name('callback-report.show');
    Route::get('/callback-report/{callback}/edit', [CallbackReportController::class, 'edit'])->whereNumber('callback')->name('callback-report.edit');
    Route::put('/callback-report/{callback}', [CallbackReportController::class, 'update'])->whereNumber('callback')->name('callback-report.update');
    Route::patch('/callback-report/{callback}', [CallbackReportController::class, 'update'])->whereNumber('callback')->name('callback-report.patch');
    Route::delete('/callback-report/{callback}', [CallbackReportController::class, 'destroy'])->whereNumber('callback')->name('callback-report.destroy');

    // ── Daily Log Book (Pekerjaan Harian Teknisi) ──
    Route::get('/daily-log', [DailyLogBookController::class, 'index'])->name('daily-log.index');
    Route::get('/daily-log/create', [DailyLogBookController::class, 'create'])->name('daily-log.create');
    Route::post('/daily-log', [DailyLogBookController::class, 'store'])->name('daily-log.store');
    Route::get('/daily-log/{dailyLogBook}', [DailyLogBookController::class, 'show'])->name('daily-log.show');
    Route::get('/daily-log/{dailyLogBook}/edit', [DailyLogBookController::class, 'edit'])->name('daily-log.edit');
    Route::put('/daily-log/{dailyLogBook}', [DailyLogBookController::class, 'update'])->name('daily-log.update');
    Route::delete('/daily-log/{dailyLogBook}', [DailyLogBookController::class, 'destroy'])->name('daily-log.destroy');

    // ── Master Equipment Data (Digital Equipment Record — SPV ke atas & Teknisi) ──
    Route::prefix('equipment')->name('equipment.')->group(function () {
        Route::get('/', [EquipmentController::class, 'index'])->name('index');
        Route::get('/create', [EquipmentController::class, 'create'])->name('create');
        Route::post('/', [EquipmentController::class, 'store'])->name('store');
        Route::get('/export/excel', [EquipmentController::class, 'exportExcel'])->name('excel');
        Route::get('/export/pdf', [EquipmentController::class, 'exportPdf'])->name('pdf');
        Route::get('/kategori/{kategori}', [EquipmentController::class, 'category'])->name('category');
        Route::get('/{equipment}', [EquipmentController::class, 'show'])->name('show')->whereNumber('equipment');
        Route::get('/{equipment}/edit', [EquipmentController::class, 'edit'])->name('edit')->whereNumber('equipment');
        Route::put('/{equipment}', [EquipmentController::class, 'update'])->name('update')->whereNumber('equipment');
        Route::patch('/{equipment}', [EquipmentController::class, 'update'])->name('patch')->whereNumber('equipment');
        Route::delete('/{equipment}', [EquipmentController::class, 'destroy'])->name('destroy')->whereNumber('equipment');
    });

    // ── Billing System (Semua Role: Tenant & Utilities) ──
    Route::prefix('billing')->name('billing.')->group(function () {
        Route::redirect('/', '/billing/utilities');

        // Sub Menu 1: Tenant (Master Data & Manajemen Tenant)
        Route::resource('tenants', TenantController::class);

        // Sub Menu 2: Utilities Hub & Quick Input Teknisi
        Route::get('/utilities', [BillingHubController::class, 'index'])->name('utilities.hub');
        Route::post('/utilities/toggle-session', [BillingHubController::class, 'togglePeriodSession'])->name('utilities.toggle-session');
        Route::get('/quick-input', [BillingHubController::class, 'quickInput'])->name('quick-input');
        Route::post('/quick-input', [BillingHubController::class, 'storeQuickInput'])->name('quick-input.store');
        Route::get('/api/tenant-stand', [BillingHubController::class, 'getTenantStand'])->name('api.tenant-stand');

        // Sub Menu 2c: Bukti Foto Meteran (Galeri & Export Backup ZIP / PDF / Google Drive)
        Route::get('/photos', [BillingHubController::class, 'photoGallery'])->name('photos');
        Route::get('/photos/zip', [BillingHubController::class, 'downloadPhotosZip'])->name('photos.zip');
        Route::get('/photos/print', [BillingHubController::class, 'printPhotoReport'])->name('photos.print');
        Route::get('/photos/unit-pdf/{tenant}', [BillingHubController::class, 'downloadUnitPdf'])->name('photos.unit-pdf');
        Route::get('/photos/gdrive-zip', [BillingHubController::class, 'downloadGoogleDriveZip'])->name('photos.gdrive-zip');
        Route::post('/photos/gdrive-sync', [BillingHubController::class, 'syncGoogleDrive'])->name('photos.gdrive-sync');
        Route::get('/photos/gdrive-status', [BillingHubController::class, 'getGoogleDriveStatus'])->name('photos.gdrive-status');
        Route::get('/photos/gdrive-check-folder', [BillingHubController::class, 'checkGoogleDriveFolder'])->name('photos.gdrive-check-folder');
        Route::post('/photos/gdrive-credentials', [BillingHubController::class, 'saveGoogleDriveCredentials'])->name('photos.gdrive-credentials');
        Route::post('/photos/gdrive-credentials/delete', [BillingHubController::class, 'deleteGoogleDriveCredentials'])->name('photos.gdrive-credentials.delete');
        Route::post('/photos/gdrive-oauth-client', [BillingHubController::class, 'saveGoogleOAuthClient'])->name('photos.gdrive-oauth-client');
        Route::get('/photos/gdrive-oauth-redirect', [BillingHubController::class, 'redirectToGoogleOAuth'])->name('photos.gdrive-oauth-redirect');
        Route::get('/photos/gdrive-oauth-callback', [BillingHubController::class, 'handleGoogleOAuthCallback'])->name('photos.gdrive-oauth-callback');
        Route::post('/photos/gdrive-oauth-disconnect', [BillingHubController::class, 'disconnectGoogleOAuth'])->name('photos.gdrive-oauth-disconnect');
        Route::post('/photos/gdrive-init', [BillingHubController::class, 'initGoogleDriveSync'])->name('photos.gdrive-init');
        Route::post('/photos/gdrive-batch', [BillingHubController::class, 'processGoogleDriveBatch'])->name('photos.gdrive-batch');
        Route::post('/photos/gdrive-finish', [BillingHubController::class, 'finishGoogleDriveSync'])->name('photos.gdrive-finish');

        // Sub Menu 2a: Tenant Energy Usage (Penggunaan Listrik Bulanan)
        Route::prefix('energy')->name('energy.')->group(function () {
            Route::get('/', [TenantEnergyUsageController::class, 'index'])->name('index');
            Route::get('/input', [TenantEnergyUsageController::class, 'create'])->name('create');
            Route::post('/input', [TenantEnergyUsageController::class, 'store'])->name('store');
            Route::delete('/{energyReading}', [TenantEnergyUsageController::class, 'destroy'])->name('destroy')->whereNumber('energyReading');
            Route::get('/export/excel', [TenantEnergyUsageController::class, 'exportExcel'])->name('excel');
            Route::get('/export/csv', [TenantEnergyUsageController::class, 'exportCsv'])->name('csv');
            Route::get('/export/pdf', [TenantEnergyUsageController::class, 'exportPdf'])->name('pdf');

            // Input Bulk Manual (Khusus Super Admin)
            Route::get('/bulk', [TenantEnergyUsageController::class, 'bulkCreate'])->name('bulk.create');
            Route::post('/bulk', [TenantEnergyUsageController::class, 'bulkStore'])->name('bulk.store');
            Route::get('/bulk/template', [TenantEnergyUsageController::class, 'downloadBulkTemplate'])->name('bulk.template');
        });

        // Sub Menu 2b: Tenant Water Usage (Penggunaan Air Bulanan)
        Route::prefix('water')->name('water.')->group(function () {
            Route::get('/', [TenantWaterUsageController::class, 'index'])->name('index');
            Route::get('/input', [TenantWaterUsageController::class, 'create'])->name('create');
            Route::post('/input', [TenantWaterUsageController::class, 'store'])->name('store');
            Route::delete('/{waterReading}', [TenantWaterUsageController::class, 'destroy'])->name('destroy')->whereNumber('waterReading');
            Route::get('/export/excel', [TenantWaterUsageController::class, 'exportExcel'])->name('excel');
            Route::get('/export/csv', [TenantWaterUsageController::class, 'exportCsv'])->name('csv');
            Route::get('/export/pdf', [TenantWaterUsageController::class, 'exportPdf'])->name('pdf');

            // Input Bulk Manual Air (Khusus Super Admin)
            Route::get('/bulk', [TenantWaterUsageController::class, 'bulkCreate'])->name('bulk.create');
            Route::post('/bulk', [TenantWaterUsageController::class, 'bulkStore'])->name('bulk.store');
            Route::get('/bulk/template', [TenantWaterUsageController::class, 'downloadBulkTemplate'])->name('bulk.template');
        });
    });
});

// ── Web-Cron Fallback Trigger (Bypass Shell & Server Cron Restrictions) ──
Route::get('/cron/trigger-schedule/{key}', function ($key, Illuminate\Http\Request $request) {
    $expectedKey = config('app.cron_key', 'kprbeta-cron-secret-2026');
    abort_unless($key === $expectedKey, 403, 'Akses ditolak: Kunci Cron tidak valid.');

    // 1. Eksekusi Laravel Scheduler
    Illuminate\Support\Facades\Artisan::call('schedule:run');
    $schedulerOutput = Illuminate\Support\Facades\Artisan::output();

    // 2. Kumpulkan Diagnostik Pengaturan WhatsApp
    $diagnostic = [];
    try {
        if (Illuminate\Support\Facades\Schema::hasTable('whatsapp_notification_settings')) {
            $setting = \App\Models\WhatsappSetting::getSetting();
            $diagnostic = [
                'server_time'       => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
                'is_active'         => (bool) $setting->is_active,
                'scheduled_time'    => $setting->scheduled_time . ' WIB',
                'send_to_group'     => (bool) $setting->send_to_group,
                'send_to_numbers'   => (bool) $setting->send_to_numbers,
                'all_targets'       => $setting->getAllActiveTargets(),
                'has_token'         => ! empty($setting->getFonnteToken()),
                'is_sent_today'     => $setting->isSentToday(),
                'last_sent_date'    => $setting->last_sent_date ? (string) $setting->last_sent_date : null,
                'last_sent_at'      => $setting->last_sent_at ? $setting->last_sent_at->timezone('Asia/Jakarta')->toDateTimeString() : null,
                'last_sent_status'  => $setting->last_sent_status,
            ];

            // Jika diminta ?logs=1, sertakan 25 baris log terakhir terkait WhatsApp/Scheduler
            if ($request->has('logs')) {
                $logFile = storage_path('logs/laravel.log');
                $recentLogs = [];
                if (file_exists($logFile)) {
                    $lines = @file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                    $tail = array_slice($lines, -300);
                    foreach ($tail as $line) {
                        if (str_contains($line, '[Scheduler]') || str_contains($line, '[SendDailySummaryWhatsApp]') || str_contains($line, '[FonnteService]')) {
                            $recentLogs[] = $line;
                        }
                    }
                    $recentLogs = array_slice($recentLogs, -25);
                }
                $diagnostic['recent_logs'] = $recentLogs;
            }

            // Jika dipanggil dengan ?direct=1, jalankan simulasi dry-run secara aman tanpa mengirim pesan live
            // (kecuali disertai ?force_send=1 secara eksplisit)
            if ($request->has('direct') || $request->has('test')) {
                $options = $request->boolean('force_send') ? [] : ['--dry-run' => true];
                Illuminate\Support\Facades\Artisan::call('whatsapp:send-daily-summary', $options);
                $diagnostic['direct_run_mode'] = $request->boolean('force_send') ? 'LIVE_FORCE_SEND' : 'DRY_RUN_ONLY';
                $diagnostic['direct_run_output'] = trim(Illuminate\Support\Facades\Artisan::output());
                $diagnostic['direct_run_status'] = 'COMPLETED';
            }
        }
    } catch (\Throwable $e) {
        $diagnostic['error'] = $e->getMessage();
    }

    return response()->json([
        'status'     => true,
        'message'    => 'Laravel Scheduler executed successfully via Web-Cron',
        'output'     => trim($schedulerOutput) ?: 'No tasks due at this minute',
        'diagnostic' => $diagnostic,
        'timestamp'  => now('Asia/Jakarta')->toDateTimeString(),
    ]);
})->name('cron.web-trigger');

// ── Secure Auto-Deploy Web Trigger (Pull Latest Git & Clear Caches) ──
Route::get('/cron/deploy-update/{key}', function ($key) {
    $expectedKey = config('app.cron_key', 'kprbeta-cron-secret-2026');
    abort_unless($key === $expectedKey, 403, 'Akses ditolak: Kunci Deploy tidak valid.');

    $gitPull = function_exists('shell_exec') ? @shell_exec('git pull origin main 2>&1') : 'shell_exec disabled by web host (deploy via SSH/Hostinger panel)';
    $gitLog  = function_exists('shell_exec') ? @shell_exec('git log -n 1 --oneline 2>&1') : 'N/A';

    Illuminate\Support\Facades\Artisan::call('optimize:clear');
    $clearOutput = Illuminate\Support\Facades\Artisan::output();

    return response()->json([
        'status'     => true,
        'message'    => 'Artisan cache cleared successfully',
        'git_pull'   => trim($gitPull ?? ''),
        'git_commit' => trim($gitLog ?? ''),
        'clear'      => trim($clearOutput ?? ''),
        'timestamp'  => now('Asia/Jakarta')->toDateTimeString(),
    ]);
})->name('cron.deploy-update');

