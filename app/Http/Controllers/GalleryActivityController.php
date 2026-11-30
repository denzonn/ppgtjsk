<?php

namespace App\Http\Controllers;

use App\Models\GalleryKegiatan;
use App\Models\Kegiatan;
use Illuminate\Http\Request;

class GalleryActivityController extends Controller
{
    public function index(Request $request)
    {
        // Album = kegiatan yang punya foto dokumentasi, terbaru dulu.
        $album = Kegiatan::has('galeri')->withCount('galeri')->latest()->get();
        $pilih = $album->firstWhere('id', (int) $request->query('kegiatan'));

        return view('pages.gallery', [
            'album' => $album,
            'pilih' => $pilih,
            'foto' => $pilih ? GalleryKegiatan::where('kegiatan_id', $pilih->id)->get() : collect(),
        ]);
    }
}
