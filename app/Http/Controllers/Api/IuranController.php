<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Iuran;
use App\Models\DataAnggota;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IuranController extends BaseController
{
    public function index()
    {
        $iuran = Iuran::all();

        return $this->sendResponse($iuran, 'Success get all iuran');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request);

        $data['jumlah'] ??= count($data['bulan'] ?? []) * Iuran::TARIF;
        Iuran::create($data);

        return $this->sendResponse($data, 'Success create iuran');
    }

    public function edit($id)
    {
        $iuran = Iuran::findOrFail($id);

        $keteranganOption = ['Januari', 'Januari-Februari', 'Januari-Maret', 'Januari-April', 'Januari-Mei', 'Januari-Juni', 'Januari-Juli', 'Januari-Agustus', 'Januari-September', 'Januari-Oktober', 'Januari-November', 'Januari-Desember'];

        $keteranganOptions = array_diff($keteranganOption, [$iuran->keterangan]);

        $data = [
            'iuran' => $iuran,
            'keteranganOptions' => $keteranganOptions,
        ];
        
        return $this->sendResponse($data, 'Success get iuran');
    }

    public function update(Request $request, $id)
    {
        $item = Iuran::findOrFail($id);
        $data = $this->valid($request, $item);

        $item->update($data);

        return $this->sendResponse($data, 'Success update iuran');
    }

    public function destroy($id)
    {
        $iuran = Iuran::findOrFail($id);
        $iuran->delete();

        return $this->sendResponse($iuran, 'Success delete iuran');
    }

    /** Klien lama mengirim nama + keterangan ("Januari-Mei"); klien baru boleh data_anggota_id + tahun + bulan. */
    private function valid(Request $request, ?Iuran $iuran = null): array
    {
        $tahun = $request->input('tahun') ?? $iuran->tahun ?? now()->year;
        $data = $request->validate([
            'data_anggota_id' => ['nullable', 'integer', 'exists:data_anggotas,id',
                Rule::unique('iurans')->where('tahun', $tahun)->ignore($iuran?->id)],
            'nama' => [$iuran ? 'sometimes' : 'required_without:data_anggota_id', $iuran ? 'required' : 'nullable', 'string', 'max:255'],
            'kelompok' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:255',
            'tahun' => 'nullable|integer|min:2000|max:2100',
            'bulan' => 'nullable|array',
            'bulan.*' => 'integer|between:1,12',
            'jumlah' => ['nullable', 'regex:/^[\d\s.,Rp]+$/i', 'max:20'],
            'catatan' => 'nullable|string|max:255',
        ], ['data_anggota_id.unique' => 'Anggota ini sudah punya data iuran di tahun tersebut.']);

        $data['tahun'] = (int) $tahun;
        if ($a = DataAnggota::find($data['data_anggota_id'] ?? null)) {
            [$data['nama'], $data['kelompok']] = [$a->nama, $a->wilayah ?? '-'];
        } else {
            $data['kelompok'] ??= $iuran->kelompok ?? '-';
        }
        // bulan & keterangan harus seiring: model memakai bulan lama bila hanya keterangan yang berubah (dan sebaliknya).
        if (isset($data['bulan'])) {
            $data['keterangan'] = $data['bulan'] ? null : 'Belum bayar';
        } elseif (isset($data['keterangan'])) {
            $data['bulan'] = Iuran::bulanDariTeks($data['keterangan']);
        } else {
            unset($data['bulan'], $data['keterangan']);
        }

        return $data;
    }
}
