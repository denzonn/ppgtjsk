<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use Illuminate\Http\Request;

class JadwalKegiatanController extends BaseController
{
    public function index()
    {
        $kegiatan = KegiatanMingguan::all();

        return $this->sendResponse($kegiatan, 'Successfully get all kegiatan mingguan');
    }

    public function create()
    {
        $kegiatan = Kegiatan::all();

        return $this->sendResponse($kegiatan, 'Successfully get all kegiatan');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request, true);
        Kegiatan::pastikanAda($data['kegiatan_id'], 'kegiatan_id', 'Kegiatan tidak ditemukan di periode ini.');

        KegiatanMingguan::create($data);

        return $this->sendResponse($data, 'Successfully create kegiatan mingguan');
    }

    public function edit($id)
    {
        $kegiatanMingguan = KegiatanMingguan::findOrFail($id);

        $kegiatan = Kegiatan::all()->except($kegiatanMingguan->kegiatan_id);

        return $this->sendResponse($kegiatan, 'Successfully get kegiatan mingguan');
    }

    public function update(Request $request, $id)
    {
        $data = $this->valid($request, false);

        $jadwal = KegiatanMingguan::findOrFail($id);
        if ((int) $data['kegiatan_id'] !== (int) $jadwal->kegiatan_id) {
            Kegiatan::pastikanAda($data['kegiatan_id'], 'kegiatan_id', 'Kegiatan tidak ditemukan di periode ini.');
        }
        $jadwal->update($data);

        return $this->sendResponse($data, 'Successfully update kegiatan mingguan');
    }

    public function destroy($id)
    {
        $kegiatan = KegiatanMingguan::findOrFail($id);
        $kegiatan->delete();

        return $this->sendResponse($kegiatan, 'Successfully delete kegiatan mingguan');
    }

    /** Aturan isian (sama dengan form admin); $baru = tambah, false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'kegiatan_id' => 'required|integer|exists:kegiatans,id',
            'tanggal' => 'required|date',
            'waktu' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'tempat' => 'required|string|max:255',
            'maps' => 'nullable|url|max:500',
        ]);
    }
}
