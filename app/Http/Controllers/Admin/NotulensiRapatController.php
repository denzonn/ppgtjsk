<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SimpanBerkas;
use App\Http\Controllers\Controller;
use App\Models\NotulensiRapat;
use Illuminate\Http\Request;

class NotulensiRapatController extends Controller
{
    use SimpanBerkas;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $notulensi = NotulensiRapat::all();

        return view('pages.admin.notulensi.index', [
            'notulensi' => $notulensi,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('pages.admin.notulensi.create');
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

        if ($request->hasFile('file')) {
            $data['file'] = $this->simpanBerkas($request->file('file'), 'file', 'notulensi', $data['judul']);
        }

        NotulensiRapat::create($data);

        return redirect()->route('notulensi-rapat.index');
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
        $notulen = NotulensiRapat::findOrFail($id);

        return view('pages.admin.notulensi.edit', [
            'notulen' => $notulen,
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
        $notulen = NotulensiRapat::findOrFail($id);

        if ($request->hasFile('file')) {
            $data['file'] = $this->simpanBerkas($request->file('file'), 'file', 'notulensi', $data['judul']);
        } else {
            unset($data['file']);
        }

        $lama = $notulen->getRawOriginal('file');
        $notulen->update($data);
        $this->hapusBerkas($notulen, 'file', $lama);

        return redirect()->route('notulensi-rapat.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $notulen = NotulensiRapat::findOrFail($id);
        $notulen->delete();
        $this->hapusBerkas($notulen, 'file', $notulen->getRawOriginal('file'));

        return redirect()->route('notulensi-rapat.index');
    }
    /** Aturan isian form; $baru = tambah (file wajib), false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'judul' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'isi' => 'required|string',
            'file' => ($baru ? 'required' : 'nullable') . '|file|mimes:pdf,doc,docx|max:10240',
        ]);
    }
}
