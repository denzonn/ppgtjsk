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
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class BerandaController extends Controller
{
    public function index()
    {
        // Beranda publik menampilkan kepengurusan periode yang sedang berjalan (bukan campuran semua periode).
        $periode = Periode::berjalan();
        $pid = $periode?->id;

        // Semua bidang periode tampil (termasuk Manajemen). Pengurus kelompok tidak lewat bidang (lihat $koordinatorKelompok);
        // bidang lama bernama "kelompok" dilewati.
        $bidang = Bidang::where('periode_id', $pid)->orderBy('id')->get()->reject(fn ($b) => str_contains(mb_strtolower($b->nama_bidang), 'kelompok'))->values();
        $anggota = AnggotaBidang::aktif()->diBidang()->with('jabatan')->where('periode_id', $pid)->orderBy('id')->get()->groupBy('bidangs_id');

        // Kegiatan seminggu: hari ini s.d. 7 hari ke depan (agenda yang sudah lewat tidak ditampilkan).
        $mingguan = KegiatanMingguan::with('kegiatan')->whereBetween('tanggal', [today(), today()->addDays(7)])->orderBy('tanggal')->orderBy('waktu')->get();

        // Ulang tahun anggota 7 hari ke depan: [tanggal, [anggota...]]. Tampil sebagai bagian tersendiri;
        // kalau tidak ada kegiatan & jadwal, bagian ini menggantikan bagian Kegiatan (lihat view).
        $semua = DataAnggota::where('status_active', true)->get(['nama', 'tanggal_lahir', 'wilayah']);
        $ultah = collect(range(0, 6))->map(fn ($n) => [$t = today()->addDays($n), \App\Support\UlangTahun::pada($semua, $t)])
            ->filter(fn ($x) => $x[1])->values();

        // Tanpa periode, pilihan() mengembalikan koleksi biasa yang tidak punya load().
        $kelompok = EloquentCollection::make(Kelompok::pilihan())->load('pengurus.anggota');

        return view('pages.home', [
            'periode' => $periode,
            'renungan' => RenunganHarian::latest('id')->take(1)->get(),
            'kegiatan' => Kegiatan::with('program')->where('periode_id', $pid)->where('checked', true)->latest()->take(4)->get(),
            'jumlahAnggota' => DataAnggota::where('status_active', true)->count(),
            'jumlahKelompok' => $kelompok->count(),
            // Kelompok + Koordinator/Wakil (nomor WA diambil dari data anggota yang tertaut).
            'koordinatorKelompok' => $kelompok,
            'gallery' => GalleryKegiatan::with('kegiatan')->where('periode_id', $pid)->latest()->take(5)->get(),
            'ksb' => FotoKsb::where('periode_id', $pid)->get(),
            'bidang' => $bidang,
            'pengurus' => $bidang->map(fn ($b) => $anggota[$b->id] ?? collect())->all(),
            'faq' => faq::all(),
            'kegiatanMingguan' => $mingguan,
            'ultah' => $ultah,
            'sekilasAnggota' => SekilasAnggota::all(),
            'pundiKasih' => PundiKasih::all(),
        ]);
    }
}
