<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Periode;
use App\Models\ProgramKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KegiatanController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $tahun = Periode::tahunDipilih();
        $semua = Kegiatan::with('program.bidang')->withCount('galeri')->latest()->get();

        $tampil = $tahun ? $semua->where('tahun', $tahun) : $semua;

        return view('pages.admin.kegiatan.index', [
            'kegiatan' => $tampil,
            // Unggulan dari tahun lain: dipertahankan saat menyimpan pilihan di tab tahun ini.
            'unggulanLain' => $semua->where('checked', true)->diffKeys($tampil)->pluck('id')->values(),
            'unggulan' => $semua->where('checked', true)->count(),
            'perTahun' => $semua->countBy('tahun'),
            'tahun' => $tahun,
            'periode' => Periode::aktif(),
        ]);
    }

    public function create()
    {
        return view('pages.admin.kegiatan.create', [
            'program' => ProgramKerja::orderBy('tahun')->orderBy('name')->get(),
            'periode' => Periode::aktif(),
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


        $data['slug'] = \Str::slug($request->name);

        if ($request->hasFile('photo')) {
            $images = $request->file('photo');

            $extension = $images->getClientOriginalExtension();

            $file_name = "kegiatan-" . $data['name'] . "." . $extension;

            $data['photo'] = $images->storeAs('photo', $file_name, 'public');
        }
        $data['bidang_id'] = ProgramKerja::findOrFail($request->program_id)->bidang_id;
        $data['checked'] = false;

        $link = array_values(array_filter($data['link_drive'] ?? []));
        $linkDrive = $link ? json_encode($link) : null;

        // Hapus data link_drive dari array $data
        unset($data['link_drive']);

        $kegiatan = Kegiatan::create([
            'link_drive' => $linkDrive,
            ...$data
        ]);

        return redirect()->route('kegiatan.index', ['tahun' => $kegiatan->tahun]);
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
        $kegiatan = Kegiatan::findOrFail($id);
        $program = ProgramKerja::orderBy('tahun')->orderBy('name')->get();
        $linkDrive = json_decode($kegiatan->link_drive ?? '');

        return view('pages.admin.kegiatan.edit', [
            'kegiatan' => $kegiatan,
            'program' => $program,
            'linkDrive' => $linkDrive,
            'periode' => Periode::aktif(),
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

        $data['slug'] = \Str::slug($request->name);
        $kegiatan = Kegiatan::findOrFail($id);

        if ($request->hasFile('photo')) {
            if($kegiatan->photo){
                Storage::disk('public')->delete(PublicUrl::toPath($kegiatan->getRawOriginal('photo')));
            }

            $images = $request->file('photo');

            $extension = $images->getClientOriginalExtension();

            $file_name = "kegiatan-" . $data['name'] . "." . $extension;

            $data['photo'] = $images->storeAs('photo', $file_name, 'public');
        } else {
            unset($data['photo']);
        }

        $data['bidang_id'] = ProgramKerja::findOrFail($request->program_id)->bidang_id;

        $link = array_values(array_filter($data['link_drive'] ?? []));
        $linkDrive = $link ? json_encode($link) : null;

        // Hapus data link_drive dari array $data
        unset($data['link_drive']);

        $kegiatan->update(array_merge($data, ['link_drive' => $linkDrive]));

        return redirect()->route('kegiatan.index', ['tahun' => $kegiatan->tahun]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Kegiatan::findOrFail($id)->delete();

        return redirect()->route('kegiatan.index');
    }

    public function checkedActivity(Request $request)
    {
        $selectedIdsString = $request->input('selectedIdsToDelete');
        $selectedIdsArray = explode(',', $selectedIdsString);

        $uncheckedKegiatan = Kegiatan::whereNotIn('id', $selectedIdsArray)->get();
        foreach ($uncheckedKegiatan as $kegiatan) {
            $kegiatan->checked = false;
            $kegiatan->save();
        }

        $checkedKegiatan = Kegiatan::whereIn('id', $selectedIdsArray)->get();
        foreach ($checkedKegiatan as $kegiatan) {
            $kegiatan->checked = true;
            $kegiatan->save();
        }

        return redirect()->back()->with('success', 'Status kegiatan berhasil diperbarui.');
    }

    /** Aturan isian form kegiatan; $baru = tambah (foto wajib), false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'program_id' => 'required|integer|exists:program_kerjas,id',
            'description' => 'required|string',
            'link_drive' => 'nullable|array',
            'link_drive.*' => 'nullable|url|max:500',
            'photo' => ($baru ? 'required' : 'nullable') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
