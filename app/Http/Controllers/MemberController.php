<?php

namespace App\Http\Controllers;

use App\Models\DataAnggota;
use App\Models\Iuran;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Request $request)
    {
        // Rekap per tahun (bawaan: tahun berjalan), bukan campuran semua tahun.
        $daftarTahun = Iuran::whereNotNull('tahun')->distinct()->pluck('tahun')->push(now()->year)->unique()->sortDesc()->values();
        $tahun = (int) $request->query('tahun', now()->year);
        $kelompok = $request->query('kelompok');
        $cari = trim((string) $request->query('cari'));

        // Kelompok diambil dari data anggota saat ini (anggota bisa pindah kelompok);
        // iuran lama yang belum tertaut ke anggota memakai kelompok yang tercatat di iurannya.
        $kelompokKini = "COALESCE(NULLIF(data_anggotas.wilayah, ''), iurans.kelompok)";
        $dasar = Iuran::where('iurans.tahun', $tahun)->leftJoin('data_anggotas', 'data_anggotas.id', '=', 'iurans.data_anggota_id');

        $iuran = (clone $dasar)->select('iurans.*')->selectRaw("$kelompokKini as kelompok")
            ->when($kelompok, fn ($q) => $q->whereRaw("$kelompokKini = ?", [$kelompok]))
            ->when($cari !== '', fn ($q) => $q->where('iurans.nama', 'like', '%' . addcslashes($cari, '%_\\') . '%'))
            ->orderBy('iurans.nama')
            ->paginate(25)->withQueryString();

        return view('pages.member', [
            'iuran' => $iuran,
            'tahun' => $tahun,
            'daftarTahun' => $daftarTahun,
            // Tahun terakhir yang punya data, untuk tautan saat tahun yang dipilih masih kosong.
            'tahunAdaData' => Iuran::where('tahun', '!=', $tahun)->max('tahun'),
            'kelompok' => $kelompok,
            'cari' => $cari,
            // Pilihan filter: kelompok dari menu Kelompok + kelompok lain yang masih ada di data tahun ini.
            'daftarKelompok' => \App\Models\Kelompok::pilihan()->pluck('nama')
                ->merge((clone $dasar)->selectRaw("$kelompokKini as k")->pluck('k'))
                ->filter(fn ($k) => filled($k) && $k !== '-')->unique()->sort()->values(),
            'jumlahAnggota' => DataAnggota::where('status_active', true)->count(),
        ]);
    }
}
