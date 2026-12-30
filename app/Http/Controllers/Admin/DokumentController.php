<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\SimpanBerkas;
use App\Http\Controllers\Controller;
use App\Models\Dokument;
use Illuminate\Http\Request;

class DokumentController extends Controller
{
    use SimpanBerkas;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $dokumen = Dokument::all();

        return view('pages.admin.dokument.index', [
            'dokumen' => $dokumen,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('pages.admin.dokument.create');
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
            $data['file'] = $this->simpanBerkas($request->file('file'), 'file', 'dokumen', $data['judul']);
        }

        Dokument::create($data);

        return redirect()->route('document.index');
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
        $document = Dokument::findOrFail($id);

        return view('pages.admin.dokument.edit', [
            'document' => $document,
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
        $document = Dokument::findOrFail($id);

        if ($request->hasFile('file')) {
            $data['file'] = $this->simpanBerkas($request->file('file'), 'file', 'dokumen', $data['judul']);
        } else {
            unset($data['file']);
        }


        $lama = $document->getRawOriginal('file');
        $document->update($data);
        $this->hapusBerkas($document, 'file', $lama);

        return redirect()->route('document.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $document = Dokument::findOrFail($id);

        $document->delete();
        $this->hapusBerkas($document, 'file', $document->getRawOriginal('file'));

        return redirect()->route('document.index');
    }
    /** Aturan isian form; $baru = tambah (file wajib), false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'judul' => 'required|string|max:255',
            'file' => ($baru ? 'required' : 'nullable') . '|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt|max:10240',
        ]);
    }
}
