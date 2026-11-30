<?php

namespace App\Http\Controllers;

use App\Models\Admin\Profil;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function index(Request $request)
    {
        $profil = Profil::with('periodeKepengurusan')->get()
            ->sortBy(fn ($p) => $p->periodeKepengurusan?->tahun_mulai)->values();

        return view('pages.profil', [
            'profil' => $profil,
            'pilih' => $profil->firstWhere('id', (int) $request->query('periode')) ?? $profil->first(),
        ]);
    }
}
