<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;

use App\Http\Controllers\Controller;
use App\Models\Inventaris;
use App\Models\JenisInventaris;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InventarisController extends Controller
{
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
            $images = $request->file('photo');

            $extension = $images->getClientOriginalExtension();

            $file_name = "inventaris-" . $data['nama'] . "." . $extension;

            $data['photo'] = $images->storeAs('inventaris', $file_name, 'public');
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
            if($inventaris->photo){
                Storage::disk('public')->delete(PublicUrl::toPath($inventaris->getRawOriginal('photo')));
            }
            $images = $request->file('photo');

            $extension = $images->getClientOriginalExtension();

            $file_name = "inventaris-" . $data['nama'] . "." . $extension;

            $data['photo'] = $images->storeAs('inventaris', $file_name, 'public');
        } else {
            unset($data['photo']);
        }


        $inventaris->update($data);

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

        Storage::disk('public')->delete(PublicUrl::toPath($inventaris->getRawOriginal('photo')));

        $inventaris->delete();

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
            'kode' => 'nullable|string|max:50',
            'jenis_id' => 'required|integer|exists:jenis_inventaris,id',
            'jumlah' => 'required|integer|min:0',
            'keterangan' => 'required|in:Baik,Rusak,Hilang',
            'photo' => ($baru ? 'required' : 'nullable') . '|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
