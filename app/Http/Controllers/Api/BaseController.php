<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\SimpanBerkas;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BaseController extends Controller
{
    use SimpanBerkas {
        hapusBerkas as protected hapusFile;
    }

    public function sendResponse($result, $message)
    {
    	$response = [
            'success' => true,
            'message' => $message,
            'data'    => $result,
        ];
        return response()->json($response, 200);
    }


    public function sendError($error, $errorMessages = [], $code = 404)
    {
    	$response = [
            'success' => false,
            'message' => $error,
        ];

        if(!empty($errorMessages)){
            $response['data'] = $errorMessages;
        }
        
        return response()->json($response, $code);
    }

    /** Simpan file upload di kolom $kolom (nama unik, ekstensi dari isi file). */
    protected function simpanFile(Request $request, string $kolom, string $folder, string $nama): string
    {
        return $this->simpanBerkas($request->file($kolom), $folder, '', $nama);
    }

    /** Update data; bila filenya berganti, file lama dibersihkan. */
    protected function perbarui(Model $item, array $data, string $kolom): void
    {
        $lama = $item->getRawOriginal($kolom);
        $item->update($data);
        if ($item->getRawOriginal($kolom) !== $lama) {
            $this->hapusFile($item, $kolom, $lama);
        }
    }
}
