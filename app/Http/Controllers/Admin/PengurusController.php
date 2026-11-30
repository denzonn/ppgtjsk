<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;

use App\Http\Controllers\Controller;
use App\Models\AnggotaBidang;
use App\Models\Bidang;
use App\Models\JabatanBidang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengurusController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $pengurus = AnggotaBidang::all();

        return view('pages.admin.pengurus.index', [
            'pengurus' => $pengurus,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $jabatan = JabatanBidang::all();
        $bidang = Bidang::all();

        return view('pages.admin.pengurus.pengurus.create', [
            'jabatan' => $jabatan,
            'bidang' => $bidang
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

        $data = $this->valid($request, true);
        Bidang::pastikanMuat($data['bidangs_id'] ?? null);
        if ($data['jabatans_id'] ?? null) {
            JabatanBidang::pastikanAda($data['jabatans_id'], 'jabatans_id', 'Jabatan tidak ditemukan di periode ini.');
        }

        if ($request->hasFile('foto')) {
            $images = $request->file('foto');

            $extension = $images->getClientOriginalExtension();

            $file_name = "foto-pengurus" . $data['nama_anggota'] . "." . $extension;

            $data['foto'] = $images->storeAs('assets/foto-pengurus', $file_name, 'public');
        }

        AnggotaBidang::create($data);

        return redirect()->route('pengurus.index');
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
        $pengurus = AnggotaBidang::findOrFail($id);

        $jabatan = JabatanBidang::all();

        $bidang = Bidang::all();

        return view('pages.admin.pengurus.pengurus.edit', [
            'pengurus' => $pengurus,
            'jabatan' => $jabatan,
            'bidang' => $bidang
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

        $data = $this->valid($request, false);

        $pengurus = AnggotaBidang::findOrFail($id);
        Bidang::pastikanMuat($data['bidangs_id'] ?? null, $pengurus->id);
        if ($data['jabatans_id'] ?? null) {
            JabatanBidang::pastikanAda($data['jabatans_id'], 'jabatans_id', 'Jabatan tidak ditemukan di periode ini.');
        }

        if ($request->hasFile('foto')) {
            if($pengurus->foto){
                Storage::disk('public')->delete(PublicUrl::toPath($pengurus->getRawOriginal('foto')));
            }

            $images = $request->file('foto');

            $extension = $images->getClientOriginalExtension();

            $file_name = "foto-pengurus" . $data['nama_anggota'] . "." . $extension;

            $data['foto'] = $images->storeAs('assets/foto-pengurus', $file_name, 'public');
        } else {
            unset($data['foto']);
        }

        $pengurus->update($data);

        return redirect()->route('pengurus.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $pengurus = AnggotaBidang::findOrFail($id);
        Storage::disk('public')->delete(PublicUrl::toPath($pengurus->getRawOriginal('foto')));

        $pengurus->delete();

        return redirect()->route('pengurus.index');
    }
    /** Aturan isian form; $baru = tambah (file wajib), false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'nama_anggota' => 'required|string|max:255',
            'jabatans_id' => 'nullable|integer',
            'bidangs_id' => 'required|integer',
            'foto' => ($baru ? 'required' : 'nullable') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
