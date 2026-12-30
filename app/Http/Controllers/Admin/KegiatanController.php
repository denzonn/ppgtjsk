<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Periode;
use App\Models\ProgramKerja;
use Illuminate\Http\Request;

class KegiatanController extends Controller
{
    /** Daftar kegiatan sudah menyatu di halaman Program Kerja; alamat lama dialihkan. */
    public function index(Request $request)
    {
        return redirect()->route('program-kerja.index', $request->only('tahun', 'program'));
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
        $program = $this->program($request);

        $data['slug'] = \Str::slug($request->name);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('photo', 'public');
        }
        $data['bidang_id'] = $program->bidang_id;
        $data['checked'] = false;

        $link = array_values(array_filter($data['link_drive'] ?? []));
        $linkDrive = $link ? json_encode($link) : null;

        // Hapus data link_drive dari array $data
        unset($data['link_drive']);

        $kegiatan = Kegiatan::create([
            'link_drive' => $linkDrive,
            ...$data
        ]);

        return $this->keProgram($kegiatan);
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
        $linkDrive = (array) json_decode($kegiatan->link_drive ?? '');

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
        $program = $this->program($request);

        $data['slug'] = \Str::slug($request->name);
        $kegiatan = Kegiatan::findOrFail($id);
        $fotoLama = $kegiatan->getRawOriginal('photo');

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('photo', 'public');
        } else {
            unset($data['photo']);
        }

        $data['bidang_id'] = $program->bidang_id;

        $link = array_values(array_filter($data['link_drive'] ?? []));
        $linkDrive = $link ? json_encode($link) : null;

        // Hapus data link_drive dari array $data
        unset($data['link_drive']);

        $kegiatan->update(array_merge($data, ['link_drive' => $linkDrive]));
        if ($request->hasFile('photo')) {
            PublicUrl::hapusFile($kegiatan, 'photo', $fotoLama);
        }

        return $this->keProgram($kegiatan);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $kegiatan = Kegiatan::findOrFail($id);
        $kegiatan->delete();

        return $this->keProgram($kegiatan);
    }

    public function checkedActivity(Request $request)
    {
        $selectedIdsString = (string) $request->input('selectedIdsToDelete');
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

    /** Kembali ke Program Kerja dengan daftar kegiatan programnya terbuka. */
    private function keProgram(Kegiatan $k)
    {
        return redirect()->route('program-kerja.index', ['tahun' => $k->tahun, 'program' => $k->program_id])->withFragment("program-{$k->program_id}");
    }

    /** Program kerja yang dipilih; harus milik periode aktif. */
    private function program(Request $request): ProgramKerja
    {
        return ProgramKerja::pastikanAda($request->program_id, 'program_id', 'Program kerja tidak ditemukan di periode ini.');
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
