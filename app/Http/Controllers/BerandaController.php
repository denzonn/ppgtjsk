<?php

namespace App\Http\Controllers;

use App\Models\AnggotaBidang;
use App\Models\Bidang;
use App\Models\DataAnggota;
use App\Models\Kelompok;
use App\Models\faq;
use App\Models\FotoKsb;
use App\Models\GalleryKegiatan;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use App\Models\Periode;
use App\Models\PundiKasih;
use App\Models\RenunganHarian;
use App\Models\SekilasAnggota;

class BerandaController extends Controller
{
    public function index()
    {
        // Beranda publik menampilkan kepengurusan periode yang sedang berjalan (bukan campuran semua periode).
        $periode = Periode::berjalan();
        $pid = $periode?->id;

        // Bidang pertama periode = Manajemen (Ketua, Sekretaris, Bendahara); sisanya bidang pelayanan.
        $semuaBidang = Bidang::where('periode_id', $pid)->orderBy('id')->get();
        $manajement = $semuaBidang->take(1);
        $bidang = $semuaBidang->slice(1)->values();
        $anggota = AnggotaBidang::with('jabatan')->where('periode_id', $pid)->orderBy('id')->get()->groupBy('bidangs_id');

        // Kegiatan seminggu: mulai hari ini sampai 7 hari ke depan; kalau kosong, 5 agenda terakhir.
        $mingguan = KegiatanMingguan::with('kegiatan')->whereBetween('tanggal', [today(), today()->addDays(7)])->orderBy('tanggal')->orderBy('waktu')->get();
        if ($mingguan->isEmpty()) {
            $mingguan = KegiatanMingguan::with('kegiatan')->orderByDesc('tanggal')->take(5)->get()->sortBy('tanggal')->values();
        }

        return view('pages.home', [
            'periode' => $periode,
            'renungan' => RenunganHarian::latest('id')->take(1)->get(),
            'kegiatan' => Kegiatan::with('program')->where('periode_id', $pid)->where('checked', true)->latest()->take(4)->get(),
            'jumlahAnggota' => DataAnggota::where('status_active', true)->count(),
            'jumlahKelompok' => Kelompok::pilihan()->count(),
            'gallery' => GalleryKegiatan::with('kegiatan')->where('periode_id', $pid)->latest()->take(5)->get(),
            'ksb' => FotoKsb::where('periode_id', $pid)->get(),
            'manajement' => $manajement,
            'manajementPengurus' => $manajement->map(fn ($b) => $anggota[$b->id] ?? collect())->all(),
            'bidang' => $bidang,
            'pengurus' => $bidang->map(fn ($b) => $anggota[$b->id] ?? collect())->all(),
            'faq' => faq::all(),
            'kegiatanMingguan' => $mingguan,
            'sekilasAnggota' => SekilasAnggota::all(),
            'pundiKasih' => PundiKasih::all(),
        ]);
    }
}
