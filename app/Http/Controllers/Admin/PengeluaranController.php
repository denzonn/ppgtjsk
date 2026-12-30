<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SimpanBerkas;
use App\Http\Controllers\Controller;
use App\Models\PengeluaranKeuangan;
use Illuminate\Http\Request;

class PengeluaranController extends Controller
{
    use SimpanBerkas;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $pengeluaran = PengeluaranKeuangan::all();

        return view('pages.admin.keuangan.pengeluaran.index', [
            'pengeluaran' => $pengeluaran
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('pages.admin.keuangan.pengeluaran.create');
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
            $data['photo'] = $this->simpanBerkas($request->file('photo'), 'assets/keuangan/pengeluaran', 'slip-keluar', $data['keterangan']);
        } else {
            $data['photo'] = asset('images/nodata.jpg');
        }

        PengeluaranKeuangan::create($data);

        return redirect()->route('pengeluaran.index');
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
        $pengeluaran = PengeluaranKeuangan::findOrFail($id);

        return view('pages.admin.keuangan.pengeluaran.edit', [
            'pengeluaran' => $pengeluaran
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
        $item = PengeluaranKeuangan::findOrFail($id);


        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanBerkas($request->file('photo'), 'assets/keuangan/pengeluaran', 'slip-keluar', $data['keterangan']);
        } else {
            unset($data['photo']);
        }
        $lama = $item->getRawOriginal('photo');
        $item->update($data);
        $this->hapusBerkas($item, 'photo', $lama);

        return redirect()->route('pengeluaran.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $pengeluaran =  PengeluaranKeuangan::findOrFail($id);

        $pengeluaran->delete();

        return redirect()->route('pengeluaran.index');
    }
    /** Aturan isian form; $baru = tambah (file wajib), false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'keterangan' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'tanggal' => 'required|date|before_or_equal:today',
            'catatan' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
