<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataAnggota;
use App\Models\Kelompok;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KelompokController extends Controller
{
    public function index()
    {
        $periode = Periode::aktif();
        $kelompok = Kelompok::with('pengurus')->orderBy('nama')->get();
        $nama = $kelompok->pluck('nama');

        // [wilayah => [total, laki, perempuan]] untuk anggota aktif
        $jumlah = DataAnggota::where('status_active', 1)->get(['wilayah', 'jenis_kelamin'])->groupBy(fn ($a) => (string) $a->wilayah)
            ->map(fn ($g) => [$g->count(), $g->where('jenis_kelamin', 'Laki-laki')->count(), $g->where('jenis_kelamin', 'Perempuan')->count()]);
        // Anggota yang kelompoknya tidak ada di periode ini (kelompok lama / belum diisi)
        $luar = $jumlah->reject(fn ($j, $w) => $nama->contains($w))->sortKeys();

        $sebelumnya = $periode?->sebelumnya();
        $kelompokLama = $sebelumnya ? Kelompok::withoutGlobalScope('periode')->where('periode_id', $sebelumnya->id)->orderBy('nama')->get() : collect();

        return view('pages.admin.kelompok.index', compact('periode', 'kelompok', 'jumlah', 'luar', 'sebelumnya', 'kelompokLama'));
    }


    private function aturan(?Kelompok $k = null): array
    {
        return [
            'nama' => ['required', 'string', 'max:100',
                Rule::unique('kelompoks')->where('periode_id', Periode::aktif()?->id)->ignore($k?->id)],
            'keterangan' => 'nullable|string|max:255',
        ];
    }

    public function store(Request $request)
    {
        Kelompok::create($request->validate($this->aturan(), ['nama.unique' => 'Nama kelompok sudah ada di periode ini.']));

        return back()->with('success', 'Kelompok berhasil ditambahkan.');
    }

    public function update(Request $request, Kelompok $kelompok)
    {
        $data = $request->validate($this->aturan($kelompok), ['nama.unique' => 'Nama kelompok sudah ada di periode ini.']);
        $lama = $kelompok->nama;

        DB::transaction(function () use ($kelompok, $data, $lama) {
            $kelompok->update($data);
            // Ganti nama → anggotanya ikut pindah ke nama baru.
            if ($lama !== $kelompok->nama) {
                DataAnggota::where('wilayah', $lama)->update(['wilayah' => $kelompok->nama]);
            }
        });

        return back()->with('success', 'Kelompok berhasil diperbarui.');
    }

    public function destroy(Kelompok $kelompok)
    {
        $kelompok->delete();

        return back()->with('success', "Kelompok dihapus. Anggotanya bisa dipindahkan ke kelompok lain di bagian bawah.");
    }

    /** Lanjutkan kelompok periode sebelumnya (nama sama → anggota langsung terhubung). */
    public function salin()
    {
        $sebelumnya = Periode::aktif()?->sebelumnya();
        if (! $sebelumnya) {
            return back()->with('error', 'Tidak ada periode sebelumnya untuk dilanjutkan.');
        }
        if (Kelompok::exists()) {
            return back()->with('error', 'Periode ini sudah punya kelompok.');
        }

        DB::transaction(fn () => Kelompok::withoutGlobalScope('periode')->where('periode_id', $sebelumnya->id)->get()
            ->each(fn ($k) => Kelompok::create(['nama' => $k->nama, 'keterangan' => $k->keterangan])));

        return back()->with('success', 'Kelompok periode '.$sebelumnya->label().' dilanjutkan.');
    }

    /** Pindahkan semua anggota dari kelompok lama (atau tanpa kelompok) ke kelompok periode ini. */
    public function pindah(Request $request)
    {
        $data = $request->validate(['dari' => 'nullable|string', 'ke' => 'required|integer']);
        $ke = Kelompok::findOrFail($data['ke']); // global scope: hanya kelompok periode aktif

        // Dicocokkan di PHP: MySQL menyamakan "kelompok 1" / "Kelompok 1 " dengan "Kelompok 1", jadi anggota yang
        // sudah ada di kelompok periode ini bisa ikut terpindah.
        $nama = Kelompok::pluck('nama');
        $dari = trim($data['dari'] ?? '');
        $ids = DataAnggota::get(['id', 'wilayah'])
            ->filter(fn ($a) => trim((string) $a->wilayah) === $dari && ! $nama->containsStrict($a->wilayah))->modelKeys();
        $n = DataAnggota::whereIn('id', $ids)->update(['wilayah' => $ke->nama]);

        return back()->with('success', "$n anggota dipindahkan ke {$ke->nama}.");
    }
}
