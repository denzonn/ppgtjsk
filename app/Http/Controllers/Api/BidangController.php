<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use Illuminate\Http\Request;

class BidangController extends BaseController
{
    public function index()
    {
        $bidang = Bidang::all();

        return $this->sendResponse($bidang, 'Successfully get all bidang');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama_bidang' => 'required|string|max:255',
            'foto_bidang' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:5120',
            'maksimal_orang' => 'nullable|integer|min:1',
        ]);

        if ($request->hasFile('foto_bidang')) {
            $data['foto_bidang'] = $this->simpanFile($request, 'foto_bidang', 'assets/foto_bidang', 'foto_bidang');
        }

        $data = Bidang::create($data);

        return $this->sendResponse($data, 'Successfully create bidang');
    }

    public function edit($id)
    {
        $bidang = Bidang::findOrFail($id);

        return $this->sendResponse($bidang, 'Successfully get bidang');
    }

    public function update(Request $request, $id)
    {
        //Validasi 
        $data = $request->validate([
            'nama_bidang' => 'sometimes|required|string|max:255',
            'foto_bidang' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:5120',
            'maksimal_orang' => 'nullable|integer|min:1',
        ]);

        $bidang = Bidang::findOrFail($id); // sebelum file disimpan

        if ($request->hasFile('foto_bidang')) {
            $data['foto_bidang'] = $this->simpanFile($request, 'foto_bidang', 'assets/foto_bidang', 'foto_bidang');
        } else {
            unset($data['foto_bidang']);
        }

        $this->perbarui($bidang, $data, 'foto_bidang');

        return $this->sendResponse($bidang, 'Successfully update bidang');
    }

    public function destroy($id)
    {
        // Cari data berdasarkan id
        $bidang = Bidang::findOrFail($id);

        // Hapus data
        $bidang->delete();
        $this->hapusFile($bidang, 'foto_bidang', $bidang->getRawOriginal('foto_bidang'));

        return $this->sendResponse($bidang, 'Successfully delete bidang');
    }
}
