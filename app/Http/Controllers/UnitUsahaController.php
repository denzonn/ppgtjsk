<?php

namespace App\Http\Controllers;

use App\Models\UnitUsaha;
use Illuminate\Http\Request;

class UnitUsahaController extends Controller
{
    public function index(Request $request)
    {
        $jenis = $request->query('jenis');
        $jenis = is_string($jenis) && isset(UnitUsaha::JENIS[$jenis]) ? $jenis : null;
        $semua = UnitUsaha::orderByDesc('tersedia')->orderBy('nama')->get();

        return view('pages.unit_usaha', [
            'layanan' => $jenis ? $semua->where('jenis', $jenis)->values() : $semua,
            'jumlah' => $semua->countBy('jenis'),
            'jenis' => $jenis,
        ]);
    }
}
