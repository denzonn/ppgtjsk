<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JabatanBidang;
use Illuminate\Http\Request;

class JabatanController extends BaseController
{
    public function index()
    {
        $jabatan = JabatanBidang::all();
        
        return $this->sendResponse($jabatan, 'Successfully get all jabatan');
    }

    public function store(Request $request)
    {
        $data = $this->valid($request, true);

        JabatanBidang::create($data);

        return $this->sendResponse($data, 'Successfully create jabatan');
    }

    public function edit($id)
    {
        $jabatan = JabatanBidang::findOrFail($id);

        return $this->sendResponse($jabatan, 'Successfully get data jabatan');
    }

    public function update(Request $request, $id)
    {
        $data = $this->valid($request, false);

        $item = JabatanBidang::findOrFail($id);

        $item->update($data);

        return $this->sendResponse($data, 'Successfully update jabatan');
    }

    public function destroy($id)
    {
        $item = JabatanBidang::findOrFail($id);
        $item->delete();

        return $this->sendResponse($item, 'Successfully delete jabatan');
    }

    /** Aturan isian (sama dengan form admin); $baru = tambah, false = ubah. */
    private function valid(Request $request, bool $baru): array
    {
        return $request->validate([
            'nama_jabatan' => 'required|string|max:100',
        ]);
    }
}
