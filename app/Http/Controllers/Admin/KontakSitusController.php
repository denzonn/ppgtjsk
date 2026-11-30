<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KontakSitus;
use App\Models\Periode;
use Illuminate\Http\Request;

class KontakSitusController extends Controller
{
    public function edit()
    {
        $periode = Periode::aktif();
        $milik = KontakSitus::first(); // global scope: hanya periode aktif
        $berlaku = $milik ?? KontakSitus::berlaku($periode);

        return view('pages.admin.kontak-situs.edit', [
            'periode' => $periode,
            'data' => $berlaku,
            // Belum diisi periode ini → isian ditampilkan sebagai terusan dari periode asalnya.
            'asal' => $milik ? null : ($berlaku->exists ? Periode::find($berlaku->periode_id) : false),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'alamat' => 'required|string|max:500',
            'petunjuk' => 'nullable|string|max:500',
            'maps_url' => 'nullable|url|max:500',
            'instagram' => 'nullable|url|max:255',
            'youtube' => 'nullable|url|max:255',
            'kontak' => 'array|max:6',
            'kontak.*.jabatan' => 'nullable|string|max:60',
            'kontak.*.nama' => 'nullable|string|max:100',
            'kontak.*.wa' => ['nullable', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ], [
            'alamat.required' => 'Alamat sekretariat wajib diisi.',
            '*.url' => 'Tautan harus diawali http:// atau https://.',
            'kontak.*.wa.regex' => 'Nomor WhatsApp hanya boleh berisi angka (8–20 digit).',
        ]);

        // Baris kontak tanpa nama diabaikan; nomor disimpan angka saja.
        $data['kontak'] = collect($data['kontak'] ?? [])
            ->filter(fn ($k) => filled($k['nama'] ?? null))
            ->map(fn ($k) => ['jabatan' => trim($k['jabatan'] ?? ''), 'nama' => trim($k['nama']), 'wa' => preg_replace('/\D/', '', $k['wa'] ?? '')])
            ->values()->all();

        // periode_id diisi otomatis oleh BerPeriode; satu baris per periode.
        $kontak = KontakSitus::firstOrNew();
        // MySQL menyusun ulang kunci JSON; bandingkan longgar (==) supaya kontak yang sama tidak tercatat "berubah" di log.
        if ($kontak->exists && $kontak->kontak == $data['kontak']) {
            unset($data['kontak']);
        }
        $kontak->fill($data)->save();

        return redirect()->route('kontak-situs.edit')->with('success', 'Alamat & kontak footer berhasil disimpan');
    }
}
