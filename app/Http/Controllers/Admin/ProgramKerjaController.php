<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Kegiatan;
use App\Models\Periode;
use App\Models\ProgramKerja;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgramKerjaController extends Controller
{
    public function index()
    {
        $tahun = Periode::tahunDipilih();
        $semua = ProgramKerja::with(['bidang', 'kegiatan' => fn ($q) => $q->withCount('galeri')->latest()])
            ->withCount('kegiatan')->orderBy('tahun')->orderBy('name')->get();
        $tampil = $tahun ? $semua->where('tahun', $tahun) : $semua;

        return view('pages.admin.program-kerja.index', [
            'program' => $tampil,
            // Unggulan yang tidak tampil di tab ini: dipertahankan saat menyimpan pilihan.
            'unggulanLain' => Kegiatan::where('checked', true)->whereNotIn('id', $tampil->flatMap->kegiatan->pluck('id'))->pluck('id'),
            'perTahun' => $semua->countBy('tahun'),
            'tahun' => $tahun,
            'periode' => Periode::aktif(),
        ]);
    }

    public function create()
    {
        return view('pages.admin.program-kerja.create', ['bidang' => Bidang::all(), 'periode' => Periode::aktif()]);
    }

    public function store(Request $request)
    {
        Bidang::pastikanAda($request->bidang_id, 'bidang_id', 'Bidang tidak ditemukan di periode ini.');
        $data = $this->valid($request);
        $program = ProgramKerja::create($data);

        return redirect()->route('program-kerja.index', ['tahun' => $program->tahun]);
    }

    public function show($id)
    {
        //
    }

    public function edit($id)
    {
        return view('pages.admin.program-kerja.edit', [
            'program' => ProgramKerja::findOrFail($id),
            'bidang' => Bidang::all(),
            'periode' => Periode::aktif(),
        ]);
    }

    public function update(Request $request, $id)
    {
        Bidang::pastikanAda($request->bidang_id, 'bidang_id', 'Bidang tidak ditemukan di periode ini.');
        $program = ProgramKerja::findOrFail($id);
        $program->update($this->valid($request));

        return redirect()->route('program-kerja.index', ['tahun' => $program->tahun]);
    }

    public function destroy($id)
    {
        $program = ProgramKerja::findOrFail($id);
        $program->delete();

        return redirect()->route('program-kerja.index', ['tahun' => $program->tahun]);
    }

    /** Tahun wajib di dalam rentang periode aktif. */
    private function valid(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'bidang_id' => 'required',
            'description' => 'nullable|string|max:2000',
            'tahun' => ['required', 'integer', Rule::in(Periode::aktif()?->daftarTahun() ?? [now()->year])],
        ], ['tahun.in' => 'Tahun harus di dalam masa periode.']);
    }
}
