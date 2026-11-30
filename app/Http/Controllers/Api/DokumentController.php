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
            $images = $request->file('file');

            $extension = $images->getClientOriginalExtension();

            $file_name = "dokumen-" . $data['judul'] . "." . $extension;

            $data['file'] = $images->storeAs('file', $file_name, 'public');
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

        if ($request->hasFile('file')) {
            $images = $request->file('file');

            $extension = $images->getClientOriginalExtension();

            $file_name = "dokumen-" . $data['judul'] . "." . $extension;

            $data['file'] = $images->storeAs('file', $file_name, 'public');
        } else {
            unset($data['file']);
        }

        $document = Dokument::findOrFail($id);

        $document->update($data);

        return $this->sendResponse($document, 'Successfully update dokument');
    }

    public function destroy($id)
    {
        $dokumen = Dokument::findOrFail($id);
        $dokumen->delete();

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
