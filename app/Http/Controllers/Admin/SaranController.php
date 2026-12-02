<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Saran;
use Illuminate\Http\Request;
use PhpParser\Node\Stmt\Return_;

class SaranController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $saran = Saran::all();

        return view('pages.admin.saran.index', [
            'saran' => $saran
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    /** Saran "Perlu dicek" dinyatakan layak. */
    public function setujui(Saran $saran)
    {
        $saran->update(['perlu_dicek' => false, 'alasan_cek' => null]);

        return back()->with('success', 'Saran disetujui.');
    }

    /** Tandai / batalkan iseng. Saran berikutnya dari pengirim yang sama otomatis masuk "Perlu dicek". */
    public function iseng(Saran $saran)
    {
        $saran->update(['iseng' => ! $saran->iseng, 'perlu_dicek' => false]);

        return back()->with('success', $saran->iseng ? 'Saran ditandai iseng dan disembunyikan.' : 'Tanda iseng dibatalkan.');
    }

    public function destroy($id)
    {
        Saran::findOrFail($id)->delete();

        return back()->with('success', 'Saran dihapus.');
    }
}
