<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RenunganHarian;
use Illuminate\Http\Request;

class RenunganHarianController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $renungan = RenunganHarian::all();
        return view('pages.admin.renungan.index', [
            'renungan' => $renungan,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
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
        $renungan = RenunganHarian::findOrFail($id);


        return view('pages.admin.renungan.edit', [
            'renungan' => $renungan,
        ]);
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
        $this->simpan($request, $renungan = RenunganHarian::findOrFail($id));

        // Mode otomatis: langsung ambil video + teks terbaru supaya hasilnya terlihat saat itu juga.
        if ($renungan->youtube_otomatis) {
            $status = $renungan->fresh()->sinkronYoutube();
            $gagal = str_starts_with($status, 'Gagal') || str_starts_with($status, 'Tidak ada');

            return ($gagal ? redirect()->route('renungan-harian.edit', $id) : redirect()->route('renungan-harian.index'))
                ->with($gagal ? 'error' : 'success', $status);
        }

        return redirect()->route('renungan-harian.index');
    }

    /** Tombol "Simpan & Cek Sekarang": simpan form, lalu langsung ambil video terbaru dari channel. */
    public function cekYoutube(Request $request, $id)
    {
        $this->simpan($request, $renungan = RenunganHarian::findOrFail($id));
        // Menekan Enter di form ikut memicu tombol ini walau mode manual; jangan timpa isian manual dengan video.
        if (! $renungan->youtube_otomatis) {
            return redirect()->route('renungan-harian.index');
        }
        $status = $renungan->fresh()->sinkronYoutube();

        return redirect()->route('renungan-harian.edit', $id)
            ->with(str_starts_with($status, 'Gagal') ? 'error' : 'success', $status);
    }

    private function simpan(Request $request, RenunganHarian $renungan): void
    {
        $data = $request->validate([
            'judul' => 'nullable|string|max:255',
            'ayat' => 'nullable|string|max:255',
            'isi' => 'nullable|string',
            'url_youtube' => 'nullable|url:http,https|max:255',
            'youtube_channel' => [$request->boolean('youtube_otomatis') ? 'required' : 'nullable', 'string', 'max:255'],
            'youtube_kata_kunci' => 'nullable|string|max:255',
        ], ['youtube_channel.required' => 'Isi link channel YouTube untuk mengaktifkan video otomatis.']);
        $data['youtube_otomatis'] = $request->boolean('youtube_otomatis');
        // Mode otomatis: judul/ayat/isi/video diisi dari YouTube, isian manual di form diabaikan.
        if ($data['youtube_otomatis']) {
            $data = array_diff_key($data, array_flip(['judul', 'ayat', 'isi', 'url_youtube']));
        }

        $renungan->update($data);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
