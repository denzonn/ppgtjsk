<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DataAnggotaRequest;
use App\Models\DataAnggota;
use App\Models\Kaderisasi;
use App\Models\Pelatihan;
use Illuminate\Http\Request;

class DataAnggotaController extends BaseController
{
    public function index()
    {
        $anggota = DataAnggota::all();

        return $this->sendResponse($anggota, 'Successfully get all data anggota');
    }

    public function create()
    {
        $pelatihan = Pelatihan::all();

        return view('pages.admin.anggota.create', [
            'pelatihan' => $pelatihan,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->valid($request);

        // Ditambahkan admin = langsung aktif, sama dengan panel web (persetujuan hanya untuk formulir publik).
        $dataAnggota = DataAnggota::create(\Arr::except($data, ['kaderisasi', 'tahun']) + ['status_active' => true]);
        Pelatihan::simpanKaderisasi($dataAnggota->id, $data['kaderisasi'], $this->tahunPerPelatihan($data));

        return $this->sendResponse($dataAnggota, 'Successfully create data anggota');
    }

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
        $keanggotaan_options = ['BAPTIS', 'SIDI', 'BAPTIS DEWASA', 'BELUM'];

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

        $data = [
            'anggota' => $anggota,
            'jenis_kelamin_options' => $jenis_kelamin_options,
            'golongan_darah_options' => $golongan_darah_options,
            'rhesus_options' => $rhesus_options,
            'bersedia_options' => $bersedia_options,
            'status_options' => $status_options,
            'keanggotaan_options' => $keanggotaan_options,
            'pendidikan_options' => $pendidikan_options,
            'pekerjaan_options' => $pekerjaan_options,
            'domisili_options' => $domisili_options,
            'keterangan_tinggal_options' => $keterangan_tinggal_options,
            'wilayah_options' => $wilayah_options,
            'kaderisasi' => $kaderisasi,
            'pelatihan' => $pelatihan,
        ];
    
        return $this->sendResponse($data, 'Successfully get data anggota');
    }

    public function update(Request $request, $id)
    {
        $anggota = DataAnggota::findOrFail($id);
        $data = $this->valid($request, $anggota->id);

        $anggota->update(\Arr::except($data, ['kaderisasi', 'tahun']));
        Pelatihan::simpanKaderisasi($anggota->id, $data['kaderisasi'], $this->tahunPerPelatihan($data));

        return $this->sendResponse($anggota, 'Successfully update data anggota');
    }

    public function destroy($id)
    {
        $data = DataAnggota::findOrFail($id);
        $data->delete();

        return $this->sendResponse($data, 'Successfully delete data anggota');
    }

    /** Aturan DataAnggotaRequest seperti di panel admin: identitas boleh kosong (anggota hasil import), data sendiri tidak dihitung ganda. */
    private function valid(Request $request, ?int $id = null): array
    {
        $request->merge(array_filter([
            'keanggotaan' => is_string($request->keanggotaan) ? strtoupper($request->keanggotaan) : null, // klien lama mengirim "Belum"
            'tahun' => is_array($request->tahun) ? array_map(fn ($t) => $t ?: null, $request->tahun) : null, // klien lama mengirim 0 = tidak ada
        ]));
        $request->route()->setParameter('data_anggotum', $id); // dibaca DataAnggotaRequest untuk mengecualikan data sendiri
        $form = DataAnggotaRequest::createFrom($request);
        $aturan = $form->rules();
        foreach (['nik', 'email', 'no_hp', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'nama_ayah', 'nama_ibu'] as $kolom) {
            $aturan[$kolom] = is_array($aturan[$kolom])
                ? ['nullable', ...array_diff_key($aturan[$kolom], [0])]
                : preg_replace('/^required/', 'nullable', $aturan[$kolom]);
        }

        return $request->validate($aturan, $form->messages());
    }

    /**
     * Tahun kaderisasi → [pelatihan_id => tahun]. Klien lama mengirim daftar berurutan: tahun sebanyak pelatihan yang
     * dipilih dipasangkan berurutan; selain itu posisinya mengikuti urutan daftar pelatihan. Selain daftar = sudah per ID (format web).
     */
    private function tahunPerPelatihan(array $data): array
    {
        $tahun = $data['tahun'] ?? [];
        if (! array_is_list($tahun)) {
            return $tahun;
        }
        $isi = array_values(array_filter($tahun));
        if (count($isi) === count($data['kaderisasi'])) {
            return array_combine($data['kaderisasi'], $isi);
        }
        $id = Pelatihan::orderBy('id')->pluck('id')->all();
        $n = min(count($id), count($tahun));

        return array_combine(array_slice($id, 0, $n), array_slice($tahun, 0, $n));
    }
}
