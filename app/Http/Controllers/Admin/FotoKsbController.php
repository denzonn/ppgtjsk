<?php

namespace App\Http\Controllers\Admin;

use App\Casts\PublicUrl;

use App\Http\Controllers\Controller;
use App\Http\Requests\KsbRequest;
use App\Models\FotoKsb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FotoKsbController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $data = FotoKsb::all();
        return view('pages.admin.fotoksb.index', [
            'data' => $data,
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
        $ksb = FotoKsb::findOrFail($id);

        return view('pages.admin.fotoksb.edit', [
            'ksb' => $ksb,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(KsbRequest $request, $id)
    {
        $data = $request->validated(); // aturan di KsbRequest
        $ksb = FotoKsb::findOrFail($id);

        if ($request->hasFile('foto')) {
            // Data awal memakai satu file foto bersama: jangan dihapus selama masih dipakai baris lain.
            $lama = $ksb->getRawOriginal('foto');
            if ($lama && ! FotoKsb::withoutGlobalScope('periode')->where('foto', $lama)->whereKeyNot($ksb->id)->exists()) {
                Storage::disk('public')->delete(PublicUrl::toPath($lama));
            }
            $data['foto'] = $request->file('foto')->store('foto-ksb', 'public');
        } else {
            unset($data['foto']);
        }

        $ksb->update($data);

        return redirect()->route('foto-ksb.index')->with('success', 'Data KSB berhasil diubah!');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
