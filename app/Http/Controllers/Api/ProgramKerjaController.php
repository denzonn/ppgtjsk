<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\ProgramKerja;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgramKerjaController extends BaseController
{
    public function index()
    {
        $program = ProgramKerja::all();

        return $this->sendResponse($program, 'Successfully get all program kerja');
    }

    public function getBidang()
    {
        $bidang = Bidang::all();

        return $this->sendResponse($bidang, 'Successfully get bidang');
    }

    public function store(Request $request)
    {
        $program = ProgramKerja::create($this->valid($request) + ['description' => '']);

        return $this->sendResponse($program, 'Successfully create program kerja');
    }

    public function edit($id)
    {
        $program = ProgramKerja::findOrFail($id);

        return $this->sendResponse($program, 'Successfully get program kerja');
    }

    public function getBidangExcept($id)
    {
        $program = ProgramKerja::findOrFail($id);
        $bidang = Bidang::all()->except($program->bidang_id);

        return $this->sendResponse($bidang, 'Successfully get bidang');
    }

    public function update(Request $request, $id)
    {
        $program = ProgramKerja::findOrFail($id);

        $program->update($this->valid($request));

        return $this->sendResponse($program, 'Successfully update program kerja');
    }

    public function destroy($id)
    {
        $program = ProgramKerja::findOrFail($id);
        
        $program->delete();

        return $this->sendResponse($program, 'Successfully delete program kerja');
    }

    /** Aturan isian (sama dengan form admin); tahun boleh tidak dikirim (klien lama) → tahun berjalan / tidak berubah. */
    private function valid(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'bidang_id' => 'required|integer',
            'description' => 'nullable|string|max:2000',
            'tahun' => ['sometimes', 'required', 'integer', Rule::in(Periode::aktif()?->daftarTahun() ?? [now()->year])],
        ], ['tahun.in' => 'Tahun harus di dalam masa periode.']);
        Bidang::pastikanAda($data['bidang_id'], 'bidang_id', 'Bidang tidak ditemukan di periode ini.');
        if (array_key_exists('description', $data)) {
            $data['description'] ??= ''; // kolom NOT NULL
        }

        return $data;
    }
}
