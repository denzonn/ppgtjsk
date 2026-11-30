<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisInventaris;
use Illuminate\Http\Request;

class JenisInventarisController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $jenisInventaris = JenisInventaris::orderBy('nama')->get();
        // [jenis_id => [jumlah jenis barang, total unit]]
        $isi = \App\Models\Inventaris::get(['jenis_id', 'jumlah'])->groupBy('jenis_id')
            ->map(fn ($g) => [$g->count(), $g->sum(fn ($i) => (int) $i->jumlah)]);

        return view('pages.admin.inventaris.jenis.index', [
            'jenisInventaris' => $jenisInventaris,
            'isi' => $isi,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('pages.admin.inventaris.jenis.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        JenisInventaris::create($request->validate(['nama' => 'required|string|max:255']));

        return redirect()->route('jenis-inventaris.index');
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
        $jenis = JenisInventaris::findOrFail($id);

        return view('pages.admin.inventaris.jenis.edit', [
            'jenis' => $jenis
        ]);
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
        JenisInventaris::findOrFail($id)->update($request->validate(['nama' => 'required|string|max:255']));

        return redirect()->route('jenis-inventaris.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        JenisInventaris::findOrFail($id)->delete();

        return redirect()->route('jenis-inventaris.index');
    }
}
