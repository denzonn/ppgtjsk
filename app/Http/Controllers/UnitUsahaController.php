<?php

namespace App\Http\Controllers;

use App\Models\UnitUsaha;
use Illuminate\Http\Request;

class UnitUsahaController extends Controller
{
    public function index(Request $request)
    {
        $jenis = array_key_exists((string) $request->query('jenis'), UnitUsaha::JENIS) ? $request->query('jenis') : null;
        $semua = UnitUsaha::orderByDesc('tersedia')->orderBy('nama')->get();

        return view('pages.unit_usaha', [
            'layanan' => $jenis ? $semua->where('jenis', $jenis)->values() : $semua,
            'jumlah' => $semua->countBy('jenis'),
            'jenis' => $jenis,
        ]);
    }
}
