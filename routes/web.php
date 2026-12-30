<?php

use App\Http\Controllers\Admin\ArtikelController;
use App\Http\Controllers\Admin\BidangController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DataAnggotaController;
use App\Http\Controllers\Admin\FotoKsbController;
use App\Http\Controllers\Admin\GalleryKegiatanController;
use App\Http\Controllers\Admin\JabatanController;
use App\Http\Controllers\Admin\KegiatanController as KegiatanControllerAdmin;
use App\Http\Controllers\Admin\PengurusController;
use App\Http\Controllers\Admin\ProgramKerjaController;
use App\Http\Controllers\Admin\RenunganHarianController;
use App\Http\Controllers\Admin\DokumentController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InventarisController;
use App\Http\Controllers\Admin\IuranController;
use App\Http\Controllers\Admin\JenisInventarisController;
use App\Http\Controllers\Admin\KegiatanMingguanController;
use App\Http\Controllers\Admin\KeuanganController;
use App\Http\Controllers\Admin\LinkTerkaitController;
use App\Http\Controllers\Admin\NotulensiRapat;
use App\Http\Controllers\Admin\NotulensiRapatController;
use App\Http\Controllers\Admin\PemasukkanController;
use App\Http\Controllers\Admin\PengeluaranController;
use App\Http\Controllers\Admin\PiutangController;
use App\Http\Controllers\Admin\ProfilController as AdminProfilController;
use App\Http\Controllers\Admin\PundiKasihController;
use App\Http\Controllers\Admin\SaranController;
use App\Http\Controllers\Admin\SiteImageController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ArtikelController as ArtikelUserController;
use App\Http\Controllers\formDataAnggota;
use App\Http\Controllers\formDataAnggotaController;
use App\Http\Controllers\GalleryActivityController;
use App\Http\Controllers\KegiatanController as ControllersKegiatanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SaranController as SaranCon;
use App\Http\Controllers\SekilasAnggotaController;
use App\Http\Controllers\UnitUsahaController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [BerandaController::class, 'index'])
    ->name('home');
Route::get('/artikel', [ArtikelUserController::class, 'index'])
    ->name('artikel');
Route::get('/artikel/{slug}', [ArtikelUserController::class, 'detail'])
    ->name('artikel-detail');
Route::get('/gallery', [GalleryActivityController::class, 'index'])
    ->name('gallery');
Route::get('/dokument', [DocumentController::class, 'index'])
    ->name('document');
Route::get('/dokument/search', [DocumentController::class, 'search'])
    ->name('document.search');
Route::get('/iuran', [MemberController::class, 'index'])
    ->name('iuran');
Route::get('/profil-ppgt', [ProfilController::class, 'index'])
    ->name('profil');
Route::get('/kegiatan', [ControllersKegiatanController::class, 'index'])
    ->name('kegiatan');
Route::get('/unit-usaha', [UnitUsahaController::class, 'index'])
    ->name('unit-usaha');
Route::get('/kegiatan/detail/{slug}', [ControllersKegiatanController::class, 'detail'])
    ->name('kegiatan-detail');
Route::post('/', [SaranCon::class, 'store'])
    ->name('user.saran');
Route::get('/form-anggota', [formDataAnggotaController::class, 'index'])
    ->name('form-anggota');
Route::post('/form-anggota/create', [formDataAnggotaController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('form-anggota-store');

// Untuk layanan cron berbasis URL (mis. cron-job.org) bila hosting tidak punya cron perintah. Tanpa CRON_TOKEN di .env → 404.
//   /cron/ulang-tahun?token=…  sekali sehari jam 07.00 WITA (aman dipanggil berulang: 1x kirim per hari)
//   /cron/renungan?token=…     tiap jam (ganti video renungan bila channel YouTube punya video baru)
Route::get('/cron/{tugas}', function (\Illuminate\Http\Request $request, string $tugas) {
    $perintah = ['ulang-tahun' => 'notifikasi:ulang-tahun', 'renungan' => 'renungan:youtube'][$tugas] ?? null;
    $token = (string) config('app.cron_token');
    abort_if(! $perintah || $token === '' || ! hash_equals($token, (string) $request->query('token')), 404);
    \Illuminate\Support\Facades\Artisan::call($perintah);

    return response(trim(\Illuminate\Support\Facades\Artisan::output()) ?: 'OK, tidak ada yang perlu dikerjakan', 200, ['Content-Type' => 'text/plain']);
})->middleware('throttle:10,1')->name('cron');

Route::prefix('admin')
    ->middleware(['auth', 'isAdmin', 'periode.aktif', 'akses.menu', 'hanya.lihat', 'persiapan.periode', 'notif.otomatis'])
    ->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
        Route::post('periode/pilih', [\App\Http\Controllers\Admin\PeriodeController::class, 'pilih'])->name('periode.pilih');
        Route::resource('periode', \App\Http\Controllers\Admin\PeriodeController::class)->only(['index', 'create', 'store', 'show']);
        Route::resource('akun', \App\Http\Controllers\Admin\AkunController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::get('log', [\App\Http\Controllers\Admin\LogController::class, 'index'])->name('log.index');
        // Tur pengenalan wajib selesai sekali; update lewat query supaya tidak masuk log aktivitas.
        Route::post('panduan/selesai', fn () => \App\Models\User::whereKey(auth()->id())->update(['panduan_selesai_at' => now()]) ? response()->noContent() : abort(500))
            ->name('panduan.selesai');
        Route::resource('notifikasi', \App\Http\Controllers\Admin\NotifikasiController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('notifikasi/{notifikasi}/tes', [\App\Http\Controllers\Admin\NotifikasiController::class, 'tes'])->name('notifikasi.tes');
        Route::resource('renungan-harian', RenunganHarianController::class)->only(['index', 'edit', 'update']);
        Route::put('renungan-harian/{renungan_harian}/cek-youtube', [RenunganHarianController::class, 'cekYoutube'])->name('renungan-harian.cek-youtube');
        Route::resource('foto-ksb', FotoKsbController::class)->only(['index', 'edit', 'update']);
        Route::resource('sekilas-anggota', SekilasAnggotaController::class)->only(['index', 'edit', 'update']);
        Route::resource('pengurus', PengurusController::class)->except('show');
        // Reshuffle / PAW / akhiri masa tugas (riwayat tetap tersimpan)
        Route::get('pengurus/{pengurus}/perubahan', [PengurusController::class, 'perubahan'])->name('pengurus.perubahan');
        Route::post('pengurus/{pengurus}/perubahan', [PengurusController::class, 'simpanPerubahan'])->name('pengurus.perubahan.simpan');
        Route::post('jabatan-salin-format', [JabatanController::class, 'salinFormat'])->name('jabatan.salin-format');
        Route::post('bidang-salin-format', [BidangController::class, 'salinFormat'])->name('bidang.salin-format');
        Route::resource('jabatan', JabatanController::class)->except('show');
        Route::resource('bidang', BidangController::class)->except('show');
        Route::resource('kelompok', \App\Http\Controllers\Admin\KelompokController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('kelompok-salin', [\App\Http\Controllers\Admin\KelompokController::class, 'salin'])->name('kelompok.salin');
        Route::post('kelompok-pindah', [\App\Http\Controllers\Admin\KelompokController::class, 'pindah'])->name('kelompok.pindah');
        Route::get('data-anggota-import', [\App\Http\Controllers\Admin\ImportAnggotaController::class, 'index'])->name('data-anggota.import');
        Route::post('data-anggota-import/baca', [\App\Http\Controllers\Admin\ImportAnggotaController::class, 'baca'])->name('data-anggota.import.baca');
        Route::post('data-anggota-import/simpan', [\App\Http\Controllers\Admin\ImportAnggotaController::class, 'simpan'])->name('data-anggota.import.simpan');
        Route::post('data-anggota-domisili', [DataAnggotaController::class, 'pindahDomisili'])->name('data-anggota.domisili');
        Route::post('data-anggota-gabung', [DataAnggotaController::class, 'gabung'])->name('data-anggota.gabung');
        Route::post('data-anggota-bukan-ganda', [DataAnggotaController::class, 'bukanGanda'])->name('data-anggota.bukan-ganda');
        Route::resource('artikel', ArtikelController::class)->except('show');
        Route::resource('link-terkait', LinkTerkaitController::class)->except('show');
        Route::resource('data-anggota', DataAnggotaController::class)->except('show');
        Route::delete('kegiatan/checked', [KegiatanControllerAdmin::class, 'checkedActivity'])->name('checked-activity');
        Route::resource('kegiatan', KegiatanControllerAdmin::class)->except('show');
        Route::resource('program-kerja', ProgramKerjaController::class)->except('show');
        Route::resource('gallery-kegiatan', GalleryKegiatanController::class)->only(['index', 'create', 'store', 'destroy']);
        Route::resource('document', DokumentController::class)->except('show');
        Route::resource('pundi-kasih', PundiKasihController::class)->only(['index', 'edit', 'update']);
        Route::get('kontak-situs', [\App\Http\Controllers\Admin\KontakSitusController::class, 'edit'])->name('kontak-situs.edit');
        Route::put('kontak-situs', [\App\Http\Controllers\Admin\KontakSitusController::class, 'update'])->name('kontak-situs.update');
        Route::resource('notulensi-rapat', NotulensiRapatController::class)->except('show');
        Route::resource('jenis-inventaris', JenisInventarisController::class)->except('show');
        Route::resource('inventaris', InventarisController::class)->except('show');
        Route::resource('saran', SaranController::class)->only(['index', 'destroy']);
        Route::patch('saran/{saran}/setujui', [SaranController::class, 'setujui'])->name('saran.setujui');
        Route::patch('saran/{saran}/iseng', [SaranController::class, 'iseng'])->name('saran.iseng');
        Route::resource('unit-usaha', \App\Http\Controllers\Admin\UnitUsahaController::class)->except('show');
        Route::resource('faq', FaqController::class)->except('show');
        Route::resource('keuangan/pemasukan', PemasukkanController::class)->except('show');
        Route::resource('keuangan/pengeluaran', PengeluaranController::class)->except('show');
        Route::resource('keuangan/piutang', PiutangController::class)->except('show');
        Route::resource('kegiatan-mingguan', KegiatanMingguanController::class)->except('show');
        Route::resource('iuran', IuranController::class)->except('show');
        Route::resource('profil-ppgt', AdminProfilController::class)->except(['show', 'destroy']);
        Route::get('gambar-situs', [SiteImageController::class, 'index'])->name('site-image.index');
        Route::put('gambar-situs/{key}', [SiteImageController::class, 'update'])->name('site-image.update');
        Route::delete('gambar-situs/{key}', [SiteImageController::class, 'destroy'])->name('site-image.destroy');
        Route::get('keuangan', [KeuanganController::class, 'index'])
        ->name('keuangan');
        Route::get('data-anggota-approval', [DataAnggotaController::class, 'approval'])->name('data-anggota.approval');
        Route::get('data-anggota-approval-detail/{id}', [DataAnggotaController::class, 'detailApproval'])->name('data-anggota.detail-approval');
        Route::patch('data-anggota-acc/{id}', [DataAnggotaController::class, 'accData'])->name('data-anggota.accData');
        Route::get('data-anggota-print', [DataAnggotaController::class, 'print'])
        ->name('data-anggota.print');
        Route::get('inventaris-print', [InventarisController::class, 'print'])
        ->name('inventaris.print');
        Route::post('upload', [AdminProfilController::class, 'uploadImage'])->name('ckeditor.upload-profil');

        Route::post('upload-artikel', [ArtikelController::class, 'uploadImage'])->name('ckeditor.upload');
    });

// Registrasi publik ditutup: akun hanya dibuat admin lewat menu Akun. /register selalu diarahkan ke login.
Auth::routes(['register' => false]);
Route::any('register', fn () => redirect()->route('login'));
