<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PiutangKeuangan;
use Illuminate\Http\Request;

class PiutangController extends BaseController
{
    public function index()
    {
        $piutang = PiutangKeuangan::all();

        return $this->sendResponse($piutang, 'Successfully get all piutang');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request, true);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanFile($request, 'photo', 'assets/keuangan/piutang', 'piutang-' . $data['keterangan']);
        } else {
            $data['photo'] = asset('images/nodata.jpg');
        }

        $data['status'] = 'Belum Lunas';

        $data = PiutangKeuangan::create($data);

        return $this->sendResponse($data, 'Successfully create piutang');
    }

    public function edit($id)
    {
        $piutang = PiutangKeuangan::findOrFail($id);

        return $this->sendResponse($piutang, 'Successfully get piutang');
    }

    public function update(Request $request, $id)
    {
        $data = $this->valid($request, false);

        $item = PiutangKeuangan::findOrFail($id); // sebelum file disimpan

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanFile($request, 'photo', 'assets/keuangan/piutang', 'piutang-' . $data['keterangan']);
        } else {
            unset($data['photo']);
        }
        if (! ($data['status'] ?? null)) {
            unset($data['status']); // kosong = status lama dipertahankan
        }

        $this->perbarui($item, $data, 'photo');

        return $this->sendResponse($item, 'Successfully update piutang');
    }

    public function destroy($id)
    {
        $piutang = PiutangKeuangan::findOrFail($id);

        $piutang->delete();

        return $this->sendResponse($piutang, 'Successfully delete piutang');
    }

    /** Aturan isian (sama dengan form admin); $baru = tambah, false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'keterangan' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'status' => 'nullable|in:Lunas,Belum Lunas',
            'catatan' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
