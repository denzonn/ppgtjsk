<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inventaris;
use App\Models\JenisInventaris;
use Illuminate\Http\Request;

class InventarisController extends BaseController
{
    public function index()
    {
        $inventaris = Inventaris::all();

        return $this->sendResponse($inventaris, 'Success get all invetaris');
    }

    public function create()
    {
        $jenisInventaris = JenisInventaris::all();

        return $this->sendResponse($jenisInventaris, 'Success get all jenis invetaris');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request, true);
        $data['kode'] ??= ''; // kolom NOT NULL


        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanFile($request, 'photo', 'photo', 'inventaris-' . $data['nama']);
        }

        $data = Inventaris::create($data);

        return $this->sendResponse($data, 'Success create invetaris');
    }

    public function edit($id)
    {
        $inventaris = Inventaris::findOrFail($id);

        $jenisInventaris = JenisInventaris::all()->except($inventaris->jenis_id);

        $keterangan = [
            'Baik' => 'Baik',
            'Rusak' => 'Rusak',
            'Hilang' => 'Hilang',
        ];

        $keteranganNoChoose = array_diff($keterangan, [$inventaris->keterangan]);

        $data = [
            'inventaris' => $inventaris,
            'jenisInventaris' => $jenisInventaris,
            'keterangan' => $keterangan,
            'keteranganNoChoose' => $keteranganNoChoose
        ];

        return $this->sendResponse($data, 'Success get invetaris');
    }

    public function update(Request $request, $id)
    {
        $data = $this->valid($request, false);
        if (array_key_exists('kode', $data)) {
            $data['kode'] ??= ''; // kolom NOT NULL
        }

        $inventaris = Inventaris::findOrFail($id); // sebelum file disimpan

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanFile($request, 'photo', 'photo', 'inventaris-' . $data['nama']);
        } else {
            unset($data['photo']);
        }

        $this->perbarui($inventaris, $data, 'photo');

        return $this->sendResponse($inventaris, 'Success update invetaris');
    }

    public function destroy($id)
    {
        $inventaris = Inventaris::findOrFail($id);
        $inventaris->delete();
        $this->hapusFile($inventaris, 'photo', $inventaris->getRawOriginal('photo'));

        return $this->sendResponse($inventaris, 'Success delete invetaris');
    }

    /** Aturan isian (sama dengan form admin); $baru = tambah, false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'nullable|string|max:50',
            'jenis_id' => 'required|integer|exists:jenis_inventaris,id',
            'jumlah' => 'required|integer|min:0|max:2147483647',
            'keterangan' => 'required|in:Baik,Rusak,Hilang',
            'photo' => ($baru ? 'required' : 'nullable') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
