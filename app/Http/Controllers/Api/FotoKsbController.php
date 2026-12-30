<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KsbRequest;
use App\Models\FotoKsb;
use Illuminate\Http\Request;

class FotoKsbController extends BaseController
{
    public function index(){
        $fotoKsb = FotoKsb::all();
        
        return $this->sendResponse($fotoKsb, 'Successfully get all Foto KSB');
    }
    public function edit($id){
        $fotoKsb = FotoKsb::findOrFail($id);
        
        return $this->sendResponse($fotoKsb, 'Successfully get all Foto KSB');
    }
    public function update(KsbRequest $request, $id){
        $data = $request->validated(); // aturan di KsbRequest
        $fotoKsb = FotoKsb::findOrFail($id);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->simpanFile($request, 'foto', 'assets/foto-ksb', 'foto-ksb-' . $fotoKsb->jabatan);
        } else {
            unset($data['foto']);
        }

        $this->perbarui($fotoKsb, $data, 'foto');
        
        return $this->sendResponse($fotoKsb, 'Successfully get all Foto KSB');
    }
}
