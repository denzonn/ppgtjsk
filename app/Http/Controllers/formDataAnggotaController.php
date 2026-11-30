<?php

namespace App\Http\Controllers;

use App\Http\Requests\DataAnggotaRequest;
use App\Models\DataAnggota;
use App\Models\Kaderisasi;
use App\Models\Pelatihan;
use Illuminate\Http\Request;

class formDataAnggotaController extends Controller
{
    public function index()
    {
        $pelatihan = Pelatihan::all();

        return view('pages.formAnggota', [
            'pelatihan' => $pelatihan
        ]);
    }

    public function store(DataAnggotaRequest $request)
    {
        $data = $request->all();

        $dataAnggota = DataAnggota::create([
            'nik' => $data['nik'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'],
            'tempat_lahir' => $data['tempat_lahir'],
            'tanggal_lahir' => $data['tanggal_lahir'],
            'alamat' => $data['alamat'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'golongan_darah' => $data['golongan_darah'],
            'rhesus' => $data['rhesus'],
            'bersedia' => $data['bersedia'],
            'status' => $data['status'],
            'keanggotaan' => $data['keanggotaan'],
            'pendidikan' => $data['pendidikan'],
            'pekerjaan' => $data['pekerjaan'],
            'domisili' => $data['domisili'],
            'nama_ayah' => $data['nama_ayah'],
            'nama_ibu' => $data['nama_ibu'],
            'keterangan_tinggal' => $data['keterangan_tinggal'],
            'wilayah' => $data['wilayah'],
        ]);

        // Prasyarat (LKPL→LKPD, LKPA/TOT→LKPD+LKPL) ikut tersimpan; tahun dipasangkan per pelatihan.
        \App\Models\Pelatihan::simpanKaderisasi($dataAnggota->id, (array) ($data['kaderisasi'] ?? []), (array) ($data['tahun'] ?? []));

        return redirect()->route('home');
    }
}
