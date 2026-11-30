<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;

use App\Http\Controllers\Controller;
use App\Models\GalleryKegiatan;
use App\Models\Kegiatan;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryKegiatanController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $tahun = Periode::tahunDipilih();
        $semua = GalleryKegiatan::with('kegiatan.program')->latest()->get();

        return view('pages.admin.gallery.index', [
            'gallery' => $tahun ? $semua->filter(fn ($g) => $g->kegiatan?->tahun == $tahun) : $semua,
            'perTahun' => $semua->countBy(fn ($g) => $g->kegiatan?->tahun),
            'tahun' => $tahun,
            'periode' => Periode::aktif(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('pages.admin.gallery.create', [
            'kegiatan' => Kegiatan::withCount('galeri')->orderByDesc('tahun')->orderBy('name')->get(),
            'periode' => Periode::aktif(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $data = $request->all();
        $kegiatan = Kegiatan::pastikanAda($data['kegiatan_id'] ?? null, 'kegiatan_id', 'Kegiatan tidak ditemukan di periode ini.');
        $name = $kegiatan->name;

        $this->validate($request, [
            'photo' => 'required',
            'photo.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:5012'
        ]);

        if ($request->hasFile('photo')) {
            $images = $request->file('photo');

            foreach ($images as $image) {
                $extension = $image->getClientOriginalExtension();
                $file_name = "kegiatan-" . $name . "-" . uniqid() . "." . $extension;

                $path = $image->storeAs('photo', $file_name, 'public');

                GalleryKegiatan::create([
                    'kegiatan_id' => $data['kegiatan_id'],
                    'photo' => $path
                ]);
            }
        }

        return redirect()->route('gallery-kegiatan.index', ['tahun' => $kegiatan->tahun]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        // Delete photo
        $gallery = GalleryKegiatan::findOrFail($id);
        Storage::disk('public')->delete(PublicUrl::toPath($gallery->getRawOriginal('photo')));
        $gallery->delete();

        return redirect()->route('gallery-kegiatan.index');
    }
}
