<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dokument;
use Illuminate\Http\Request;

class DokumentController extends BaseController
{
    public function index()
    {
        $dokumen = Dokument::all();

        return $this->sendResponse($dokumen, 'Successfully get all dokument');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request, true);


        if ($request->hasFile('file')) {
            $data['file'] = $this->simpanFile($request, 'file', 'file', 'dokumen-' . $data['judul']);
        }

        $data = Dokument::create($data);

        return $this->sendResponse($data, 'Successfully create dokument');
    }

    public function edit($id)
    {
        $dokumen = Dokument::findOrFail($id);

        return $this->sendResponse($dokumen, 'Successfully get  dokument');
    }

    public function update(Request $request, $id)
    {
        $data = $this->valid($request, false);

        $document = Dokument::findOrFail($id); // sebelum file disimpan

        if ($request->hasFile('file')) {
            $data['file'] = $this->simpanFile($request, 'file', 'file', 'dokumen-' . $data['judul']);
        } else {
            unset($data['file']);
        }

        $this->perbarui($document, $data, 'file');

        return $this->sendResponse($document, 'Successfully update dokument');
    }

    public function destroy($id)
    {
        $dokumen = Dokument::findOrFail($id);
        $dokumen->delete();
        $this->hapusFile($dokumen, 'file', $dokumen->getRawOriginal('file'));

        return $this->sendResponse($dokumen, 'Successfully delete dokument');
    }

    /** Aturan isian (sama dengan form admin); $baru = tambah, false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'judul' => 'required|string|max:255',
            'file' => ($baru ? 'required' : 'nullable') . '|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt|max:10240',
        ]);
    }
}
