<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SimpanBerkas;
use App\Http\Controllers\Controller;
use App\Models\Inventaris;
use App\Models\JenisInventaris;
use Illuminate\Http\Request;

class InventarisController extends Controller
{
    use SimpanBerkas;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $invertaris = Inventaris::all();

        return view('pages.admin.inventaris.index', [
            'inventaris' => $invertaris,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $jenisInventaris = JenisInventaris::all();

        return view('pages.admin.inventaris.create', [
            'jenisInventaris' => $jenisInventaris,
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


        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanBerkas($request->file('photo'), 'inventaris', 'inventaris', $data['nama']);
        }

        Inventaris::create($data);

        return redirect()->route('inventaris.index');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $inventaris = Inventaris::findOrFail($id);

        $jenisInventaris = JenisInventaris::all();

        $keterangan = [
            'Baik' => 'Baik',
            'Rusak' => 'Rusak',
            'Hilang' => 'Hilang',
        ];

        $keteranganNoChoose = array_diff($keterangan, [$inventaris->keterangan]);

        return view('pages.admin.inventaris.edit', [
            'inventaris' => $inventaris,
            'jenisInventaris' => $jenisInventaris,
            'keterangan' => $keterangan,
            'keteranganNoChoose' => $keteranganNoChoose,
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
        $inventaris = Inventaris::findOrFail($id);

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanBerkas($request->file('photo'), 'inventaris', 'inventaris', $data['nama']);
        } else {
            unset($data['photo']);
        }


        $lama = $inventaris->getRawOriginal('photo');
        $inventaris->update($data);
        $this->hapusBerkas($inventaris, 'photo', $lama);

        return redirect()->route('inventaris.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $inventaris = Inventaris::findOrFail($id);

        $inventaris->delete();
        $this->hapusBerkas($inventaris, 'photo', $inventaris->getRawOriginal('photo'));

        return redirect()->route('inventaris.index');
    }

    public function print()
    {
        $inventaris = Inventaris::all();

        return view('pages.admin.inventaris.print', [
            'inventaris' => $inventaris,
        ]);
    }
    /** Aturan isian form; $baru = tambah (file wajib), false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:50',
            'jenis_id' => 'required|integer|exists:jenis_inventaris,id',
            'jumlah' => 'required|integer|min:0|max:2147483647',
            'keterangan' => 'required|in:Baik,Rusak,Hilang',
            'photo' => ($baru ? 'required' : 'nullable') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
