<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataAnggotaRequest;
use App\Models\DataAnggota;
use App\Models\Kaderisasi;
use App\Models\Pelatihan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DataAnggotaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $anggota = DataAnggota::where('status_active', 1)->get();

        return view('pages.admin.anggota.index', [
            'anggota' => $anggota,
            'ganda' => DataAnggota::kemungkinanGanda(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $pelatihan = Pelatihan::all();

        return view('pages.admin.anggota.create', [
            'pelatihan' => $pelatihan,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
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
            'status_active' => true,
            'keterangan_anggota' => $data['keterangan_anggota'],
        ]);

        // Prasyarat (LKPL→LKPD, LKPA/TOT→LKPD+LKPL) ikut tersimpan; tahun dipasangkan per pelatihan.
        \App\Models\Pelatihan::simpanKaderisasi($dataAnggota->id, (array) ($data['kaderisasi'] ?? []), (array) ($data['tahun'] ?? []));

        return redirect()->route('data-anggota.index');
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
        $anggota = DataAnggota::findOrFail($id);

        //Jenis kelamin
        $jenis_kelamin_database = $anggota->jenis_kelamin;
        $jenis_kelamin_options = ['Laki-laki', 'Perempuan'];

        // Menghapus jenis kelamin dari database dari opsi yang akan ditampilkan
        $jenis_kelamin_options = array_diff($jenis_kelamin_options, [$jenis_kelamin_database]);


        // Golongan darah
        $golongan_darah_database = $anggota->golongan_darah;
        $golongan_darah_options = ['A', 'B', 'AB', 'O', 'Tidak Tahu'];

        // Menghapus golongan darah dari database dari opsi yang akan ditampilkan
        $golongan_darah_options = array_diff($golongan_darah_options, [$golongan_darah_database]);


        // Rhesus
        $rhesus_database = $anggota->rhesus;
        $rhesus_options = ['+', '-', 'Tidak Tahu'];

        // Menghapus rhesus dari database dari opsi yang akan ditampilkan
        $rhesus_options = array_diff($rhesus_options, [$rhesus_database]);

        // Bersedia
        $bersedia_database = $anggota->bersedia;
        $bersedia_options = ['Ya', 'Tidak'];

        // Menghapus bersedia dari database dari opsi yang akan ditampilkan
        $bersedia_options = array_diff($bersedia_options, [$bersedia_database]);

        // Status
        $status_database = $anggota->status;
        $status_options = ['Menikah', 'Belum Menikah'];

        // Menghapus status dari database dari opsi yang akan ditampilkan
        $status_options = array_diff($status_options, [$status_database]);

        // Keanggotaan
        $keanggotaan_database = $anggota->keanggotaan;
        $keanggotaan_options = ['BAPTIS', 'SIDI', 'BAPTIS DEWASA', 'Belum'];

        // Menghapus keanggotaan dari database dari opsi yang akan ditampilkan
        $keanggotaan_options = array_diff($keanggotaan_options, [$keanggotaan_database]);

        // Pendidikan
        $pendidikan_database = $anggota->pendidikan;
        $pendidikan_options = ['SD / Sederajat', 'SMP / Sederajat', 'SMA / Sederajat', 'D3 (Diploma)', 'S1 (Sarjana)', 'S2 (Magister)', 'S3 (Doktor)'];

        // Menghapus pendidikan dari database dari opsi yang akan ditampilkan
        $pendidikan_options = array_diff($pendidikan_options, [$pendidikan_database]);

        // Pekerjaan
        $pekerjaan_database = $anggota->pekerjaan;
        $pekerjaan_options = ['Pelajar', 'Mahasiswa', 'PNS', 'Wiraswasta', 'Wirausaha', 'Lainnya'];

        // Menghapus pekerjaan dari database dari opsi yang akan ditampilkan
        $pekerjaan_options = array_diff($pekerjaan_options, [$pekerjaan_database]);

        // Domisili
        $domisili_database = $anggota->domisili;
        $domisili_options = ['Di Dalam Wilayah Pelayanan', 'Di Luar Wilayah Pelayanan'];

        // Menghapus domisili dari database dari opsi yang akan ditampilkan
        $domisili_options = array_diff($domisili_options, [$domisili_database]);

        // Keterangan tinggal
        $keterangan_tinggal_database = $anggota->keterangan_tinggal;
        $keterangan_tinggal_options = ['Bersama Orang Tua', 'Rumah Keluarga', 'Kos-kosan', 'Asrama'];

        // Menghapus keterangan tinggal dari database dari opsi yang akan ditampilkan
        $keterangan_tinggal_options = array_diff($keterangan_tinggal_options, [$keterangan_tinggal_database]);

        // Wilayah
        $wilayah_database = $anggota->wilayah;
        $wilayah_options = \App\Models\Kelompok::pilihan()->pluck('nama')->all();

        // Menghapus wilayah dari database dari opsi yang akan ditampilkan
        $wilayah_options = array_diff($wilayah_options, [$wilayah_database]);

        $kaderisasi = Kaderisasi::where('anggota_id', $id)->get();

        $pelatihan = Pelatihan::all();

        return view('pages.admin.anggota.edit', [
            'anggota' => $anggota,
            'jenis_kelamin_options' => $jenis_kelamin_options,
            'jenis_kelamin_database' => $jenis_kelamin_database,
            'golongan_darah_database' => $golongan_darah_database,
            'golongan_darah_options' => $golongan_darah_options,
            'rhesus_database' => $rhesus_database,
            'rhesus_options' => $rhesus_options,
            'bersedia_database' => $bersedia_database,
            'bersedia_options' => $bersedia_options,
            'status_database' => $status_database,
            'status_options' => $status_options,
            'keanggotaan_database' => $keanggotaan_database,
            'keanggotaan_options' => $keanggotaan_options,
            'pendidikan_database' => $pendidikan_database,
            'pendidikan_options' => $pendidikan_options,
            'pekerjaan_database' => $pekerjaan_database,
            'pekerjaan_options' => $pekerjaan_options,
            'domisili_database' => $domisili_database,
            'domisili_options' => $domisili_options,
            'keterangan_tinggal_database' => $keterangan_tinggal_database,
            'keterangan_tinggal_options' => $keterangan_tinggal_options,
            'wilayah_database' => $wilayah_database,
            'wilayah_options' => $wilayah_options,
            'kaderisasi' => $kaderisasi,
            'pelatihan' => $pelatihan,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(DataAnggotaRequest $request, $id)
    {
        $data = $request->all();
        // Update data anggota
        $anggota = DataAnggota::findOrFail($id);

        $anggota->update([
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
            'keterangan_anggota' => $data['keterangan_anggota'],
        ]);

        // Ganti kaderisasi lama; prasyarat ikut tersimpan, tahun dipasangkan per pelatihan.
        \App\Models\Pelatihan::simpanKaderisasi($anggota->id, (array) ($data['kaderisasi'] ?? []), (array) ($data['tahun'] ?? []));

        return redirect()->route('data-anggota.index');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        DataAnggota::findOrFail($id)->delete();

        return redirect()->route('data-anggota.index');
    }

    /** Ubah Keterangan Domisili beberapa anggota sekaligus. `ids` dipisah koma supaya ratusan pilihan tidak terpotong batas isian PHP. */
    public function pindahDomisili(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'string', 'regex:/^\d+(,\d+)*$/'],
            'domisili' => ['required', Rule::in(DataAnggota::DOMISILI)],
        ], ['ids.*' => 'Pilih minimal satu anggota.']);

        // Lewat model satu per satu supaya tiap perubahan tercatat di Log Aktivitas.
        $anggota = DataAnggota::where('status_active', 1)->whereIn('id', explode(',', $data['ids']))->get();
        DB::transaction(fn () => $anggota->each->update(['domisili' => $data['domisili']]));

        return back()->with('success', "Keterangan domisili {$anggota->count()} anggota diubah menjadi {$data['domisili']}.");
    }

    /**
     * Gabungkan anggota yang ternyata orang yang sama. Data yang dipertahankan hanya dilengkapi
     * (kolom kosong diisi dari data lain), riwayat kaderisasi, akun, kepengurusan & iuran dipindahkan, lalu data lain dihapus.
     */
    public function gabung(Request $request)
    {
        $data = $request->validate([
            'pertahankan' => 'required|integer',
            'ids' => 'required|array|min:2',
            'ids.*' => 'integer|exists:data_anggotas,id',
        ]);
        abort_unless(in_array($data['pertahankan'], $data['ids']), 422);

        $utama = DataAnggota::findOrFail($data['pertahankan']);
        $lain = DataAnggota::whereIn('id', $data['ids'])->whereKeyNot($utama->id)->get();

        DB::transaction(function () use ($utama, $lain) {
            foreach ($lain as $a) {
                foreach ($utama->getFillable() as $k) {
                    if (blank($utama->$k) && filled($a->$k)) {
                        $utama->$k = $a->$k;
                    }
                }
                $utama->status_active = $utama->status_active || $a->status_active;

                $sudah = Kaderisasi::where('anggota_id', $utama->id)->pluck('tahun', 'pelatihan_id');
                foreach (Kaderisasi::where('anggota_id', $a->id)->get() as $k) {
                    if (! $sudah->has($k->pelatihan_id)) {
                        $k->update(['anggota_id' => $utama->id]);
                    } elseif (! $sudah[$k->pelatihan_id] && $k->tahun) {
                        Kaderisasi::where('anggota_id', $utama->id)->where('pelatihan_id', $k->pelatihan_id)->update(['tahun' => $k->tahun]);
                    }
                }
                User::where('data_anggota_id', $a->id)->update(['data_anggota_id' => $utama->id]);
                // Lewat DB::table: kepengurusan di periode lain juga ikut (model dibatasi periode aktif).
                DB::table('anggota_bidangs')->where('data_anggota_id', $a->id)->update(['data_anggota_id' => $utama->id]);
                // Satu anggota satu baris iuran per tahun: tahun yang sudah dimiliki tidak dipindah, tetap tampil di menu Iuran tanpa tautan.
                DB::table('iurans')->where('data_anggota_id', $a->id)
                    ->whereNotIn('tahun', DB::table('iurans')->where('data_anggota_id', $utama->id)->whereNotNull('tahun')->pluck('tahun'))
                    ->update(['data_anggota_id' => $utama->id]);
                $utama->save();
                $a->delete();
            }
            // "Belum Pernah Ikut" (id 1) tidak relevan lagi kalau sudah ada pelatihan lain.
            if (Kaderisasi::where('anggota_id', $utama->id)->where('pelatihan_id', '!=', 1)->exists()) {
                Kaderisasi::where('anggota_id', $utama->id)->where('pelatihan_id', 1)->delete();
            }
        });

        return back()->with('success', ($lain->count() + 1).' data digabung menjadi '.$utama->nama.'.');
    }

    /** Tandai sekelompok data sebagai orang yang berbeda supaya tidak muncul lagi di daftar kemungkinan ganda. */
    public function bukanGanda(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:2', 'ids.*' => 'integer|exists:data_anggotas,id'])['ids'];
        sort($ids);
        foreach ($ids as $i => $a) {
            foreach (array_slice($ids, $i + 1) as $b) {
                DB::table('anggota_bukan_ganda')->insertOrIgnore(['anggota_a' => $a, 'anggota_b' => $b]);
            }
        }

        return back()->with('success', 'Ditandai sebagai orang yang berbeda.');
    }

    public function print()
    {
        // Pendaftar yang belum disetujui tidak ikut dicetak (sama dengan daftar Data Anggota).
        $anggota = DataAnggota::where('status_active', 1)->get();

        // [anggota_id => [nama pelatihan => tahun]]
        $kaderisasi = Kaderisasi::with('pelatihan')->get()->groupBy('anggota_id')
            ->map(fn ($k) => $k->pluck('tahun', 'pelatihan.nama_pelatihan'));

        return view('pages.admin.anggota.print', [
            'anggota' => $anggota,
            'kaderisasi' => $kaderisasi,
        ]);
    }

    public function approval()
    {
        $data = DataAnggota::where('status_active', 0)->get();

        return view('pages.admin.anggota.approval', compact('data'));
    }

    public function detailApproval($id)
    {
        $data = DataAnggota::findOrFail($id);

        return view('pages.admin.anggota.detail', compact('data'));
    }

    public function accData($id){
        $data = DataAnggota::findOrFail($id);

        $data->update([
           'status_active' => 1,
        ]);

        return redirect()->route('data-anggota.index');
    }
}
