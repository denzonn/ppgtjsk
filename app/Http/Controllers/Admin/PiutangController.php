<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SimpanBerkas;
use App\Http\Controllers\Controller;
use App\Models\PiutangKeuangan;
use Illuminate\Http\Request;

class PiutangController extends Controller
{
    use SimpanBerkas;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $piutang = PiutangKeuangan::all();

        return view('pages.admin.keuangan.piutang.index', [
            'piutang' => $piutang
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('pages.admin.keuangan.piutang.create');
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
            $data['photo'] = $this->simpanBerkas($request->file('photo'), 'assets/keuangan/piutang', 'piutang', $data['keterangan']);
        } else {
            $data['photo'] = asset('images/nodata.jpg');
        }

        $data['status'] = 'Belum Lunas';

        PiutangKeuangan::create($data);

        return redirect()->route('piutang.index');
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
        $piutang = PiutangKeuangan::findOrFail($id);

        return view('pages.admin.keuangan.piutang.edit', [
            'piutang' => $piutang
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

        if ($request->hasFile('photo')) {
            $data['photo'] = $this->simpanBerkas($request->file('photo'), 'assets/keuangan/piutang', 'piutang', $data['keterangan']);
        } else {
            unset($data['photo']);
        }

        $item = PiutangKeuangan::findOrFail($id);

        $lama = $item->getRawOriginal('photo');
        $item->update($data);
        $this->hapusBerkas($item, 'photo', $lama);

        return redirect()->route('piutang.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $piutang = PiutangKeuangan::findOrFail($id);
        $piutang->delete();

        return redirect()->route('piutang.index')->with('success', 'Piutang "'.$piutang->keterangan.'" dihapus.');
    }
    /** Aturan isian form; $baru = tambah (file wajib), false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'keterangan' => 'required|string|max:255',
            'jumlah' => 'required|integer|min:1|max:2147483647',
            'status' => 'sometimes|required|in:Lunas,Belum Lunas',
            'catatan' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
    }
}
