<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\Dosen\BimbinganController as DosenBimbinganController;
use App\Http\Controllers\Dosen\DashboardController as DosenDashboardController;
use App\Http\Controllers\Dosen\ExamDocumentController;
use App\Http\Controllers\Dosen\PenilaianController as DosenPenilaianController;
use App\Http\Controllers\Kaprodi\DashboardController as KaprodiDashboardController;
use App\Http\Controllers\Kaprodi\DosenController as KaprodiDosenController;
use App\Http\Controllers\Kaprodi\MahasiswaController as KaprodiMahasiswaController;
use App\Http\Controllers\Kaprodi\MonitoringController as KaprodiMonitoringController;
use App\Http\Controllers\Kaprodi\PenjadwalanController as KaprodiPenjadwalanController;
use App\Http\Controllers\Kaprodi\PersetujuanController as KaprodiPersetujuanController;
use App\Http\Controllers\Kaprodi\ScheduleExportController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\Mahasiswa\BimbinganController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Http\Controllers\Mahasiswa\PendaftaranJadwalController;
use App\Http\Controllers\Mahasiswa\PendaftaranJudulController;
use App\Http\Controllers\Mahasiswa\PendaftaranSemproController;
use App\Http\Controllers\Mahasiswa\PendaftaranSidangController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicScheduleController;
use App\Http\Controllers\RegistrationDocumentController;
use App\Http\Controllers\RescheduleController;
use App\Http\Controllers\Tendik\ArsipController as TendikArsipController;
use App\Http\Controllers\Tendik\DashboardController as TendikDashboardController;
use App\Http\Controllers\Tendik\MahasiswaController as TendikMahasiswaController;
use App\Http\Controllers\Tendik\VerifikasiController as TendikVerifikasiController;
use Illuminate\Support\Facades\Route;

// 1. Entry point (Home & Login) - Defaults to Login page
Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/jadwal', [PublicScheduleController::class, 'index'])->name('jadwal.public');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
});

// 2. Authenticated Routes
Route::middleware('auth')->group(function () {
    // Common academic references
    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog');
    Route::inertia('/panduan', 'Panduan/Index')->name('panduan');
    Route::inertia('/prosedur', 'Prosedur/Index')->name('prosedur');

    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/availability', [ProfileController::class, 'updateAvailability'])->name('profile.availability');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Notification routes
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    // Reschedule request route (accessible by involved lecturer / student / kaprodi)
    Route::post('/pengajuan/reschedule', [RescheduleController::class, 'store'])->name('reschedule.store');

    // Academic Chatbot (Gemini API)
    Route::post('/chatbot/message', [ChatbotController::class, 'send'])
        ->middleware('throttle:30,1')
        ->name('chatbot.message');

    // Authorized PDF document access (Mahasiswa owner, Tendik, Kaprodi/Koorprodi, assigned Dosen)
    Route::get('/dokumen/{tipe}/{id}/{field}', RegistrationDocumentController::class)->name('dokumen.show');

    // ==========================================
    // PORTAL MAHASISWA
    // ==========================================
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');

        Route::prefix('pendaftaran')->name('pendaftaran.')->group(function () {
            // 1. Pengajuan Judul
            Route::get('/judul', [PendaftaranJudulController::class, 'index'])->name('judul');
            Route::post('/judul', [PendaftaranJudulController::class, 'store'])->name('judul.store');

            // 2. Logbook Bimbingan
            Route::get('/bimbingan', [BimbinganController::class, 'index'])->name('bimbingan');
            Route::post('/bimbingan', [BimbinganController::class, 'store'])->name('bimbingan.store');

            // 3. Pendaftaran & Jadwal
            Route::get('/jadwal', [PendaftaranJadwalController::class, 'index'])->name('jadwal');

            // 4. Seminar Proposal (Sempro)
            Route::get('/sempro', [PendaftaranSemproController::class, 'index'])->name('sempro');
            Route::post('/sempro', [PendaftaranSemproController::class, 'store'])->name('sempro.store');

            // 5. Sidang Tugas Akhir
            Route::get('/sidang', [PendaftaranSidangController::class, 'index'])->name('sidang');
            Route::post('/sidang', [PendaftaranSidangController::class, 'store'])->name('sidang.store');
        });
    });

    // ==========================================
    // PORTAL DOSEN (PEMBIMBING & PENGUJI)
    // ==========================================
    Route::middleware('role:dosen,kaprodi,koordinator')->prefix('dosen')->name('dosen.')->group(function () {
        Route::get('/dashboard', [DosenDashboardController::class, 'index'])->name('dashboard');

        Route::get('/bimbingan', [DosenBimbinganController::class, 'index'])->name('bimbingan');
        Route::post('/bimbingan/sesi', [DosenBimbinganController::class, 'storeSesi'])->name('bimbingan.sesi');
        Route::patch('/bimbingan/{id}/paraf', [DosenBimbinganController::class, 'paraf'])->name('bimbingan.paraf');

        Route::get('/penilaian/{id}/dokumen/{field}', ExamDocumentController::class)->name('penilaian.dokumen');
        Route::get('/penilaian', [DosenPenilaianController::class, 'index'])->name('penilaian');
        Route::post('/penilaian/{id}', [DosenPenilaianController::class, 'store'])->name('penilaian.store');

        Route::get('/persetujuan', [KaprodiPersetujuanController::class, 'index'])->name('persetujuan');
        Route::patch('/persetujuan/judul/{id}', [KaprodiPersetujuanController::class, 'updateJudul'])->name('persetujuan.judul');
        Route::delete('/persetujuan/judul/{id}', [KaprodiPersetujuanController::class, 'destroyJudul'])->name('persetujuan.judul.destroy');
    });

    // ==========================================
    // PORTAL KAPRODI / KOORDINATOR TA
    // ==========================================
    Route::middleware('role:kaprodi,koordinator')->prefix('kaprodi')->name('kaprodi.')->group(function () {
        Route::get('/dashboard', [KaprodiDashboardController::class, 'index'])->name('dashboard');

        Route::get('/bimbingan', [DosenBimbinganController::class, 'index'])->name('bimbingan');

        Route::get('/penjadwalan', [KaprodiPenjadwalanController::class, 'index'])->name('penjadwalan');
        Route::get('/jadwal', [KaprodiPenjadwalanController::class, 'jadwalIndex'])->name('jadwal');
        Route::get('/penjadwalan/sempro', [KaprodiPenjadwalanController::class, 'semproIndex'])->name('penjadwalan.sempro');
        Route::get('/penjadwalan/ta', [KaprodiPenjadwalanController::class, 'taIndex'])->name('penjadwalan.ta');
        Route::get('/penjadwalan/plotting-sempro', [KaprodiPenjadwalanController::class, 'plottingSemproIndex'])->name('penjadwalan.plotting-sempro');
        Route::get('/penjadwalan/plotting-ta', [KaprodiPenjadwalanController::class, 'plottingTaIndex'])->name('penjadwalan.plotting-ta');
        Route::post('/penjadwalan/periods/toggle/{id}', [KaprodiPenjadwalanController::class, 'togglePeriodStatus'])->name('penjadwalan.periods.toggle');
        Route::post('/penjadwalan/periods/toggle-publish/{id}', [KaprodiPenjadwalanController::class, 'togglePublish'])->name('penjadwalan.periods.toggle-publish');
        Route::post('/penjadwalan/periods/{id}/sync-calendar', [KaprodiPenjadwalanController::class, 'syncCalendar'])->name('penjadwalan.periods.sync-calendar');
        Route::get('/penjadwalan/periods/{id}/export-ics', [KaprodiPenjadwalanController::class, 'exportIcs'])->name('penjadwalan.periods.export-ics');
        Route::delete('/penjadwalan/periods/{id}', [KaprodiPenjadwalanController::class, 'destroyPeriod'])->name('penjadwalan.periods.destroy');
        Route::post('/penjadwalan/generate-ga', [KaprodiPenjadwalanController::class, 'generateGa'])->name('penjadwalan.generate-ga');
        Route::post('/penjadwalan/simpan', [KaprodiPenjadwalanController::class, 'simpan'])->name('penjadwalan.simpan');
        Route::post('/penjadwalan/periods/{id}/reset', [KaprodiPenjadwalanController::class, 'resetPeriodSchedules'])->name('penjadwalan.periods.reset');
        Route::post('/penjadwalan/periods/{id}/reschedule', [KaprodiPenjadwalanController::class, 'resetPeriodSchedules'])->name('penjadwalan.periods.reschedule');
        Route::post('/penjadwalan/reset', [KaprodiPenjadwalanController::class, 'resetPeriodSchedules'])->name('penjadwalan.reset');
        Route::post('/penjadwalan/reschedule', [KaprodiPenjadwalanController::class, 'resetPeriodSchedules'])->name('penjadwalan.reschedule');
        Route::post('/penjadwalan/periods', [KaprodiPenjadwalanController::class, 'storePeriod'])->name('penjadwalan.periods.store');
        Route::patch('/penjadwalan/periods/{id}', [KaprodiPenjadwalanController::class, 'storePeriod'])->name('penjadwalan.periods.update');
        Route::patch('/penjadwalan/plotting/{id}', [KaprodiPenjadwalanController::class, 'updatePlotting'])->name('penjadwalan.plotting.update');
        Route::patch('/penjadwalan/{id}', [KaprodiPenjadwalanController::class, 'update'])->name('penjadwalan.update');

        Route::get('/monitoring', [KaprodiMonitoringController::class, 'index'])->name('monitoring');

        Route::get('/dosen/template', [KaprodiDosenController::class, 'template'])->name('dosen.template');
        Route::post('/dosen/import/preview', [KaprodiDosenController::class, 'previewImport'])->name('dosen.import.preview');
        Route::post('/dosen/import', [KaprodiDosenController::class, 'import'])->name('dosen.import');
        Route::get('/penjadwalan/export', ScheduleExportController::class)->name('penjadwalan.export');
        Route::get('/dosen', [KaprodiDosenController::class, 'index'])->name('dosen');
        Route::post('/dosen', [KaprodiDosenController::class, 'store'])->name('dosen.store');
        Route::put('/dosen/{id}', [KaprodiDosenController::class, 'update'])->name('dosen.update');
        Route::delete('/dosen/{id}', [KaprodiDosenController::class, 'destroy'])->name('dosen.destroy');

        Route::get('/mahasiswa/template', [KaprodiMahasiswaController::class, 'template'])->name('mahasiswa.template');
        Route::post('/mahasiswa/import-preview', [KaprodiMahasiswaController::class, 'previewImport'])->name('mahasiswa.import.preview');
        Route::post('/mahasiswa/import', [KaprodiMahasiswaController::class, 'import'])->name('mahasiswa.import');
        Route::get('/mahasiswa', [KaprodiMahasiswaController::class, 'index'])->name('mahasiswa');
        Route::post('/mahasiswa', [KaprodiMahasiswaController::class, 'store'])->name('mahasiswa.store');
        Route::put('/mahasiswa/{id}', [KaprodiMahasiswaController::class, 'update'])->name('mahasiswa.update');
        Route::delete('/mahasiswa/{id}', [KaprodiMahasiswaController::class, 'destroy'])->name('mahasiswa.destroy');

        Route::get('/persetujuan', [KaprodiPersetujuanController::class, 'index'])->name('persetujuan');
        Route::get('/sempro', [KaprodiPersetujuanController::class, 'index'])->name('sempro');
        Route::get('/sidang', [KaprodiPersetujuanController::class, 'index'])->name('sidang');
        Route::get('/reschedule', [KaprodiPersetujuanController::class, 'index'])->name('reschedule');
        Route::patch('/persetujuan/judul/{id}', [KaprodiPersetujuanController::class, 'updateJudul'])->name('persetujuan.judul');
        Route::delete('/persetujuan/judul/{id}', [KaprodiPersetujuanController::class, 'destroyJudul'])->name('persetujuan.judul.destroy');
        Route::patch('/persetujuan/sempro/{id}', [KaprodiPersetujuanController::class, 'updateSempro'])->name('persetujuan.sempro');
        Route::patch('/persetujuan/sidang/{id}', [KaprodiPersetujuanController::class, 'updateSidang'])->name('persetujuan.sidang');
        Route::patch('/persetujuan/reschedule/{id}', [RescheduleController::class, 'update'])->name('persetujuan.reschedule');
    });

    // Backward compatibility aliases for /koordinator routes
    Route::middleware('role:kaprodi,koordinator')->prefix('koordinator')->name('koordinator.')->group(function () {
        Route::get('/penjadwalan', fn () => redirect()->route('kaprodi.penjadwalan'))->name('penjadwalan');
        Route::get('/jadwal', fn () => redirect()->route('kaprodi.jadwal'))->name('jadwal');
        Route::get('/penjadwalan/sempro', fn () => redirect()->route('kaprodi.penjadwalan.sempro'))->name('penjadwalan.sempro');
        Route::get('/penjadwalan/ta', fn () => redirect()->route('kaprodi.penjadwalan.ta'))->name('penjadwalan.ta');
        Route::get('/penjadwalan/plotting-sempro', fn () => redirect()->route('kaprodi.penjadwalan.plotting-sempro'))->name('penjadwalan.plotting-sempro');
        Route::get('/penjadwalan/plotting-ta', fn () => redirect()->route('kaprodi.penjadwalan.plotting-ta'))->name('penjadwalan.plotting-ta');
        Route::get('/monitoring', fn () => redirect()->route('kaprodi.monitoring'))->name('monitoring');
        Route::get('/mahasiswa', fn () => redirect()->route('kaprodi.mahasiswa'))->name('mahasiswa');
        Route::get('/reschedule', fn () => redirect()->route('kaprodi.reschedule'))->name('reschedule');
    });

    // Unprefixed aliases for persetujuan actions used by shared Vue components
    Route::middleware('role:dosen,kaprodi,koordinator')->group(function () {
        Route::patch('/persetujuan/judul/{id}', [KaprodiPersetujuanController::class, 'updateJudul']);
        Route::delete('/persetujuan/judul/{id}', [KaprodiPersetujuanController::class, 'destroyJudul']);
    });
    Route::middleware('role:kaprodi,koordinator')->group(function () {
        Route::patch('/persetujuan/sempro/{id}', [KaprodiPersetujuanController::class, 'updateSempro']);
        Route::patch('/persetujuan/sidang/{id}', [KaprodiPersetujuanController::class, 'updateSidang']);
        Route::patch('/persetujuan/reschedule/{id}', [RescheduleController::class, 'update']);
    });

    // ==========================================
    // PORTAL TENDIK (TENAGA KEPENDIDIKAN / ADMIN)
    // ==========================================
    Route::middleware('role:tendik')->prefix('tendik')->name('tendik.')->group(function () {
        Route::get('/dashboard', [TendikDashboardController::class, 'index'])->name('dashboard');

        Route::get('/verifikasi', [TendikVerifikasiController::class, 'index'])->name('verifikasi');
        Route::patch('/verifikasi/sempro/{id}', [TendikVerifikasiController::class, 'verifySempro'])->name('verifikasi.sempro');
        Route::patch('/verifikasi/sidang/{id}', [TendikVerifikasiController::class, 'verifySidang'])->name('verifikasi.sidang');

        Route::get('/arsip', [TendikArsipController::class, 'index'])->name('arsip');
        Route::get('/arsip/export', [TendikArsipController::class, 'exportCsv'])->name('arsip.export');

        Route::get('/mahasiswa', [TendikMahasiswaController::class, 'index'])->name('mahasiswa');
        Route::get('/mahasiswa/template', [TendikMahasiswaController::class, 'template'])->name('mahasiswa.template');
        Route::post('/mahasiswa/import-preview', [TendikMahasiswaController::class, 'preview'])->name('mahasiswa.preview');
        Route::post('/mahasiswa/import', [TendikMahasiswaController::class, 'import'])->name('mahasiswa.import');
        Route::post('/mahasiswa', [TendikMahasiswaController::class, 'store'])->name('mahasiswa.store');
        Route::put('/mahasiswa/{id}', [TendikMahasiswaController::class, 'update'])->name('mahasiswa.update');
        Route::delete('/mahasiswa/{id}', [TendikMahasiswaController::class, 'destroy'])->name('mahasiswa.destroy');
        Route::post('/mahasiswa/{id}/reset-password', [TendikMahasiswaController::class, 'resetPassword'])->name('mahasiswa.reset-password');
    });
});
