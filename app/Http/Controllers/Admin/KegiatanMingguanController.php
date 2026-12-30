<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use Illuminate\Http\Request;

class KegiatanMingguanController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $kegiatan = KegiatanMingguan::all();

        return view('pages.admin.kegiatan_mingguan.index', [
            'kegiatan' => $kegiatan,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $kegiatan = Kegiatan::all();

        return view('pages.admin.kegiatan_mingguan.create', [
            'kegiatan' => $kegiatan,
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
        $data = $this->valid($request);

        KegiatanMingguan::create($data);

        return redirect()->route('kegiatan-mingguan.index');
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
        $kegiatanMingguan = KegiatanMingguan::findOrFail($id);

        // Kegiatan yang sedang dipakai bisa milik periode lama; tetap disertakan supaya tidak berganti diam-diam saat disimpan.
        $kegiatan = Kegiatan::all()->push($kegiatanMingguan->kegiatan)->unique('id');

        return view('pages.admin.kegiatan_mingguan.edit', [
            'kegiatanMingguan' => $kegiatanMingguan,
            'kegiatan' => $kegiatan,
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
        $kegiatanMingguan = KegiatanMingguan::findOrFail($id);
        $kegiatanMingguan->update($this->valid($request, $kegiatanMingguan));

        return redirect()->route('kegiatan-mingguan.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        KegiatanMingguan::findOrFail($id)->delete();

        return redirect()->route('kegiatan-mingguan.index');
    }
    /** Aturan isian form. Kegiatan harus milik periode aktif, kecuali kegiatan lama agenda ini tidak diganti. */
    private function valid(Request $request, ?KegiatanMingguan $lama = null): array
    {
        $data = $request->validate([
            'kegiatan_id' => 'required|integer|exists:kegiatans,id',
            'tanggal' => 'required|date',
            'waktu' => 'required|date_format:H:i',
            'tempat' => 'required|string|max:255',
            'maps' => 'nullable|url|max:500',
        ]);
        if ((int) $data['kegiatan_id'] !== (int) $lama?->kegiatan_id) {
            Kegiatan::pastikanAda($data['kegiatan_id'], 'kegiatan_id', 'Kegiatan tidak ditemukan di periode ini.');
        }

        return $data;
    }
}
