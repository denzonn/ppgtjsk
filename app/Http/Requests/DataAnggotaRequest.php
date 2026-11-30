<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form data anggota: publik (formulir keanggotaan) dan admin (tambah/ubah).
 * Di admin, isian identitas boleh kosong supaya anggota hasil import yang datanya belum lengkap tetap bisa disunting.
 */
class DataAnggotaRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        $id = $this->route('data_anggotum'); // terisi saat ubah anggota (admin)
        $wajib = $this->is('admin/*') ? 'nullable' : 'required';
        $unik = fn ($kolom) => Rule::unique('data_anggotas', $kolom)->ignore($id);

        return [
            'nik' => [$wajib, 'numeric', 'digits:16', $unik('nik')],
            'nama' => 'required|string|max:255',
            'email' => [$wajib, 'email', 'max:255', $unik('email')],
            'no_hp' => [$wajib, 'numeric', 'digits_between:10,14', $unik('no_hp')],
            'tempat_lahir' => "$wajib|string|max:255",
            'tanggal_lahir' => "$wajib|date|before:today",
            'alamat' => "$wajib|string|max:500",
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'golongan_darah' => 'required|in:A,B,AB,O,Tidak Tahu',
            'rhesus' => 'required|in:+,-,Tidak Tahu',
            'bersedia' => 'required|in:Ya,Tidak',
            'status' => 'required|in:Menikah,Belum Menikah',
            'keanggotaan' => 'required|in:SIDI,BAPTIS,BAPTIS DEWASA,BELUM',
            'pendidikan' => 'required|string|max:100',
            'pekerjaan' => 'required|string|max:100',
            'domisili' => 'required|string|max:100',
            'nama_ayah' => "$wajib|string|max:255",
            'nama_ibu' => "$wajib|string|max:255",
            'keterangan_tinggal' => 'required|string|max:100',
            'wilayah' => 'required|string|max:100',
            'keterangan_anggota' => 'nullable|string|max:100',
            'kaderisasi' => 'required|array|min:1',
            'kaderisasi.*' => 'integer|exists:pelatihans,id',
            'tahun' => 'nullable|array',
            'tahun.*' => 'nullable|integer|min:1950|max:' . now()->year,
        ];
    }

    public function messages()
    {
        return [
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
            'nik.unique' => 'NIK ini sudah terdaftar.',
            'email.unique' => 'Email ini sudah dipakai anggota lain.',
            'no_hp.unique' => 'Nomor HP ini sudah dipakai anggota lain.',
            'no_hp.numeric' => 'Nomor HP hanya boleh angka, tanpa spasi atau tanda "-".',
            'no_hp.digits_between' => 'Nomor HP harus 10–14 digit angka.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
            'kaderisasi.required' => 'Pilih minimal satu riwayat kaderisasi.',
            'tahun.*.min' => 'Tahun kaderisasi tidak masuk akal (paling awal 1950).',
            'tahun.*.max' => 'Tahun kaderisasi tidak boleh melewati tahun ini.',
            'tahun.*.integer' => 'Tahun kaderisasi harus berupa angka tahun, mis. 2021.',
        ];
    }
}
