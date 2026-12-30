<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotulensiRapat;
use Illuminate\Http\Request;

class NotulensiRapatController extends BaseController
{
    public function index()
    {
        $notulensi = NotulensiRapat::all();

        return $this->sendResponse($notulensi, 'Successfully get all Notulensi Rapat');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request, true);
        $data['isi'] ??= ''; // kolom NOT NULL

        if ($request->hasFile('file')) {
            $data['file'] = $this->simpanFile($request, 'file', 'file', 'notulensi-' . $data['judul']);
        }

        $data = NotulensiRapat::create($data);

        return $this->sendResponse($data, 'Successfully create Notulensi Rapat');
    }

    public function edit($id)
    {
        $notulensi = NotulensiRapat::findOrFail($id);

        return $this->sendResponse($notulensi, 'Successfully get  Notulensi Rapat');
    }

    public function update(Request $request, $id)
    {
        $data = $this->valid($request, false);
        if (array_key_exists('isi', $data)) {
            $data['isi'] ??= ''; // kolom NOT NULL
        }

        $notulen = NotulensiRapat::findOrFail($id); // sebelum file disimpan

        if ($request->hasFile('file')) {
            $data['file'] = $this->simpanFile($request, 'file', 'file', 'notulensi-' . $data['judul']);
        } else {
            unset($data['file']);
        }

        $this->perbarui($notulen, $data, 'file');

        return $this->sendResponse($notulen, 'Successfully update Notulensi Rapat');
    }

    public function destroy($id)
    {
        $notulensi = NotulensiRapat::findOrFail($id);

        $notulensi->delete();
        $this->hapusFile($notulensi, 'file', $notulensi->getRawOriginal('file'));

        return $this->sendResponse($notulensi, 'Successfully delete Notulensi Rapat');
    }

    /** Aturan isian (sama dengan form admin); $baru = tambah, false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'judul' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'isi' => 'nullable|string',
            'file' => ($baru ? 'required' : 'nullable') . '|file|mimes:pdf,doc,docx|max:10240',
        ]);
    }
}
