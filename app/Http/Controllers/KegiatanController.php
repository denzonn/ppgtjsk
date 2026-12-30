<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\GalleryKegiatan;
use App\Models\Kegiatan;
use App\Models\Periode;
use Illuminate\Http\Request;

class KegiatanController extends Controller
{
    public function index(Request $request)
    {
        // Sama seperti beranda: tampilkan periode yang sedang berjalan.
        $pid = Periode::berjalan()?->id;
        $bidang = Bidang::where('periode_id', $pid)->orderBy('id')->get();
        $pilih = $bidang->firstWhere('id', (int) $request->query('bidang'));

        $kegiatan = Kegiatan::with(['program', 'bidang'])->withCount('galeri')
            ->where('periode_id', $pid)
            ->when($pilih, fn ($q) => $q->where('bidang_id', $pilih->id))
            ->orderByDesc('checked')->latest()->get();

        return view('pages.kegiatan', [
            'kegiatan' => $kegiatan,
            'bidang' => $bidang,
            'pilih' => $pilih,
        ]);
    }

    public function detail($slug)
    {
        $kegiatan = Kegiatan::with(['program', 'bidang'])->where('slug', $slug)->latest('id')->firstOrFail(); // nama kembar (mis. kegiatan tahunan): yang terbaru

        return view('pages.kegiatan_detail', [
            'kegiatan' => $kegiatan,
            'gallery' => GalleryKegiatan::where('kegiatan_id', $kegiatan->id)->get(),
            'linkDrive' => array_filter((array) json_decode((string) $kegiatan->link_drive)),
        ]);
    }
}
