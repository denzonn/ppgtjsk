<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataAnggota;
use App\Models\Kaderisasi;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        // Hanya anggota yang sudah di-ACC (sama dengan daftar Keanggotaan); pendaftar baru belum dihitung.
        $anggota = fn () => DataAnggota::where('status_active', true);
        $kader = fn () => Kaderisasi::whereHas('anggota', fn ($q) => $q->where('status_active', true));

        //Bar 
        //Ambil semua data laki-laki di anggota
        $laki = $anggota()->where('jenis_kelamin', 'Laki-laki')->count();
        $perempuan = $anggota()->where('jenis_kelamin', 'Perempuan')->count();

        //Pendidikan
        $sd = $anggota()->where('pendidikan', 'SD / Sederajat')->count();
        $smp = $anggota()->where('pendidikan', 'SMP / Sederajat')->count();
        $sma = $anggota()->where('pendidikan', 'SMA / Sederajat')->count();
        $d3 = $anggota()->where('pendidikan', 'D3 (Diploma)')->count();
        $s1 = $anggota()->where('pendidikan', 'S1 (Sarjana)')->count();
        $s2 = $anggota()->where('pendidikan', 'S2 (Magister)')->count();
        $s3 = $anggota()->where('pendidikan', 'S3 (Doktor)')->count();

        //Pekerjaan
        $pelajar = $anggota()->where(
            'pekerjaan',
            'Pelajar'
        )->count();
        $mahasiswa = $anggota()->where('pekerjaan', 'Mahasiswa')->count();
        $pns = $anggota()->where('pekerjaan', 'PNS')->count();
        $wirausaha = $anggota()->where('pekerjaan', 'Wirausaha')->count();
        $wiraswasta = $anggota()->where('pekerjaan', 'Wiraswasta')->count();
        $lainnya = $anggota()->where('pekerjaan', 'Lainnya')->count();

        // Keterangan Tinggal
        $orangTua = $anggota()->where('keterangan_tinggal', 'Bersama Orang Tua')->count();
        $keluarga = $anggota()->where('keterangan_tinggal', 'Rumah Keluarga')->count();
        $kos = $anggota()->where('keterangan_tinggal', 'Kos-kosan')->count();
        $asrama = $anggota()->where('keterangan_tinggal', 'Asrama')->count();

        // Keanggotaan
        $sidi = $anggota()->where('keanggotaan', 'SIDI')->count();
        $baptis = $anggota()->where('keanggotaan', 'BAPTIS')->count();
        $baptisDewasa = $anggota()->where('keanggotaan', 'BAPTIS DEWASA')->count();
        $belum = $anggota()->where('keanggotaan', 'BELUM')->count();

        // Kaderisasi
        $belumPernah = $kader()->where('pelatihan_id', '1')->count();
        $lkpd = $kader()->where('pelatihan_id', '2')->count();
        $lkpl = $kader()->where('pelatihan_id', '3')->count();
        $lkpa = $kader()->where('pelatihan_id', '4')->count();
        $tot = $kader()->where('pelatihan_id', '5')->count();

        // Pie
        // Dalam wilayah
        $dalamWilayah = $anggota()->where('domisili', 'Di Dalam Wilayah Pelayanan')->count();
        $luarWilayah = $anggota()->where('domisili', 'Di Luar Wilayah Pelayanan')->count();

        // Wilayah 
        // Kelompok dari menu Kelompok (termasuk yang belum ada anggotanya) + kelompok lain yang masih
        // tercatat di data anggota, supaya tidak ada anggota yang tidak terhitung.
        $hitung = $anggota()->selectRaw("COALESCE(NULLIF(wilayah, ''), 'Tanpa kelompok') as k, COUNT(*) as n")->groupBy('k')->pluck('n', 'k');
        $perKelompok = \App\Models\Kelompok::pilihan()->pluck('nama')->mapWithKeys(fn ($n) => [$n => (int) ($hitung[$n] ?? 0)])
            ->union($hitung->map(fn ($n) => (int) $n))->all();

        //Goldar
        $a = $anggota()->where('golongan_darah', 'A')->count();
        $b = $anggota()->where('golongan_darah', 'B')->count();
        $ab = $anggota()->where('golongan_darah', 'AB')->count();
        $o = $anggota()->where('golongan_darah', 'O')->count();
        $tidakTahu = $anggota()->where('golongan_darah', 'Tidak Tahu')->count();

        //Status
        $menikah = $anggota()->where('status', 'Menikah')->count();
        $belumMenikah = $anggota()->where('status', 'Belum Menikah')->count();



        return view('pages.admin.dashboard.index', [
            'laki' => $laki,
            'perempuan' => $perempuan,
            'sd' => $sd,
            'smp' => $smp,
            'sma' => $sma,
            'd3' => $d3,
            's1' => $s1,
            's2' => $s2,
            's3' => $s3,
            'pelajar' => $pelajar,
            'mahasiswa' => $mahasiswa,
            'pns' => $pns,
            'wirausaha' => $wirausaha,
            'wiraswasta' => $wiraswasta,
            'lainnya' => $lainnya,
            'orangTua' => $orangTua,
            'keluarga' => $keluarga,
            'kos' => $kos,
            'asrama' => $asrama,
            'sidi' => $sidi,
            'baptis' => $baptis,
            'baptisDewasa' => $baptisDewasa,
            'belum' => $belum,
            'belumPernah' => $belumPernah,
            'lkpd' => $lkpd,
            'lkpl' => $lkpl,
            'lkpa' => $lkpa,
            'tot' => $tot,
            'dalamWilayah' => $dalamWilayah,
            'luarWilayah' => $luarWilayah,
            'perKelompok' => $perKelompok,
            'a' => $a,
            'b' => $b,
            'ab' => $ab,
            'o' => $o,
            'tidakTahu' => $tidakTahu,
            'menikah' => $menikah,
            'belumMenikah' => $belumMenikah
        ]);
    }
}
