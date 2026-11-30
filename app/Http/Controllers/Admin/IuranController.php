<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataAnggota;
use App\Models\Iuran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IuranController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->query('tahun', now()->year);
        // Bulan acuan status: bulan berjalan untuk tahun ini, Desember untuk tahun lalu, Januari untuk tahun depan.
        $acuan = $tahun === now()->year ? now()->month : ($tahun < now()->year ? 12 : 1);

        $iuran = Iuran::where('tahun', $tahun)->get();
        $perAnggota = $iuran->whereNotNull('data_anggota_id')->keyBy('data_anggota_id');

        // Semua anggota aktif + data iuran lama yang belum tertaut ke anggota.
        $baris = DataAnggota::where('status_active', 1)->orderBy('nama')->get(['id', 'nama', 'wilayah', 'jenis_kelamin'])
            ->map(fn ($a) => (object) ['anggota' => $a, 'iuran' => $perAnggota[$a->id] ?? null, 'nama' => $a->nama, 'kelompok' => $a->wilayah])
            ->concat($iuran->whereNull('data_anggota_id')->map(fn ($i) => (object) ['anggota' => null, 'iuran' => $i, 'nama' => $i->nama, 'kelompok' => $i->kelompok]))
            ->each(function ($b) use ($acuan) {
                $bulan = $b->iuran?->bulan ?? [];
                $b->bulan = $bulan;
                $b->status = ! $bulan ? 'belum' : (in_array($acuan, $bulan) ? 'lunas' : 'tunggak');
                $b->tunggakan = count(array_diff(range(1, $acuan), $bulan));
            })
            ->sortBy(fn ($b) => [['belum' => 2, 'tunggak' => 1, 'lunas' => 0][$b->status], $b->nama])->values();

        $daftarTahun = Iuran::whereNotNull('tahun')->distinct()->pluck('tahun')->push(now()->year)->unique()->sortDesc()->values();

        return view('pages.admin.iuran.index', compact('baris', 'tahun', 'acuan', 'daftarTahun', 'iuran'));
    }

    public function create(Request $request)
    {
        $iuran = new Iuran([
            'tahun' => (int) $request->query('tahun', now()->year),
            'data_anggota_id' => $request->query('anggota'),
            'bulan' => [],
        ]);
        // Anggota yang sudah punya data di tahun itu langsung diarahkan ke form ubah.
        if ($iuran->data_anggota_id && $ada = Iuran::where('data_anggota_id', $iuran->data_anggota_id)->where('tahun', $iuran->tahun)->first()) {
            return redirect()->route('iuran.edit', $ada->id);
        }

        return view('pages.admin.iuran.form', ['iuran' => $iuran, 'anggota' => $this->anggota()]);
    }

    public function store(Request $request)
    {
        $data = $this->data($request);
        // Satu anggota satu baris per tahun: kalau sudah ada, perbarui.
        $iuran = $data['data_anggota_id']
            ? Iuran::firstOrNew(['data_anggota_id' => $data['data_anggota_id'], 'tahun' => $data['tahun']])
            : new Iuran;
        $iuran->fill($data)->save();

        return redirect()->route('iuran.index', ['tahun' => $iuran->tahun])->with('success', "Iuran {$iuran->nama} disimpan: {$iuran->keterangan}.");
    }

    public function edit($id)
    {
        return view('pages.admin.iuran.form', ['iuran' => Iuran::findOrFail($id), 'anggota' => $this->anggota()]);
    }

    public function update(Request $request, $id)
    {
        $iuran = Iuran::findOrFail($id);
        $iuran->update($this->data($request, $iuran));

        return redirect()->route('iuran.index', ['tahun' => $iuran->tahun])->with('success', "Iuran {$iuran->nama} diperbarui: {$iuran->keterangan}.");
    }

    public function destroy($id)
    {
        $iuran = Iuran::findOrFail($id);
        $iuran->delete();

        return redirect()->route('iuran.index', ['tahun' => $iuran->tahun])->with('success', "Data iuran {$iuran->nama} dihapus.");
    }

    private function anggota()
    {
        return DataAnggota::where('status_active', 1)->orderBy('nama')->get(['id', 'nama', 'wilayah']);
    }

    private function data(Request $request, ?Iuran $iuran = null): array
    {
        $data = $request->validate([
            'data_anggota_id' => ['nullable', 'integer', 'exists:data_anggotas,id',
                Rule::unique('iurans')->where('tahun', $request->input('tahun'))->ignore($iuran?->id)],
            'nama' => 'required_without:data_anggota_id|nullable|string|max:255',
            'tahun' => 'required|integer|min:2000|max:2100',
            'bulan' => 'nullable|array',
            'bulan.*' => 'integer|between:1,12',
            'jumlah' => 'nullable|string|max:20',
            'catatan' => 'nullable|string|max:1000',
        ], ['data_anggota_id.unique' => 'Anggota ini sudah punya data iuran di tahun tersebut.']);

        if ($a = DataAnggota::find($data['data_anggota_id'] ?? null)) {
            [$data['nama'], $data['kelompok']] = [$a->nama, $a->wilayah ?? '-'];
        } else {
            $data['kelompok'] = $iuran->kelompok ?? '-';
        }
        $data['bulan'] ??= [];
        $data['jumlah'] = nominal($data['jumlah'] ?? 0) ?: count($data['bulan']) * Iuran::TARIF;

        return $data;
    }
}
