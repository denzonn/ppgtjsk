<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;
use App\Http\Controllers\Controller;
use App\Models\UnitUsaha;
use Illuminate\Http\Request;

class UnitUsahaController extends Controller
{
    public function index()
    {
        $data = UnitUsaha::orderByDesc('tersedia')->orderBy('jenis')->orderBy('nama')->get();

        return view('pages.admin.unit-usaha.index', compact('data'));
    }

    public function create()
    {
        return view('pages.admin.unit-usaha.form', ['data' => null]);
    }

    public function store(Request $request)
    {
        UnitUsaha::create($this->valid($request));

        return redirect()->route('unit-usaha.index')->with('success', 'Layanan unit usaha berhasil ditambahkan.');
    }

    public function edit(UnitUsaha $unit_usaha)
    {
        return view('pages.admin.unit-usaha.form', ['data' => $unit_usaha]);
    }

    public function update(Request $request, UnitUsaha $unit_usaha)
    {
        $fotoLama = $unit_usaha->getRawOriginal('foto');
        $unit_usaha->update($this->valid($request));
        if ($request->hasFile('foto')) {
            PublicUrl::hapusFile($unit_usaha, 'foto', $fotoLama);
        }

        return redirect()->route('unit-usaha.index')->with('success', 'Layanan unit usaha berhasil diubah.');
    }

    public function destroy(UnitUsaha $unit_usaha)
    {
        $unit_usaha->delete();
        PublicUrl::hapusFile($unit_usaha, 'foto', $unit_usaha->getRawOriginal('foto'));

        return redirect()->route('unit-usaha.index')->with('success', 'Layanan unit usaha berhasil dihapus.');
    }

    /** Validasi + simpan foto baru. */
    private function valid(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'jenis' => 'required|in:' . implode(',', array_keys(UnitUsaha::JENIS)),
            'ringkasan' => 'required|string|max:200',
            'deskripsi' => 'nullable|string|max:3000',
            'harga' => 'nullable|string|max:100',
            'nama_kontak' => 'required|string|max:100',
            'no_wa' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{8,}$/'],
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'no_wa.regex' => 'Nomor WhatsApp hanya boleh berisi angka (minimal 9 digit), mis. 0812-3456-7890.',
        ], [
            'nama' => 'nama layanan', 'jenis' => 'jenis layanan', 'ringkasan' => 'ringkasan', 'deskripsi' => 'penjelasan',
            'harga' => 'harga', 'nama_kontak' => 'nama kontak', 'no_wa' => 'nomor WhatsApp', 'foto' => 'foto',
        ]);
        $data['tersedia'] = $request->boolean('tersedia');

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('unit-usaha', 'public');
        } else {
            unset($data['foto']);
        }

        return $data;
    }
}
