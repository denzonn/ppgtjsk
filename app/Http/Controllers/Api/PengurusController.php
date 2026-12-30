<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnggotaBidang;
use App\Models\Bidang;
use App\Models\DataAnggota;
use App\Models\JabatanBidang;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PengurusController extends BaseController
{
    public function index()
    {
        $pengurus = AnggotaBidang::aktif()->get(); // yang sudah di-PAW / reshuffle tidak ikut

        return $this->sendResponse($pengurus, 'Successfully get all pengurus');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request, true);
        Bidang::pastikanMuat($data['bidangs_id']);
        JabatanBidang::pastikanAda($data['jabatans_id'], 'jabatans_id', 'Jabatan tidak ditemukan di periode ini.');

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFile($request, 'foto', 'assets/foto-pengurus', 'foto-pengurus-' . $data['nama_anggota']);
        }

        $data = AnggotaBidang::create($data);

        return $this->sendResponse($data, 'Successfully create pengurus');
    }

    public function edit($id)
    {
        $pengurus = AnggotaBidang::findOrFail($id);

        return $this->sendResponse($pengurus, 'Successfully get pengurus');
    }

    public function getJabatan($id) {
        $pengurus = AnggotaBidang::findOrFail($id);

        $jabatan = JabatanBidang::all()->except($pengurus->jabatans_id);

        return $this->sendResponse($jabatan, 'Successfully get jabatan except choose data');
    }

    public function getBidang($id) {
        $pengurus = AnggotaBidang::findOrFail($id);

        $bidang = Bidang::all()->except($pengurus->bidangs_id);

        return $this->sendResponse($bidang, 'Successfully get bidang except choose data');
    }

    public function update(Request $request, $id)
    {
        $data = $this->valid($request, false);

        $pengurus = AnggotaBidang::aktif()->findOrFail($id);
        if ($pengurus->diKelompok()) {
            unset($data['bidangs_id'], $data['jabatans_id']); // pengurus kelompok tidak punya bidang/jabatan
        }
        $data += ['nama_anggota' => $pengurus->nama_anggota];
        if ($data['nama_anggota'] !== $pengurus->nama_anggota && ! isset($data['data_anggota_id'])) {
            $data['data_anggota_id'] = null; // orangnya diganti: tautan ke anggota lama tidak berlaku lagi
        }
        $pengurus->fill(\Arr::except($data, 'foto'));
        if ($pengurus->isDirty() && ! $pengurus->bolehDiubah()) {
            // Sama dengan panel admin: lewat masa koreksi hanya foto yang boleh diganti.
            throw ValidationException::withMessages(['nama_anggota' => $this->pesanTerkunci($pengurus)]);
        }
        if ($pengurus->isDirty('bidangs_id')) {
            Bidang::pastikanMuat($pengurus->bidangs_id, $pengurus->id);
        }
        if ($pengurus->isDirty('jabatans_id')) {
            JabatanBidang::pastikanAda($pengurus->jabatans_id, 'jabatans_id', 'Jabatan tidak ditemukan di periode ini.');
        }

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFile($request, 'foto', 'assets/foto-pengurus', 'foto-pengurus-' . $data['nama_anggota']);
        } else {
            unset($data['foto']);
        }

        $this->perbarui($pengurus, $data, 'foto');

        return $this->sendResponse($pengurus, 'Successfully update pengurus');
    }

    public function destroy($id)
    {
        $pengurus = AnggotaBidang::aktif()->findOrFail($id);
        if (! $pengurus->bolehDiubah()) {
            return $this->sendError($this->pesanTerkunci($pengurus), [], 422);
        }

        $pengurus->delete();
        $this->hapusFile($pengurus, 'foto', $pengurus->getRawOriginal('foto'));

        return $this->sendResponse($pengurus, 'Successfully delete pengurus');
    }

    private function pesanTerkunci(AnggotaBidang $p): string
    {
        return $p->getOriginal('nama_anggota') . ' sudah lebih dari ' . AnggotaBidang::BATAS_UBAH_HARI
            . ' hari menjabat. Gunakan Pergantian (PAW / reshuffle / akhiri) di panel admin supaya riwayatnya tetap tersimpan.';
    }

    /** Hanya kolom ini yang diterima; masa tugas (mulai, selesai, jenis, …) diatur lewat Pergantian di panel admin. */
    private function valid(Request $request, bool $baru): array
    {
        $data = $request->validate([
            'data_anggota_id' => 'nullable|integer|exists:data_anggotas,id',
            'nama_anggota' => ($baru ? 'required_without:data_anggota_id|nullable' : 'nullable') . '|string|max:255',
            'bidangs_id' => $baru ? 'required|integer' : 'nullable|integer',
            'jabatans_id' => $baru ? 'required|integer' : 'nullable|integer',
            'foto' => ($baru ? 'required' : 'nullable') . '|image|mimes:png,jpg,svg,jpeg|max:5120',
        ]);
        $data = array_filter($data, fn ($v) => $v !== null); // kosong saat ubah = tidak diganti
        if ($a = DataAnggota::find($data['data_anggota_id'] ?? null)) {
            $data['nama_anggota'] = $a->nama;
        }

        return $data;
    }
}
